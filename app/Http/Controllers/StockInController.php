<?php

namespace App\Http\Controllers;

use App\Actions\RecordStockInHistory;
use App\Enums\StockInUnpostStatus;
use App\Http\Requests\StoreStockInRequest;
use App\Http\Requests\UpdateStockInRequest;
use App\Models\ProductItem;
use App\Models\StockIn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class StockInController extends Controller
{
  /**
   * Display a listing of the resource.
   */
  public function index(Request $request)
  {
    $user  = $request->user();
    $query = $user->hasAnyRole(['audit', 'admin', 'inventory controller']) ? StockIn::query() : $user->stockIns();

    return Inertia::render('stock-in/page', [
      'stock_ins' => $query
        ->with([
          'pendingUnpostRequest:id,stock_in_id,reason,created_at',
          'latestUnpostRequest:id,stock_in_id,status,review_note',
        ])
        ->latest()->get(),
      'can' => [
        'adminRole' => $user->hasRole(['admin', 'inventory controller']),
      ],
    ]);
  }

  /**
   * Store a newly created resource in storage.
   */
  public function store(
    StoreStockInRequest $request
  ) {
    $request->user()
      ->stockIns()
      ->create($request->validated());

    Inertia::flash('toast', ['type' => 'success', 'message' => __('Stock in created successfully.')]);

    return back();
  }

  /**
   * Display the specified resource.
   */
  public function show(
    StockIn $stockIn
  ) {
    $stockInItems = $stockIn->stockInItems()
      ->with(['stockIn', 'productItem.productCategory'])
      ->latest()
      ->get();

    $productItems = ProductItem::query()
      ->with('productCategory:id,name,sku,stacking')
      ->orderby('product_code')
      ->latest()
      ->get();

    return Inertia::render('stock-in-item/page', [
      'stock_in_items' => $stockInItems,
      'stock_ins'      => $stockIn,
      'product_items'  => $productItems
    ]);
  }

  /**
   * Update the specified resource in storage.
   */
  public function update(UpdateStockInRequest $request, StockIn $stockIn)
  {
    abort_if($stockIn->commit === 'Posted', 403, 'Posted records cannot be edited.');

    $stockIn->update($request->validated());
    Inertia::flash('toast', ['type' => 'success', 'message' => __('Stock in updated successfully.')]);
    return back();
  }

  /**
   * Remove the specified resource from storage.
   */
  public function destroy(StockIn $stockIn)
  {
    abort_if($stockIn->commit === 'Posted', 403, 'Posted records cannot be deleted.');

    $stockIn->delete();
    Inertia::flash('toast', ['type' => 'success', 'message' => __('Stock in deleted successfully.')]);
    return back();
  }

  public function post(Request $request, StockIn $stockIn, RecordStockInHistory $record)
  {
    abort_if($stockIn->commit === 'Posted', 422, 'Already posted.');
    abort_if(
      ! in_array($stockIn->remarks, ['Completed', 'This Transaction Has Been Closed'], true),
      422,
      'Only completed or closed transactions can be posted.'
    );

    DB::transaction(function () use ($stockIn, $record, $request) {
      $stockIn->update(['commit' => 'Posted']);

    activity('stock-in')
      ->performedOn($stockIn)
      ->causedBy($request->user())
      ->withProperties(['transaction_number' => $stockIn->transaction_number])
      ->log('posted');

      $record($stockIn, 'Posted', $request->user()->id);
    });

    Inertia::flash('toast', ['type' => 'success', 'message' => __('Stock in posted successfully.')]);
    return back();
  }

  public function requestUnpost(Request $request, StockIn $stockIn)
  {
    abort_if($stockIn->commit !== 'Posted', 422, 'Only posted transactions can be unposted.');
    abort_if($stockIn->unpostRequests()->where('status', StockInUnpostStatus::Pending->value)->exists(), 422, 'A request is already pending.');

    $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);

    $stockIn->unpostRequests()->create([
      'requested_by' => $request->user()->id,
      'reason'       => $data['reason'],
    ]);

    Inertia::flash('toast', ['type' => 'success', 'message' => __('Unpost request sent to audit.')]);
    return back();
  }
}
