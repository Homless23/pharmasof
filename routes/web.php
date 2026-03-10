<?php

use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\PharmacyManagementController;
use App\Http\Controllers\Admin\PosQueueController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\InventoryBatchController;
use App\Http\Controllers\MedicineController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\PosOperationsController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleReceiptController;
use App\Http\Controllers\SupplierController;
use App\Models\Batch;
use App\Models\Medicine;
use App\Models\Prescription;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

$installLocked = file_exists(storage_path('app/installed.lock'));
if (! $installLocked || app()->environment('testing')) {
    Route::middleware(\App\Http\Middleware\EnsureNotInstalled::class)->group(function (): void {
        Route::get('/install', [InstallController::class, 'show']);
        Route::post('/install/environment', [InstallController::class, 'saveEnvironment']);
        Route::post('/install/license', [InstallController::class, 'activateLicense']);
    });
}
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.attempt');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['licensed', 'auth', 'resolve.pharmacy'])->group(function (): void {
    Route::get('/', function () {
        return redirect('/dashboard');
    });

    Route::get('/dashboard', function () {
        $pharmacyId = auth()->user()->pharmacy_id;

        return view('dashboard', [
            'todaySales' => Sale::query()
                ->where('pharmacy_id', $pharmacyId)
                ->whereDate('sold_at', today())
                ->sum('total_amount'),
            'lowStockItems' => Medicine::query()
                ->where('pharmacy_id', $pharmacyId)
                ->where('is_active', true)
                ->where('reorder_level', '>', 0)
                ->withSum([
                    'batches as total_stock' => function ($q) {
                        $q->where('quantity_remaining', '>', 0)
                            ->whereDate('expiry_date', '>=',
                                today()->toDateString());
                    }
                ], 'quantity_remaining')
                ->having('total_stock', '<=',
                    DB::raw('reorder_level'))
                ->orderByDesc('reorder_level')
                ->take(10)
                ->get(),
            'expiringBatches' => Batch::query()
                ->with('medicine')
                ->where('pharmacy_id', $pharmacyId)
                ->where('quantity_remaining', '>', 0)
                ->whereDate('expiry_date', '<=', now()->addDays(60)->toDateString())
                ->whereDate('expiry_date', '>=', today()->toDateString())
                ->orderBy('expiry_date')
                ->take(10)
                ->get(),
            'reorderSuggestions' => app(\App\Services\ReorderService::class)
                ->getSmartReorderSuggestions($pharmacyId)
                ->take(10),
            'refillReminders' => app(\App\Services\RefillReminderService::class)
                ->getPatientsNeedingRefills($pharmacyId)
                ->take(5),
        ]);
    })->name('dashboard');

    Route::view('/pos', 'pos.index')->name('pos.index');
    Route::get('/medicines', [MedicineController::class, 'index'])->middleware('role:Owner,Manager,Pharmacist')->name('medicines.index');
    Route::post('/medicines', [MedicineController::class, 'store'])->middleware('role:Owner,Manager')->name('medicines.store');
    Route::put('/medicines/{medicine}', [MedicineController::class, 'update'])->middleware('role:Owner,Manager')->name('medicines.update');
    Route::post('/medicines/{medicine}/toggle-status', [MedicineController::class, 'toggleStatus'])->middleware('role:Owner,Manager')->name('medicines.toggle-status');
    Route::post('/medicines/{medicine}/archive', [MedicineController::class, 'archive'])->middleware('role:Owner,Manager')->name('medicines.archive');
    Route::post('/medicines/{medicineId}/restore', [MedicineController::class, 'restore'])->middleware('role:Owner,Manager')->name('medicines.restore');
    Route::get('/inventory/batches', [InventoryBatchController::class, 'index'])->middleware('role:Owner,Manager,Pharmacist')->name('inventory.batches.index');
    Route::post('/inventory/batches/{batch}/adjust', [InventoryBatchController::class, 'adjust'])->middleware('role:Owner,Manager')->name('inventory.batches.adjust');
    Route::get('/suppliers', [SupplierController::class, 'index'])->middleware('role:Owner,Manager')->name('suppliers.index');
    Route::post('/suppliers', [SupplierController::class, 'store'])->middleware('role:Owner,Manager')->name('suppliers.store');
    Route::get('/suppliers/{supplier}/ledger', [SupplierController::class, 'ledger'])->middleware('role:Owner,Manager,Pharmacist')->name('suppliers.ledger');
    Route::get('/purchases', [PurchaseOrderController::class, 'index'])->middleware('role:Owner,Manager,Pharmacist')->name('purchases.index');
    Route::get('/purchases/create', [PurchaseOrderController::class, 'create'])->middleware('role:Owner,Manager')->name('purchases.create');
    Route::post('/purchases', [PurchaseOrderController::class, 'store'])->middleware('role:Owner,Manager')->name('purchases.store');
    Route::get('/purchases/{purchaseOrder}', [PurchaseOrderController::class, 'show'])->middleware('role:Owner,Manager,Pharmacist')->name('purchases.show');
    Route::post('/purchases/{purchaseOrder}/approve', [PurchaseOrderController::class, 'approve'])->middleware('role:Owner,Manager')->name('purchases.approve');
    Route::post('/purchases/{purchaseOrder}/receive', [PurchaseOrderController::class, 'receive'])->middleware('role:Owner,Manager,Pharmacist')->name('purchases.receive');
    Route::post('/purchases/{purchaseOrder}/pay', [PurchaseOrderController::class, 'pay'])->middleware('role:Owner,Manager')->name('purchases.pay');
    Route::get('/pos/operations', [PosOperationsController::class, 'index'])->name('pos.operations');
    Route::post('/pos/void', [PosOperationsController::class, 'void'])->middleware(['role:Owner,Manager', 'throttle:sensitive-ops'])->name('pos.void');
    Route::get('/sales/{sale}/receipt', [SaleReceiptController::class, 'show'])->name('sales.receipt');
    Route::get('/modules/{module}', [ModuleController::class, 'show'])->name('modules.show');
    Route::post('/modules/configuration', [ModuleController::class, 'saveConfiguration'])->middleware('role:Owner,Manager')->name('modules.configuration.save');
    Route::post('/modules/contacts', [ModuleController::class, 'storeContact'])->middleware('role:Owner,Manager,Pharmacist')->name('modules.contacts.store');
    Route::post('/modules/contacts/{contact}/toggle', [ModuleController::class, 'toggleContact'])->middleware('role:Owner,Manager,Pharmacist')->name('modules.contacts.toggle');
    Route::post('/modules/notifications', [ModuleController::class, 'storeNotification'])->middleware('role:Owner,Manager,Pharmacist')->name('modules.notifications.store');
    Route::post('/modules/notifications/{notification}/read', [ModuleController::class, 'markNotificationRead'])->middleware('role:Owner,Manager,Pharmacist')->name('modules.notifications.read');
    Route::post('/modules/vendor-chat', [ModuleController::class, 'storeVendorChat'])->middleware('role:Owner,Manager,Pharmacist')->name('modules.vendor-chat.store');
    Route::post('/admin/backups/export', [BackupController::class, 'export'])->middleware('role:Owner,Manager');
    Route::get('/admin/pos-queue', [PosQueueController::class, 'index'])->middleware('role:Owner,Manager')->name('admin.pos-queue.index');
    Route::post('/admin/pos-queue/replay-all', [PosQueueController::class, 'replayAll'])->middleware(['role:Owner,Manager', 'throttle:sensitive-ops'])->name('admin.pos-queue.replay-all');
    Route::post('/admin/pos-queue/{queue}/replay', [PosQueueController::class, 'replayOne'])->middleware(['role:Owner,Manager', 'throttle:sensitive-ops'])->name('admin.pos-queue.replay-one');
    Route::get('/admin/users', [UserManagementController::class, 'index'])->middleware('role:Owner')->name('admin.users.index');
    Route::post('/admin/users', [UserManagementController::class, 'store'])->middleware('role:Owner')->name('admin.users.store');
    Route::put('/admin/users/{user}', [UserManagementController::class, 'update'])->middleware('role:Owner')->name('admin.users.update');
    Route::get('/admin/pharmacies', [PharmacyManagementController::class, 'index'])->middleware('role:Owner')->name('admin.pharmacies.index');
    Route::post('/admin/pharmacies', [PharmacyManagementController::class, 'store'])->middleware('role:Owner')->name('admin.pharmacies.store');
    Route::post('/admin/pharmacies/switch', [PharmacyManagementController::class, 'switch'])->middleware('role:Owner')->name('admin.pharmacies.switch');
    Route::get('/admin/audit-logs', [AuditLogController::class, 'index'])->middleware('role:Owner,Manager')->name('admin.audit-logs.index');
    Route::get('/admin/audit-logs/export/csv', [AuditLogController::class, 'exportCsv'])->middleware('role:Owner,Manager')->name('admin.audit-logs.export-csv');
    Route::get('/admin/audit-logs/export/pdf', [AuditLogController::class, 'exportPdf'])->middleware('role:Owner,Manager')->name('admin.audit-logs.export-pdf');
    Route::get('/reports', [ReportController::class, 'index'])->middleware('role:Owner,Manager,Pharmacist')->name('reports.index');
    Route::get('/reports/export/csv', [ReportController::class, 'exportCsv'])->middleware('role:Owner,Manager,Pharmacist')->name('reports.export.csv');
    Route::get('/reports/export/pdf', [ReportController::class, 'exportPdf'])->middleware('role:Owner,Manager,Pharmacist')->name('reports.export.pdf');
});
