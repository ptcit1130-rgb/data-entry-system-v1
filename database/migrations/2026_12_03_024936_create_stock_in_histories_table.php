<?php

use App\Enums\StockInStatus;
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
        Schema::create('stock_in_histories', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();

            $table->foreignId('stock_in_id')
                ->constrained()
                ->cascadeOnDelete();
                
            $table->foreignId('user_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('event')
                ->default(StockInStatus::Posted->value)
                ->index();
            $table->json('snapshot');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_in_histories');
    }
};
