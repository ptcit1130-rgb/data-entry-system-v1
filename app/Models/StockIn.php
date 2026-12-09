<?php

namespace App\Models;

use App\Enums\StockInStatus;
use App\Enums\StockInUnpostStatus;
use App\Models\Scopes\ScopedToTenantBranch;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
  'user_id',
  'transaction_number',
  'source',
  'transaction_type_in',
  'recieved',
  'commit',
  'status',
])]
class StockIn extends Model
{
  use HasUuids, LogsActivity, ScopedToTenantBranch;

  public function getActivitylogOptions(): LogOptions
  {
    return LogOptions::defaults()
      ->useLogName('stock-in')
      ->logOnly([
        'transaction_number',
        'source',
        'transaction_type_in',
        'recieved',
        'remarks',
        'commit',
        'status',
      ])
      ->logOnlyDirty();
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
   * Get the attributes that should be cast.
   *
   * @return array<string, string>
   */
  public function casts(): array
  {
    return [
      'recieved' => 'date',
      'status'   => StockInStatus::class
    ];
  }

  /**
   * @return HasMany<StockInItem, $this>
   */
  public function stockInItems(): HasMany
  {
    return $this->hasMany(StockInItem::class);
  }

  /**
   * @return HasMany<ProductItem, $this>
   */
  public function productItems(): HasMany
  {
    return $this->hasMany(ProductItem::class);
  }

  /**
   * @return HasMany<ProductItem, $this>
   */
  public function unpostRequests(): HasMany
  {
    return $this->hasMany(StockInUnpostRequest::class);
  }

  /**
   * @return HasOne<StockInUnpostRequest, $this>
   */
  public function pendingUnpostRequest(): HasOne
  {
    return $this
      ->hasOne(StockInUnpostRequest::class)
      ->where('status', StockInUnpostStatus::Pending->value)
      ->latestOfMany();
  }

  /**
   * @return HasOne<StockInUnpostRequest, $this>
   */
  public function latestUnpostRequest(): HasOne
  {
    return $this
      ->hasOne(StockInUnpostRequest::class)
      ->latestOfMany();
  }

  /**
   * @return HasMany<StockInHistory, $this>
   */
  public function stockInHistories(): HasMany
  {
    return $this->hasMany(StockInHistory::class);
  }

  public function scopeUnposted(Builder $query): Builder
  {
    return $query->where(fn($q) => $q->whereNull('commit')->orWhere('commit', '!=', 'Posted'));
  }

  /** 
   * @return BelongsTo<User, $this> 
   * */
  public function user(): BelongsTo
  {
    return $this->belongsTo(User::class);
  }
}
