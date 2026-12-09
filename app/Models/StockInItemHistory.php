<?php

namespace App\Models;

use App\Enums\StockInItemStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Scopes\ScopedToTenantBranch;

#[Fillable([
    'stock_in_history_id',
    'stock_in_item_id',
    'product_item_id',
    'unit_of_measure',
    'tagging',
    'total_boxes',
    'total_box_distributes',
    'manufactured',
    'expiration',
    'status',
])]
class StockInItemHistory extends Model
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
            'manufactured'          => 'date',
            'expiration'            => 'date',
            'status'                => StockInItemStatus::class,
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
     * @return BelongsTo<StockInHistory, $this>
     */
    public function stockInHistory(): BelongsTo
    {
        return $this->belongsTo(StockInHistory::class);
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
        return 'stockInHistory';
    }
}
