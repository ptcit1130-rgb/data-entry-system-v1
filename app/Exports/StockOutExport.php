<?php

namespace App\Exports;

use App\Models\StockOut;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class StockOutExport extends SlipReportExport
{
  public function __construct(
    private string $from,
    private string $to,
    private string $preparedBy,
  ) {}

  protected function sheetTitle(): string
  {
    return 'Stock Out';
  }

  protected function subtitle(): string
  {
    return 'FINISHED PRODUCT WITHDRAWAL REPORT (FULL GOODS)';
  }

  protected function leadHeadings(): array
  {
    return ['Date Released', 'Distributor', 'Withdrawal Slip No.', 'Return Slip No.', 'Delivery Slip No.'];
  }

  protected function leadWidths(): array
  {
    return [15, 24, 18, 16, 16];
  }

  protected function leadDateIndexes(): array
  {
    return [0];
  }

  protected function info(Collection $rows): array
  {
    return [
      ['REPORT', 'Stock out', 'FROM:', Carbon::parse($this->from)->format('d/m/Y')],
      ['SLIPS', $rows->pluck('ref')->unique()->count(), 'TO:', Carbon::parse($this->to)->format('d/m/Y')],
      ['PREPARED ON', now()->format('d/m/Y'), 'BOXES:', (int) $rows->sum('boxes')],
    ];
  }

  protected function signatures(): array
  {
    return [
      ['Prepared by:',            $this->preparedBy, 'Inventory Controller'],
      ['Reviewed & Verified By:', self::REVIEWED_BY, 'Warehouse Officer/ Supervisor'],
      ['Authorized by:',          null,              'Checker / Audit Officer'],
      ['Released by:',            null,              'Warehouseman'],
      ['Received by:',            null,              'Trucker/Client/Employee'],
    ];
  }

  protected function rows(): Collection
  {
    return StockOut::query()
      ->with(['branchLocation.businessPartner', 'stockOutItems.stockInItem.productItem.productCategory'])
      ->whereBetween('date_released', [$this->from, $this->to])
      ->orderBy('date_released')
      ->orderBy('id')
      ->get()
      ->flatMap(function (StockOut $out) {
        $type = $out->transaction_type_out;
        $type = $type instanceof \BackedEnum ? $type->value : (string) $type;

        $lead = [
          Date::dateTimeToExcel($out->date_released),
          $out->branchLocation?->businessPartner?->brand_name,
          $out->widrawal_slip_number,
          $out->return_slip_number,
          $out->delivery_slip_number,
        ];

        return $out->stockOutItems
          ->flatMap(function ($item) use ($out, $lead, $type) {
            $batch    = $item->stockInItem;
            $category = $batch->productItem->productCategory;

            return collect($item->total_box_distributes ?? [])->map(function ($rack) use ($out, $lead, $batch, $category, $type) {
              $number = (string) $rack['rack_number'];
              $butal  = str_starts_with($number, 'P');

              return [
                'lead'     => $lead,
                'ref'      => $out->id,
                'tagging'  => $this->cleanTag($rack['tagging'] ?? ''),
                'rack'     => $number,
                'code'     => $rack['product_code'],
                'sku'      => $category->sku,
                'pallets'  => $butal ? 'Butal' : 1,
                'stacking' => $butal ? null : (int) $category->stacking,
                'boxes'    => (int) $rack['boxes'],
                'mfg'      => $batch->manufactured,
                'exp'      => $batch->expiration,
                'type'     => $type,
                'sort'     => $this->sortKey($number),
              ];
            });
          })
          ->sortBy('sort');
      })
      ->values();
  }
}
