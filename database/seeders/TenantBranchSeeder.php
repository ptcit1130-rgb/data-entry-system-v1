<?php

namespace Database\Seeders;

use App\Models\TenantBranch;
use Illuminate\Database\Seeder;

class TenantBranchSeeder extends Seeder
{
    public function run(): void
    {
        TenantBranch::factory()->count(2)->sequence(
            [
                'tenant_name'    => 'Laoag Branch',
                'barangay'       => 'Brgy. 40',
                'street_address' => 'Balatong',
                'city'           => 'Laoag City',
                'province'       => 'Ilocos Norte',
            ],
            [
                'tenant_name'    => 'Villasis Branch',
                'barangay'       => 'Brgy. 22',
                'street_address' => 'Pulley',
                'city'           => 'Villasis',
                'province'       => 'Pangasinan',
            ],
        )->create();
    }
}
