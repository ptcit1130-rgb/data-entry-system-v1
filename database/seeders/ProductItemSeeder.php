<?php

namespace Database\Seeders;

use App\Enums\ProductCode;
use App\Enums\ProductItemStatus;
use App\Models\ProductCategory;
use App\Models\ProductItem;
use Illuminate\Database\Seeder;

class ProductItemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = ProductCategory::pluck('id', 'name');

        foreach (ProductCode::cases() as $code) 
        {
            $categoryName = $code->category();

            $categoryId = $categories[$categoryName]
                ?? throw new \RuntimeException("Product category '{$categoryName}' not found. Seed categories first.");

            ProductItem::firstOrCreate(
                ['product_code' => $code->name],
                [
                    'product_category_id' => $categoryId,
                    'description'         => $code->value,
                    'status'              => ProductItemStatus::Active,
                ]
            );
        }
    }
}
