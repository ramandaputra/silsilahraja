$ErrorActionPreference = 'Stop'

$BackupDir = 'C:\Users\HP\OneDrive\Documents\backupsilsilah'
$SshKey = 'C:\Users\HP\.ssh\id_ed25519'
$RemoteUserHost = 'silsila2@lombardia.id.rapidplex.com'
$RemotePort = '64000'
$RemoteAppDir = '/home/silsila2/silsilahraja'
$RemoteSqlFile = "$RemoteAppDir/storage/app/backups/backup-silsilahraja-latest.sql"
$LogFile = 'C:\laragon\www\silsilahraja\storage\logs\backup-local-sync.log'
$RetentionDays = 30

if (-not (Test-Path $BackupDir)) {
    New-Item -ItemType Directory -Path $BackupDir -Force | Out-Null
}

$logDir = Split-Path -Parent $LogFile
if (-not (Test-Path $logDir)) {
    New-Item -ItemType Directory -Path $logDir -Force | Out-Null
}

$stamp = (Get-Date).ToString('yyyy-MM-dd HH:mm:ss')
$dateTag = (Get-Date).ToString('yyyy-MM-dd')
$latestTarget = Join-Path $BackupDir 'backup-silsilahraja-latest.sql'
$datedTarget = Join-Path $BackupDir ("backup-silsilahraja-$dateTag.sql")
$tempTarget = Join-Path $BackupDir ".tmp-sync-$dateTag.sql"

try {
    # 1. Pastikan dump SQL terbaru dibuat di server produksi
    & ssh -p $RemotePort -i $SshKey -o BatchMode=yes -o ConnectTimeout=20 $RemoteUserHost "cd $RemoteAppDir && /usr/local/bin/php artisan backup:gdrive --local-only" | Out-Null
    if ($LASTEXITCODE -ne 0) {
        throw "Perintah SSH dump database produksi gagal dengan kode keluar $LASTEXITCODE."
    }

    # 2. Unduh file SQL terbaru ke file sementara lalu pindahkan secara atomik
    & scp -P $RemotePort -i $SshKey -o BatchMode=yes -o ConnectTimeout=20 "${RemoteUserHost}:$RemoteSqlFile" $tempTarget | Out-Null
    if ($LASTEXITCODE -ne 0 -or -not (Test-Path $tempTarget) -or ((Get-Item $tempTarget).Length -le 0)) {
        throw "Proses unduh SCP ke [$tempTarget] gagal atau file kosong."
    }

    Move-Item -Path $tempTarget -Destination $latestTarget -Force
    Copy-Item -Path $latestTarget -Destination $datedTarget -Force

    # 3. Bersihkan arsip harian lokal yang lebih lama dari retensi
    $cutoff = (Get-Date).AddDays(-$RetentionDays)
    Get-ChildItem -Path $BackupDir -Filter 'backup-silsilahraja-*.sql' | Where-Object {
        $_.FullName -ne $latestTarget -and $_.FullName -ne $datedTarget -and $_.LastWriteTime -lt $cutoff
    } | Remove-Item -Force -ErrorAction SilentlyContinue

    $kb = [Math]::Round(((Get-Item $latestTarget).Length / 1024), 2)
    Add-Content -Path $LogFile -Value "[$stamp] OK: Backup SQL produksi disalin ke [$latestTarget] & [$datedTarget] ($kb KB)."
} catch {
    if (Test-Path $tempTarget) {
        Remove-Item -Path $tempTarget -Force -ErrorAction SilentlyContinue
    }
    Add-Content -Path $LogFile -Value "[$stamp] ERROR: $($_.Exception.Message)"
    throw
}
