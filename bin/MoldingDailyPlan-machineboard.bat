@echo off
rem Run ONCE on the mini PC that drives the TV board (not on the server): no sleep, and the board opens full screen at sign-in.
rem Undo: delete molding-board.bat in shell:startup, and set the old minutes back in Settings, Power and sleep.
rem the server of the system (the user 2026-12-15); not asked and not shown, change it here if the server moves
set "SERVER=192.168.14.20"

rem the settings before the change, kept for undo
powercfg /query SCHEME_CURRENT > "%USERPROFILE%\Desktop\power-before.txt"
powercfg /change monitor-timeout-ac 0
powercfg /change standby-timeout-ac 0
powercfg /change hibernate-timeout-ac 0

rem where the TV is: the screen that is not the main one (Windows set to Extend); no second screen = the main one
set "POS=0,0"
for /f "delims=" %%P in ('powershell -NoProfile -Command "Add-Type -AssemblyName System.Windows.Forms; foreach ($x in [System.Windows.Forms.Screen]::AllScreens) { if (-not $x.Primary) { '' + $x.Bounds.X + ',' + $x.Bounds.Y; break } }"') do set "POS=%%P"
echo TV screen position: %POS%

set "START=%APPDATA%\Microsoft\Windows\Start Menu\Programs\Startup\molding-board.bat"
> "%START%" echo @echo off
rem the wait lets the network come up; autoplay lets the board's alert voice play without a click
>> "%START%" echo timeout /t 20 /nobreak ^>nul
>> "%START%" echo start "" msedge --user-data-dir="%%LOCALAPPDATA%%\molding-board" --no-first-run --window-position=%POS% --kiosk "http://%SERVER%/moldingdailyplan/board" --edge-kiosk-type=fullscreen --autoplay-policy=no-user-gesture-required

echo Done. The board opens in 20 seconds, and at every sign-in. Alt+F4 closes the full screen board.
call "%START%"
pause
