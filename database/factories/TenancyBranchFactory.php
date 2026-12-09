<?php

namespace Database\Factories;

use App\Enums\TenantBranchStatus;
use App\Models\TenantBranch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenantBranch>
 */
class TenancyBranchFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_name'    => fake()->unique()->company(),
            'barangay'       => 'Brgy. ' . fake()->lastName(),
            'street_address' => fake()->streetAddress(),
            'city'           => fake()->city(),
            'province'       => fake()->state(),
            'status'         => TenantBranchStatus::Active->value,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn() => [
            'status' => TenantBranchStatus::Inactive->value,
        ]);
    }
}
