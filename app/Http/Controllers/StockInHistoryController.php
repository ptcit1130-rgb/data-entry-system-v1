<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockInHistoryRequest;
use App\Http\Requests\UpdateStockInHistoryRequest;
use App\Models\StockInHistory;
use Illuminate\Http\Request;
use Inertia\Inertia;

class StockInHistoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $query = StockInHistory::with('stockIn', 'user:id,name');
        if (! $user->hasAnyRole(['audit', 'admin'])) {
            $query->whereHas('stockIn', fn($q) => $q->where('user_id', $user->id));
        }

        return Inertia::render('stock-in-history/page', [
            'stock_in_history' => $query->latest()->get(),
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(StockInHistory $stockInHistory)
    {
        $stockInHistory->load([
            'stockIn',
            'stockInItemHistories.productItem.productCategory:id,name,sku',
        ]);

        return Inertia::render('stock-in-item-history/page', [
            'stock_in_history' => $stockInHistory,
        ]);
    }
}
