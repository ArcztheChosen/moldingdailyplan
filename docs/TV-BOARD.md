# TV board on a PC: keep it on

For the PC that drives the TV (Windows, TV on HDMI), not for the server. No setup file and no extra software.

## Once
In PowerShell on that PC, one at a time (no screen off, no sleep, no hibernate while plugged in):

```powershell
powercfg /change monitor-timeout-ac 0
```

```powershell
powercfg /change standby-timeout-ac 0
```

```powershell
powercfg /change hibernate-timeout-ac 0
```

## Each time the PC is turned on
Open the board in the browser as usual, drag it to the TV, press **F11** (full screen; F11 again to leave).

## If it still turns off
The screen's own setting (Dahua screen, no remote): use its Menu button or a universal remote and turn off Power Saving / Auto Standby / Auto Power Off / No Signal Standby / Timer.

## If the old setup file was run on the PC
**Windows + R**, `shell:startup`, delete `molding-board.bat`.

## Undo
Settings -> System -> Power and sleep: set the minutes back.
