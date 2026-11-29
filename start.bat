@echo off
setlocal
title REVIO
cd /d "%~dp0"
echo.
echo   ===============================
echo     REVIO - Civil Service Review
echo   ===============================

where php >nul 2>nul
if errorlevel 1 (
  echo   [!!] PHP is not installed or not in PATH.
  echo        Install PHP 8.3+ from https://windows.php.net/download and add it to PATH.
  pause
  exit /b 1
)

if not exist ".env" (
  copy ".env.example" ".env" >nul
  echo   [!!] Created .env. Fill in DATABASE_URL, APP_SECRET, and SMTP settings, save, then run start.bat again.
  notepad ".env"
  exit /b 1
)

if not exist "vendor\autoload.php" (
  where composer >nul 2>nul
  if not errorlevel 1 (
    echo   ...  Installing PHPMailer
    call composer install --no-interaction --no-dev --quiet
  )
)

php scripts\check.php
set RC=%errorlevel%
if "%RC%"=="2" (
  echo.
  echo   REVIO cannot start. Fix the item marked [!!] above.
  pause
  exit /b 1
)
rem 3 and 4 mean this network blocks database ports, so REVIO talks to Supabase over HTTPS.
if "%RC%"=="3" set DB_MODE=https
if "%RC%"=="4" set DB_MODE=https
set SETUP=
if "%RC%"=="1" set SETUP=1
if "%RC%"=="4" set SETUP=1
if defined SETUP (
  echo.
  echo   First-time setup: creating tables and sample data in Supabase.
  php scripts\setup-db.php --ask
  if errorlevel 1 (
    pause
    exit /b 1
  )
)

echo.
echo   REVIO is running at http://localhost:8000
echo   Admin sign-in: http://localhost:8000/admin/login
if "%DB_MODE%"=="https" echo   Database: Supabase over HTTPS ^(this network blocks database ports^)
echo   Keep this window open. Close it or press Ctrl+C to stop.
echo.
if not defined REVIO_NO_BROWSER start "" /b cmd /c "timeout /t 2 /nobreak >nul & start http://localhost:8000"
php -S localhost:8000 api\index.php
