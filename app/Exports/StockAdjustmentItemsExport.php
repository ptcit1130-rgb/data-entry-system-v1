<?php

namespace App\Exports;

use App\Models\StockAdjustment;
use Illuminate\Support\Collection;

class StockAdjustmentItemsExport extends SlipReportExport
{
  public function __construct(
    private StockAdjustment $adjustment,
    private string $preparedBy,
  ) {}

  protected function sheetTitle(): string
  {
    return 'Adjustment Slip';
  }

  protected function subtitle(): string
  {
    return 'FINISHED PRODUCT STOCK ADJUSTMENT SLIP (FULL GOODS)';
  }

  protected function leadHeadings(): array
  {
    return ['Withdrawal Slip No.', 'Replaced from (Ts no.)'];
  }

  protected function leadWidths(): array
  {
    return [18, 16];
  }

  protected function typeHeading(): string
  {
    return 'Status';
  }

  protected function info(Collection $rows): array
  {
    $status = $this->adjustment->status;
    $status = $status instanceof \BackedEnum ? $status->value : (string) $status;

    return [
      ['DATE', $this->adjustment->date?->format('d/m/Y'), 'Ts No.', $this->adjustment->transaction_number],
      ['WITHDRAWAL SLIP', $this->adjustment->widrawal_slip, 'ITEMS:', $rows->count()],
      ['REMARKS', $this->adjustment->remarks, 'STATUS:', $status],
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
    return $this->adjustment->items()
      ->with([
        'stockOutItem.stockOut',
        'stockInItem.stockIn',
        'stockInItem.productItem.productCategory',
      ])
      ->get()
      ->map(function ($item) {
        $batch    = $item->stockInItem;
        $category = $batch?->productItem?->productCategory;
        $number   = (string) $item->rack_number;
        $butal    = str_starts_with($number, 'P');
        $status   = $item->status instanceof \BackedEnum ? $item->status->value : (string) $item->status;

        return [
          'lead' => [
            $item->stockOutItem?->stockOut?->widrawal_slip_number,
            $batch?->stockIn?->transaction_number,
          ],
          'tagging'  => $this->cleanTag($item->tagging),
          'rack'     => $number,
          'code'     => $item->product_code,
          'sku'      => (string) ($category?->sku ?? ''),
          'pallets'  => $butal ? 'Butal' : 1,
          'stacking' => $butal || ! $category ? null : (int) $category->stacking,
          'boxes'    => (int) $item->box_adjustment,
          'mfg'      => $batch?->manufactured,
          'exp'      => $item->expiration,
          'type'     => $status,
          'sort'     => $this->sortKey($number),
          'ref'      => $item->stock_adjustment_id,
        ];
      })
      ->sortBy('sort')
      ->values();
  }
}
