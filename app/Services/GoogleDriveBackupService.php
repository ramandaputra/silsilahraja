<?php

namespace App\Services;

use GuzzleHttp\Psr7\Utils;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use PDO;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use ZipArchive;

class GoogleDriveBackupService
{
    private const BACKUP_PREFIX = 'backup-silsilahraja-';
    private const LATEST_BASENAME = 'backup-silsilahraja-latest';

    /**
     * Memeriksa apakah metode upload Google Drive (Webhook Apps Script atau OAuth2) sudah dikonfigurasi.
     */
    public function isGoogleDriveConfigured(): bool
    {
        return $this->isWebhookConfigured() || $this->isOAuthConfigured();
    }

    private function isWebhookConfigured(): bool
    {
        $cfg = config('backup.google_drive', []);

        return !empty($cfg['webhook_url']) && !empty($cfg['folder_id']);
    }

    private function isOAuthConfigured(): bool
    {
        $cfg = config('backup.google_drive', []);

        return !empty($cfg['client_id'])
            && !empty($cfg['client_secret'])
            && !empty($cfg['refresh_token'])
            && !empty($cfg['folder_id']);
    }

    /**
     * Menjalankan proses backup penuh: dump DB (dan opsional storage), upload ke Google Drive, dan bersihkan versi lama.
     *
     * @return array<string, mixed>
     */
    public function run(bool $localOnly = false, ?int $retentionDays = null): array
    {
        $backupDir = config('backup.local_path', storage_path('app/backups'));
        File::ensureDirectoryExists($backupDir);

        $isOverwrite = config('backup.mode', 'overwrite') === 'overwrite';
        $includeStorage = (bool) config('backup.include_storage', false);
        $extension = $includeStorage ? 'zip' : 'sql';
        $mimeType = $includeStorage ? 'application/zip' : 'application/sql';

        $timestamp = now(config('backup.timezone', 'Asia/Jakarta'))->format('Y-m-d_His');
        $backupFilename = $isOverwrite
            ? self::LATEST_BASENAME . '.' . $extension
            : self::BACKUP_PREFIX . $timestamp . '.' . $extension;
        $backupPath = $backupDir . DIRECTORY_SEPARATOR . $backupFilename;
        $tempSqlPath = $backupDir . DIRECTORY_SEPARATOR . 'temp-database-' . $timestamp . '.sql';
        $tempZipPath = $backupDir . DIRECTORY_SEPARATOR . 'temp-archive-' . $timestamp . '.zip';

        try {
            $this->dumpDatabase($tempSqlPath);

            $mirroredLocal = false;
            $mirrorPath = null;
            $mirrorDir = trim((string) config('backup.local_mirror_path', ''));
            if ($mirrorDir !== '') {
                $mirrorInfo = $this->mirrorSqlToDirectory($tempSqlPath, $mirrorDir, $timestamp);
                $mirroredLocal = true;
                $mirrorPath = $mirrorInfo['latest_path'];
            }

            if ($includeStorage) {
                $this->createZipArchive($tempZipPath, $tempSqlPath);
                if (!@rename($tempZipPath, $backupPath)) {
                    throw new RuntimeException("Gagal memindahkan arsip sementara ke {$backupPath}.");
                }
            } else {
                if (!@rename($tempSqlPath, $backupPath)) {
                    throw new RuntimeException("Gagal memindahkan dump SQL sementara ke {$backupPath}.");
                }
            }
        } finally {
            if (file_exists($tempSqlPath)) {
                @unlink($tempSqlPath);
            }
            if (file_exists($tempZipPath)) {
                @unlink($tempZipPath);
            }
        }

        $sizeBytes = filesize($backupPath) ?: 0;
        $localKeepCount = $isOverwrite ? 1 : max(1, (int) config('backup.local_retention_count', 7));
        $prunedLocal = $this->pruneLocalBackups($backupDir, $localKeepCount, $backupPath);

        $result = [
            'mode'                => $isOverwrite ? 'overwrite' : 'daily',
            'filename'            => $backupFilename,
            'file_path'           => $backupPath,
            'zip_path'            => $backupPath,
            'size_bytes'          => $sizeBytes,
            'uploaded'            => false,
            'mirrored_local'      => $mirroredLocal,
            'mirror_path'         => $mirrorPath,
            'drive_configured'    => $this->isGoogleDriveConfigured(),
            'drive_file_id'       => null,
            'drive_link'          => null,
            'pruned_drive_count'  => 0,
            'pruned_local_count'  => $prunedLocal,
        ];

        if ($localOnly || !$result['drive_configured']) {
            return $result;
        }

        $folderId = (string) config('backup.google_drive.folder_id');

        if ($this->isWebhookConfigured()) {
            $uploaded = $this->uploadViaWebhook($backupPath, $backupFilename, $folderId, $isOverwrite);
            $result['uploaded'] = true;
            $result['drive_file_id'] = $uploaded['id'] ?? null;
            $result['drive_link'] = $uploaded['url'] ?? null;
            $result['pruned_drive_count'] = (int) ($uploaded['overwritten'] ?? 0);

            return $result;
        }

        $accessToken = $this->fetchGoogleAccessToken();
        $uploaded = $this->uploadFileResumable($accessToken, $backupPath, $backupFilename, $folderId, $mimeType);
        $uploadedId = $uploaded['id'] ?? null;

        if ($isOverwrite) {
            $prunedDrive = $this->pruneDriveDuplicates($accessToken, $folderId, $uploadedId);
        } else {
            $keepDays = $retentionDays ?? max(1, (int) config('backup.google_drive.retention_days', 30));
            $prunedDrive = $this->pruneDriveBackups($accessToken, $folderId, $keepDays);
        }

        $result['uploaded'] = true;
        $result['drive_file_id'] = $uploadedId;
        $result['drive_link'] = $uploaded['webViewLink'] ?? null;
        $result['pruned_drive_count'] = $prunedDrive;

        return $result;
    }

    /**
     * Mengekspor database aktif ke file SQL sementara.
     */
    protected function dumpDatabase(string $outputSqlPath): void
    {
        $defaultConnection = config('database.default');
        $connConfig = config("database.connections.{$defaultConnection}");

        if (!is_array($connConfig) || empty($connConfig['driver'])) {
            throw new RuntimeException('Konfigurasi koneksi database tidak ditemukan.');
        }

        $driver = $connConfig['driver'];

        if ($driver === 'sqlite') {
            $this->dumpSqliteToSql($outputSqlPath);
            return;
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            if ($this->tryDumpMysqlBinary($connConfig, $outputSqlPath)) {
                return;
            }
            $this->dumpMysqlViaPdo($outputSqlPath);
            return;
        }

        throw new RuntimeException("Driver database [{$driver}] belum didukung untuk backup otomatis.");
    }

    /**
     * Mencoba dump menggunakan binary mariadb-dump / mysqldump tanpa menampilkan password di argumen CLI.
     *
     * @param array<string, mixed> $connConfig
     */
    private function tryDumpMysqlBinary(array $connConfig, string $outputSqlPath): bool
    {
        if (!function_exists('proc_open')) {
            return false;
        }

        $binary = $this->findMysqlDumpBinary();
        if ($binary === null) {
            return false;
        }

        $defaultsFile = tempnam(sys_get_temp_dir(), 'mycnf_');
        if ($defaultsFile === false) {
            return false;
        }

        try {
            $host = (string) ($connConfig['host'] ?? '127.0.0.1');
            $port = (string) ($connConfig['port'] ?? '3306');
            $user = (string) ($connConfig['username'] ?? '');
            $pass = (string) ($connConfig['password'] ?? '');
            $database = (string) ($connConfig['database'] ?? '');

            $cnfContent = "[client]\n"
                . "host=\"{$host}\"\n"
                . "port=\"{$port}\"\n"
                . "user=\"{$user}\"\n"
                . "password=\"" . str_replace(['\\', '"'], ['\\\\', '\"'], $pass) . "\"\n";

            file_put_contents($defaultsFile, $cnfContent);
            @chmod($defaultsFile, 0600);

            $cmd = sprintf(
                '%s --defaults-extra-file=%s --single-transaction --quick --routines --triggers %s',
                escapeshellarg($binary),
                escapeshellarg($defaultsFile),
                escapeshellarg($database)
            );

            $descriptors = [
                0 => ['pipe', 'r'],
                1 => ['file', $outputSqlPath, 'w'],
                2 => ['pipe', 'w'],
            ];

            $process = @proc_open($cmd, $descriptors, $pipes);
            if (!is_resource($process)) {
                return false;
            }

            fclose($pipes[0]);
            stream_get_contents($pipes[2]);
            fclose($pipes[2]);

            $exitCode = proc_close($process);

            return $exitCode === 0 && file_exists($outputSqlPath) && filesize($outputSqlPath) > 0;
        } finally {
            @unlink($defaultsFile);
        }
    }

    /**
     * Mencari lokasi binary mariadb-dump atau mysqldump di server maupun Laragon lokal.
     */
    private function findMysqlDumpBinary(): ?string
    {
        $candidates = [
            '/usr/bin/mariadb-dump',
            '/usr/bin/mysqldump',
            '/usr/local/bin/mariadb-dump',
            '/usr/local/bin/mysqldump',
        ];

        foreach ($candidates as $path) {
            if (is_file($path) && is_executable($path)) {
                return $path;
            }
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $laragon = glob('C:/laragon/bin/mysql/*/bin/mysqldump.exe') ?: [];
            if (!empty($laragon) && is_file($laragon[0])) {
                return $laragon[0];
            }
        }

        return null;
    }

    /**
     * Cadangan dump MySQL menggunakan koneksi PDO jika binary sistem tidak tersedia.
     */
    private function dumpMysqlViaPdo(string $outputSqlPath): void
    {
        $pdo = DB::connection()->getPdo();
        $handle = fopen($outputSqlPath, 'w');
        if ($handle === false) {
            throw new RuntimeException("Tidak dapat membuat file dump SQL di {$outputSqlPath}.");
        }

        try {
            fwrite($handle, "-- Backup Database Silsilah Raja\n");
            fwrite($handle, '-- Waktu: ' . now()->toIso8601String() . "\n\n");
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");

            $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
            foreach ($tables as $table) {
                $createRow = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_NUM);
                if (!empty($createRow[1])) {
                    fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n");
                    fwrite($handle, $createRow[1] . ";\n\n");
                }

                $this->writeTableInserts($pdo, $handle, (string) $table, '`');
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            fclose($handle);
        }
    }

    /**
     * Dump database SQLite menjadi pernyataan SQL standar untuk pengujian/lingkungan lokal.
     */
    private function dumpSqliteToSql(string $outputSqlPath): void
    {
        $pdo = DB::connection()->getPdo();
        $handle = fopen($outputSqlPath, 'w');
        if ($handle === false) {
            throw new RuntimeException("Tidak dapat membuat file dump SQLite di {$outputSqlPath}.");
        }

        try {
            fwrite($handle, "-- Backup SQLite Silsilah Raja\n");
            fwrite($handle, '-- Waktu: ' . now()->toIso8601String() . "\n");
            fwrite($handle, "PRAGMA foreign_keys=OFF;\n\n");

            $objects = $pdo->query(
                "SELECT type, name, sql FROM sqlite_master WHERE sql IS NOT NULL AND name NOT LIKE 'sqlite_%'"
            )->fetchAll(PDO::FETCH_ASSOC);

            foreach ($objects as $obj) {
                fwrite($handle, $obj['sql'] . ";\n\n");
                if ($obj['type'] === 'table') {
                    $this->writeTableInserts($pdo, $handle, (string) $obj['name'], '"');
                }
            }

            fwrite($handle, "PRAGMA foreign_keys=ON;\n");
        } finally {
            fclose($handle);
        }
    }

    /**
     * Menulis baris INSERT untuk tabel tertentu ke stream file SQL.
     *
     * @param resource $handle
     */
    private function writeTableInserts(PDO $pdo, $handle, string $table, string $quoteChar): void
    {
        $quotedTable = $quoteChar . str_replace($quoteChar, $quoteChar . $quoteChar, $table) . $quoteChar;
        $stmt = $pdo->query("SELECT * FROM {$quotedTable}");

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $columns = array_map(
                fn (string $col) => $quoteChar . str_replace($quoteChar, $quoteChar . $quoteChar, $col) . $quoteChar,
                array_keys($row)
            );
            $values = array_map(function ($val) use ($pdo) {
                if ($val === null) {
                    return 'NULL';
                }
                if (is_int($val) || is_float($val)) {
                    return (string) $val;
                }
                return $pdo->quote((string) $val);
            }, array_values($row));

            fwrite(
                $handle,
                sprintf("INSERT INTO %s (%s) VALUES (%s);\n", $quotedTable, implode(', ', $columns), implode(', ', $values))
            );
        }
        fwrite($handle, "\n");
    }

    /**
     * Membungkus dump SQL dan folder unggahan publik menjadi satu arsip ZIP.
     */
    private function createZipArchive(string $zipPath, string $sqlPath): void
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP ZipArchive tidak tersedia di server.');
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Gagal membuka arsip ZIP di {$zipPath}.");
        }

        try {
            $zip->addFile($sqlPath, 'database.sql');

            $publicStorage = storage_path('app/public');
            if (is_dir($publicStorage)) {
                $iterator = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($publicStorage, RecursiveDirectoryIterator::SKIP_DOTS),
                    RecursiveIteratorIterator::LEAVES_ONLY
                );

                $baseLength = strlen(rtrim($publicStorage, '/\\')) + 1;
                foreach ($iterator as $file) {
                    if ($file->isDir() || $file->getFilename() === '.gitignore') {
                        continue;
                    }
                    $realPath = $file->getRealPath();
                    if ($realPath === false) {
                        continue;
                    }
                    $relative = str_replace('\\', '/', substr($realPath, $baseLength));
                    $zip->addFile($realPath, 'storage-public/' . $relative);
                }
            }
        } finally {
            $zip->close();
        }
    }

    /**
     * Mengunggah file SQL ke Google Drive melalui Google Apps Script Web App.
     *
     * @return array<string, mixed>
     */
    private function uploadViaWebhook(string $filePath, string $filename, string $folderId, bool $overwrite): array
    {
        $cfg = config('backup.google_drive', []);
        $webhookUrl = (string) $cfg['webhook_url'];
        $content = file_get_contents($filePath);

        if ($content === false || $content === '') {
            throw new RuntimeException('Isi file backup kosong atau gagal dibaca.');
        }

        $isZip = str_ends_with(strtolower($filename), '.zip');

        $response = Http::timeout(120)
            ->post($webhookUrl, [
                'secret'    => (string) ($cfg['webhook_secret'] ?? ''),
                'folder_id' => $folderId,
                'filename'  => $filename,
                'overwrite' => $overwrite,
                'is_base64' => $isZip,
                'sql'       => $isZip ? base64_encode($content) : $content,
            ]);

        if (!$response->successful()) {
            throw new RuntimeException('Gagal mengunggah ke Webhook Google Drive: HTTP ' . $response->status());
        }

        $data = $response->json();
        if (!is_array($data) || empty($data['ok'])) {
            $err = is_array($data) ? ($data['error'] ?? json_encode($data)) : $response->body();
            throw new RuntimeException('Respon Webhook Google Drive tidak valid: ' . $err);
        }

        return $data;
    }

    /**
     * Memperoleh access token baru Google Drive API dari refresh token OAuth 2.0.
     */
    private function fetchGoogleAccessToken(): string
    {
        $cfg = config('backup.google_drive');

        $response = Http::asForm()
            ->timeout(30)
            ->post('https://oauth2.googleapis.com/token', [
                'client_id'     => $cfg['client_id'],
                'client_secret' => $cfg['client_secret'],
                'refresh_token' => $cfg['refresh_token'],
                'grant_type'    => 'refresh_token',
            ]);

        if (!$response->successful() || empty($response->json('access_token'))) {
            $detail = $response->json('error_description') ?? $response->json('error') ?? $response->body();
            throw new RuntimeException("Gagal memperbarui token Google OAuth2: {$detail}");
        }

        return (string) $response->json('access_token');
    }

    /**
     * Mengunggah file backup ke folder Google Drive menggunakan Resumable Upload API v3.
     *
     * @return array<string, mixed>
     */
    private function uploadFileResumable(string $accessToken, string $filePath, string $filename, string $folderId, string $mimeType): array
    {
        $fileSize = filesize($filePath);
        if ($fileSize === false || $fileSize === 0) {
            throw new RuntimeException('File backup kosong atau tidak ditemukan.');
        }

        $initResponse = Http::withToken($accessToken)
            ->timeout(30)
            ->withHeaders([
                'X-Upload-Content-Type'   => $mimeType,
                'X-Upload-Content-Length' => (string) $fileSize,
            ])
            ->post('https://www.googleapis.com/upload/drive/v3/files?uploadType=resumable&supportsAllDrives=true&fields=id,name,size,webViewLink', [
                'name'    => $filename,
                'parents' => [$folderId],
            ]);

        if (!$initResponse->successful()) {
            throw new RuntimeException('Gagal menginisiasi sesi upload Google Drive: ' . $initResponse->body());
        }

        $uploadUrl = $initResponse->header('Location');
        if (empty($uploadUrl)) {
            throw new RuntimeException('Google Drive tidak mengembalikan header Location untuk upload.');
        }

        $stream = fopen($filePath, 'rb');
        if ($stream === false) {
            throw new RuntimeException("Tidak dapat membuka file backup {$filePath} untuk diunggah.");
        }

        $psrStream = Utils::streamFor($stream);

        try {
            $uploadResponse = Http::withToken($accessToken)
                ->timeout(600)
                ->withHeaders([
                    'Content-Length' => (string) $fileSize,
                ])
                ->withBody($psrStream, $mimeType)
                ->put($uploadUrl);
        } finally {
            $psrStream->close();
        }

        if (!$uploadResponse->successful()) {
            throw new RuntimeException('Gagal mengunggah isi file ke Google Drive: ' . $uploadResponse->body());
        }

        return $uploadResponse->json() ?? [];
    }

    /**
     * Menghapus seluruh arsip backup sebelumnya pada folder Drive saat mode overwrite aktif.
     */
    private function pruneDriveDuplicates(string $accessToken, string $folderId, ?string $keepFileId): int
    {
        $safeFolderId = str_replace("'", "\\'", $folderId);
        $query = "'{$safeFolderId}' in parents and name contains '" . self::BACKUP_PREFIX . "' and trashed = false";

        return $this->deleteDriveFilesByQuery($accessToken, $query, $keepFileId);
    }

    /**
     * Menghapus arsip backup lama di Google Drive sesuai masa retensi hari.
     */
    private function pruneDriveBackups(string $accessToken, string $folderId, int $retentionDays): int
    {
        $safeFolderId = str_replace("'", "\\'", $folderId);
        $cutoffIso = now('UTC')->subDays($retentionDays)->toIso8601String();
        $query = "'{$safeFolderId}' in parents and name contains '" . self::BACKUP_PREFIX . "' and trashed = false and createdTime < '{$cutoffIso}'";

        return $this->deleteDriveFilesByQuery($accessToken, $query);
    }

    /**
     * Mencari file Google Drive sesuai query lalu menghapusnya secara permanen.
     */
    private function deleteDriveFilesByQuery(string $accessToken, string $query, ?string $excludeFileId = null): int
    {
        $listResponse = Http::withToken($accessToken)
            ->timeout(30)
            ->get('https://www.googleapis.com/drive/v3/files', [
                'q'                         => $query,
                'fields'                    => 'files(id,name,createdTime)',
                'supportsAllDrives'         => 'true',
                'includeItemsFromAllDrives' => 'true',
                'pageSize'                  => 100,
            ]);

        if (!$listResponse->successful()) {
            return 0;
        }

        $deleted = 0;
        foreach ($listResponse->json('files', []) as $file) {
            if (empty($file['id']) || ($excludeFileId !== null && $file['id'] === $excludeFileId)) {
                continue;
            }
            $delResponse = Http::withToken($accessToken)
                ->timeout(30)
                ->delete("https://www.googleapis.com/drive/v3/files/{$file['id']}?supportsAllDrives=true");

            if ($delResponse->successful()) {
                $deleted++;
            }
        }

        return $deleted;
    }

    /**
     * Menyimpan salinan SQL terbaru dan arsip harian ke folder backup lokal (mis. OneDrive) dengan masa retensi aman.
     *
     * @return array{latest_path: string, dated_path: string}
     */
    private function mirrorSqlToDirectory(string $sourceSqlPath, string $mirrorDir, string $timestamp): array
    {
        File::ensureDirectoryExists($mirrorDir);

        $latestTarget = $mirrorDir . DIRECTORY_SEPARATOR . self::LATEST_BASENAME . '.sql';
        $dateTag = substr($timestamp, 0, 10);
        $datedTarget = $mirrorDir . DIRECTORY_SEPARATOR . self::BACKUP_PREFIX . $dateTag . '.sql';

        $tmpMirror = $mirrorDir . DIRECTORY_SEPARATOR . '.tmp-' . $timestamp . '.sql';
        if (!@copy($sourceSqlPath, $tmpMirror)) {
            throw new RuntimeException("Gagal menyalin backup SQL ke folder lokal {$mirrorDir}.");
        }
        if (!@rename($tmpMirror, $latestTarget)) {
            @unlink($tmpMirror);
            throw new RuntimeException("Gagal memindahkan file SQL terbaru ke {$latestTarget}.");
        }
        @copy($latestTarget, $datedTarget);

        // Bersihkan arsip harian lama sesuai retensi hari agar folder OneDrive tetap rapi
        $keepDays = max(1, (int) config('backup.local_mirror_retention_days', 30));
        $cutoffTime = now()->subDays($keepDays)->getTimestamp();
        $pattern = $mirrorDir . DIRECTORY_SEPARATOR . self::BACKUP_PREFIX . '*.sql';
        foreach (glob($pattern) ?: [] as $existing) {
            if ($existing === $latestTarget || $existing === $datedTarget) {
                continue;
            }
            if ((@filemtime($existing) ?: time()) < $cutoffTime) {
                @unlink($existing);
            }
        }

        return [
            'latest_path' => $latestTarget,
            'dated_path'  => $datedTarget,
        ];
    }

    /**
     * Menyimpan hanya sejumlah N file backup lokal terbaru agar disk hosting tidak penuh.
     */
    private function pruneLocalBackups(string $backupDir, int $keepCount, string $protectedPath = ''): int
    {
        $files = array_merge(
            glob($backupDir . DIRECTORY_SEPARATOR . self::BACKUP_PREFIX . '*.sql') ?: [],
            glob($backupDir . DIRECTORY_SEPARATOR . self::BACKUP_PREFIX . '*.zip') ?: []
        );
        if (count($files) <= $keepCount) {
            return 0;
        }

        usort($files, function (string $a, string $b) use ($protectedPath): int {
            if ($protectedPath !== '' && $a === $protectedPath) {
                return -1;
            }
            if ($protectedPath !== '' && $b === $protectedPath) {
                return 1;
            }
            return filemtime($b) <=> filemtime($a);
        });

        $deleted = 0;
        foreach (array_slice($files, $keepCount) as $oldFile) {
            if ($protectedPath !== '' && $oldFile === $protectedPath) {
                continue;
            }
            if (@unlink($oldFile)) {
                $deleted++;
            }
        }

        return $deleted;
    }
}
