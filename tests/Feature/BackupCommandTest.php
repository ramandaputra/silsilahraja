<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BackupCommandTest extends TestCase
{
    use RefreshDatabase;

    private string $tempBackupDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempBackupDir = storage_path('framework/testing/backups_' . uniqid());
        config([
            'backup.local_path'      => $this->tempBackupDir,
            'backup.mode'            => 'overwrite',
            'backup.include_storage' => false,
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tempBackupDir);

        parent::tearDown();
    }

    public function test_daily_backup_is_scheduled_at_23_00_wib(): void
    {
        $schedule = app(Schedule::class);
        $events = collect($schedule->events());

        $backupEvent = $events->first(function ($event) {
            return str_contains((string) $event->command, 'backup:gdrive');
        });

        $this->assertNotNull($backupEvent, 'Perintah backup:gdrive harus terdaftar di Laravel Schedule.');
        $this->assertSame('0 23 * * *', $backupEvent->expression);
        $this->assertSame('Asia/Jakarta', $backupEvent->timezone);
    }

    public function test_local_backup_creates_single_sql_file_and_logs_activity(): void
    {
        File::ensureDirectoryExists($this->tempBackupDir);
        file_put_contents($this->tempBackupDir . DIRECTORY_SEPARATOR . 'backup-silsilahraja-old.zip', 'dummy');

        $this->artisan('backup:gdrive --local-only')
            ->assertSuccessful();

        $allFiles = glob($this->tempBackupDir . DIRECTORY_SEPARATOR . 'backup-silsilahraja-*') ?: [];
        $this->assertCount(1, $allFiles);
        $this->assertSame('backup-silsilahraja-latest.sql', basename($allFiles[0]));

        $sqlContent = file_get_contents($allFiles[0]);
        $this->assertIsString($sqlContent);
        $this->assertStringContainsString('activity_logs', $sqlContent);

        $log = ActivityLog::where('module', 'Backup Data')->first();
        $this->assertNotNull($log);
        $this->assertSame('BACKUP', $log->action);
    }

    public function test_backup_uploads_sql_via_google_apps_script_webhook(): void
    {
        config([
            'backup.google_drive.webhook_url'    => 'https://script.google.com/macros/s/test-script/exec',
            'backup.google_drive.webhook_secret' => 'rahasia-123',
            'backup.google_drive.folder_id'      => '12tFAlJGKSOZRtkaIU7jbwP6SSgrM__cE',
        ]);

        Http::fake([
            'https://script.google.com/macros/s/test-script/exec' => Http::response([
                'ok'          => true,
                'id'          => 'drive-sql-id-1',
                'overwritten' => 1,
            ], 200),
        ]);

        $this->artisan('backup:gdrive')
            ->assertSuccessful();

        Http::assertSent(function ($request) {
            return $request->url() === 'https://script.google.com/macros/s/test-script/exec'
                && $request['secret'] === 'rahasia-123'
                && $request['folder_id'] === '12tFAlJGKSOZRtkaIU7jbwP6SSgrM__cE'
                && $request['filename'] === 'backup-silsilahraja-latest.sql'
                && $request['overwrite'] === true
                && $request['is_base64'] === false
                && str_contains((string) $request['sql'], 'activity_logs');
        });
    }

    public function test_backup_uploads_sql_via_oauth_and_overwrites_old_files(): void
    {
        config([
            'backup.google_drive.webhook_url'   => null,
            'backup.google_drive.client_id'     => 'test-client-id',
            'backup.google_drive.client_secret' => 'test-client-secret',
            'backup.google_drive.refresh_token' => 'test-refresh-token',
            'backup.google_drive.folder_id'     => '12tFAlJGKSOZRtkaIU7jbwP6SSgrM__cE',
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'fake-access-token',
                'expires_in'   => 3600,
                'token_type'   => 'Bearer',
            ], 200),
            'https://www.googleapis.com/upload/drive/v3/files*' => Http::response(
                [],
                200,
                ['Location' => 'https://upload.example.test/resumable-session-1']
            ),
            'https://upload.example.test/resumable-session-1' => Http::response([
                'id'          => 'new-file-id-2',
                'name'        => 'backup-silsilahraja-latest.sql',
                'webViewLink' => 'https://drive.google.com/file/d/new-file-id-2/view',
            ], 200),
            'https://www.googleapis.com/drive/v3/files?*' => Http::response([
                'files' => [
                    ['id' => 'new-file-id-2', 'name' => 'backup-silsilahraja-latest.sql'],
                    ['id' => 'old-backup-1', 'name' => 'backup-silsilahraja-latest.sql'],
                ],
            ], 200),
            'https://www.googleapis.com/drive/v3/files/old-backup-1*' => Http::response([], 204),
        ]);

        $this->artisan('backup:gdrive')
            ->assertSuccessful();

        Http::assertSentCount(5);

        $log = ActivityLog::where('module', 'Backup Data')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame('BACKUP', $log->action);
        $this->assertStringContainsString('backup-silsilahraja-latest.sql', $log->description);
        $this->assertStringContainsString('mode overwrite: 1 versi lama diganti', $log->description);
    }

    public function test_local_backup_mirrors_sql_to_custom_local_folder_and_prunes_old_daily_files(): void
    {
        $mirrorDir = storage_path('framework/testing/mirror_' . uniqid());
        File::ensureDirectoryExists($mirrorDir);

        $staleFile = $mirrorDir . DIRECTORY_SEPARATOR . 'backup-silsilahraja-2020-01-01.sql';
        file_put_contents($staleFile, '-- stale');
        touch($staleFile, now()->subDays(45)->getTimestamp());

        config([
            'backup.local_mirror_path'           => $mirrorDir,
            'backup.local_mirror_retention_days' => 30,
        ]);

        try {
            $this->artisan('backup:gdrive --local-only')
                ->assertSuccessful();

            $latestMirror = $mirrorDir . DIRECTORY_SEPARATOR . 'backup-silsilahraja-latest.sql';
            $todayMirror = $mirrorDir . DIRECTORY_SEPARATOR . 'backup-silsilahraja-' . now('Asia/Jakarta')->format('Y-m-d') . '.sql';

            $this->assertFileExists($latestMirror);
            $this->assertFileExists($todayMirror);
            $this->assertFileDoesNotExist($staleFile);
            $this->assertStringContainsString('activity_logs', (string) file_get_contents($latestMirror));
        } finally {
            File::deleteDirectory($mirrorDir);
        }
    }
}
