@echo off
echo Starting Module Scanner...
cd /d "C:\xampp\htdocs\MARU-HTDOCS-SECURELEARN"
start /B C:\xampp\php\php.exe "C:\xampp\htdocs\MARU-HTDOCS-SECURELEARN/module_auto_scanner_windows.php" 10
echo Scanner started in background!
pause
