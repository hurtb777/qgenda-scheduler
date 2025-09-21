@echo off
REM Windows Batch Script to Setup Qgenda Scheduler
REM Run as Administrator

echo ========================================
echo Qgenda Scheduler - Windows Setup Script
echo ========================================
echo.

REM Check if running as administrator
net session >nul 2>&1
if %errorLevel% neq 0 (
    echo ERROR: This script must be run as Administrator
    echo Right-click and select "Run as administrator"
    pause
    exit /b 1
)

REM Set variables
set XAMPP_PATH=C:\xampp
set APP_PATH=%XAMPP_PATH%\htdocs\qgenda-scheduler
set PHP_EXE=%XAMPP_PATH%\php\php.exe

echo Checking XAMPP installation...
if not exist "%XAMPP_PATH%" (
    echo ERROR: XAMPP not found at %XAMPP_PATH%
    echo Please install XAMPP first from https://www.apachefriends.org/
    pause
    exit /b 1
)

if not exist "%PHP_EXE%" (
    echo ERROR: PHP executable not found at %PHP_EXE%
    echo Please check your XAMPP installation
    pause
    exit /b 1
)

echo XAMPP found: OK
echo PHP found: OK
echo.

REM Check if application is deployed
echo Checking application deployment...
if not exist "%APP_PATH%" (
    echo ERROR: Application not found at %APP_PATH%
    echo Please extract the qgenda-scheduler folder to %XAMPP_PATH%\htdocs\
    pause
    exit /b 1
)

echo Application found: OK
echo.

REM Create logs directory if it doesn't exist
if not exist "%APP_PATH%\logs" (
    echo Creating logs directory...
    mkdir "%APP_PATH%\logs"
)

REM Set permissions for logs directory
echo Setting permissions for logs directory...
icacls "%APP_PATH%\logs" /grant:r Users:(OI)(CI)F /T >nul 2>&1

REM Check configuration
echo Checking configuration...
if not exist "%APP_PATH%\.env" (
    if exist "%APP_PATH%\.env.example" (
        echo WARNING: .env file not found
        echo Please copy .env.example to .env and configure your settings
        echo.
    )
)

if not exist "%APP_PATH%\config\config.php" (
    if exist "%APP_PATH%\config\config.example.php" (
        echo INFO: Using default config.example.php
        echo You may want to copy this to config.php for customization
        echo.
    )
)

REM Test PHP and application
echo Testing PHP and application...
cd /d "%APP_PATH%"
"%PHP_EXE%" -f scheduler.php -- --help
if %errorLevel% neq 0 (
    echo ERROR: Application test failed
    echo Please check PHP installation and application files
    pause
    exit /b 1
)

echo Application test: OK
echo.

REM Create Windows Task Scheduler task
echo Creating Windows Task Scheduler task...

REM Delete existing task if it exists
schtasks /delete /tn "Qgenda Contrast Scheduler" /f >nul 2>&1

REM Create new task
schtasks /create /tn "Qgenda Contrast Scheduler" ^
    /tr "\"%PHP_EXE%\" scheduler.php" ^
    /sc daily ^
    /st 06:00 ^
    /sd %date% ^
    /ru "SYSTEM" ^
    /rl highest ^
    /f ^
    /it ^
    /np

if %errorLevel% neq 0 (
    echo ERROR: Failed to create scheduled task
    echo Please create the task manually using Task Scheduler
    pause
    exit /b 1
)

REM Set working directory for the task
schtasks /change /tn "Qgenda Contrast Scheduler" /sd "%APP_PATH%"

echo Scheduled task created: OK
echo.

echo ========================================
echo Setup completed successfully!
echo ========================================
echo.
echo Next steps:
echo 1. Configure your credentials in .env file
echo 2. Test the configuration:
echo    cd %APP_PATH%
echo    php scheduler.php --validate-config
echo 3. Test email delivery:
echo    php scheduler.php --test-email=your_email@example.com
echo 4. The scheduler will run daily at 6:00 AM Pacific Time
echo.
echo Logs location: %APP_PATH%\logs\
echo Configuration: %APP_PATH%\.env
echo.
pause
