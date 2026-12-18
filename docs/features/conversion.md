# Conversion Monitoring `/conversion`

Replaces the planner's CONVERSION MONITORING.xlsx (MONITORING sheet). Drawn like that sheet, only its 15 visible columns (the user, 2026-12-18: the Dec 17 Line 1 & 2 file shows Line In Charge, Maintenance and Line Leader again; PLAN CT, ACTUAL CT and DISCREPANCY stay hidden there and here).

## Who
- Admins and planners see it and type in it (Plan rail item "Conversion", under Masterlist). Other roles: no access.

## Rows
- Every machine of the line pair, in the Excel's order: line, then machine order, then run (the user 2026-12-18). A machine with two runs in the shift has two rows. A machine with no run shows only its DATE, LINE and MC No., with nothing to type (the typed cells belong to a run).
- The tabs are line pairs, as the planner numbers Priority per pair: Line 1-2, 3-4, 5-6, 7 (`ConversionMonitor::GROUPS`). The LINE column says which line of the pair.
- The table always shows, even when the shift has no plan yet.
- The shift running now by default; a date + shift can be picked (earlier dates, and up to the Plan's 15 days ahead).

## Look
- Header (option C, the user 2026-12-18: the old row of five boxes was too much): the title, one date + shift pill and the blue Excel button; Note and Preview are quiet links (icon + word) right after the Line tabs (the user 2026-12-18).
- The page (option B, Teams-like, the user 2026-12-18, after trying A): the Excel's 15 visible columns in a table with a light gray grid and a gray header bar. The Excel .xlsx keeps the Excel's own look (see Excel).
- Who types a column = its header's color, the Excel's own colors (not softened, the user 2026-12-18): Planner #FFFFCC, Technical #E2EFDA, Production #BDD7EE; Part Name / Total #FF99FF, Remarks #92D050; Start-Up and Sample submission #FFFF00. A user-approved exception to the black-and-white look.
- Start-Up and Sample submission are group headers over their columns.
- The Part Code cell takes the run's Plan status color, full like the Excel (`app/Config/machine_statuses.php`: green D.S. CONVERSION, pink N.S. CONVERSION, ...); white statuses stay white.
- A typed cell is the cell itself (no box inside it, the user 2026-12-18): click the cell and type; a blue line shows the cell being typed in. A machine with no run says "No plan this shift" across the run columns.

## Columns (the Excel's order)
- Date (16 Dec), Line, MC No., PART CODE (+ #mold), PART NAME: from the Plan.
- Typed (table `conversion_logs`, migration 050, one row per run, removed with the run): Start-Up PLAN (PLANNER), PLAN (LINE LEADER), ACTUAL (LINE LEADER); SAMPLE SUBMISSION PLAN (LINE LEADER), ACTUAL (Technical); REMARKS.
- Line In Charge, Person In Charge (Maintenance) (Technical green) and Line Leader (Production blue) are typed text, up to 100 characters, after Part Name (columns F-H, like the Excel).
- Line In Charge and Line Leader not typed yet = the leader on the boxes (both, the user 2026-12-18) (`production_monitoring.box_scans.leader_name`, read only; the user 2026-12-18): the machine's newest box of the shift, else the line's newest box. Gray italic on the page ("From the boxes" on hover); typing a name replaces it. The Preview and the Excel show it too. Maintenance has no source, so it stays typed.
- Not shown (the Excel hides them too): PLAN CT, ACTUAL CT, DISCREPANCY. `conversion_logs` keeps their columns and `rows()` still works out the CT discrepancy, for when they are wanted.
- Worked out:
  - TOTAL CONVERSION (mins) = sample actual − start-up actual; past midnight adds a day.
  - The Standard by tonnage (the Excel's note; Tonnage from the Masterlist): up to 50 t = 60, up to 100 t = 90, more = 180. TOTAL red when longer; hovering TOTAL shows the Standard and the tonnage.
- REMARKS red with "Why not converted?" when the shift has ended and a run with a Priority has no start-up actual and no remarks (the Excel's note "PLEASE PUT REMARKS WHY NOT CONVERTED"); hovering says its Priority. The header counts them. The Priority is not a column.

## Typing
- A cell saves when it is left (`POST /conversion/save`, one field). Times are 24 hours: "07:30", "0730" or "730". A wrong value turns the cell red and says why under the table; nothing is saved.
- No read only shift: actuals are typed after the shift too.

## Excel
- "Excel" downloads the shown shift and line pair (`Conversion Line 1-2 2026-12-16 DS.xlsx`), sheet MONITORING, drawn like the page: the same 15 columns and header colors, the two header rows (Start-Up and SAMPLE SUBMISSION merged) frozen, black borders, Arial, the PART CODE in its status color, times as Excel times (h:mm), red TOTAL, and the column notes as real Excel notes on their header cell, always shown to the right of the table, one under the other, with Excel's line from the header's red corner to the note (the user 2026-12-18: like the planner's file). Written by `ConversionMonitor::excel` (its own styles; `TableExcel` stays plain).
- The Excel's formulas (the user 2026-12-18: "kung ano nakalagay sa excel ilagay mo"), so a time typed in the file works it out again (the workbook recalculates on open; XLOOKUP needs Excel 2021 / 365, like the planner's file):
  - PART NAME `=XLOOKUP(D,'PLANNER LIST'!C:C,'PLANNER LIST'!B:B)` (a part not in the Masterlist keeps the plain name, never #N/A).
  - TOTAL `=IF(OR(K="",M=""),"",MOD(M-K,1)*24*60)`: the Excel's `(M-K)*24*60`, blank until both times are in and right past midnight.
  - Hidden P PLAN CT `=IFERROR(XLOOKUP(D,'CYCLE TIME'!C,XLOOKUP(C,'CYCLE TIME' machine row,…))," ")`, Q ACTUAL CT (typed value), R DISCREPANCY `=IFERROR(P-Q," ")`.
  - Highlights (conditional formats, the Excel's colors): ACTUAL CT over PLAN CT and TOTAL over 61 min light red; "NO PRODUCTION PLAN" in PART NAME yellow. The bold red Total over the tonnage Standard stays as well.
  - Sheet PLANNER LIST = every Masterlist part + mold (PART CODE "1797496-01 #1", name, material, tonnage, cavity, cycle time). Hidden sheet CYCLE TIME = part x machine (every active machine in line order); the Masterlist has one cycle time per part, put under each registered machine (the planner's matrix had a time per machine; there is none in our data).

## Preview `/conversion/preview` (option A, the user 2026-12-18)
- The "Preview" link at the end of the Line tabs on the Conversion page (the Plan rail already has a Preview, so no rail item). Back with "Table". Its header matches the table page: one date + shift pill and the blue Excel button; under it the Line tabs, then the zoom %, Note and Table.
- The MONITORING sheet drawn like the Excel: title CONVERSION MONITORING, the group row (Start-Up, SAMPLE SUBMISSION (TIME)), the 15 columns with their header colors, black grid, Arial, the PART CODE in its status color, times as h:mm (7:30), red TOTAL. View only.
- The column notes (see Notes) beside the sheet as yellow Excel notes; their headers carry Excel's red corner mark. By default the Excel's two: PLAN (PLANNER): Priority / Urgent / Continuous running 7am; not priority 9am (5S and Checksheet); start-ups every 10 min; conversion time by tonnage. DATE: PLEASE PUT REMARKS WHY NOT CONVERTED.
- No LEGEND and no TIMING OF SENDING (the user 2026-12-18).
- Date, shift and line pair pickers; fit, zoom (wheel, + / −, 0) and drag like the Plan's Sheet preview (`modules/sheet-zoom.js`); the sheet is small, so it fits the panel width and zooms up to 200% (the Plan stays at 100% at most); .xlsx download.

## Notes (the user 2026-12-18)
- A note on a column, like an Excel comment: the "Note" link (end of the Line tabs on the table page) or button (Preview) opens a modal (it opens and closes like an Apple sheet: a small zoom + fade, eased in and out; none with reduced motion): pick the column (Start-Up / Sample columns say their group), write the note (up to 1000 characters), Save. Saving an empty note removes it. Admins and planners.
- One note per column, the same on every date and line pair. Saved in `conversion_notes` (migration 051, one row per column key of `ConversionMonitor::COLUMNS`); until 051 is run, Save says to run it and the Excel's two notes still show.
- With nothing saved, the notes are the Excel's two comments (`ConversionMonitor::NOTES`): PLAN (PLANNER) (the start-up times and conversion time) and DATE (PLEASE PUT REMARKS WHY NOT CONVERTED). Saving that column changes it; an empty note hides it.
- Where a note shows: the table's header (Excel's red corner, the note on hover), the Preview (yellow note beside the sheet, red corner on its header), the .xlsx (a real Excel note on that header cell, shown at the right of the table with a line to the header).

## Not included (yet)
- The 05:00 / 17:00 email of the list, the CYCLE TIME matrix (part × machine), suggested start-up times (7:00 for priority, every 10 min), the TIMING OF SENDING box.
