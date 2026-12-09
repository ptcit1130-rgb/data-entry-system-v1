<?php

namespace App\Models;

use App\Enums\StockBadOrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'stock_adjustment_item_id',
    'product_code',
    'box_damaged',
    'expiration',
    'status',
])]
class StockBadOrder extends Model
{
    use HasUuids;

    /**
     * Get the route key for the model.
     *
     * @return string The column name used for route model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * Get the unique ID columns for the model.
     *
     * @return array<int, string> The columns that should receive unique IDs.
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'box_damaged' => 'integer',
            'expiration'  => 'date',
            'status'      => StockBadOrderStatus::class
        ];
    }

    /** 
     * @return BelongsTo<StockAdjustmentItem, $this> 
     */
    public function stockAdjustmentItem(): BelongsTo
    {
        return $this->belongsTo(StockAdjustmentItem::class);
    }

    /**
     * tenant scope goes adjustment item -> adjustment -> user (same chain as the other models)
     */
    public function tenantScopeVia(): string
    {
        return 'stockAdjustmentItem';
    }
}
