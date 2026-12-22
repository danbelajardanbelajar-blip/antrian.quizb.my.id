# Menjalankan Giliran di http://localhost:8089 memakai SQLite (tanpa memasang MySQL).
$php = (Get-Command php -ErrorAction Stop).Source
$item = Get-Item $php
if ($item.Target) { $php = @($item.Target)[0] }
$ext = Join-Path (Split-Path $php) 'ext'
$opsi = @('-d', "extension_dir=$ext")
$ada = & $php -m
foreach ($e in 'curl', 'mbstring', 'openssl', 'pdo_sqlite') {
    if ($ada -notcontains $e) { $opsi += @('-d', "extension=$e") }
}
$ca = 'C:\Program Files\Git\mingw64\etc\ssl\certs\ca-bundle.crt'
if (Test-Path $ca) { $opsi += @('-d', "curl.cainfo=$ca") }
if (-not (Test-Path "$PSScriptRoot\.env")) {
    (Get-Content "$PSScriptRoot\.env.example") -replace '^DB_DRIVER=.*', 'DB_DRIVER=sqlite' | Set-Content "$PSScriptRoot\.env" -Encoding ascii
    Write-Host 'Berkas .env dibuat. Isi GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET di sana supaya bisa masuk.'
}
Write-Host 'Buka http://localhost:8089  (Ctrl+C untuk berhenti)'
& $php @opsi -S localhost:8089 -t $PSScriptRoot
