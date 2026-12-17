@echo off
cd /d "%~dp0"

powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0Start-Demo.ps1" -Mode Server -CheckOnly
if errorlevel 1 exit /b 1
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0Start-Demo.ps1" -Mode Worker -CheckOnly
if errorlevel 1 exit /b 1

start "Grand Senyum - Server" powershell.exe -NoProfile -NoExit -ExecutionPolicy Bypass -File "%~dp0Start-Demo.ps1" -Mode Server
start "Grand Senyum - Email Worker" powershell.exe -NoProfile -NoExit -ExecutionPolicy Bypass -File "%~dp0Start-Demo.ps1" -Mode Worker
