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
    Schema::table('stock_in_unpost_requests', function (Blueprint $table) {
      $table->text('review_note')->nullable()->after('reviewed_by');
    });
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::table('stock_in_unpost_requests', function (Blueprint $table) {
      $table->dropColumn('review_note');
    });
  }
};
