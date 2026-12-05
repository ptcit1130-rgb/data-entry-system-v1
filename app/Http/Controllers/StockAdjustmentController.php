<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockAdjustmentRequest;
use App\Http\Requests\UpdateStockAdjustmentRequest;
use App\Models\StockAdjustment;
use Illuminate\Http\Request;
use Inertia\Inertia;

use function Termwind\render;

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
        //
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
