<?php

namespace App\Http\Controllers;

use App\Exports\WithdrawalSlipExport;
use App\Models\StockOut;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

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
}
