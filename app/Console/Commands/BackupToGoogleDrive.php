<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Services\GoogleDriveBackupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class BackupToGoogleDrive extends Command
{
    protected $signature = 'backup:gdrive
        {--local-only : Buat arsip backup lokal saja tanpa mengunggah ke Google Drive}
        {--keep= : Override jumlah hari penyimpanan backup di Google Drive}';

    protected $description = 'Backup database dan berkas unggahan lalu mengunggahnya ke Google Drive';

    public function handle(GoogleDriveBackupService $backupService): int
    {
        $localOnly = (bool) $this->option('local-only');
        $keepOption = $this->option('keep');
        $retentionDays = $keepOption !== null ? max(1, (int) $keepOption) : null;

        $this->info('Memulai proses backup Silsilah Raja...');

        try {
            $result = $backupService->run($localOnly, $retentionDays);
        } catch (Throwable $e) {
            Log::error('Backup Google Drive gagal: ' . $e->getMessage(), [
                'exception' => $e,
            ]);

            $this->recordLog('BACKUP_GAGAL', 'Proses backup gagal: ' . $e->getMessage());
            $this->error('Backup gagal: ' . $e->getMessage());

            return self::FAILURE;
        }

        $sizeKb = number_format($result['size_bytes'] / 1024, 2);
        $mirrorNote = !empty($result['mirrored_local']) && !empty($result['mirror_path'])
            ? " Salinan SQL lokal disimpan ke [{$result['mirror_path']}]."
            : '';

        if ($result['uploaded']) {
            $modeNote = ($result['mode'] ?? 'overwrite') === 'overwrite'
                ? ' (mode overwrite: ' . $result['pruned_drive_count'] . ' versi lama diganti)'
                : ($result['pruned_drive_count'] > 0 ? " ({$result['pruned_drive_count']} backup lama dihapus)" : '');

            $summary = "Backup harian [{$result['filename']}] ({$sizeKb} KB) berhasil dibuat dan diunggah ke Google Drive{$modeNote}.{$mirrorNote}";

            Log::info($summary, ['drive_file_id' => $result['drive_file_id']]);
            $this->recordLog('BACKUP', $summary);
            $this->info($summary);

            return self::SUCCESS;
        }

        if ($localOnly) {
            $summary = "Backup lokal [{$result['filename']}] ({$sizeKb} KB) berhasil dibuat di storage/app/backups (--local-only).{$mirrorNote}";
            Log::info($summary);
            $this->recordLog('BACKUP', $summary);
            $this->info($summary);

            return self::SUCCESS;
        }

        $warning = "Backup lokal [{$result['filename']}] ({$sizeKb} KB) berhasil dibuat, namun belum diunggah karena kredensial Google Drive di .env belum lengkap.{$mirrorNote}";
        Log::warning($warning);
        $this->recordLog('BACKUP', $warning);
        $this->warn($warning);

        return self::SUCCESS;
    }

    private function recordLog(string $action, string $description): void
    {
        try {
            ActivityLog::create([
                'user_id'     => null,
                'user_name'   => 'Sistem Penjadwalan',
                'user_role'   => 'sistem',
                'action'      => $action,
                'module'      => 'Backup Data',
                'description' => $description,
                'ip_address'  => '127.0.0.1',
                'user_agent'  => 'Artisan Scheduler',
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
