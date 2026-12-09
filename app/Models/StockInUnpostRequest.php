<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Scopes\ScopedToTenantBranch;

#[Fillable([
  'stock_in_id',
  'requested_by',
  'reason',
  'status',
  'reviewed_by',
  'review_note',
  'reviewed_at'
])]
class StockInUnpostRequest extends Model
{
  use ScopedToTenantBranch;
  
  /**
   * Get the attributes that should be cast.
   *
   * @return array<string, string>
   */
  protected function casts(): array
  {
    return ['reviewed_at' => 'datetime'];
  }

  /**
   * @return BelongsTo<StockIn, $this>
   */
  public function stockIn(): BelongsTo
  {
    return $this->belongsTo(StockIn::class);
  }

  /**
   * @return BelongsTo<User, $this>
   */
  public function requester(): BelongsTo
  {
    return $this->belongsTo(User::class, 'requested_by');
  }

  /**
   * @return BelongsTo<User, $this>
   */
  public function reviewer(): BelongsTo
  {
    return $this->belongsTo(User::class, 'reviewed_by');
  }

  public function tenantScopeVia(): string
  {
    return 'stockIn';
  }
}
