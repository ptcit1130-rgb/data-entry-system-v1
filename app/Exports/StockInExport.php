<?php

namespace App\Exports;

use App\Models\StockIn;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class StockInExport extends RackReportExport
{
  public function __construct(
    private string $from,
    private string $to,
    private ?string $transactionType = null,
    private ?int $onlyUserId = null,   // null = see everything
  ) {}

  public function collection(): Collection
  {
    return StockIn::query()
      ->with('stockInItems.productItem.productCategory')
      ->whereBetween('recieved', [$this->from, $this->to])
      ->when($this->transactionType, fn($q) => $q->where('transaction_type_in', $this->transactionType))
      ->when($this->onlyUserId, fn($q) => $q->where('user_id', $this->onlyUserId))
      ->orderBy('recieved')
      ->orderBy('id')
      ->get()
      ->flatMap(function (StockIn $in) {
        return $in->stockInItems->flatMap(function ($item) use ($in) {
          $category = $item->productItem->productCategory;
          $stacking = (int) $category->stacking;
          $racks    = collect($item->total_box_distributes ?? []);

          $rows = $racks->map(function ($rack) use ($in, $item, $category, $stacking) {
            $number = (string) $rack['rack_number'];
            $butal  = $this->isButal($number);

            return [
              'received' => $in->recieved,
              'ts'       => $in->transaction_number,
              'source'   => $in->source,
              'type'     => $in->transaction_type_in,
              'tagging'  => $this->cleanTag($rack['tagging'] ?? $item->tagging),
              'rack'     => $number,
              'code'     => $rack['product_code'],
              'sku'      => $category->sku,
              'pallets'  => $butal ? 'Butal' : 1,
              'stacking' => $butal ? null : $stacking,
              'boxes'    => (int) $rack['boxes'],
              'mfg'      => $item->manufactured,
              'exp'      => $item->expiration,
              'sort'     => $this->sortKey($number),
            ];
          })->sortBy('sort');

          // boxes that are not racked yet still belong in the report
          $unracked = (int) $item->total_boxes - (int) $racks->sum('boxes');

          if ($unracked > 0) {
            $rows->push([
              'received' => $in->recieved,
              'ts'       => $in->transaction_number,
              'source'   => $in->source,
              'type'     => $in->transaction_type_in,
              'tagging'  => $this->cleanTag($item->tagging),
              'rack'     => '—',
              'code'     => $item->productItem->product_code,
              'sku'      => $category->sku,
              'pallets'  => '',
              'stacking' => $stacking,
              'boxes'    => $unracked,
              'mfg'      => $item->manufactured,
              'exp'      => $item->expiration,
              'sort'     => '9',
            ]);
          }

          return $rows;
        });
      })
      ->values();
  }

  public function headings(): array
  {
    return [
      'Date Received',
      'Transaction No. (Ts no.)',
      'Source',
      'Transaction Type In',
      'Tagging No.',
      'Racking',
      'Product Code',
      'SKU',
      '# of Pallets',
      'Stacking',
      'Total Boxes',
      'Mfg. Date',
      'Expiration Date',
    ];
  }

  /**
   * @param array<string, mixed> $row
   */
  public function map($row): array
  {
    return [
      Date::dateTimeToExcel($row['received']),
      $row['ts'],
      $row['source'],
      $row['type'],
      $row['tagging'],
      $row['rack'],
      $row['code'],
      $row['sku'],
      $row['pallets'],
      $row['stacking'],
      $row['boxes'],
      Date::dateTimeToExcel($row['mfg']),
      Date::dateTimeToExcel($row['exp']),
    ];
  }

  public function columnFormats(): array
  {
    return [
      'A' => 'dd-mmm-yy',
      'J' => NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1,
      'K' => NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1,
      'L' => 'dd-mmm-yy',
      'M' => 'dd-mmm-yy',
    ];
  }
}