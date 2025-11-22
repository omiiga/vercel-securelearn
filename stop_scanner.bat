@echo off
echo Stopping Module Scanner...
cd /d "C:\xampp\htdocs\MARU-HTDOCS-SECURELEARN"
if exist module_scanner.pid (
    set /p PID=<module_scanner.pid
    taskkill /F /PID %PID% 2>NUL
    del module_scanner.pid 2>NUL
    echo Scanner stopped!
) else (
    echo Scanner is not running.
)
pause
