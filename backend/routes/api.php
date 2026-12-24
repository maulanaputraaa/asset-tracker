<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\TransferController;
use App\Http\Controllers\WorkOrderController;
use App\Http\Controllers\StockOpnameController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\CostEntryController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AssetCategoryController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\MaintenanceScheduleController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\DamageReportController;
use App\Http\Controllers\LocationHistoryController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ApprovalWorkflowController;
use App\Http\Controllers\DeviceTokenController;
use App\Http\Controllers\HealthController;

// Public routes (login/register)
Route::get('/health', [HealthController::class, 'show']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');

// Protected routes (butuh Sanctum token + tenant context)
Route::middleware(['auth:sanctum', 'tenant'])->group(function () {
    // Auth kanal privat Reverb: web kirim token Bearer ke sini (bukan session cookie).
    Route::post('/broadcasting/auth', fn (\Illuminate\Http\Request $request) => \Illuminate\Support\Facades\Broadcast::auth($request));

    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Assets (tulis admin saja; lihat semua role)
    Route::apiResource('assets', AssetController::class)->only(['index', 'show']);
    Route::apiResource('assets', AssetController::class)->only(['store', 'update', 'destroy'])->middleware('role:admin');
    Route::post('assets/{asset}/qr-generate', [AssetController::class, 'generateQr']);
    Route::get('assets/{asset}/label', [AssetController::class, 'label']);
    Route::post('assets/{asset}/check-out', [AssetController::class, 'checkOut']);
    Route::post('reports/{report}/{format}', [ReportController::class, 'queue']);
    Route::get('reports/exports/{id}', [ReportController::class, 'show']);
    Route::get('reports/exports/{id}/download', [ReportController::class, 'download']);
    Route::apiResource('approval-workflows', ApprovalWorkflowController::class)->parameters(['approval-workflows' => 'approvalWorkflow'])
        ->only(['index', 'store', 'update', 'destroy'])->middleware('role:admin');
    Route::post('assets/{asset}/check-in', [AssetController::class, 'checkIn']);
    Route::post('qr/resolve', [AssetController::class, 'resolveQr']);
    Route::get('assets/{asset}/tco', [CostEntryController::class, 'tco']);

    // Transfers: semua role bisa ajukan; keputusan/dispatch/receive admin+teknisi
    Route::apiResource('transfers', TransferController::class)->only(['index', 'show', 'store']);
    Route::apiResource('transfers', TransferController::class)->only(['update', 'destroy'])->middleware('role:admin,teknisi');
    Route::post('transfers/{transfer}/dispatch', [TransferController::class, 'dispatch'])->middleware('role:admin,teknisi');
    Route::post('transfers/{transfer}/receive', [TransferController::class, 'receive'])->middleware('role:admin,teknisi');

    // Work Orders: baca semua role; buat/ubah/hapus admin+teknisi; eksekusi admin+teknisi
    Route::apiResource('work-orders', WorkOrderController::class)->only(['index', 'show']);
    Route::apiResource('work-orders', WorkOrderController::class)->only(['store', 'update', 'destroy'])->middleware('role:admin,teknisi');
    Route::post('work-orders/{workOrder}/start', [WorkOrderController::class, 'start'])->middleware('role:admin,teknisi');
    Route::post('work-orders/{workOrder}/complete', [WorkOrderController::class, 'complete'])->middleware('role:admin,teknisi');

    // Stock Opname
    Route::apiResource('stock-opnames', StockOpnameController::class);
    Route::post('stock-opnames/{stockOpname}/scan', [StockOpnameController::class, 'scanAsset']);
    Route::post('stock-opnames/{stockOpname}/finalize', [StockOpnameController::class, 'finalize'])->middleware('role:admin,teknisi');

    // Approvals (FR-6A: admin & teknisi bisa approve)
    Route::post('device-tokens', [DeviceTokenController::class, 'store']);
    Route::delete('device-tokens', [DeviceTokenController::class, 'destroy']);
    Route::get('approvals/pending', [ApprovalController::class, 'pending']);
    Route::post('approvals/{approvalRequest}/decide', [ApprovalController::class, 'decide'])->middleware('role:admin,teknisi');

    // Cost Tracking
    Route::get('costs/analytics', [CostEntryController::class, 'analytics']);
    Route::apiResource('costs', CostEntryController::class)->parameters(['costs' => 'costEntry'])->except('store');
    Route::post('costs', [CostEntryController::class, 'store'])->middleware('role:admin,teknisi');

    // Damage Reports
    Route::apiResource('damage-reports', DamageReportController::class)->only(['index', 'store', 'show']);
    Route::patch('damage-reports/{damage_report}', [DamageReportController::class, 'update'])->middleware('role:admin,teknisi');

    // Location History
    Route::get('location-histories', [LocationHistoryController::class, 'index']);
    Route::get('audit-logs', [ActivityController::class, 'index']);

    // Daftar site boleh dibaca semua role (form transfer mobile); tulis admin saja.
    Route::get('sites', [SiteController::class, 'index']);

    // Master Data (admin saja)
    Route::middleware('role:admin')->group(function () {
        Route::apiResource('users', UserController::class);
        Route::apiResource('categories', AssetCategoryController::class)->parameters(['categories' => 'assetCategory']);
        Route::apiResource('vendors', VendorController::class);
        Route::apiResource('departments', DepartmentController::class);
        Route::apiResource('locations', LocationController::class);
        Route::apiResource('sites', SiteController::class)->except(['index']);
        Route::apiResource('schedules', MaintenanceScheduleController::class)->parameters(['schedules' => 'maintenanceSchedule']);
        Route::apiResource('budgets', BudgetController::class);
    });
});