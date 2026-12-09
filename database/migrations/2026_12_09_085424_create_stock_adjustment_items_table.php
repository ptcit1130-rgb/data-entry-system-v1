<?php

use App\Enums\StockAdjustmentItemStatus;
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
    Schema::create('stock_adjustment_items', function (Blueprint $table) {
      $table->id();
      $table->uuid();

      $table->foreignId('stock_adjustment_id')
        ->constrained()
        ->cascadeOnDelete();

      $table->foreignId('stock_out_item_id')
        ->constrained()
        ->cascadeOnDelete();

      $table->string('product_code');
      $table->date('expiration');
      $table->string('tagging');
      $table->string('rack_number');
      $table->string('box_adjustment');
      $table->string('status')
        ->default(StockAdjustmentItemStatus::Active->value)
        ->index();

      $table->timestamps();
    });
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::dropIfExists('stock_adjustment_items');
  }
};
