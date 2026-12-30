@echo off
rem Double-click this file. Docker Desktop must be running.
cd /d "%~dp0"
docker info >nul 2>&1
if errorlevel 1 (
  echo Docker Desktop is not running. Start it, wait until it says "running", then try again.
  pause
  exit /b 1
)

rem Find Docker Compose: built in, stand-alone, or the copy inside Docker Desktop.
set "DC="
docker compose version >nul 2>&1
if not errorlevel 1 set "DC=docker compose"
if defined DC goto found
docker-compose version >nul 2>&1
if not errorlevel 1 set "DC=docker-compose"
if defined DC goto found
for %%P in (
  "%ProgramFiles%\Docker\Docker\resources\cli-plugins\docker-compose.exe"
  "%ProgramFiles%\Docker\cli-plugins\docker-compose.exe"
  "%LOCALAPPDATA%\Programs\DockerDesktop\resources\cli-plugins\docker-compose.exe"
) do if not defined DC if exist %%P set DC=%%P
if defined DC goto found
echo Docker Compose was not found. Update Docker Desktop, restart it, then run this file again.
docker version
pause
exit /b 1

:found
echo Using: %DC%
%DC% version
%DC% up -d
if errorlevel 1 goto failed
%DC% exec -T wordpress sh -c "cd wp-content && mkdir -p uploads upgrade && chown www-data:www-data . themes plugins uploads upgrade"
if errorlevel 1 goto failed
%DC% run --rm cli sh /setup/setup.sh %1
if errorlevel 1 goto failed
start http://localhost:8088
pause
exit /b 0

:failed
echo.
echo Something went wrong. Run this file again and it will carry on from where it stopped.
pause
exit /b 1
