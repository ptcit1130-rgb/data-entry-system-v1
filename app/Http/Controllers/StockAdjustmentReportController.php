<?php

namespace App\Http\Controllers;

use App\Exports\StockAdjustmentExport;
use App\Exports\StockAdjustmentItemsExport;
use App\Models\StockAdjustment;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StockAdjustmentReportController extends Controller
{
  /** Date range export (same visibility rule as StockAdjustmentController@index). */
  public function download(Request $request): BinaryFileResponse
  {
    $data = $request->validate([
      'from' => ['required', 'date_format:Y-m-d'],
      'to'   => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
    ]);

    $user     = $request->user();
    $onlyUser = $user->hasAnyRole(['audit', 'admin']) ? null : $user->id;

    return Excel::download(
      new StockAdjustmentExport($data['from'], $data['to'], $onlyUser, $user->name),
      "stock-adjustment-{$data['from']}-to-{$data['to']}.xlsx",
    );
  }

  /** One adjustment slip with all of its items. */
  public function itemsExport(Request $request, StockAdjustment $stockAdjustment): BinaryFileResponse
  {
    $user = $request->user();

    abort_unless(
      $user->hasAnyRole(['audit', 'admin']) || $stockAdjustment->user_id === $user->id,
      403
    );

    $name = Str::slug((string) $stockAdjustment->transaction_number) ?: $stockAdjustment->uuid;

    return Excel::download(
      new StockAdjustmentItemsExport($stockAdjustment, $user->name),
      "stock-adjustment-items-{$name}.xlsx",
    );
  }
}