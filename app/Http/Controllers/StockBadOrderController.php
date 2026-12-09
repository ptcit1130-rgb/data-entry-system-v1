<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockBadOrderRequest;
use App\Http\Requests\UpdateStockBadOrderRequest;
use App\Models\StockBadOrder;
use Inertia\Inertia;

class StockBadOrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return Inertia::render('stock-bad-order/page', [
            'stock_bad_orders' => StockBadOrder::query()
                ->with('stockAdjustmentItem.stockAdjustment:id,uuid,transaction_number,widrawal_slip')
                ->latest()
                ->get(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreStockBadOrderRequest $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(StockBadOrder $stockBadOrder)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(StockBadOrder $stockBadOrder)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateStockBadOrderRequest $request, StockBadOrder $stockBadOrder)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(StockBadOrder $stockBadOrder)
    {
        //
    }
}
