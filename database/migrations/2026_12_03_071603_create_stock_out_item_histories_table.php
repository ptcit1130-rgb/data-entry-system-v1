<?php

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
        Schema::create('stock_out_item_histories', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();

            $table->foreignId('stock_out_history_id')->constrained()->cascadeOnDelete();

            $table->foreignId('stock_out_item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('stock_in_item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_item_id')->nullable()->constrained()->nullOnDelete();

            $table->string('tagging')->nullable();
            $table->unsignedInteger('total_boxes');
            $table->json('total_box_distributes')->nullable(); // racks released
            $table->date('expiration')->nullable();            // from the stock-in item
            $table->string('status');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_out_item_histories');
    }
};
