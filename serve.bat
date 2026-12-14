@echo off
cd /d "%~dp0"
set PHP_BIN=php
if exist C:\PHP84\php.exe set PHP_BIN=C:\PHP84\php.exe
if exist "%LOCALAPPDATA%\Android\Sdk\platform-tools\adb.exe" (
    "%LOCALAPPDATA%\Android\Sdk\platform-tools\adb.exe" reverse tcp:8001 tcp:8001 >nul 2>&1
)
echo TIF Hub berjalan di http://localhost:8001  (127.0.0.1 / Emulator 10.0.2.2 / LAN)  (Ctrl+C untuk berhenti)
"%PHP_BIN%" -d upload_max_filesize=10M -d post_max_size=40M -d memory_limit=256M -S 0.0.0.0:8001 -t public
