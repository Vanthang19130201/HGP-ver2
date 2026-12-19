$ErrorActionPreference = 'Stop'
Set-Location (Split-Path $PSScriptRoot)
$runtime = Join-Path $PWD '.browser-check'
$php = Join-Path $runtime 'php\php.exe'
$db = Join-Path $runtime 'mariadb-10.11.20-winx64\bin\mariadbd.exe'
$ini = Join-Path $runtime 'hgp-db\my.ini'
if (!(Test-Path "$runtime\.env.db")) { throw 'Missing local database configuration' }
function Test-HgpListener([int]$port) {
    return [bool]([Net.NetworkInformation.IPGlobalProperties]::GetIPGlobalProperties().GetActiveTcpListeners() |
        Where-Object { $_.Port -eq $port })
}
if (!(Test-HgpListener 33317)) {
    Start-Process -WindowStyle Hidden -FilePath $db -ArgumentList "--defaults-file=""$ini"" --bind-address=127.0.0.1"
    for ($i = 0; $i -lt 40 -and !(Test-HgpListener 33317); $i++) { Start-Sleep -Milliseconds 250 }
}
& $php backend/check-local.php
if ($LASTEXITCODE -ne 0) {throw 'Local database check failed'}
try { & (Join-Path $PSScriptRoot 'backup-local.ps1') }
catch { Write-Warning 'Local backup incomplete. Check backups/daily and available disk space.' }
if (!(Test-HgpListener 8182)) {
    Start-Process -WindowStyle Hidden -FilePath $php -ArgumentList '-S 127.0.0.1:8182 -t site backend/local.php' -RedirectStandardError "$runtime\php-local.log"
    for ($i = 0; $i -lt 40 -and !(Test-HgpListener 8182); $i++) { Start-Sleep -Milliseconds 250 }
}
if (!(Test-HgpListener 8182)) {throw 'Local PHP server failed to start'}
Write-Output 'Local URL http://127.0.0.1:8182/admin/'
