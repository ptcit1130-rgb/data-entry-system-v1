<?php

namespace App\Http\Middleware;

use App\Enums\StockInUnpostStatus;
use App\Models\StockInUnpostRequest;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user ? [
                    'id'                => $user->id,
                    'name'              => $user->name,
                    'email'             => $user->email,
                    'email_verified_at' => $user->email_verified_at,
                    'tenant_branch'     => $user->tenantBranch
                        ? ['id' => $user->tenantBranch->id, 'name' => $user->tenantBranch->tenant_name]
                        : null,
                ] : null,
                'roles'       => $user ? $user->getRoleNames()->values() : [],
                'permissions' => $user ? $user->getAllPermissions()->pluck('name') : [],
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'unpostPendingCount' => fn() => $user?->hasAnyRole(['audit', 'admin'])
                ? StockInUnpostRequest::where('status', StockInUnpostStatus::Pending->value)->count()
                : 0,
            'tenant' => [
                'branch' => $user?->tenantBranch?->only(['id', 'tenant_name']),
                'global' => app(\App\Support\CurrentTenant::class)->isGlobal(),
            ],
        ];
    }
}
