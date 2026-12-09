<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\BranchLocationController;
use App\Http\Controllers\BusinessPartnerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DistributorSpecialistController;
use App\Http\Controllers\InventoryMovementController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductCategoryController;
use App\Http\Controllers\ProductItemController;
use App\Http\Controllers\RackingController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\StockAdjustmentItemController;
use App\Http\Controllers\StockAdjustmentReportController;
use App\Http\Controllers\StockBadOrderController;
use App\Http\Controllers\StockInController;
use App\Http\Controllers\StockInHistoryController;
use App\Http\Controllers\StockInItemController;
use App\Http\Controllers\StockInItemHistoryController;
use App\Http\Controllers\StockInUnpostRequestController;
use App\Http\Controllers\StockOutController;
use App\Http\Controllers\StockOutHistoryController;
use App\Http\Controllers\StockOutItemController;
use App\Http\Controllers\StockOutItemHistoryController;
use App\Http\Controllers\StockOutReportController;
use App\Http\Controllers\TenantBranchController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\StockInReportController;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified', 'role:super admin|admin|audit|inventory controller|warehouse'])->group(function () {
  Route::get('racking', [RackingController::class, 'index'])
    ->name('racking.index');

  Route::patch('racking/move', [RackingController::class, 'move'])
    ->middleware('role:admin|inventory controller')
    ->name('racking.move');

  Route::get('/dashboard', [DashboardController::class, 'index'])
    ->name('dashboard');
});

Route::middleware(['auth', 'verified'])->group(function () {
  Route::get('stock-ins/export', [StockInReportController::class, 'download'])
    ->name('stock-ins.download');

  Route::get('stock-outs/export', [StockOutReportController::class, 'download'])
    ->name('stock-outs.download');

  Route::get('stock-ins/{stock_in}/items-export', [StockInReportController::class, 'itemsExport'])
    ->name('stock-ins.items-export');

  Route::get('stock-adjustments/export', [StockAdjustmentReportController::class, 'download'])
    ->name('stock-adjustments.download');

  Route::get('stock-adjustments/{stock_adjustment}/items-export', [StockAdjustmentReportController::class, 'itemsExport'])
    ->name('stock-adjustments.items-export');

  Route::resource('payments', PaymentController::class);

  Route::resource('product-categories', ProductCategoryController::class)
    ->except(['create', 'edit']);

  Route::resource('product-items', ProductItemController::class)
    ->except(['create', 'edit']);

  Route::resource('specialists', DistributorSpecialistController::class)
    ->parameters(['specialists' => 'distributorSpecialist'])
    ->except(['create', 'edit']);

  Route::resource('business-partners', BusinessPartnerController::class)
    ->except(['create', 'edit']);

  Route::resource('branch-locations', BranchLocationController::class)
    ->except(['create', 'edit']);

  Route::resource('tenant-branches', TenantBranchController::class)
    ->except(['create', 'edit']);

  Route::resource('inventory-movements', InventoryMovementController::class)
    ->except(['create', 'edit']);

  Route::resource('stock-ins', StockInController::class)
    ->except(['create', 'edit']);

  Route::patch(
    'stock-ins/{stock_in}/post',
    [StockInController::class, 'post']
  )->name('stock-ins.post');

  Route::resource('stock-in-items', StockInItemController::class)
    ->except(['create', 'edit']);

  Route::patch(
    'stock-ins/{stock_in}/unpost-request',
    [StockInController::class, 'requestUnpost']
  )->name('stock-ins.unpost-request');

  Route::middleware('role:audit|admin|inventory controller')->group(function () {
    Route::resource('stock-in-unpost-requests', StockInUnpostRequestController::class)
      ->only(['index']);

    Route::patch(
      'stock-in-unpost-requests/{stock_in_unpost_request}/approve',
      [StockInUnpostRequestController::class, 'approve']
    )
      ->name('stock-in-unpost-requests.approve');

    Route::patch(
      'stock-in-unpost-requests/{stock_in_unpost_request}/reject',
      [StockInUnpostRequestController::class, 'reject']
    )
      ->name('stock-in-unpost-requests.reject');

    Route::resource('stock-out-histories', StockOutHistoryController::class)
      ->only(['index', 'show']);

    Route::resource('stock-out-item-histories', StockOutItemHistoryController::class)
      ->only(['show']);

    Route::get('activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
  });

  Route::delete(
    'stock-in-items/{stock_in_item}/racks',
    [StockInItemController::class, 'removeRack']
  )->name('stock-in-items.racks.destroy');

  Route::resource('stock-outs', StockOutController::class)
    ->except(['create', 'edit']);
  Route::resource('stock-out-items', StockOutItemController::class)
    ->except(['create', 'edit']);

  Route::get(
    'stock-outs/{stock_out}/pick/{product_item}',
    [StockOutItemController::class, 'pick']
  )->name('stock-outs.pick');

  Route::resource('stock-in-histories', StockInHistoryController::class)
    ->except(['create', 'edit', 'store', 'update']);

  Route::resource('stock-in-item-histories', StockInItemHistoryController::class)
    ->only(['show']);

  Route::resource('stock-out-histories', StockOutHistoryController::class)
    ->only(['index', 'show']);

  Route::resource('stock-out-item-histories', StockOutItemHistoryController::class)
    ->only(['show']);

  Route::get(
    'stock-outs/{stock_out}/withdrawal-slip',
    [StockOutReportController::class, 'withdrawalSlip']
  )->name('stock-outs.withdrawal-slip');

  Route::resource('stock-adjustments', StockAdjustmentController::class)
    ->only(['index', 'show', 'store', 'update', 'destroy']);

  Route::resource('stock-bad-orders', StockBadOrderController::class)
    ->only(['index']);
  Route::get('stock-adjustment-items/available', [StockAdjustmentItemController::class, 'available'])
    ->name('stock-adjustment-items.available');

  Route::resource('stock-adjustment-items', StockAdjustmentItemController::class)
    ->only(['store', 'update', 'destroy']);

  Route::resource('tenant-branches', TenantBranchController::class)
    ->only(['index', 'show']);

  Route::middleware('role:super admin')->group(function () {
    Route::resource('tenant-branches', TenantBranchController::class)->only(['store', 'update', 'destroy']);
    Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
  });
});

require __DIR__ . '/settings.php';
