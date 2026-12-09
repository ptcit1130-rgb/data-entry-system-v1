<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

abstract class RackReportExport implements
  FromCollection,
  WithHeadings,
  WithMapping,
  WithStyles,
  WithColumnFormatting,
  ShouldAutoSize
{
  protected const GREEN_DARK = '217346';

  /** Rack numbers starting with "P" are partial pallets (Butal). */
  protected function isButal(string $rack): bool
  {
    return str_starts_with($rack, 'P');
  }

  protected function sortKey(string $rack): string
  {
    return sprintf('%d%05d%s', $this->isButal($rack) ? 1 : 0, (int) preg_replace('/\D/', '', $rack), $rack);
  }

  protected function cleanTag(?string $tag): string
  {
    $tag = trim((string) $tag);

    return $tag === '-' ? '' : $tag;
  }

  public function styles(Worksheet $sheet): array
  {
    $sheet->freezePane('A2');

    return [
      1 => [
        'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
        'fill'      => ['fillType' => 'solid', 'startColor' => ['rgb' => self::GREEN_DARK]],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
      ],
    ];
  }

  abstract public function collection(): Collection;
}