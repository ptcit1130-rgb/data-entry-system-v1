<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'tenant_branch_id'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
  /** @use HasFactory<UserFactory> */
  use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable, HasRoles;

  /**
   * Get the attributes that should be cast.
   *
   * @return array<string, string>
   */
  protected function casts(): array
  {
    return [
      'email_verified_at' => 'datetime',
      'password' => 'hashed',
      'two_factor_confirmed_at' => 'datetime',
    ];
  }

  /**
   * @return HasMany<DistributorSpecialist, $this>
   */
  public function distributorSpecialists(): HasMany
  {
    return $this->hasMany(DistributorSpecialist::class);
  }

  /**
   * @return HasMany<BusinessPartner, $this>
   */
  public function businessPartners(): HasMany
  {
    return $this->hasMany(BusinessPartner::class);
  }

  /**
   * @return HasMany<StockIn, $this>
   */
  public function stockIns(): HasMany
  {
    return $this->hasMany(StockIn::class);
  }

  /**
   * @return BelongsTo<TenantBranch, $this>
   */
  public function tenantBranch(): BelongsTo
  {
    return $this->belongsTo(TenantBranch::class);
  }

  /**
   * @return HasMany<StockAdjustment, $this>
   */
  public function stockAdjustments(): HasMany
  {
    return $this->hasMany(StockAdjustment::class);
  }
}
