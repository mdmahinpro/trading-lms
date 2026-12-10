@echo off
title Trading Path - Web Server
set "PATH=%PATH%;%USERPROFILE%\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.2_Microsoft.Winget.Source_8wekyb3d8bbwe"
cd /d D:\TradingWebsite
start "" http://127.0.0.1:8010
php artisan serve --host=127.0.0.1 --port=8010