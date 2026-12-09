<?php

namespace App\Http\Middleware;

use App\Enums\TenantBranchStatus;
use App\Support\CurrentTenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureTenantBranch
{
  public function handle(Request $request, Closure $next)
  {
    $user = $request->user();

    if ($user) {
      $tenant = app(CurrentTenant::class);

      if ($tenant->restricts()) {
        $branch = $user->tenantBranch;   // scoped to the user's own branch

        $valid = $branch && $branch->status === TenantBranchStatus::Active;

        if (! $valid) {
          Auth::guard('web')->logout();
          $request->session()->invalidate();
          $request->session()->regenerateToken();

          return redirect()->route('login')->withErrors([
            'email' => __('Your account is not assigned to an active tenant branch.'),
          ]);
        }
      }
    }

    return $next($request);
  }
}