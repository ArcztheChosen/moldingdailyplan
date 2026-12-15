@echo off
rem Run ONCE on the mini PC that drives the TV board (not on the server): no sleep, and the board opens full screen at sign-in.
rem Undo: delete molding-board.bat in shell:startup, and set the old minutes back in Settings, Power and sleep.
rem the server of the system (the user 2026-12-15); Enter keeps it
set "SERVER=192.168.14.20"
set /p SERVER=Server address [192.168.14.20]: 

rem the settings before the change, kept for undo
powercfg /query SCHEME_CURRENT > "%USERPROFILE%\Desktop\power-before.txt"
powercfg /change monitor-timeout-ac 0
powercfg /change standby-timeout-ac 0
powercfg /change hibernate-timeout-ac 0

set "START=%APPDATA%\Microsoft\Windows\Start Menu\Programs\Startup\molding-board.bat"
> "%START%" echo @echo off
rem the wait lets the network come up; autoplay lets the board's alert voice play without a click
>> "%START%" echo timeout /t 20 /nobreak ^>nul
>> "%START%" echo start "" msedge --kiosk "http://%SERVER%/moldingdailyplan/board" --edge-kiosk-type=fullscreen --autoplay-policy=no-user-gesture-required

echo Done. Restart this PC to check. Alt+F4 closes the full screen board.
pause
