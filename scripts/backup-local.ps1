$ErrorActionPreference = 'Stop'

$BackupDir = 'C:\Users\HP\OneDrive\Documents\backupsilsilah'
$SshKey = 'C:\Users\HP\.ssh\id_ed25519'
$RemoteUserHost = 'silsila2@lombardia.id.rapidplex.com'
$RemotePort = '64000'
$RemoteAppDir = '/home/silsila2/silsilahraja'
$TargetFilename = 'backup-silsilahraja-latest.sql'
$RemoteSqlFile = "$RemoteAppDir/storage/app/backups/$TargetFilename"
$LogFile = 'C:\laragon\www\silsilahraja\storage\logs\backup-local-sync.log'

if (-not (Test-Path $BackupDir)) {
    New-Item -ItemType Directory -Path $BackupDir -Force | Out-Null
}

$logDir = Split-Path -Parent $LogFile
if (-not (Test-Path $logDir)) {
    New-Item -ItemType Directory -Path $logDir -Force | Out-Null
}

$stamp = (Get-Date).ToString('yyyy-MM-dd HH:mm:ss')
$latestTarget = Join-Path $BackupDir $TargetFilename
$tempTarget = Join-Path $BackupDir ".tmp-sync.sql"

try {
    # 1. Pastikan dump SQL terbaru dibuat di server produksi
    & ssh -p $RemotePort -i $SshKey -o BatchMode=yes -o ConnectTimeout=20 $RemoteUserHost "cd $RemoteAppDir && /usr/local/bin/php artisan backup:gdrive --local-only" | Out-Null
    if ($LASTEXITCODE -ne 0) {
        throw "Perintah SSH dump database produksi gagal dengan kode keluar $LASTEXITCODE."
    }

    # 2. Unduh file SQL terbaru ke file sementara lalu timpa secara atomik (1 file persis Google Drive)
    & scp -P $RemotePort -i $SshKey -o BatchMode=yes -o ConnectTimeout=20 "${RemoteUserHost}:$RemoteSqlFile" $tempTarget | Out-Null
    if ($LASTEXITCODE -ne 0 -or -not (Test-Path $tempTarget) -or ((Get-Item $tempTarget).Length -le 0)) {
        throw "Proses unduh SCP ke [$tempTarget] gagal atau file kosong."
    }

    Move-Item -Path $tempTarget -Destination $latestTarget -Force

    # 3. Pastikan hanya tersisa 1 file backup-silsilahraja-latest.sql di folder lokal
    Get-ChildItem -Path $BackupDir -Filter 'backup-silsilahraja-*.sql' | Where-Object {
        $_.Name -ne $TargetFilename
    } | Remove-Item -Force -ErrorAction SilentlyContinue

    $kb = [Math]::Round(((Get-Item $latestTarget).Length / 1024), 2)
    Add-Content -Path $LogFile -Value "[$stamp] OK: Backup SQL produksi disalin ke [$latestTarget] ($kb KB, mode 1 file)."
} catch {
    if (Test-Path $tempTarget) {
        Remove-Item -Path $tempTarget -Force -ErrorAction SilentlyContinue
    }
    Add-Content -Path $LogFile -Value "[$stamp] ERROR: $($_.Exception.Message)"
    throw
}
