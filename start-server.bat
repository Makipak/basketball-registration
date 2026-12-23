@echo off
cd /d "%~dp0"
where php >nul 2>nul
if %errorlevel%==0 (
  php artisan serve --host=127.0.0.1 --port=8000
) else (
  "C:\xampp\php\php.exe" artisan serve --host=127.0.0.1 --port=8000
)
pause
