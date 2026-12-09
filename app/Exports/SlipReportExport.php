<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Slip template with extra "lead" columns placed BEFORE Tagging No.
 * Each row from rows() needs: lead[], tagging, rack, code, sku, pallets,
 * stacking, boxes, mfg, exp, type, sort, ref.
 */
abstract class SlipReportExport implements Export, WithColumnWidths, WithEvents, WithTitle
{
  protected const SKUS        = ['150ml', '200ml', '250ml', '275ml'];
  protected const REVIEWED_BY = 'Andrei Marlowee L. Balmores';
  protected const GREEN_DARK  = '217346';
  protected const GREEN_BLOCK = '70AD47';
  protected const GREEN_SIDE  = 'C6EFCE';

  public function array(): array
  {
    return [];
  }

  protected function typeHeading(): string
  {
    return 'Transaction Type';
  }

  abstract protected function sheetTitle(): string;
  abstract protected function subtitle(): string;
  /** @return array<int, array{0:string,1:mixed,2:string,3:mixed}> exactly 3 rows */
  abstract protected function info(Collection $rows): array;
  abstract protected function leadHeadings(): array;
  abstract protected function leadWidths(): array;
  /** @return array<int, array{0:string,1:?string,2:string}> exactly 5: label, name, role */
  abstract protected function signatures(): array;
  abstract protected function rows(): Collection;

  /** Indexes (0-based) of lead columns that hold Excel dates. */
  protected function leadDateIndexes(): array
  {
    return [];
  }

  protected function sortKey(string $rack): string
  {
    $butal = str_starts_with($rack, 'P');

    return sprintf('%d%05d%s', $butal ? 1 : 0, (int) preg_replace('/\D/', '', $rack), $rack);
  }

  protected function cleanTag(?string $tag): string
  {
    $tag = trim((string) $tag);

    return $tag === '-' ? '' : $tag;
  }

  public function title(): string
  {
    return $this->sheetTitle();
  }

  public function columnWidths(): array
  {
    $widths = array_merge($this->leadWidths(), [15, 24, 11, 10, 11, 12, 12, 12, 13, 18]);
    // base columns: Tagging, Racking, Code, SKU, Pallets, Stacking, Boxes, Mfg, Exp, Type
    $out = [];

    foreach ($widths as $i => $w) {
      $out[Coordinate::stringFromColumnIndex($i + 1)] = $w;
    }

    return $out;
  }

  public function registerEvents(): array
  {
    return [
      AfterSheet::class => fn(AfterSheet $event) => $this->build($event->sheet->getDelegate()),
    ];
  }

  private function col(int $i): string
  {
    return Coordinate::stringFromColumnIndex($i);
  }

  private function build(Worksheet $ws): void
  {
    $rows = $this->rows();
    $lead = count($this->leadHeadings());
    $n    = $lead + 10;
    $last = $this->col($n);
    $rl   = $this->col($n - 1);   // right label column

    $ws->setShowGridlines(false);

    /* ---------- Title ---------- */
    $ws->setCellValue('A1', 'PTC FOODSPHERE ASIA CORPORATION');
    $ws->setCellValue('A2', $this->subtitle());
    $ws->getStyle('A1')->getFont()->setBold(true)->setSize(14);
    $ws->getStyle('A2')->getFont()->setBold(true)->setSize(9);
    $ws->getStyle("A1:{$last}1")->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::GREEN_DARK);
    $ws->getStyle("{$last}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::GREEN_BLOCK);

    /* ---------- Info block ---------- */
    foreach ($this->info($rows) as $k => [$label, $value, $rightLabel, $rightValue]) {
      $r = 4 + $k;
      $ws->setCellValue("A{$r}", $label);
      $ws->setCellValue("B{$r}", $value);
      $ws->setCellValue("{$rl}{$r}", $rightLabel);
      $ws->setCellValue("{$last}{$r}", $rightValue);
    }

    $ws->getStyle('A4:A6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $ws->getStyle('B4:B6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
    $ws->getStyle('B4:B6')->getFont()->setBold(true);
    $ws->getStyle("{$rl}4:{$rl}6")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    $ws->getStyle("{$last}4:{$last}6")->getFont()->setBold(true);
    $ws->getStyle("{$last}4:{$last}6")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $ws->getStyle("{$last}4:{$last}6")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

    /* ---------- Table header ---------- */
    $headings = array_merge($this->leadHeadings(), [
      'Tagging No.',
      'Racking',
      "Product\nCode",
      'SKU',
      "# of\nPallets",
      'Stacking',
      'Total Boxes',
      'Mfg. Date',
      "Expiration\nDate",
      $this->typeHeading(),
    ]);
    $ws->fromArray($headings, null, 'A8');
    $ws->getRowDimension(8)->setRowHeight(34);
    $ws->getStyle("A8:{$last}8")->applyFromArray([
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
      $ws->fromArray(array_merge($row['lead'], [
        $row['tagging'],
        $row['rack'],
        $row['code'],
        $row['sku'],
        $row['pallets'],
        $row['stacking'],
        $row['boxes'],
      ]), null, "A{$r}");

      $ws->setCellValue($this->col($lead + 8) . $r, $row['mfg'] ? Date::dateTimeToExcel($row['mfg']) : null);
      $ws->setCellValue($this->col($lead + 9) . $r, $row['exp'] ? Date::dateTimeToExcel($row['exp']) : null);
      $ws->setCellValue($this->col($lead + 10) . $r, $row['type']);
      $r++;
    }

    $end = $r - 1;

    if ($end >= 9) {
      $ws->getStyle("A9:{$last}{$end}")->applyFromArray([
        'alignment' => [
          'horizontal' => Alignment::HORIZONTAL_CENTER,
          'vertical'   => Alignment::VERTICAL_CENTER,
        ],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
      ]);

      foreach ($this->leadDateIndexes() as $i) {
        $c = $this->col($i + 1);
        $ws->getStyle("{$c}9:{$c}{$end}")->getNumberFormat()->setFormatCode('dd-mmm-yy');
      }

      $ws->getStyle($this->col($lead + 8) . "9:" . $this->col($lead + 9) . $end)
        ->getNumberFormat()->setFormatCode('dd-mmm-yy');
      $ws->getStyle($this->col($lead + 6) . "9:" . $this->col($lead + 7) . $end)
        ->getNumberFormat()->setFormatCode('#,##0');
    }

    /* ---------- Totals row (thick green line above) ---------- */
    $t = $r;

    foreach ([$end => 'getBottom', $t => 'getTop'] as $line => $side) {
      $ws->getStyle("A{$line}:{$last}{$line}")->getBorders()->{$side}()
        ->setBorderStyle(Border::BORDER_THICK)->getColor()->setRGB(self::GREEN_DARK);
    }

    $perSku = $rows
      ->groupBy(fn($x) => strtolower(str_replace(' ', '', $x['sku'])))
      ->map(fn($g) => $g->sum('boxes'));

    foreach (self::SKUS as $i => $sku) {
      $labelCol = $this->col($i * 2 + 1);
      $valueCol = $this->col($i * 2 + 2);
      $sum      = (int) ($perSku[$sku] ?? 0);

      $ws->setCellValue("{$labelCol}{$t}", $sku);
      $ws->setCellValue("{$valueCol}{$t}", $sum > 0 ? $sum : '-');
      $ws->getStyle("{$valueCol}{$t}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    }

    $ws->setCellValue("{$rl}{$t}", 'TOTAL');
    $ws->setCellValue("{$last}{$t}", (int) $rows->sum('boxes'));

    $ws->getStyle("A{$t}:{$last}{$t}")->applyFromArray([
      'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
      'borders'   => [
        'left'     => ['borderStyle' => Border::BORDER_THIN],
        'right'    => ['borderStyle' => Border::BORDER_THIN],
        'bottom'   => ['borderStyle' => Border::BORDER_THIN],
        'vertical' => ['borderStyle' => Border::BORDER_THIN],
      ],
    ]);
    $ws->getStyle("B{$t}:{$last}{$t}")->getNumberFormat()->setFormatCode('#,##0');
    $ws->getStyle("{$last}{$t}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    $ws->getStyle("{$rl}{$t}:{$last}{$t}")->getFont()->setBold(true);

    /* ---------- Signatures (5 boxes spread over every column) ---------- */
    $s     = $t + 2;   // first signature row
    $from  = 1;        // first column index

    $base  = intdiv($n, 5);
    $extra = $n % 5;
    $sizes = array_map(fn($k) => $base + ($k < $extra ? 1 : 0), range(0, 4));

    foreach ($this->signatures() as $k => [$label, $name, $role]) {
      $a = $this->col($from);
      $b = $this->col($from + $sizes[$k] - 1);
      $from += $sizes[$k];

      $ws->setCellValue("{$a}{$s}", $label);
      $ws->setCellValue("{$a}" . ($s + 2), $name);
      $ws->setCellValue("{$a}" . ($s + 3), $role);

      if ($a !== $b) {
        foreach (range($s, $s + 3) as $row) {
          $ws->mergeCells("{$a}{$row}:{$b}{$row}");
        }
      }

      $ws->getStyle("{$a}{$s}:{$b}" . ($s + 3))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
      $ws->getStyle("{$a}" . ($s + 2) . ":{$b}" . ($s + 3))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
      $ws->getStyle("{$a}{$s}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
    }

    $ws->getStyle("A{$s}:{$last}{$s}")->getFont()->setSize(9);
    $ws->getRowDimension($s + 1)->setRowHeight(18);
    $ws->getRowDimension($s + 2)->setRowHeight(18);
    $ws->getStyle("A" . ($s + 3) . ":{$last}" . ($s + 3))->getFont()->setSize(9);

    /* ---------- Green side column ---------- */
    $bottom = $s + 3;
    $ws->getStyle("A3:A{$bottom}")->getFill()->setFillType(Fill::FILL_SOLID)
      ->getStartColor()->setRGB(self::GREEN_SIDE);

    /* ---------- Print setup ---------- */
    $ws->getPageSetup()
      ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
      ->setPaperSize(PageSetup::PAPERSIZE_A4)
      ->setFitToPage(true)
      ->setFitToWidth(1)
      ->setFitToHeight(0);
    $ws->getPageSetup()->setPrintArea("A1:{$last}{$bottom}");
  }
}
