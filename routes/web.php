<?php

declare(strict_types=1);

// "METHOD /path" => [Controller, method]
return [
    'GET /'          => [AuthController::class, 'showLogin'],
    'POST /'         => [AuthController::class, 'login'],
    'GET /dashboard'       => [DashboardController::class, 'index'],
    'GET /dashboard/different' => [DashboardController::class, 'different'], // 2026-12-08
    'GET /dashboard/board' => [DashboardController::class, 'board'],
    'GET /settings'        => [SettingsController::class, 'index'], // super admin only
    'POST /settings'       => [SettingsController::class, 'save'],
    'POST /settings/data/save'    => [SettingsController::class, 'saveData'], // Data: a row of any table (2026-12-08)
    'POST /settings/users/add'    => [SettingsController::class, 'addUser'],
    'POST /settings/approvals/decide' => [SettingsController::class, 'decideApproval'],
    'POST /settings/approvals/masterlist' => [SettingsController::class, 'decideMasterlist'], // material changes from the Masterlist (2026-12-04)
    'POST /settings/users/update' => [SettingsController::class, 'updateUser'],
    'GET /board'         => [DashboardController::class, 'publicIndex'], // public, read only (the TV)
    'GET /board/different' => [DashboardController::class, 'publicDifferent'], // public like /board (2026-12-08)
    'GET /board/data'      => [DashboardController::class, 'publicBoard'],
    'GET /planner'              => [PlannerController::class, 'index'],
    'GET /planner/machine'      => [PlannerController::class, 'machine'],
    'GET /planner/notes'        => [PlannerController::class, 'notes'],
    'POST /planner/note'        => [PlannerController::class, 'saveNote'],
    'POST /planner/note/remove' => [PlannerController::class, 'removeNote'],
    'POST /planner/item/update' => [PlannerController::class, 'updateItem'],
    'GET /planner/excel'    => [PlannerController::class, 'excel'],
    'GET /planner/preview'      => [PlannerController::class, 'preview'], // Sheet preview of the Excel (2026-11-25)
    'GET /planner/masterlist'   => [PlannerController::class, 'masterlist'], // the planner's masterlist (2026-12-01)
    'GET /stock/users'          => [SettingsController::class, 'users'], // Users on the Stock rail, Admin of MH (2026-12-10)
    'GET /planner/approvals'    => [SettingsController::class, 'approvals'], // 4M on the Plan rail, sub admins of Planner (2026-12-10)
    'POST /planner/masterlist'  => [PlannerController::class, 'saveMasterlist'],
    'POST /planner/masterlist/delete' => [PlannerController::class, 'deleteMasterlist'], // slide + confirm (2026-12-03)
    'GET /planner/sheet'        => [PlannerController::class, 'sheet'], // the same sheet alone, for the Notes page's preview (2026-11-28)
    'GET /signoff/waiting'      => [PlannerController::class, 'signoffWaiting'], // the verify / receive pop-up (2026-12-09)
    'POST /planner/signoff'     => [PlannerController::class, 'signoff'], // Verify plan / Receive on the Sheet preview (2026-11-25)
    'POST /planner/copy'        => [PlannerController::class, 'copyDay'], // Copy all from one of the 2 shifts before (2026-12-07, menu 2026-12-08)
    'POST /planner/save-line'   => [PlannerController::class, 'saveLine'], // Save Line N / Save all: copied drafts go on the Board (2026-12-07)
    'GET /planner/data'         =>[PlannerController::class, 'data'],
    'GET /planner/parts'        => [PlannerController::class, 'parts'],
    'POST /planner/item'        => [PlannerController::class, 'addItem'],
    'POST /planner/item/remove' => [PlannerController::class, 'removeItem'],
    'POST /planner/item/order'  => [PlannerController::class, 'orderItems'], // drag a machine's runs (2026-12-02)
    'POST /planner/item/status' => [PlannerController::class, 'itemStatus'],
    'POST /planner/presence'    => [PlannerController::class, 'presence'],
    'POST /settings/test/create' => [SettingsController::class, 'createTest'],
    'POST /settings/test/remove' => [SettingsController::class, 'removeTest'],
    'POST /settings/test/extra'  => [SettingsController::class, 'extraTest'], // Lab extra tests (2026-11-24)
    'GET /stock'     => [StockController::class, 'index'], // Production stock, admins (2026-12-04)
    'GET /stock/preview' => [StockController::class, 'preview'], // Stock -> Preview (2026-12-08)
    'GET /stock/preview/excel' => [StockController::class, 'previewExcel'],
    'GET /stock/loaded' => [StockController::class, 'loaded'], // Stock -> Loaded, admins (2026-12-04)
    'GET /stock/history' => [StockController::class, 'history'], // Stock -> History (2026-12-08)
    'GET /stock/history/excel' => [StockController::class, 'historyExcel'],
    'POST /logout'   => [AuthController::class, 'logout'],
];
