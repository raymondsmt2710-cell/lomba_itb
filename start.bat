@echo off
REM ============================================================
REM  FlameGuard — one-click start (Windows)
REM
REM  1. Starts MySQL if it is not already running
REM  2. Sets up the database on first run
REM  3. Starts the PHP development server
REM
REM  Edit MYSQL_BIN below if your MySQL lives somewhere else.
REM ============================================================

setlocal
cd /d "%~dp0"

REM --- Adjust these two lines for your machine -----------------
set "MYSQL_BIN=C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin"
set "MYSQL_DATA=C:\laragon\data\mysql-8.4"
REM ------------------------------------------------------------

set "PORT=8080"

echo.
echo  FlameGuard
echo  ==========
echo.

REM 1. MySQL ---------------------------------------------------
tasklist /FI "IMAGENAME eq mysqld.exe" 2>nul | find /I "mysqld.exe" >nul
if errorlevel 1 (
    if exist "%MYSQL_BIN%\mysqld.exe" (
        echo  [1/3] Starting MySQL...
        start "" /B "%MYSQL_BIN%\mysqld.exe" --datadir="%MYSQL_DATA%" --port=3306
        timeout /t 8 /nobreak >nul
    ) else (
        echo  [1/3] MySQL binary not found at:
        echo        %MYSQL_BIN%
        echo        Start MySQL yourself, or edit MYSQL_BIN in this file.
    )
) else (
    echo  [1/3] MySQL already running.
)

REM 2. Database ------------------------------------------------
echo  [2/3] Checking database...
php database\install.php --quiet
if errorlevel 1 (
    echo.
    echo  Database setup failed. Run this to see the details:
    echo      php database\install.php
    echo.
    pause
    exit /b 1
)

REM 3. PHP server ----------------------------------------------
echo  [3/3] Starting the web server on http://localhost:%PORT%
echo.
echo  Press Ctrl+C to stop.
echo.
start "" http://localhost:%PORT%
php -S localhost:%PORT% router.php

endlocal
