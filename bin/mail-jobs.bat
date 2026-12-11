@echo off
rem Run by Windows Task Scheduler every minute (see docs/DEPLOY.md section 6): the automatic emails, with a log beside this file.
"C:\xampp\php\php.exe" "%~dp0mail-jobs.php" >> "%~dp0mail-jobs.log" 2>&1
