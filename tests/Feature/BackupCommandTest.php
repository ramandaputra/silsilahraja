<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use ZipArchive;

class BackupCommandTest extends TestCase
{
    use RefreshDatabase;

    private string $tempBackupDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempBackupDir = storage_path('framework/testing/backups_' . uniqid());
        config(['backup.local_path' => $this->tempBackupDir]);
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

    public function test_local_backup_creates_valid_zip_archive_and_logs_activity(): void
    {
        File::ensureDirectoryExists($this->tempBackupDir);
        file_put_contents($this->tempBackupDir . DIRECTORY_SEPARATOR . 'backup-silsilahraja-old.zip', 'dummy');

        $this->artisan('backup:gdrive --local-only')
            ->assertSuccessful();

        $zipFiles = glob($this->tempBackupDir . DIRECTORY_SEPARATOR . 'backup-silsilahraja-*.zip') ?: [];
        $this->assertCount(1, $zipFiles);
        $this->assertSame('backup-silsilahraja-latest.zip', basename($zipFiles[0]));

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($zipFiles[0]) === true);
        $this->assertNotFalse($zip->locateName('database.sql'));
        $sqlContent = $zip->getFromName('database.sql');
        $zip->close();

        $this->assertIsString($sqlContent);
        $this->assertStringContainsString('activity_logs', $sqlContent);

        $log = ActivityLog::where('module', 'Backup Data')->first();
        $this->assertNotNull($log);
        $this->assertSame('BACKUP', $log->action);
    }

    public function test_backup_uploads_to_google_drive_and_overwrites_old_files(): void
    {
        config([
            'backup.mode'                       => 'overwrite',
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
                'name'        => 'backup-silsilahraja-latest.zip',
                'webViewLink' => 'https://drive.google.com/file/d/new-file-id-2/view',
            ], 200),
            'https://www.googleapis.com/drive/v3/files?*' => Http::response([
                'files' => [
                    ['id' => 'new-file-id-2', 'name' => 'backup-silsilahraja-latest.zip'],
                    ['id' => 'old-backup-1', 'name' => 'backup-silsilahraja-latest.zip'],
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
        $this->assertStringContainsString('backup-silsilahraja-latest.zip', $log->description);
        $this->assertStringContainsString('mode overwrite: 1 versi lama diganti', $log->description);
    }
}
