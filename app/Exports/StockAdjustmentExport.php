<?php

namespace App\Exports;

use App\Models\StockAdjustment;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class StockAdjustmentExport extends SlipReportExport
{
  public function __construct(
    private string $from,
    private string $to,
    private ?int $onlyUserId,
    private string $preparedBy,
  ) {}

  protected function sheetTitle(): string
  {
    return 'Stock Adjustment';
  }

  protected function subtitle(): string
  {
    return 'FINISHED PRODUCT STOCK ADJUSTMENT REPORT (FULL GOODS)';
  }

  protected function leadHeadings(): array
  {
    return ['Date', 'Ts No. (Adjustment)', 'Adjustment Slip', 'Withdrawal Slip No.', 'Replaced from (Ts no.)'];
  }

  protected function leadWidths(): array
  {
    return [15, 18, 18, 18, 16];
  }

  protected function leadDateIndexes(): array
  {
    return [0];
  }

  protected function typeHeading(): string
  {
    return 'Status';
  }

  protected function info(Collection $rows): array
  {
    return [
      ['REPORT', 'Stock adjustment', 'FROM:', Carbon::parse($this->from)->format('d/m/Y')],
      ['ADJUSTMENTS', $rows->pluck('ref')->unique()->count(), 'TO:', Carbon::parse($this->to)->format('d/m/Y')],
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
    return StockAdjustment::query()
      ->with([
        'items.stockOutItem.stockOut',
        'items.stockInItem.stockIn',
        'items.stockInItem.productItem.productCategory',
      ])
      ->whereBetween('date', [$this->from, $this->to])
      ->when($this->onlyUserId, fn($q) => $q->where('user_id', $this->onlyUserId))
      ->orderBy('date')
      ->orderBy('id')
      ->get()
      ->flatMap(function (StockAdjustment $adj) {
        return $adj->items
          ->map(function ($item) use ($adj) {
            $batch    = $item->stockInItem;
            $category = $batch?->productItem?->productCategory;
            $number   = (string) $item->rack_number;
            $butal    = str_starts_with($number, 'P');
            $status   = $item->status instanceof \BackedEnum ? $item->status->value : (string) $item->status;

            return [
              'lead' => [
                Date::dateTimeToExcel($adj->date),
                $adj->transaction_number,
                $adj->widrawal_slip,
                $item->stockOutItem?->stockOut?->widrawal_slip_number,
                $batch?->stockIn?->transaction_number,
              ],
              'ref'      => $adj->id,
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
            ];
          })
          ->sortBy('sort');
      })
      ->values();
  }
}