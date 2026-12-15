# TV board on a PC: setup

For the PC that drives the TV (Windows, TV on HDMI), not for the server. Setup file: `bin/MoldingDailyPlan-machineboard.bat`.

## Steps
1. **TV**: turn it on, connect HDMI. On the PC press **Windows + P** and pick **Extend**. In Settings -> System -> Display put the TV to the **right** of the main screen and Apply.
2. **File**: copy `bin\MoldingDailyPlan-machineboard.bat` to the TV PC (USB or shared folder), for example to its Desktop.
3. **Run**: close the board if it is open (**Alt + F4**), then double-click the file.
   - "Windows protected your PC": **More info -> Run anyway**.
   - No address is asked: it is written in the file (`set "SERVER=..."`; edit that line if the server moves).
   - `TV screen position:` must not be `0,0` (for example `1920,0`). `0,0` = Windows does not see the TV as a second screen (back to step 1).
4. **Wait 20 seconds**: the board opens full screen on the TV. Press any key in the black window to close it.
5. **Check**: restart the PC, sign in, the board opens again. Leave it 30 to 60 minutes: the screen must stay on. Check that the alert sounds.

## What happens when
| Case | Result |
|---|---|
| Idle | The PC no longer sleeps or turns the screen off. |
| Sleep pressed by hand | On wake the board is still there. |
| Shut down or restart | The board opens about 20 seconds after **sign-in**. With a password it waits at the login screen. |
| Power cut | The PC must turn on first. |

Optional, not in the setup file (ask IT): BIOS **Restore on AC Power Loss = Power On**; automatic sign-in (only on a PC used just for the TV: anyone can then use it).

## If it still turns off
The screen's own setting (Dahua screen, no remote): use its Menu button or a universal remote and turn off Power Saving / Auto Standby / Auto Power Off / No Signal Standby / Timer.

## Undo
**Windows + R**, `shell:startup`, delete `molding-board.bat`. Old power settings: `power-before.txt` on the Desktop; set the minutes back in Settings -> Power and sleep.
