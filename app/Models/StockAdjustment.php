<?php

namespace App\Models;

use App\Enums\StockAdjustmentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
  'user_id',
  'transaction_number',
  'widrawal_slip',
  'date',
  'remarks',
  'status',
])]
class StockAdjustment extends Model
{
  use HasUuids;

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
      'date'   => 'date',
      'status' => StockAdjustmentStatus::class,
    ];
  }

  /**
   * @return BelongsTo<User, $this>
   */
  public function user(): BelongsTo
  {
    return $this->belongsTo(User::class);
  }
}