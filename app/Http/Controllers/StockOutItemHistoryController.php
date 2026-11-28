<?php

namespace App\Http\Controllers;

use App\Models\StockOutItemHistory;
use Inertia\Inertia;

class StockOutItemHistoryController extends Controller
{
    public function show(StockOutItemHistory $stockOutItemHistory)
    {
        $stockOutItemHistory->load('productItem.productCategory');

        return Inertia::render('available-stock/page', [
            'stock_in_items'   => $stockOutItemHistory,   // page reads product_item, tagging, uuid
            'rack_allocations' => [],
            'released_racks'   => collect($stockOutItemHistory->total_box_distributes ?? [])->values(),
            'mode'             => 'stock-out',
            'posted'           => true,
        ]);
    }
}
