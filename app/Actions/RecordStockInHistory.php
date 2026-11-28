<?php

namespace App\Actions;

use App\Models\StockIn;
use App\Models\StockInHistory;
use Illuminate\Support\Facades\DB;

class RecordStockInHistory
{
    public function __invoke(StockIn $stockIn, string $event, ?int $userId = null): StockInHistory
    {
        return DB::transaction(function () use ($stockIn, $event, $userId) {
            $stockIn->refresh();

            $history = $stockIn->stockInHistories()->create([
                'user_id'  => $userId,
                'event'    => $event,
                'snapshot' => $stockIn->only([
                    'transaction_number', 'source', 'transaction_type_in',
                    'recieved', 'remarks', 'commit', 'status',
                ]),
            ]);

            $history->stockInItemHistories()->createMany(
                $stockIn->stockInItems()->get()->map(fn ($item) => [
                    'stock_in_item_id'      => $item->id,
                    'product_item_id'       => $item->product_item_id,
                    'unit_of_measure'       => $item->unit_of_measure,
                    'tagging'               => $item->tagging,
                    'total_boxes'           => (int) $item->total_boxes,
                    'total_box_distributes' => $item->total_box_distributes,
                    'manufactured'          => $item->manufactured,
                    'expiration'            => $item->expiration,
                    'status'                => $item->status,
                ])->all()
            );

            return $history;
        });
    }
}