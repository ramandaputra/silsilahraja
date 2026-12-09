<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Mode & Jadwal Backup Otomatis
    |--------------------------------------------------------------------------
    | mode: 'overwrite' (1 file terbaru selalu ditimpa agar hemat penyimpanan)
    |       'daily'     (simpan arsip harian sesuai masa retensi hari)
    */
    'mode'            => env('BACKUP_MODE', 'overwrite'),
    'include_storage' => (bool) env('BACKUP_INCLUDE_STORAGE', false),
    'schedule_time'   => env('BACKUP_SCHEDULE_TIME', '23:00'),
    'timezone'        => env('BACKUP_TIMEZONE', 'Asia/Jakarta'),

    /*
    |--------------------------------------------------------------------------
    | Penyimpanan Lokal Sementara & Retensi
    |--------------------------------------------------------------------------
    */
    'local_path'                  => storage_path('app/backups'),
    'local_retention_count'       => (int) env('BACKUP_LOCAL_RETENTION_COUNT', 7),
    'local_mirror_path'           => env('BACKUP_LOCAL_MIRROR_PATH'),
    'local_mirror_retention_days' => (int) env('BACKUP_LOCAL_MIRROR_RETENTION_DAYS', 30),

    /*
    |--------------------------------------------------------------------------
    | Google Drive (Webhook Apps Script atau OAuth 2.0 API v3)
    |--------------------------------------------------------------------------
    */
    'google_drive' => [
        'webhook_url'    => env('GOOGLE_DRIVE_WEBHOOK_URL'),
        'webhook_secret' => env('GOOGLE_DRIVE_WEBHOOK_SECRET'),
        'client_id'      => env('GOOGLE_DRIVE_CLIENT_ID'),
        'client_secret'  => env('GOOGLE_DRIVE_CLIENT_SECRET'),
        'refresh_token'  => env('GOOGLE_DRIVE_REFRESH_TOKEN'),
        'folder_id'      => env('GOOGLE_DRIVE_FOLDER_ID'),
        'retention_days' => (int) env('BACKUP_RETENTION_DAYS', 30),
    ],

];
