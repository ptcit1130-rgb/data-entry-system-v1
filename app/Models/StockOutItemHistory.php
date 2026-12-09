<?php

namespace App\Models;

use App\Enums\StockOutItemStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Scopes\ScopedToTenantBranch;

#[Fillable([
    'stock_out_history_id',
    'stock_out_item_id',
    'stock_in_item_id',
    'product_item_id',
    'tagging',
    'total_boxes',
    'total_box_distributes',
    'expiration',
    'status',
])]
class StockOutItemHistory extends Model
{
    use HasUuids, ScopedToTenantBranch;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'total_box_distributes' => 'array',
            'total_boxes'           => 'integer',
            'expiration'            => 'date',
            'status'                => StockOutItemStatus::class,
        ];
    }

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
    * @return BelongsTo<StockOutHistory, $this>
    */
    public function stockOutHistory(): BelongsTo
    {
        return $this->belongsTo(StockOutHistory::class);
    }

    /**
    * @return BelongsTo<StockOutItem, $this>
    */
    public function stockOutItem(): BelongsTo
    {
        return $this->belongsTo(StockOutItem::class);
    }

    /**
    * @return BelongsTo<StockInItem, $this>
    */
    public function stockInItem(): BelongsTo
    {
        return $this->belongsTo(StockInItem::class);
    }

    /**
    * @return BelongsTo<ProductItem, $this>
    */
    public function productItem(): BelongsTo
    {
        return $this->belongsTo(ProductItem::class);
    }

    public function tenantScopeVia(): string
    {
        return 'stockOutHistory';
    }
}
