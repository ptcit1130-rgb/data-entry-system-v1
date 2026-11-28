<?php

namespace App\Http\Controllers;

use App\Models\StockOutHistory;
use Illuminate\Http\Request;
use Inertia\Inertia;

class StockOutHistoryController extends Controller
{
     public function index(Request $request)
    {
        $query = StockOutHistory::with('stockOut', 'user:id,name');

        return Inertia::render('stock-out-history/page', [
            'stock_out_history' => $query->latest()->get(),
        ]);
    }

    public function show(StockOutHistory $stockOutHistory)
    {
        $stockOutHistory->load([
            'stockOut',
            'stockOutItemHistories.productItem.productCategory:id,name,sku,stacking',
        ]);

        return Inertia::render('stock-out-item-history/page', [
            'stock_out_history' => $stockOutHistory,
        ]);
    }
}
