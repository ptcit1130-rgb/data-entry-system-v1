<?php

namespace App\Models\Scopes;

use App\Models\User;
use App\Support\CurrentTenant;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait ScopedToTenantBranch
{
  /** Relation used to reach the owning user (directly, or through a parent model). */
  public function tenantScopeVia(): string
  {
    return 'user';
  }

  /** Set when the table stores the branch itself (e.g. 'tenant_branch_id', or 'id' for tenant_branches). */
  public function tenantScopeColumn(): ?string
  {
    return null;
  }

  protected static function bootScopedToTenantBranch(): void
  {
    /** Read: filter every query. */
    static::addGlobalScope('tenant_branch', function (Builder $builder) {
      $tenant = app(CurrentTenant::class);

      if (! $tenant->restricts()) {
        return;
      }

      $model    = $builder->getModel();
      $branchId = $tenant->scopeBranchId();

      if ($column = $model->tenantScopeColumn()) {
        $builder->where($model->qualifyColumn($column), $branchId);
        return;
      }

      $builder->whereHas($model->tenantScopeVia(), function (Builder $q) use ($branchId) {
        // Reached the users table: filter by branch.
        // Otherwise the parent's own global scope is applied by whereHas.
        if ($q->getModel() instanceof User) {
          $q->where($q->getModel()->qualifyColumn('tenant_branch_id'), $branchId);
        }
      });
    });

    /** Write: stamp the owner and refuse anything outside the branch. */
    static::creating(function (Model $model) {
      $tenant = app(CurrentTenant::class);
      $column = $model->tenantScopeColumn();

      if ($column === null && $model->tenantScopeVia() === 'user' && $model->getAttribute('user_id') === null && Auth::id()) {
        $model->setAttribute('user_id', Auth::id());
      }

      if (! $tenant->restricts()) {
        return;
      }

      if ($column === 'id') {
        throw new AuthorizationException('Only administrators can create tenant branches.');
      }

      // Never trust a branch sent by the client.
      if ($column) {
        $model->setAttribute($column, $tenant->branchId());
        return;
      }

      $relation = $model->tenantScopeVia();

      if ($relation === 'user') {
        $sameBranch = User::whereKey($model->getAttribute('user_id'))
          ->where('tenant_branch_id', $tenant->scopeBranchId())
          ->exists();

        throw_unless($sameBranch, AuthorizationException::class, 'Owner is outside your tenant branch.');
        return;
      }

      // Child record: the parent must be visible through its own (scoped) query.
      throw_unless(
        $model->{$relation}()->exists(),
        AuthorizationException::class,
        'The parent record is outside your tenant branch.'
      );
    });
  }
}