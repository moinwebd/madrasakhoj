@echo off
REM MadrasaKhoj — Windows local update script.
REM Double-click this file in the project folder to pull the latest
REM code from GitHub and apply any new dependencies / migrations.
REM Your .env, vendor, node_modules and storage files are NOT touched
REM by git pull (they are gitignored), so your local setup stays safe.
cd /d %~dp0
echo Updating MadrasaKhoj from GitHub...
git pull origin main
echo.
echo Installing PHP dependencies...
call composer install
echo.
echo Running new database migrations...
call php artisan migrate
echo.
echo Creating the public storage link (covers/logos need it to show)...
call php artisan storage:link
echo.
echo Building frontend assets...
call npm run build
echo.
echo Done! Start the site with: php artisan serve
pause
