<?php

namespace App\Http\Controllers;

use App\Enums\StockInUnpostStatus;
use App\Http\Requests\StoreStockInUnpostRequest;
use App\Http\Requests\UpdateStockInUnpostRequest;
use App\Models\StockInUnpostRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class StockInUnpostRequestController extends Controller
{
  /**
   * Display a listing of the resource.
   */
  public function index()
  {
    return Inertia::render('stock-in-unpost-request/page', [
      'stock_in_unpost_request' => StockInUnpostRequest::with([
        'stockIn:id,uuid,transaction_number',
        'requester:id,name',
        'reviewer:id,name',
      ])->latest()->get(),
    ]);
  }

  /**
   * Store a newly created resource in storage.
   */
  public function store(StoreStockInUnpostRequest $request)
  {
    //
  }

  /**
   * Display the specified resource.
   */
  public function show(StockInUnpostRequest $stockInUnpostRequest)
  {
    //
  }

  /**
   * Update the specified resource in storage.
   */
  public function update(
    UpdateStockInUnpostRequest $request,
    StockInUnpostRequest $stockInUnpostRequest
  ) {
    //
  }

  /**
   * Remove the specified resource from storage.
   */
  public function destroy(StockInUnpostRequest $stockInUnpostRequest)
  {
    //
  }

  public function approve(Request $request, StockInUnpostRequest $stockInUnpostRequest)
  {
    if ($stockInUnpostRequest->requested_by === $request->user()->id) {
      Inertia::flash('toast', ['type' => 'error', 'message' => __('You cannot review your own request.')]);
      return back();
    }

    if ($stockInUnpostRequest->status !== StockInUnpostStatus::Pending->value) {
      Inertia::flash('toast', ['type' => 'error', 'message' => __('Already reviewed.')]);
      return back();
    }

    if ($stockInUnpostRequest->stockIn->commit !== 'Posted') {
      Inertia::flash('toast', ['type' => 'error', 'message' => __('Transaction is not posted.')]);
      return back();
    }

    DB::transaction(function () use ($request, $stockInUnpostRequest) {
      $stockInUnpostRequest->update([
        'status'      => StockInUnpostStatus::Approved->value,
        'reviewed_by' => $request->user()->id,
        'reviewed_at' => now(),
      ]);
      $stockInUnpostRequest->stockIn->update(['commit' => 'Post']);
    });

    Inertia::flash('toast', ['type' => 'success', 'message' => __('Unpost approved. Transaction is now editable.')]);
    return back();
  }

  public function reject(Request $request, StockInUnpostRequest $stockInUnpostRequest)
  {
    abort_if($stockInUnpostRequest->status !== StockInUnpostStatus::Pending->value, 422, 'Already reviewed.');

    $data = $request->validate(['review_note' => ['required', 'string', 'max:500']]);

    $stockInUnpostRequest->update([
      'status'      => StockInUnpostStatus::Rejected->value,
      'reviewed_by' => $request->user()->id,
      'review_note' => $data['review_note'],
      'reviewed_at' => now(),
    ]);

    Inertia::flash('toast', ['type' => 'success', 'message' => __('Unpost rejected.')]);
    return back();
  }
}
