<?php

namespace App\Exports;

use App\Models\StockIn;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StockInItemsExport implements Export, WithColumnWidths, WithEvents, WithTitle
{
  private const SKUS        = ['150ml', '200ml', '250ml', '275ml'];
  private const REVIEWED_BY = 'Andrei Marlowee L. Balmores';
  private const GREEN_DARK  = '217346';
  private const GREEN_BLOCK = '70AD47';
  private const GREEN_SIDE  = 'C6EFCE';

  public function array(): array
  {
    return [];
  }

  public function __construct(
    private StockIn $stockIn,
    private string $preparedBy,
  ) {}

  public function title(): string
  {
    return 'Receiving Slip';
  }

  public function columnWidths(): array
  {
    return [
      'A' => 15,
      'B' => 24,
      'C' => 11,
      'D' => 10,
      'E' => 11,
      'F' => 12,
      'G' => 12,
      'H' => 12,
      'I' => 13,
      'J' => 18,
    ];
  }

  public function registerEvents(): array
  {
    return [
      AfterSheet::class => fn(AfterSheet $event) => $this->build($event->sheet->getDelegate()),
    ];
  }

  /**
   * One row per rack of every item in this stock-in.
   * Boxes that are not racked yet still get a row so the total matches.
   */
  private function rows(): Collection
  {
    $this->stockIn->loadMissing('stockInItems.productItem.productCategory');

    $type = $this->stockIn->transaction_type_in;
    $type = $type instanceof \BackedEnum ? $type->value : (string) $type;

    return $this->stockIn->stockInItems
      ->flatMap(function ($item) use ($type) {
        $category = $item->productItem->productCategory;
        $stacking = (int) $category->stacking;
        $racks    = collect($item->total_box_distributes ?? []);

        $rows = $racks->map(function ($rack) use ($item, $category, $stacking, $type) {
          $number = (string) $rack['rack_number'];
          $butal  = str_starts_with($number, 'P');
          $tag    = trim((string) ($rack['tagging'] ?? $item->tagging ?? ''));

          return [
            'tagging'  => $tag === '-' ? '' : $tag,
            'rack'     => $number,
            'code'     => $rack['product_code'] ?? $item->productItem->product_code,
            'sku'      => $category->sku,
            'pallets'  => $butal ? 'Butal' : 1,
            'stacking' => $butal ? null : $stacking,
            'boxes'    => (int) $rack['boxes'],
            'mfg'      => $item->manufactured,
            'exp'      => $item->expiration,
            'type'     => $type,
            'sort'     => sprintf('%d%05d%s', $butal ? 1 : 0, (int) preg_replace('/\D/', '', $number), $number),
          ];
        });

        $unracked = (int) $item->total_boxes - (int) $racks->sum('boxes');

        if ($unracked > 0) {
          $tag = trim((string) $item->tagging);

          $rows->push([
            'tagging'  => $tag === '-' ? '' : $tag,
            'rack'     => '—',
            'code'     => $item->productItem->product_code,
            'sku'      => $category->sku,
            'pallets'  => '',
            'stacking' => $stacking,
            'boxes'    => $unracked,
            'mfg'      => $item->manufactured,
            'exp'      => $item->expiration,
            'type'     => $type,
            'sort'     => '9',
          ]);
        }

        return $rows;
      })
      ->sortBy('sort')
      ->values();
  }

  private function build(Worksheet $ws): void
  {
    $rows = $this->rows();

    $ws->setShowGridlines(false);

    /* ---------- Title ---------- */
    $ws->setCellValue('A1', 'PTC FOODSPHERE ASIA CORPORATION');
    $ws->setCellValue('A2', 'FINISHED PRODUCT RECEIVING SLIP (FULL GOODS)');
    $ws->getStyle('A1')
      ->getFont()
      ->setBold(true)
      ->setSize(14);
    $ws->getStyle('A2')
      ->getFont()
      ->setBold(true)
      ->setSize(9);
    $ws->getStyle('A1:J1')
      ->getBorders()
      ->getTop()
      ->setBorderStyle(Border::BORDER_THIN)
      ->getColor()
      ->setRGB(self::GREEN_DARK);
    $ws->getStyle('J1')
      ->getFill()
      ->setFillType(Fill::FILL_SOLID)
      ->getStartColor()
      ->setRGB(self::GREEN_BLOCK);

    /* ---------- Info block ---------- */
    $commit = (string) $this->stockIn->commit;

    $info = [
      4 => ['DATE RECEIVED', $this->stockIn->recieved?->format('d/m/Y'), 'Ts No.', $this->stockIn->transaction_number],
      5 => ['SOURCE', $this->stockIn->source, 'TYPE:', $this->stockIn->transaction_type_in],
      6 => ['REMARKS', $this->stockIn->remarks, 'COMMIT:', $commit],
    ];

    foreach ($info as $r => [$label, $value, $rightLabel, $rightValue]) {
      $ws->setCellValue("A{$r}", $label);
      $ws->setCellValue("B{$r}", $value);
      $ws->setCellValue("I{$r}", $rightLabel);
      $ws->setCellValue("J{$r}", $rightValue);
    }

    $ws->getStyle('A4:A6')
      ->getAlignment()
      ->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $ws->getStyle('B4:B6')
      ->getAlignment()
      ->setHorizontal(Alignment::HORIZONTAL_LEFT);
    $ws->getStyle('B5:B6')
      ->getFont()
      ->setBold(true);
    $ws->getStyle('I4:I6')
      ->getAlignment()
      ->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    $ws->getStyle('J4:J5')
      ->getFont()
      ->setBold(true);
    $ws->getStyle('J4:J6')
      ->getAlignment()
      ->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $ws->getStyle('J4:J6')
      ->getBorders()
      ->getAllBorders()
      ->setBorderStyle(Border::BORDER_THIN);

    /* ---------- Table header ---------- */
    $headings = [
      'Tagging No.',
      'Racking',
      "Product\nCode",
      'SKU',
      "# of\nPallets",
      'Stacking',
      'Total Boxes',
      'Mfg. Date',
      "Expiration\nDate",
      'Transaction Type',
    ];
    $ws->fromArray($headings, null, 'A8');
    $ws->getRowDimension(8)
      ->setRowHeight(34);
    $ws->getStyle('A8:J8')->applyFromArray([
      'font'      => ['bold' => true],
      'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical'   => Alignment::VERTICAL_CENTER,
        'wrapText'   => true,
      ],
      'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    ]);

    /* ---------- Data rows ---------- */
    $r = 9;
    foreach ($rows as $row) {
      $ws->fromArray([
        $row['tagging'],
        $row['rack'],
        $row['code'],
        $row['sku'],
        $row['pallets'],
        $row['stacking'],
        $row['boxes'],
      ], null, "A{$r}");

      $ws->setCellValue("H{$r}", Date::dateTimeToExcel($row['mfg']));
      $ws->setCellValue("I{$r}", Date::dateTimeToExcel($row['exp']));
      $ws->setCellValue("J{$r}", $row['type']);
      $r++;
    }

    $end = $r - 1;

    if ($end >= 9) {
      $ws->getStyle("A9:J{$end}")->applyFromArray([
        'alignment' => [
          'horizontal' => Alignment::HORIZONTAL_CENTER,
          'vertical'   => Alignment::VERTICAL_CENTER,
        ],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
      ]);
      $ws->getStyle("H9:I{$end}")
        ->getNumberFormat()
        ->setFormatCode('dd-mmm-yy');
      $ws->getStyle("F9:G{$end}")
        ->getNumberFormat()
        ->setFormatCode('#,##0');
    }

    /* ---------- Totals row (thick green line above) ---------- */
    $t = $r;

    foreach ([$end => 'getBottom', $t => 'getTop'] as $line => $side) {
      $ws->getStyle("A{$line}:J{$line}")->getBorders()->{$side}()
        ->setBorderStyle(Border::BORDER_THICK)->getColor()->setRGB(self::GREEN_DARK);
    }

    $perSku = $rows
      ->groupBy(fn($x) => strtolower(str_replace(' ', '', $x['sku'])))
      ->map(fn($g) => $g->sum('boxes'));

    foreach (self::SKUS as $i => $sku) {
      $labelCol = chr(65 + $i * 2);   // A, C, E, G
      $valueCol = chr(66 + $i * 2);   // B, D, F, H
      $sum      = (int) ($perSku[$sku] ?? 0);

      $ws->setCellValue("{$labelCol}{$t}", $sku);
      $ws->setCellValue("{$valueCol}{$t}", $sum > 0 ? $sum : '-');
    }

    $ws->setCellValue("I{$t}", 'TOTAL');
    $ws->setCellValue("J{$t}", (int) $rows->sum('boxes'));

    $ws->getStyle("A{$t}:J{$t}")->applyFromArray([
      'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
      'borders'   => [
        'left'     => ['borderStyle' => Border::BORDER_THIN],
        'right'    => ['borderStyle' => Border::BORDER_THIN],
        'bottom'   => ['borderStyle' => Border::BORDER_THIN],
        'vertical' => ['borderStyle' => Border::BORDER_THIN],
      ],
    ]);
    $ws->getStyle("B{$t}:J{$t}")->getNumberFormat()->setFormatCode('#,##0');
    foreach (['B', 'D', 'F', 'H', 'J'] as $col) {
      $ws->getStyle("{$col}{$t}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    }
    foreach (['H', 'I', 'J'] as $col) {
      $ws->getStyle("{$col}{$t}")->getFont()->setBold(true);
    }

    /* ---------- Signatures ---------- */
    $s = $t + 2;

    $groups = [
      ['A', 'B', 'Prepared by:',            $this->preparedBy, 'Inventory Controller'],
      ['C', 'E', 'Reviewed & Verified By:', self::REVIEWED_BY, 'Warehouse Officer/ Supervisor'],
      ['F', 'G', 'Authorized by:',          null,              'Checker / Audit Officer'],
      ['H', 'I', 'Received by:',            null,              'Warehouseman'],
      ['J', 'J', 'Delivered by:',           null,              'Trucker/Client/Employee'],
    ];

    foreach ($groups as [$from, $to, $label, $name, $role]) {
      $ws->setCellValue("{$from}{$s}", $label);
      $ws->setCellValue("{$from}" . ($s + 2), $name);
      $ws->setCellValue("{$from}" . ($s + 3), $role);

      if ($from !== $to) {
        foreach (range($s, $s + 3) as $row) {
          $ws->mergeCells("{$from}{$row}:{$to}{$row}");
        }
      }

      $ws->getStyle("{$from}{$s}:{$to}" . ($s + 3))
        ->getBorders()
        ->getAllBorders()
        ->setBorderStyle(Border::BORDER_THIN);
      $ws->getStyle("{$from}" . ($s + 2) . ":{$to}" . ($s + 3))
        ->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_CENTER);
      $ws->getStyle("{$from}{$s}")
        ->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_LEFT);
    }

    $ws->getStyle("A{$s}:J{$s}")->getFont()->setSize(9);
    $ws->getRowDimension($s + 1)->setRowHeight(18);
    $ws->getRowDimension($s + 2)->setRowHeight(18);
    $ws->getStyle("A" . ($s + 3) . ":J" . ($s + 3))->getFont()->setSize(9);

    /* ---------- Green side column ---------- */
    $last = $s + 3;
    $ws->getStyle("A3:A{$last}")->getFill()->setFillType(Fill::FILL_SOLID)
      ->getStartColor()->setRGB(self::GREEN_SIDE);

    /* ---------- Print setup ---------- */
    $ws->getPageSetup()
      ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
      ->setPaperSize(PageSetup::PAPERSIZE_A4)
      ->setFitToPage(true)
      ->setFitToWidth(1)
      ->setFitToHeight(0);
    $ws->getPageSetup()->setPrintArea("A1:J{$last}");
  }
}
