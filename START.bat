@echo off
setlocal enabledelayedexpansion
cd /d "%~dp0"

set "PORT=8000"
set "PHP=php"

where php >nul 2>nul
if errorlevel 1 (
    set "PHP=C:\php-8.3.30\php.exe"
    if not exist "!PHP!" (
        echo PHP 8.3 was not found. Install PHP or add it to PATH.
        pause
        exit /b 1
    )
)

netstat -ano | findstr /R /C:":%PORT% .*LISTENING" >nul
if not errorlevel 1 (
    echo Brada is already running on port %PORT%.
    goto :urls
)

if not exist "storage\logs" mkdir "storage\logs"
if not exist "storage\app" mkdir "storage\app"
if not exist "storage\app\serve.stdin" type nul > "storage\app\serve.stdin"

echo Starting Brada...
powershell -NoProfile -ExecutionPolicy Bypass -Command "$p = Start-Process -FilePath '!PHP!' -ArgumentList 'artisan','serve','--host=0.0.0.0','--port=%PORT%' -WorkingDirectory '%CD%' -PassThru -WindowStyle Hidden -RedirectStandardOutput 'storage\logs\serve.log' -RedirectStandardError 'storage\logs\serve.err.log' -RedirectStandardInput 'storage\app\serve.stdin'; $p.Id | Out-File -FilePath 'storage\app\serve.pid' -Encoding ascii; $ok = $false; for ($i = 0; $i -lt 40 -and -not $ok; $i++) { try { $r = Invoke-WebRequest -UseBasicParsing -TimeoutSec 2 'http://127.0.0.1:%PORT%/'; if ($r.StatusCode -eq 200) { $ok = $true } } catch { Start-Sleep -Milliseconds 500 } }; if ($ok) { exit 0 } else { exit 1 }"

if errorlevel 1 (
    echo.
    echo The server did not answer on port %PORT%. See storage\logs\serve.err.log
    pause
    exit /b 1
)

echo Brada is running.

:urls
if not exist "storage\app" mkdir "storage\app"
powershell -NoProfile -Command "Get-NetIPAddress -AddressFamily IPv4 | Where-Object { $_.IPAddress -notlike '127.*' -and $_.IPAddress -notlike '169.254.*' -and $_.InterfaceAlias -notlike '*VMware*' -and $_.InterfaceAlias -notlike '*Loopback*' } | Select-Object -First 1 -ExpandProperty IPAddress | Out-File -Encoding ascii 'storage\app\lanip.txt'"
set "LANIP="
if exist "storage\app\lanip.txt" set /p LANIP=<"storage\app\lanip.txt"

echo.
echo   On this computer : http://localhost:%PORT%
if defined LANIP echo   On your network  : http://!LANIP!:%PORT%
echo.
echo   Admin portal    : http://localhost:%PORT%/admin
echo   Sign in         : manager@brada.test / password
echo   To stop it      : run STOP.bat
echo.

if /I not "%BRADA_NO_BROWSER%"=="1" start "" "http://localhost:%PORT%/"

endlocal
exit /b 0
