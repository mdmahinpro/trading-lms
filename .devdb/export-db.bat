@echo off
setlocal
rem ---------------------------------------------------------------
rem  Exports the local dev database to a timestamped .sql file
rem  next to this script. Useful before switching machines or
rem  handing the project over. NEVER commit the .sql file.
rem ---------------------------------------------------------------
cd /d "%~dp0"
set "PORT=%~1"
if "%PORT%"=="" set "PORT=3307"

for %%V in ("C:\Program Files\MariaDB*") do if exist "%%~V\bin\mariadb-dump.exe" set "DUMP=%%~V\bin\mariadb-dump.exe"
if not defined DUMP set "DUMP=mariadb-dump"

if not exist "..\notes\exports" mkdir "..\notes\exports"
for /f "tokens=2 delims==" %%T in ('wmic os get localdatetime /value') do set "STAMP=%%T"
set "OUT=..\notes\exports\trading_academy_%STAMP:~0,14%.sql"

"%DUMP%" -u root -proot -P %PORT% --single-transaction --routines trading_academy > "%OUT%"
echo Written to: %OUT%
