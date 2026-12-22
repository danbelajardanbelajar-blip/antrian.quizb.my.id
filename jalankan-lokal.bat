@echo off
rem Klik dua kali untuk menjalankan Giliran di http://localhost:8089
title Giliran lokal
cd /d "%~dp0"

where php >nul 2>nul
if errorlevel 1 (
    echo PHP belum terpasang atau belum ada di PATH.
    echo Pasang dengan: winget install PHP.PHP.8.3
    echo Setelah itu tutup jendela ini dan jalankan lagi.
    pause
    exit /b 1
)

rem Buka browser begitu server siap, paling lama menunggu sekitar 20 detik.
if not defined TANPA_BROWSER start "" /b powershell -NoProfile -Command "foreach ($i in 1..40) { try { $c = New-Object Net.Sockets.TcpClient('localhost', 8089); $c.Close(); Start-Process 'http://localhost:8089'; break } catch { Start-Sleep -Milliseconds 500 } }"

powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0jalankan-lokal.ps1"

echo.
echo Server berhenti. Bila ada pesan galat di atas, periksa dulu.
pause
