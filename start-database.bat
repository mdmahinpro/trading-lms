@echo off
setlocal
title Trading Path - Database
rem ---------------------------------------------------------------
rem  Starts the bundled local MariaDB using .devdb\my.cnf on port 3307.
rem  Portable: no hardcoded paths. Adjust MARIADB_BIN if needed.
rem ---------------------------------------------------------------
cd /d "%~dp0"

if not exist ".devdb\data" (
  echo [!] No local database at .devdb\data
  echo     Use your own MySQL/MariaDB instead and set DB_* in .env.
  pause
  exit /b 1
)

set "SRV="
where mariadbd >nul 2>nul && set "SRV=mariadbd"
if not defined SRV where mysqld >nul 2>nul && set "SRV=mysqld"
if not defined SRV (
  for /d %%D in ("C:\Program Files\MariaDB*") do if exist "%%D\bin\mariadbd.exe" set "SRV=%%D\bin\mariadbd.exe"
)
if not defined SRV (
  echo [!] MariaDB/MySQL server not found. Add its bin folder to PATH.
  pause
  exit /b 1
)

echo Starting %SRV% on port 3307 ...
"%SRV%" --defaults-file="%~dp0.devdb\my.cnf" --datadir="%~dp0.devdb\data" --log-error="%~dp0.devdb\logs\mariadb.err"
