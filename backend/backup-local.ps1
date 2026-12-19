# Local development only. Write a complete DB dump and media copy once per startup day.
$ErrorActionPreference='Stop'
$project=Split-Path $PSScriptRoot
$runtime=Join-Path $project '.browser-check'
$folder=Join-Path $project ('backups/daily/'+(Get-Date -Format yyyyMMdd))
if(Test-Path -LiteralPath (Join-Path $folder 'complete.txt')){return}
$null=New-Item -ItemType Directory -Path $folder -Force
$dump=Join-Path $folder 'hgp_local.sql'
$exe=Join-Path $runtime 'mariadb-10.11.20-winx64/bin/mariadb-dump.exe'
$old=$env:MYSQL_PWD
try{
    $env:MYSQL_PWD=(Get-Content -LiteralPath (Join-Path $runtime '.env.root') -Raw).Trim()
    & $exe --host=127.0.0.1 --port=33317 --user=root --single-transaction --hex-blob --result-file="$dump" hgp_local
    if($LASTEXITCODE -ne 0){throw 'Local database backup failed'}
}finally{$env:MYSQL_PWD=$old}
if((Select-String -LiteralPath $dump -Pattern '^CREATE TABLE .new_').Count -lt 9 -or
    (Get-Content -LiteralPath $dump -Tail 1) -notmatch 'Dump completed'){throw 'Incomplete dump'}
$target=Join-Path $folder 'media'
$null=New-Item -ItemType Directory -Path $target -Force
foreach($file in Get-ChildItem -LiteralPath (Join-Path $runtime 'hgp-media') -File){
    Copy-Item -LiteralPath $file.FullName -Destination $target
    if((Get-FileHash -LiteralPath $file.FullName).Hash -ne (Get-FileHash -LiteralPath (Join-Path $target $file.Name)).Hash){throw 'Media copy failed'}
}
(Get-FileHash -LiteralPath $dump).Hash | Set-Content -LiteralPath (Join-Path $folder 'complete.txt')
Write-Output 'Verified local DB and media backup.'
