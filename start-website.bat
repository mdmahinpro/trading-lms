@echo off
setlocal
title Trading Path - Web Server
rem ---------------------------------------------------------------
rem  Starts the Laravel dev server. Portable: uses this file's own
rem  folder and finds PHP on PATH (falls back to the WinGet install).
rem  Override the port with:  start-website.bat 8000
rem ---------------------------------------------------------------
cd /d "%~dp0"
set "PORT=%~1"
if "%PORT%"=="" set "PORT=8010"

where php >nul 2>nul
if errorlevel 1 (
  set "PHP=%LOCALAPPDATA%\Microsoft\WinGet\Packages\PHP.PHP.8.2_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe"
  if not exist "%PHP%" (
    echo [!] php.exe not found. Install PHP 8.2+ and add it to PATH.
    pause
    exit /b 1
  )
) else (
  set "PHP=php"
)

start "" http://127.0.0.1:%PORT%
"%PHP%" artisan serve --host=127.0.0.1 --port=%PORT%
