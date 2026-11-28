<?php

namespace App\Actions;

use App\Models\StockOut;
use App\Models\StockOutHistory;
use Illuminate\Support\Facades\DB;

class RecordStockOutHistory
{
    public function __invoke(StockOut $stockOut, string $event = 'Released', ?int $userId = null): StockOutHistory
    {
        return DB::transaction(function () use ($stockOut, $event, $userId) {
            $stockOut->refresh()->load('branchLocation.businessPartner'); // relation names assumed

            $history = $stockOut->stockOutHistories()->create([
                'user_id'  => $userId,
                'event'    => $event,
                'snapshot' => [
                    'widrawal_slip_number' => $stockOut->widrawal_slip_number,
                    'delivery_slip_number' => $stockOut->delivery_slip_number,
                    'return_slip_number'   => $stockOut->return_slip_number,
                    'transaction_type_out' => $stockOut->transaction_type_out?->value,
                    'date_released'        => $stockOut->date_released?->toDateString(),
                    'status'               => $stockOut->status?->value,
                    'distributor'          => $stockOut->branchLocation?->businessPartner?->brand_name,
                    'branch'               => $stockOut->branchLocation?->complete_address,
                ],
            ]);

            $items = $stockOut->stockOutItems()->with('stockInItem')->get();
            /** relation names assumed */

            $history->stockOutItemHistories()->createMany(
                $items->map(fn($item) => [
                    'stock_out_item_id'     => $item->id,
                    'stock_in_item_id'      => $item->stock_in_item_id,
                    'product_item_id'       => $item->stockInItem?->product_item_id,
                    'tagging'               => $item->total_box_distributes[0]['tagging'] ?? $item->stockInItem?->tagging,
                    'total_boxes'           => (int) $item->total_boxes,
                    'total_box_distributes' => $item->total_box_distributes,
                    'expiration'            => $item->stockInItem?->expiration,
                    'status'                => $item->status,
                ])->all()
            );

            return $history;
        });
    }
}
