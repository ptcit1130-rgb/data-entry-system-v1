<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;

class CurrentTenant
{
  public const PERMISSION = 'branches.access-all';

  private bool $resolved = false;
  private int|string|null $resolvedFor = null;
  private ?int $branchId = null;
  private bool $global = false;

  private function resolve(): void
  {
    $user = Auth::user();
    $id   = $user?->getAuthIdentifier();

    if ($this->resolved && $this->resolvedFor === $id) {
      return;
    }

    $this->resolved    = true;
    $this->resolvedFor = $id;
    $this->branchId    = $user?->tenant_branch_id;
    $this->global      = $user !== null && (
      $user->hasRole('super admin')
      || $user->getAllPermissions()->contains('name', self::PERMISSION)
    );
  }

  /** Authenticated user who is limited to one branch. */
  public function restricts(): bool
  {
    $this->resolve();

    return $this->resolvedFor !== null && ! $this->global;
  }

  public function isGlobal(): bool
  {
    $this->resolve();

    return $this->global;
  }

  public function branchId(): ?int
  {
    $this->resolve();

    return $this->branchId;
  }

  /** 0 matches nothing, so a user without a branch sees nothing. */
  public function scopeBranchId(): int
  {
    return $this->branchId() ?? 0;
  }
}
