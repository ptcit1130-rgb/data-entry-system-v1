<?php

use App\Enums\StockBadOrderStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('stock_bad_orders', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();

            $table->foreignId('stock_adjustment_item_id')
                ->unique()
                ->constrained('stock_adjustment_items')
                ->cascadeOnDelete();

            $table->string('product_code');
            $table->string('box_damaged');
            $table->string('expiration');
            $table->string('status')
                ->default(StockBadOrderStatus::Active->value)
                ->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_bad_orders');
    }
};
