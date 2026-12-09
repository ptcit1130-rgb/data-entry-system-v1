<?php

namespace Database\Seeders;

use App\Models\TenantBranch;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['SA', 'admin', 'audit', 'IC', 'WH'] as $key) {
            $entries = config("platform.$key");

            if (isset($entries['email'])) $entries = [$entries];

            foreach ($entries as $config) {
                $branchId = $config['branch']
                    ? TenantBranch::where('tenant_name', $config['branch'])
                    ->firstOrFail()
                    ->id : null;

                $user = User::firstOrCreate(
                    ['email' => $config['email']],
                    [
                        'name'     => $config['name'],
                        'password' => Hash::make($config['password']),
                    ]
                );

                $user->forceFill([
                    'tenant_branch_id'  => $branchId,
                    'email_verified_at' => now(),
                ])->save();

                $user->syncRoles($config['role']);
            }
        }
    }
}
