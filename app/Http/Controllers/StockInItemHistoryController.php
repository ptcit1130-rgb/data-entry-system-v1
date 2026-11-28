<?php

namespace App\Http\Controllers;

use App\Models\StockInItemHistory;
use Illuminate\Http\Request;
use Inertia\Inertia;

class StockInItemHistoryController extends Controller
{
    public function show(Request $request, StockInItemHistory $stockInItemHistory)
    {
        $stockInItemHistory->load([
            'productItem.productCategory',
            'stockInHistory.stockIn:id,user_id',
        ]);

        $user = $request->user();
        abort_unless(
            $user->hasAnyRole(['audit', 'admin'])
                || $stockInItemHistory->stockInHistory->stockIn->user_id === $user->id,
            403
        );

        return Inertia::render('available-stock/page', [
            'stock_in_items'   => $stockInItemHistory,
            'rack_allocations' => collect($stockInItemHistory->total_box_distributes ?? [])->values(),
            'posted'           => true,
        ]);
    }
}
