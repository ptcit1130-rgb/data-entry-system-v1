<?php

use App\Enums\StockInUnpostStatus;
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
    Schema::create('stock_in_unpost_requests', function (Blueprint $table) {
      $table->id();

      $table->foreignId('stock_in_id')
        ->constrained()
        ->cascadeOnDelete();

      $table->foreignId('requested_by')
        ->constrained('users');

      $table->text('reason');
      $table->string('status')
        ->default(StockInUnpostStatus::Pending->value)  
        ->index();

      $table->foreignId('reviewed_by')
        ->nullable()
        ->constrained('users');

      $table->timestamp('reviewed_at')
        ->nullable();
      $table->timestamps();
    });
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::dropIfExists('stock_in_unpost_requests');
  }
};
