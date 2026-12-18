<?php

declare(strict_types=1);

// Loaded first by every entry point: helpers, .env, and the database class (it connects only when used).
require __DIR__ . '/Helpers/functions.php';
require __DIR__ . '/Core/Env.php';
require __DIR__ . '/Core/Database.php';
require __DIR__ . '/Core/Auth.php';
require __DIR__ . '/Core/Shift.php';
require __DIR__ . '/Models/User.php';
require __DIR__ . '/Services/ScanService.php';
require __DIR__ . '/Services/PlannerService.php';
require __DIR__ . '/Services/Masterlist.php';
require __DIR__ . '/Services/OutputPerLine.php';
require __DIR__ . '/Services/ConversionMonitor.php';
require __DIR__ . '/Services/OutputExcel.php';
require __DIR__ . '/Services/MasterlistRequests.php';
require __DIR__ . '/Services/PlanExcel.php';
require __DIR__ . '/Services/TableExcel.php';
require __DIR__ . '/Services/AppSettings.php';
require __DIR__ . '/Services/PartApprovals.php';
require __DIR__ . '/Services/PlannerActivity.php';
require __DIR__ . '/Services/PlanSignoff.php';
require __DIR__ . '/Services/TestData.php';
require __DIR__ . '/Services/StockService.php';
require __DIR__ . '/Services/DataBrowser.php';
require __DIR__ . '/Services/Mailer.php';
require __DIR__ . '/Services/AlertMail.php';
require __DIR__ . '/Services/MailJobs.php';
require __DIR__ . '/Services/MismatchRecord.php';
require __DIR__ . '/Controllers/AuthController.php';
require __DIR__ . '/Controllers/DashboardController.php';
require __DIR__ . '/Controllers/PlannerController.php';
require __DIR__ . '/Controllers/SettingsController.php';
require __DIR__ . '/Controllers/StockController.php';
require __DIR__ . '/Controllers/OutputController.php';
require __DIR__ . '/Controllers/ConversionController.php';

Env::load(dirname(__DIR__) . '/.env');
date_default_timezone_set(env('APP_TIMEZONE', 'Asia/Manila'));
