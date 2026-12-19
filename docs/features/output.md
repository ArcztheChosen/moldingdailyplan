# Output per line (`/output`, `/output/excel`)

For the leaders: their Excel "OUTPUT LINE N" for a date, one line at a time. View only, admins (also super and sub admins) and planners; not MH, Logistics, Scanner or Viewer (the user, 2026-12-16)
the Plan and Stock rails. Picks: date (today's shift date by default) and line. Download Excel = the same table. The
table scrolls in its own box without visible scrollbars; drag it with the mouse; the scroll wheel zooms the table 50–150 %, remembered per browser (`output.js`). No auto refresh (the user 2026-12-17): the Refresh button reads the cards and table again (zoom, scroll and full screen stay), on any date, under an iPhone-style spinner shown for at least 1.5 s (the automatic refresh has none). The "Full screen" button covers the window with the table only (cards, tabs, rail hidden); Esc or "Exit full screen" goes back. The Machine column and the
header stay.

The page (design B, the user 2026-12-16): four summary cards (Total output with DS / NS, Plan per day with how many runs have a cycle
time, OR against the target, Downtime hours with how many machines stopped), then the table as it looks in the Excel: white,
thin black grid, Calibri bold (part name and code Arial), a part whose plan run has the status D.S. CONVERSION (either shift of the date) with a green part name and code (the user, 2026-12-16), bold and centred, DOWNTIME gray, OR under 95 % (operator ACTUAL under 84 %) red, empty cell = no data, TOTAL
row. The download (`OutputExcel`) is the same sheet: date on top, the three merged header rows with LINE N, thin black grid, Arial part cells, green DS conversion rows, medium line before DOWNTIME, bold and centred, DOWNTIME gray, red OR (Excel conditional format), frozen header, machine and part name. Formulas as in the sheet (`OutputExcel::formulas`): ACTUAL OUTPUT = DS + NS, PLAN PER DAY = working hours × (3600 ÷ actual cycle time) × actual cavity, OR ACTUAL = output ÷ plan per day, DS / NS OR = shift output ÷ half the plan (full days only), DOWNTIME = SUM of the reasons, operator PLAN = (3600 ÷ cycle time) × working hours × cavity, operator ACTUAL = output ÷ plan, TOTAL row SUM / COUNTIF. A cell keeps its plain value where the formula would not give the page's number (no cycle time, a running or half day, a downtime reason with no column). Excel recalculates on opening.

One row per machine + part (mold ignored in the match): the date's saved runs of both shifts, plus parts that have boxes,
NG, downtime or a conversion but are not in the plan ("Not in plan"). A status-only run has no row.

## To change something
- Targets, shift hours, conversion hours per machine, which text goes in which NG / downtime column: `app/Config/output.php`.
- Columns, their order and names: `OutputPerLine::columns` (the page and the download both use it).
- Queries and formulas: `OutputPerLine::forDate` / `build`; test `tests/output_check.php`.

## Where each column comes from
`pm` = `production_monitoring` (filled by another system, read only).

| Column | Source |
|---|---|
| Machine order, line | `molding_machines.machines`, `production_lines` |
| Part name, Part Code, mold, Target | `plan_items` (else `pm.box_scans` / `pm.machine_item_history`) |
| Output DS / NS, Total | `pm.box_scans.quantity` |
| TECH / START UP / PROCESS N.G (what is neither Tech nor Start-up = Process) | `pm.daily_defect_logs` (`ng_quantity` by `defect_status`; part from `run_id`) |
| Actual cycle time, Actual cavity | `pm.box_scans.cycle_time` (averaged by pieces), `cavity` |
| Plan per day | Working hours × (3600 ÷ actual cycle time) × actual cavity |
| OR %, DS / NS OR % | output ÷ plan per day (a shift: ÷ its hours) |
| OR target 95 %, operator target 85 % | config |
| Conversion on hours | config (the Excel's machine list) |
| Cavity, Cycle time (approved) | `pm.cycle_time_entries`; else cavity from `planner_masterlist`, cycle time from the newest `pm.machine_item_history` run of that machine + part |
| Downtime monitoring, DOWNTIME total, downtime reasons (a reason with no column counts only in the total) | `pm.downtime_logs` (`time_mins`, `reason`; part from `run_id`) |
| Plan working hours | `pm.cycle_time_entries`; else 12 when the target says CONT |
| Working hours | `pm.cycle_time_entries` actual; else 12 per shift planned or packed (running shift: hours passed) |
| Mass pro start | the first `conversion` entry of `pm.machine_item_history` that date (assumption); else `cycle_time_entries.masspro` |
| Operator name | `pm.box_scans.operator_name` |
| Action taken, Machine stop, Start-up / conversion hours, Stoppage, Operator process | no source yet: empty |

Downtime is not taken off the working hours (the Excel takes off only conversion and stoppage, which have no source yet).
Daily OR and a Conversion monitoring page are not built.
- Header (Apple style, the user 2026-12-17): date, Refresh and a blue Excel button in one row beside the title; the lines as a rounded switch below, with the Full screen button right of the lines (the user 2026-12-19). The table is unchanged.
