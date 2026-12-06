@echo off
title Drifter - Live Server Launcher
echo ===================================================
echo   Drifter Smart Transport - Starting Live Server
echo ===================================================
echo 1. Starting MariaDB database (port 3307)...
start /B "" "C:\xampp\mysql\bin\mysqld.exe" --defaults-file="C:\xampp\mysql\bin\my.ini" --port=3307 --console
timeout /t 2 /nobreak >nul

echo 2. Starting PHP Web Server (http://127.0.0.1:8085)...
start /B "" "C:\xampp\php\php.exe" -S 127.0.0.1:8085 -t "D:\Drifter" "D:\Drifter\router.php"
timeout /t 2 /nobreak >nul

echo 3. Starting Cloudflare Public HTTPS Tunnel...
echo ---------------------------------------------------
"C:\xampp\cloudflared.exe" tunnel --protocol http2 --url http://127.0.0.1:8085
pause
