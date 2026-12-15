@echo off
setlocal
title Scolaris - Gestion scolaire

rem ============================================================
rem  Scolaris - lanceur pour Windows (XAMPP)
rem  Double-cliquez sur ce fichier pour demarrer l'application.
rem ============================================================

set "APP_DIR=%~dp0"
if "%APP_DIR:~-1%"=="\" set "APP_DIR=%APP_DIR:~0,-1%"

rem Dossier XAMPP (a adapter si XAMPP est installe ailleurs)
set "XAMPP=D:\Datas\xamp"
if not exist "%XAMPP%\php\php.exe" set "XAMPP=C:\xampp"
if not exist "%XAMPP%\php\php.exe" (
    echo [ERREUR] XAMPP est introuvable.
    echo Ouvrez ce fichier avec le Bloc-notes et corrigez la ligne : set "XAMPP=..."
    pause
    exit /b 1
)

rem Demarrer MariaDB s'il n'ecoute pas deja sur le port 3306
netstat -an | findstr ":3306" | findstr "LISTENING" >nul 2>&1
if errorlevel 1 (
    echo Demarrage de MariaDB...
    start "MariaDB - Scolaris" /min "%XAMPP%\mysql\bin\mysqld.exe" --defaults-file="%XAMPP%\mysql\bin\my.ini" --standalone
    timeout /t 5 /nobreak >nul
)

echo.
echo  Application Scolaris : http://127.0.0.1:8000
echo  Fermez cette fenetre pour arreter l'application.
echo.

start "" "http://127.0.0.1:8000/login.php"
"%XAMPP%\php\php.exe" -d display_startup_errors=0 -S 127.0.0.1:8000 -t "%APP_DIR%"
