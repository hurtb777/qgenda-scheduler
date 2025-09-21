@echo off
REM Qgenda Scheduler - Docker Build and Deploy Script for Windows
REM Usage: docker-build.bat [command]

setlocal enabledelayedexpansion

set PROJECT_NAME=qgenda-scheduler
set COMPOSE_FILE=docker-compose.yml

REM Check command line argument
if "%1"=="" goto help
if "%1"=="help" goto help
if "%1"=="--help" goto help
if "%1"=="-h" goto help

REM Check if Docker is running
docker info >nul 2>&1
if errorlevel 1 (
    echo [ERROR] Docker is not running. Please start Docker Desktop.
    exit /b 1
)

REM Execute command
if "%1"=="build" goto build
if "%1"=="start" goto start
if "%1"=="stop" goto stop
if "%1"=="restart" goto restart
if "%1"=="logs" goto logs
if "%1"=="test" goto test
if "%1"=="status" goto status
if "%1"=="clean" goto clean

echo [ERROR] Unknown command: %1
echo.
goto help

:build
echo [INFO] Building Qgenda Scheduler Docker image...
call :check_env
docker-compose build --no-cache
if errorlevel 1 (
    echo [ERROR] Build failed!
    exit /b 1
)
echo [SUCCESS] Build completed successfully!
goto :eof

:start
echo [INFO] Starting Qgenda Scheduler...
call :check_env
docker-compose up -d
if errorlevel 1 (
    echo [ERROR] Failed to start application!
    exit /b 1
)

echo [INFO] Waiting for container to be ready...
timeout /t 10 /nobreak >nul

docker-compose ps | find "Up" >nul
if errorlevel 1 (
    echo [ERROR] Container failed to start. Check logs.
    exit /b 1
)

echo [SUCCESS] Application started successfully!
echo [INFO] Web interface: http://localhost:8080/admin.php
echo [INFO] View logs with: %0 logs
goto :eof

:stop
echo [INFO] Stopping Qgenda Scheduler...
docker-compose down
echo [SUCCESS] Application stopped successfully!
goto :eof

:restart
echo [INFO] Restarting Qgenda Scheduler...
call :stop
timeout /t 2 /nobreak >nul
call :start
goto :eof

:logs
if "%2"=="-f" (
    docker-compose logs -f
) else if "%2"=="--follow" (
    docker-compose logs -f
) else (
    docker-compose logs --tail=50
)
goto :eof

:test
echo [INFO] Testing Qgenda Scheduler configuration...
docker-compose ps | find "Up" >nul
if errorlevel 1 (
    echo [ERROR] Application is not running. Start it first with: %0 start
    exit /b 1
)

echo [INFO] Validating configuration...
docker-compose exec -T qgenda-scheduler php scheduler.php --validate-config
if errorlevel 1 (
    echo [ERROR] Configuration validation failed!
    exit /b 1
)
echo [SUCCESS] Configuration validation passed!

if not "%2"=="" (
    echo [INFO] Sending test email to: %2
    docker-compose exec -T qgenda-scheduler php scheduler.php --test-email=%2
    if errorlevel 1 (
        echo [ERROR] Failed to send test email!
        exit /b 1
    )
    echo [SUCCESS] Test email sent successfully!
) else (
    echo [INFO] To test email, run: %0 test your_email@example.com
)
goto :eof

:status
echo [INFO] Qgenda Scheduler Status:
docker-compose ps
echo.
echo [INFO] Container Resource Usage:
docker stats qgenda-scheduler --no-stream 2>nul || echo [WARNING] Container not running
echo.
echo [INFO] Recent Log Entries:
docker-compose logs --tail=5 2>nul || echo [WARNING] No logs available
goto :eof

:clean
echo [WARNING] This will remove all Docker containers, images, and volumes for this project!
set /p confirm="Are you sure? (y/N): "
if /i "!confirm!"=="y" (
    echo [INFO] Cleaning up Docker resources...
    docker-compose down -v --remove-orphans 2>nul
    docker system prune -f
    echo [SUCCESS] Cleanup completed!
) else (
    echo [INFO] Cleanup cancelled.
)
goto :eof

:check_env
if not exist ".env" (
    echo [WARNING] .env file not found!
    if exist ".env.docker" (
        echo [INFO] Copying .env.docker to .env
        copy ".env.docker" ".env" >nul
        echo [WARNING] Please edit .env file with your actual credentials before starting!
    ) else (
        echo [ERROR] No environment configuration found. Please create .env file.
        exit /b 1
    )
)
goto :eof

:help
echo Qgenda Scheduler - Docker Management Script
echo.
echo Usage: %0 [command] [options]
echo.
echo Commands:
echo   build              Build the Docker image
echo   start              Start the application
echo   stop               Stop the application
echo   restart            Restart the application
echo   logs [-f]          View logs (use -f to follow)
echo   test [email]       Test configuration and optionally send test email
echo   status             Show application status
echo   clean              Clean up all Docker resources (destructive)
echo   help               Show this help message
echo.
echo Examples:
echo   %0 start                           # Start the application
echo   %0 test admin@example.com          # Test with email
echo   %0 logs -f                         # Follow logs in real-time
echo.
