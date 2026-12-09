<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\Models\Permission;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (['SA', 'admin', 'audit', 'IC', 'WH'] as $key) {
            $entries = config("platform.$key");

            if (isset($entries['role'])) $entries = [$entries];

            collect($entries)
                ->pluck('role')
                ->unique()
                ->each(function ($roleName) use ($key) {
                    $role = Role::firstOrCreate(['name' => $roleName]);

                    if ($key === 'SA') {
                        $role->givePermissionTo(
                            Permission::firstOrCreate(['name' => 'branches.access-all'])
                        );
                    }
                });
        }
    }
}
