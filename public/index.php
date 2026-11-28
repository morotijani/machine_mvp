<?php
require_once __DIR__ . '/../vendor/autoload.php';

// Load Environment Variables to configure Timezone
$dotenv = \Dotenv\Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->safeLoad();

// Set Application Timezone
$timezone = $_ENV['APP_TIMEZONE'] ?? 'Africa/Accra';
date_default_timezone_set($timezone);

require_once __DIR__ . '/../src/Config/Router.php';
require_once __DIR__ . '/../src/Config/Security.php';
require_once __DIR__ . '/../src/Config/Helpers.php';

use App\Controllers\AuthController;
use App\Controllers\ItemController;
use App\Controllers\CustomerController;
use App\Controllers\SaleController;
use App\Controllers\ReportController;
use App\Controllers\ExpenditureController;
use App\Controllers\FinanceController;
use App\Middleware\AuthMiddleware;
use App\Config\Database;

// Start session
session_start();

// Initialize Router
$router = new Router();

// Define Base URL for subfolder support
$scriptName = $_SERVER['SCRIPT_NAME']; // e.g. /machine_mvp/public/index.php
$baseUrl = str_replace('\\', '/', dirname($scriptName));
if ($baseUrl === '/' || $baseUrl === '\\' || $baseUrl === '.') {
    $baseUrl = '';
}
$baseUrl = rtrim($baseUrl, '/');

// If the base URL ends with /public, strip it out so links are clean
if (substr($baseUrl, -7) === '/public') {
    $baseUrl = substr($baseUrl, 0, -7);
}

define('BASE_URL', $baseUrl);

// Routes
$router->get('/', function () {
    if (AuthMiddleware::isAuthenticated()) {
        if ($_SESSION['role'] === 'admin') {
            header('Location: ' . BASE_URL . '/dashboard');
        } elseif ($_SESSION['role'] === 'cashier') {
            header('Location: ' . BASE_URL . '/cashier');
        } else {
            header('Location: ' . BASE_URL . '/sales/create');
        }
    } else {
        header('Location: ' . BASE_URL . '/login');
    }
    exit;
});

// PWA Manifest
$router->get('/manifest.json', function () {
    $pdo = \App\Config\Database::getInstance();
    $settingModel = new \App\Models\Setting($pdo);
    $settings = $settingModel->get();

    $manifest = [
        "name" => $settings['company_name'] ?? "POS LITE",
        "short_name" => "POS LITE",
        "start_url" => ".",
        "display" => "standalone",
        "background_color" => "#f8f9fa",
        "theme_color" => "#0d6efd",
        "description" => "A comprehensive Point of Sale and Inventory Management System",
        "icons" => []
    ];

    if (!empty($settings['company_logo'])) {
        $manifest['icons'][] = [
            "src" => $settings['company_logo'],
            "sizes" => "192x192 512x512",
            "type" => "image/png",
            "purpose" => "any maskable"
        ];
    } else {
        $manifest['icons'][] = [
            "src" => "assets/icon.svg",
            "sizes" => "192x192 512x512",
            "type" => "image/svg+xml",
            "purpose" => "any maskable"
        ];
    }

    header('Content-Type: application/json');
    echo json_encode($manifest, JSON_UNESCAPED_SLASHES);
    exit;
});

// Auth
$router->get('/login', [new AuthController(), 'login']);
$router->post('/login', [new AuthController(), 'login']);
$router->get('/logout', [new AuthController(), 'logout']);

// Dashboard
$router->get('/dashboard', [new ReportController(), 'dashboard']);

// Documentation
$router->get('/docs', [new \App\Controllers\DocsController(), 'index']);

// Reports
$router->get('/reports', [new ReportController(), 'index']);
$router->get('/reports/daily', [new ReportController(), 'daily']);
$router->get('/reports/export', [new ReportController(), 'export']);

// Staff Performance
$staffController = new \App\Controllers\StaffController();
$router->get('/admin/staff', [$staffController, 'index']);
$router->get('/admin/staff/detail', [$staffController, 'detail']);

// Users
$userController = new \App\Controllers\UserController();
$router->get('/users', [$userController, 'index']);
$router->get('/users/create', [$userController, 'create']);
$router->post('/users/create', [$userController, 'create']);
$router->get('/users/edit', [$userController, 'edit']);
$router->post('/users/update', [$userController, 'update']);
$router->post('/users/toggle-status', [$userController, 'toggleStatus']);
$router->post('/users/update-role', [$userController, 'updateRole']);
$router->post('/users/delete', [$userController, 'delete']);

// Profile
$profileController = new \App\Controllers\ProfileController();
$router->get('/profile', [$profileController, 'index']);
$router->post('/profile/update', [$profileController, 'update']);

// Company Settings (Admin)
$settingController = new \App\Controllers\SettingController();
$router->get('/settings', [$settingController, 'index']);
$router->post('/settings/update', [$settingController, 'update']);
$router->post('/settings/clean-logs', [$settingController, 'cleanLogs']);

// Cloud Sync & Backup UI
$syncController = new \App\Controllers\SyncController();
$router->get('/sync', [$syncController, 'index']);
$router->post('/sync/push', [$syncController, 'pushToCloud']);
$router->post('/sync/pull', [$syncController, 'pullFromCloud']);

// Expenditures (previously incorrectly labeled expenses in routes)
$expenditureController = new ExpenditureController();
$router->get('/expenses', [$expenditureController, 'index']);
$router->post('/expenses/create', [$expenditureController, 'create']);
$router->post('/expenses/delete', [$expenditureController, 'delete']);

// Finance
$financeController = new FinanceController();
$router->get('/admin/finance', [$financeController, 'index']);
$router->post('/admin/finance/withdraw', [$financeController, 'withdraw']);
$router->post('/admin/finance/deposit', [$financeController, 'deposit']);
$router->post('/admin/finance/update', [$financeController, 'update']);
$router->post('/admin/finance/delete', [$financeController, 'delete']);

// Items
$itemController = new ItemController();
$router->get('/items', [$itemController, 'index']);
$router->get('/items/create', [$itemController, 'create']);
$router->post('/items/create', [$itemController, 'create']);
$router->get('/items/edit', [$itemController, 'edit']);
$router->post('/items/edit', [$itemController, 'edit']);
$router->get('/items/preview', [$itemController, 'preview']);
$router->get('/items/view', [$itemController, 'view']);
$router->get('/api/items/find-by-sku', [$itemController, 'apiFindItemBySku']);
$router->get('/items/create-bundle', [$itemController, 'createBundle']);
$router->post('/items/create-bundle', [$itemController, 'createBundle']);
$router->post('/items/ungroup-bundle', [$itemController, 'ungroupBundle']);
$router->post('/items/delete', [$itemController, 'delete']);

// Admin Recycle Bin
$adminController = new \App\Controllers\AdminController();
$router->get('/admin/trash', [$adminController, 'trash']);
$router->post('/admin/restore', [$adminController, 'restore']);
$router->post('/admin/delete-forever', [$adminController, 'deleteForever']);

// Customers
$customerController = new CustomerController();
$router->get('/customers', [$customerController, 'index']);
$router->post('/customers/create', [$customerController, 'create']);
$router->post('/customers/edit', [$customerController, 'edit']);
$router->get('/customers/view', [$customerController, 'view']);
$router->get('/customers/api-search', [$customerController, 'apiSearch']);
$router->post('/customers/delete', [$customerController, 'delete']);
$router->post('/customers/restore', [$customerController, 'restore']);
$router->post('/customers/repay-bulk', [$customerController, 'repayBulk']);

// Sales
$saleController = new SaleController();
$router->get('/sales', [$saleController, 'index']);
$router->get('/sales/create', [$saleController, 'create']);
$router->post('/sales/create', [$saleController, 'create']);
$router->post('/sales/request-delete', [$saleController, 'requestDelete']);
$router->post('/sales/process-delete', [$saleController, 'processDeleteRequest']);
$router->get('/sales/view', [$saleController, 'view']);
$router->post('/sales/pay', [$saleController, 'pay']);
$router->post('/sales/return', [$saleController, 'returns']);

// Pro Formas
$proformaController = new \App\Controllers\ProformaController();
$router->get('/proformas', [$proformaController, 'index']);
$router->get('/proformas/create', [$proformaController, 'create']);
$router->post('/proformas/store', [$proformaController, 'store']);
$router->get('/proformas/preview', [$proformaController, 'preview']);
$router->post('/proformas/delete', [$proformaController, 'delete']);

// Cashier
$cashierController = new \App\Controllers\CashierController();
$router->get('/cashier', [$cashierController, 'index']);
$router->get('/cashier/pending', [$cashierController, 'apiPending']);
$router->post('/cashier/process', [$cashierController, 'process']);

// Expenditures
$expenditureController = new \App\Controllers\ExpenditureController();
$router->get('/expenditures', [$expenditureController, 'index']);
$router->get('/expenditures/create', [$expenditureController, 'create']);
$router->post('/expenditures/create', [$expenditureController, 'create']);
$router->get('/expenditures/edit', [$expenditureController, 'edit']);
$router->post('/expenditures/edit', [$expenditureController, 'edit']);
$router->post('/expenditures/delete', [$expenditureController, 'delete']);

// Debtors
$pdoIndex = \App\Config\Database::getInstance();
$settingModelIndex = new \App\Models\Setting($pdoIndex);
$settingsIndex = $settingModelIndex->get();

if (!isset($settingsIndex['enable_debt_module']) || $settingsIndex['enable_debt_module'] == 1) {
    $debtorController = new \App\Controllers\DebtorController();
    $router->get('/debtors', [$debtorController, 'index']);
    $router->get('/debtors/create', [$debtorController, 'create']);
    $router->post('/debtors/create', [$debtorController, 'create']);
    $router->get('/debtors/payment', [$debtorController, 'recordPayment']);
    $router->post('/debtors/payment', [$debtorController, 'recordPayment']);
    $router->get('/debtors/history', [$debtorController, 'history']);
    $router->get('/debtors/increase', [$debtorController, 'increaseDebt']);
    $router->post('/debtors/increase', [$debtorController, 'increaseDebt']);
    $router->post('/debtors/delete', [$debtorController, 'delete']);
} else {
    // Redirect all /debtors routes to dashboard if module is disabled
    $router->get('/debtors', function () {
        header('Location: ' . BASE_URL . '/dashboard');
        exit;
    });
}


// API Status
$router->get('/api/status', [new \App\Controllers\StatusController(), 'check']);

// Public Online Storefront API (read-only live catalog for external store / portfolio)
$storeApiController = new \App\Controllers\StoreApiController();
$router->get('/api/store/items', [$storeApiController, 'items']);

// Cloud Sync Receivers
$syncController = new \App\Controllers\SyncController();
$router->post('/api/sync/receive', [$syncController, 'receiveDatabase']);
$router->post('/api/sync/files', [$syncController, 'receiveFiles']);
$router->post('/api/sync/cleanupFiles', [$syncController, 'cleanupFiles']);
$router->get('/api/sync/export', [$syncController, 'exportDatabase']);
$router->post('/api/sync/confirm-pull', [$syncController, 'confirmPull']);

// Dispatch
$router->dispatch();
