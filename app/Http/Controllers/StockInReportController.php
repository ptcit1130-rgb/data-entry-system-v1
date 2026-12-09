<?php

namespace App\Http\Controllers;

use App\Exports\StockInExport;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use App\Exports\StockInItemsExport;
use App\Models\StockIn;
use Illuminate\Support\Str;

class StockInReportController extends Controller
{
    public const TYPES = ['Pull Out', 'Transfer', 'Returned Stocks', 'Rebox'];

    public function download(Request $request): BinaryFileResponse
    {
        $data = $request->validate([
            'from'                => ['required', 'date_format:Y-m-d'],
            'to'                  => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'transaction_type_in' => ['nullable', Rule::in(self::TYPES)],
        ]);

        $user = $request->user();

        // same visibility rule as StockInController@index
        $onlyUser = $user->hasAnyRole(['audit', 'admin', 'inventory controller']) ? null : $user->id;

        return Excel::download(
            new StockInExport(
                $data['from'],
                $data['to'],
                $data['transaction_type_in'] ?? null,
                $onlyUser,
                $user->name,
            ),
            "stock-in-{$data['from']}-to-{$data['to']}.xlsx",
        );
    }

    public function itemsExport(Request $request, StockIn $stockIn): BinaryFileResponse
    {
        $user = $request->user();

        // same visibility rule as StockInController@index
        abort_unless(
            $user->hasAnyRole(['audit', 'admin', 'inventory controller']) || $stockIn->user_id === $user->id,
            403
        );

        $name = Str::slug((string) $stockIn->transaction_number) ?: $stockIn->uuid;

        return Excel::download(
            new StockInItemsExport($stockIn, $user->name),
            "stock-in-items-{$name}.xlsx",
        );
    }
}
