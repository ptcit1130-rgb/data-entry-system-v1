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
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified', 'role:admin|audit|inventory controller|warehouse'])->group(function () {
  Route::get('racking', [RackingController::class, 'index'])
    ->name('racking.index');
  Route::patch('racking/move', [RackingController::class, 'move'])
    ->middleware('role:admin|inventory controller')
    ->name('racking.move');

  Route::get('/dashboard', [DashboardController::class, 'index'])
    ->name('dashboard');
});

Route::middleware(['auth', 'verified'])->group(function () {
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
    ->only(['index', 'store', 'update', 'destroy']);
});

require __DIR__ . '/settings.php';
