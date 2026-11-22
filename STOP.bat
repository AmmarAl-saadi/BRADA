@echo off
setlocal enabledelayedexpansion
cd /d "%~dp0"

set "PORT=8000"
set "KILLED="

if exist "storage\app\serve.pid" (
    set "PID="
    set /p PID=<"storage\app\serve.pid"
    if defined PID (
        tasklist /FI "PID eq !PID!" 2>nul | findstr /I "php.exe" >nul
        if not errorlevel 1 (
            taskkill /PID !PID! /T /F >nul 2>nul
            set "KILLED=!PID!"
        )
    )
    del "storage\app\serve.pid" >nul 2>nul
)

rem Always clear anything still listening on the port (only php.exe is touched).
for /f "tokens=5" %%p in ('netstat -ano ^| findstr /R /C:":%PORT% .*LISTENING"') do (
    tasklist /FI "PID eq %%p" 2>nul | findstr /I "php.exe" >nul
    if not errorlevel 1 (
        taskkill /PID %%p /T /F >nul 2>nul
        set "KILLED=%%p"
    )
)

if defined KILLED (
    echo Brada stopped.
) else (
    echo Brada is not running on port %PORT% ^(nothing to stop^).
)

endlocal
exit /b 0
