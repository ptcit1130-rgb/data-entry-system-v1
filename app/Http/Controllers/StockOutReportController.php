<?php

namespace App\Http\Controllers;

use App\Exports\WithdrawalSlipExport;
use App\Models\StockOut;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use App\Exports\StockOutExport;

class StockOutReportController extends Controller
{
  public function withdrawalSlip(Request $request, StockOut $stockOut): BinaryFileResponse
  {
    $stockOut->load([
      'branchLocation.businessPartner',
      'stockOutItems.stockInItem.productItem.productCategory',
    ]);

    $name = Str::slug($stockOut->widrawal_slip_number) ?: $stockOut->uuid;

    return Excel::download(
      new WithdrawalSlipExport($stockOut, $request->user()->name),
      "withdrawal-slip-{$name}.xlsx",
    );
  }

  public function download(Request $request): BinaryFileResponse
  {
    $data = $request->validate([
      'from' => ['required', 'date_format:Y-m-d'],
      'to'   => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
    ]);

    return Excel::download(
      new StockOutExport($data['from'], $data['to'], $request->user()->name),
      "stock-out-{$data['from']}-to-{$data['to']}.xlsx",
    );
  }
}
