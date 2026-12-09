<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockAdjustmentRequest;
use App\Http\Requests\UpdateStockAdjustmentRequest;
use App\Models\StockAdjustment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\StockInItem;
use App\Models\StockOut;

class StockAdjustmentController extends Controller
{
  /**
   * Display a listing of the resource.
   */
  public function index(Request $request)
  {
    $user  = $request->user();
    $query = $user->hasAnyRole(['audit', 'admin'])
      ? StockAdjustment::query()
      : $user->stockAdjustments();

    return Inertia::render('stock-adjustment/page', [
      'stock_adjustments' => $query->latest()->get(),
      'can' => [
        'adminRole' => $user->hasAnyRole(['admin', 'inventory controller']),
      ],
    ]);
  }

  /**
   * Store a newly created resource in storage.
   */
  public function store(StoreStockAdjustmentRequest $request)
  {
    $request->user()
      ->stockAdjustments()
      ->create($request->validated());

    Inertia::flash('toast', ['type' => 'success', 'message' => __('Stock adjustment created successfully.')]);

    return back();
  }

  /**
   * Display the specified resource.
   */
  public function show(StockAdjustment $stockAdjustment)
  {
    /** Withdrawal slips and what was released on each (rack / tagging / expiration / boxes) */
    $stockOuts = StockOut::query()
      ->whereHas('stockOutItems')
      ->with([
        'stockOutItems:id,uuid,stock_out_id,stock_in_item_id,total_boxes,total_box_distributes',
        'stockOutItems.stockInItem:id,product_item_id,expiration,tagging',
        'stockOutItems.stockInItem.productItem:id,product_code,description',
      ])
      ->latest()
      ->get(['id', 'uuid', 'widrawal_slip_number']);

    /** Replacement candidates: only batches whose stock-in is NOT posted yet */
    $replacementStocks = StockInItem::query()
      ->with(['productItem:id,product_code,description', 'stockIn:id,transaction_number'])
      ->where('total_boxes', '>', 0)
      ->whereHas('stockIn', fn($q) => $q->unposted())
      ->orderBy('expiration')
      ->get([
        'id',
        'uuid',
        'stock_in_id',
        'product_item_id',
        'tagging',
        'expiration',
        'total_box_distributes',
      ])
      ->map(fn($i) => [
        'uuid'               => $i->uuid,
        'product_code'       => $i->productItem->product_code,
        'description'        => $i->productItem->description,
        'transaction_number' => $i->stockIn->transaction_number,
        'tagging'            => $i->tagging,
        'expiration'         => $i->expiration->toDateString(),
        'racks'              => collect($i->total_box_distributes ?? [])
          ->filter(fn($rack) => (int) $rack['boxes'] > 0)
          ->values(),
      ]);

    return Inertia::render('stock-adjustment-item/page', [
      'stock_adjustment'   => $stockAdjustment,
      'items'              => $stockAdjustment->items()
        ->with(['stockOutItem.stockOut:id,widrawal_slip_number', 'stockInItem.stockIn:id,transaction_number'])
        ->latest()
        ->get(),
      'stock_outs'         => $stockOuts,
      'replacement_stocks' => $replacementStocks,
    ]);
  }

  /**
   * Update the specified resource in storage.
   */
  public function update(
    UpdateStockAdjustmentRequest $request,
    StockAdjustment $stockAdjustment
  ) {
    $stockAdjustment->update($request->validated());

    Inertia::flash('toast', ['type' => 'success', 'message' => __('Stock adjustment updated successfully.')]);

    return back();
  }


  /**
   * Remove the specified resource from storage.
   */
  public function destroy(
    Request $request,
    StockAdjustment $stockAdjustment
  ) {
    abort_unless($request->user()->hasAnyRole(['admin', 'inventory controller']), 403);

    $stockAdjustment->delete();

    Inertia::flash('toast', ['type' => 'success', 'message' => __('Stock adjustment deleted successfully.')]);

    return back();
  }
}
