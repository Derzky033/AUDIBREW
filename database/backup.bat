@echo off
set BACKUP_DIR=C:\audibrew_backups
if not exist "%BACKUP_DIR%" mkdir "%BACKUP_DIR%"
for /f %%i in ('powershell -NoProfile -Command "Get-Date -Format yyyyMMdd_HHmm"') do set STAMP=%%i
"C:\xampp\mysql\bin\mysqldump.exe" -u root --databases audibrew > "%BACKUP_DIR%\audibrew_%STAMP%.sql"
echo Backup created: %BACKUP_DIR%\audibrew_%STAMP%.sql
