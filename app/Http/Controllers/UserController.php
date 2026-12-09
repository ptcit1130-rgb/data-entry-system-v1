<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\TenantBranch;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index()
    {
        $users = User::query()
            ->with([
                'tenantBranch:id,tenant_name,barangay,street_address,city,province',
                'roles:id,name',
            ])
            ->latest()
            ->get()
            ->map(fn(User $u) => [
                'id'                => $u->id,
                'name'              => $u->name,
                'email'             => $u->email,
                'email_verified_at' => $u->email_verified_at,
                'created_at'        => $u->created_at,
                'updated_at'        => $u->updated_at,
                'tenant_branch_id'  => $u->tenant_branch_id,
                'tenant_branch'     => $u->tenantBranch ? [
                    'id'               => $u->tenantBranch->id,
                    'name'             => $u->tenantBranch->tenant_name,
                    'complete_address' => $u->tenantBranch->complete_address,
                ] : null,
                'role'              => $u->roles->first()?->name,
            ]);

        return Inertia::render('account/page', [
            'users'           => $users,
            'roles'           => Role::orderBy('name')->pluck('name'),
            'tenant_branches' => TenantBranch::where('status', 'Active')
                ->orderBy('tenant_name')
                ->get()
                ->map(fn($b) => [
                    'id'               => $b->id,
                    'name'             => $b->tenant_name,
                    'complete_address' => $b->complete_address,
                ]),
        ]);
    }

    public function store(StoreUserRequest $request)
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            $user = User::create([
                'name'             => $data['name'],
                'email'            => $data['email'],
                'password'         => $data['password'],
                'tenant_branch_id' => $data['role'] === 'super admin' ? null : $data['tenant_branch_id'],
            ]);

            // Admin-created accounts are trusted, and your routes require "verified"
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->syncRoles([$data['role']]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User created successfully.')]);
        return back();
    }

    public function update(UpdateUserRequest $request, User $user)
    {
        $data = $request->validated();

        // Don't let an admin remove their own admin role
        abort_if(
            $request->user()->is($user) && $data['role'] !== 'super admin',
            422,
            'You cannot change your own super admin role.'
        );

        DB::transaction(function () use ($user, $data) {
            $payload = [
                'name'             => $data['name'],
                'email'            => $data['email'],
                'tenant_branch_id' => $data['role'] === 'super admin' ? null : ($data['tenant_branch_id'] ?? null),
            ];

            if (! empty($data['password'])) {
                $payload['password'] = $data['password'];
            }

            $user->update($payload);
            $user->syncRoles([$data['role']]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User updated successfully.')]);
        return back();
    }

    public function destroy(Request $request, User $user)
    {
        abort_if($request->user()->is($user), 422, 'You cannot delete your own account.');

        $user->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User deleted successfully.')]);
        return back();
    }
}
