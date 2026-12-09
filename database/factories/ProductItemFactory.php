<?php

namespace Database\Factories;

use App\Enums\ProductCode;
use App\Enums\ProductItemStatus;
use App\Models\ProductCategory;
use App\Models\ProductItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductItem>
 */
class ProductItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $code = fake()->randomElement(ProductCode::cases());

        return [
            'product_category_id' => ProductCategory::factory(),
            'product_code'        => $code->name,
            'description'         => $code->value,
            'status'              => ProductItemStatus::Active,
        ];
    }
}
