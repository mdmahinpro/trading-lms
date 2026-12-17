@echo off
REM Sets the four GitHub Actions secrets the deployment workflow needs.
REM
REM Double-click this file, or run it from a command prompt:
REM
REM     deploy\set-github-secrets.cmd
REM
REM It asks for a GitHub personal access token with the "repo" scope, and sets:
REM
REM     VPS_HOST         the server address
REM     VPS_USER         the deploy account
REM     VPS_SSH_KEY      the private key, used to reach the server
REM     VPS_KNOWN_HOSTS  the server's host key, so the connection is pinned
REM
REM The token is used once and is never stored.

setlocal

REM The work is done in PowerShell, which is always present on Windows.
REM The file next to this one holds the steps.
set "SCRIPT_DIR=%~dp0"
set "PS_SCRIPT=%SCRIPT_DIR%set-github-secrets.ps1"

if not exist "%PS_SCRIPT%" (
    echo The file "%PS_SCRIPT%" is missing.
    echo Download the whole deploy folder from the repository and try again.
    pause
    exit /b 1
)

REM Bypass is not needed on this machine, but it is used so the file runs
REM even where the execution policy is set to Restricted.
powershell -NoProfile -ExecutionPolicy Bypass -File "%PS_SCRIPT%"
set "RESULT=%ERRORLEVEL%"

echo.
if "%RESULT%"=="0" (
    echo Done.
) else (
    echo The script stopped with the code %RESULT%.
)

pause
endlocal
