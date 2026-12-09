<?php

namespace App\Models;

use App\Enums\StockAdjustmentItemStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Scopes\ScopedToTenantBranch;

#[Fillable([
  'stock_adjustment_id',
  'stock_out_item_id',
  'stock_in_item_id',
  'product_code',
  'expiration',
  'tagging',
  'rack_number',
  'box_adjustment',
  'status',
])]
class StockAdjustmentItem extends Model
{
  use HasUuids, ScopedToTenantBranch;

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
   * @return array<int, string>
   */
  public function uniqueIds(): array
  {
    return ['uuid'];
  }

  /**
   * @return array<string, string>
   */
  public function casts(): array
  {
    return [
      'expiration'     => 'date',
      'box_adjustment' => 'integer',
      'status'         => StockAdjustmentItemStatus::class,
    ];
  }

  /** @return BelongsTo<StockAdjustment, $this> */
  public function stockAdjustment(): BelongsTo
  {
    return $this->belongsTo(StockAdjustment::class);
  }

  /** @return BelongsTo<StockOutItem, $this> */
  public function stockOutItem(): BelongsTo
  {
    return $this->belongsTo(StockOutItem::class);
  }

  /** @return BelongsTo<StockInItem, $this> */
  public function stockInItem(): BelongsTo
  {
    return $this->belongsTo(StockInItem::class);
  }

  public function tenantScopeVia(): string
  {
    return 'stockAdjustment';
  }
}
