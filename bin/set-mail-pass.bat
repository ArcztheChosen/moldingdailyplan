@echo off
rem Puts a new Gmail App Password in MAIL_PASS of .env (see set-mail-pass.ps1).
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0set-mail-pass.ps1"
pause
