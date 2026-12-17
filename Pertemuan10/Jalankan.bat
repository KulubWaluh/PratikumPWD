@echo off
cd /d "%~dp0"
echo Pastikan MySQL aktif di XAMPP.
echo Buka http://127.0.0.1:8010/ dan biarkan jendela ini terbuka.
echo Tekan Ctrl+C untuk menghentikan server.
"C:\xampp\php\php.exe" -S 127.0.0.1:8010 -t .
if errorlevel 1 pause
