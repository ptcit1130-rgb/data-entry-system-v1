<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use App\Enums\RackStatus;
use App\Enums\ProductCode;
use App\Models\StockInItem;
use Carbon\CarbonInterface;
use App\Models\StockOutItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
  private const PERIOD_DAYS = 30;

  public function index()
  {
    $today = today();

    $onHand   = $this->onHand();
    $racks    = $this->rackTotals();
    $current  = $this->released($today->copy()->subDays(self::PERIOD_DAYS - 1), $today);
    $previous = $this->released(
      $today->copy()->subDays(self::PERIOD_DAYS * 2 - 1),
      $today->copy()->subDays(self::PERIOD_DAYS),
    );

    $groups = collect(ProductCode::cases())
      ->groupBy(fn(ProductCode $c) => $c->category())
      ->map(fn(Collection $codes, string $category) => [
        'title' => $category,
        'stats' => $codes->map(function (ProductCode $c) use ($category, $onHand, $racks, $current, $previous) {
          $cur  = (int) ($current[$c->name] ?? 0);
          $prev = (int) ($previous[$c->name] ?? 0);

          return [
            'key'     => $c->name,
            'label'   => trim(str_replace($category, '', $c->value)),
            'value'   => (int) ($onHand[$c->name] ?? 0),
            'full'    => (int) ($racks[$c->name]['full'] ?? 0),
            'partial' => (int) ($racks[$c->name]['partial'] ?? 0),
            'change'  => $prev > 0 ? round((($cur - $prev) / $prev) * 100, 1) : null,
            'hint'    => 'Boxes released, last ' . self::PERIOD_DAYS . ' days vs the previous ' . self::PERIOD_DAYS,
          ];
        })->values()->all(),
      ])
      ->values()
      ->all();

    return Inertia::render('dashboard', [
      'groups'   => $groups,
      'timeline' => $this->timeline(),
    ]);
  }

  /**
   * Boxes currently on hand per product code (posted stock-ins only).
   *
   * @return Collection<string, int>
   */
  private function onHand(): Collection
  {
    return StockInItem::query()
      ->join('product_items', 'product_items.id', '=', 'stock_in_items.product_item_id')
      ->join('stock_ins', 'stock_ins.id', '=', 'stock_in_items.stock_in_id')
      ->where('stock_ins.commit', 'Posted')
      ->groupBy('product_items.product_code')
      ->selectRaw('product_items.product_code as code, SUM(stock_in_items.total_boxes) as boxes')
      ->pluck('boxes', 'code');
  }

  /**
   * Boxes released per product code between two dates (inclusive).
   *
   * @return Collection<string, int>
   */
  private function released(CarbonInterface $from, CarbonInterface $to): Collection
  {
    return StockOutItem::query()
      ->join('stock_outs', 'stock_outs.id', '=', 'stock_out_items.stock_out_id')
      ->join('stock_in_items', 'stock_in_items.id', '=', 'stock_out_items.stock_in_item_id')
      ->join('product_items', 'product_items.id', '=', 'stock_in_items.product_item_id')
      ->whereBetween('stock_outs.date_released', [$from->toDateString(), $to->toDateString()])
      ->groupBy('product_items.product_code')
      ->selectRaw('product_items.product_code as code, SUM(stock_out_items.total_boxes) as boxes')
      ->pluck('boxes', 'code');
  }

  /**
   * Received vs released boxes per category, bucketed by day / month / year.
   *
   * @return array<string, array<int, array{label: string, in: array<string,int>, out: array<string,int>}>>
   */
  private function timeline(): array
  {
    $codeToCategory = collect(ProductCode::cases())
      ->mapWithKeys(fn(ProductCode $c) => [$c->name => $c->category()]);

    $zero = $codeToCategory->unique()->mapWithKeys(fn($cat) => [$cat => 0])->all();

    $periods = [
      'daily'   => ['count' => 30, 'key' => 'Y-m-d', 'label' => 'M j'],
      'monthly' => ['count' => 12, 'key' => 'Y-m',   'label' => "M Y"],
      'annual'  => ['count' => 5,  'key' => 'Y',     'label' => 'Y'],
    ];

    $buckets = [];
    foreach ($periods as $name => $p) {
      for ($i = $p['count'] - 1; $i >= 0; $i--) {
        $d = match ($name) {
          'daily'   => today()->subDays($i),
          'monthly' => today()->startOfMonth()->subMonths($i),
          'annual'  => today()->startOfYear()->subYears($i),
        };

        $buckets[$name][$d->format($p['key'])] = [
          'label' => $d->format($p['label']),
          'in'    => $zero,
          'out'   => $zero,
        ];
      }
    }

    $from = today()->startOfYear()->subYears(4)->toDateString();

    foreach (['in' => $this->receivedRows($from), 'out' => $this->releasedRows($from)] as $direction => $rows) {
      foreach ($rows as $row) {
        $category = $codeToCategory[$row->code] ?? null;
        if (! $category) {
          continue;
        }

        $date = Carbon::parse($row->moved_on);

        foreach ($periods as $name => $p) {
          $key = $date->format($p['key']);
          if (isset($buckets[$name][$key])) {
            $buckets[$name][$key][$direction][$category] += (int) $row->boxes;
          }
        }
      }
    }

    return array_map(fn($b) => array_values($b), $buckets);
  }

  /**
   * Boxes received per date and product code. Stock-outs reduce total_boxes,
   * so the original quantity is total_boxes + everything already released.
   */
  private function receivedRows(string $from): Collection
  {
    $releasedPerBatch = StockOutItem::query()
      ->selectRaw('stock_in_item_id, SUM(total_boxes) as released')
      ->groupBy('stock_in_item_id');

    return StockInItem::query()
      ->join('product_items', 'product_items.id', '=', 'stock_in_items.product_item_id')
      ->join('stock_ins', 'stock_ins.id', '=', 'stock_in_items.stock_in_id')
      ->leftJoinSub($releasedPerBatch, 'r', 'r.stock_in_item_id', '=', 'stock_in_items.id')
      ->where('stock_ins.commit', 'Posted')
      ->where('stock_ins.recieved', '>=', $from)
      ->groupBy('stock_ins.recieved', 'product_items.product_code')
      ->selectRaw('stock_ins.recieved as moved_on, product_items.product_code as code, SUM(stock_in_items.total_boxes + COALESCE(r.released, 0)) as boxes')
      ->get();
  }

  /**
   * Boxes released per date and product code.
   */
  private function releasedRows(string $from): Collection
  {
    return StockOutItem::query()
      ->join('stock_outs', 'stock_outs.id', '=', 'stock_out_items.stock_out_id')
      ->join('stock_in_items', 'stock_in_items.id', '=', 'stock_out_items.stock_in_item_id')
      ->join('product_items', 'product_items.id', '=', 'stock_in_items.product_item_id')
      ->where('stock_outs.date_released', '>=', $from)
      ->groupBy('stock_outs.date_released', 'product_items.product_code')
      ->selectRaw('stock_outs.date_released as moved_on, product_items.product_code as code, SUM(stock_out_items.total_boxes) as boxes')
      ->get();
  }

  /**
   * Boxes in Full and Partial racks per product code (posted stock-ins only).
   * Racks live in the total_box_distributes JSON column, so this is summed in PHP.
   *
   * @return Collection<string, array{full: int, partial: int}>
   */
  private function rackTotals(): Collection
  {
    return StockInItem::query()
      ->with('productItem:id,product_code')
      ->whereNotNull('total_box_distributes')
      ->whereHas('stockIn', fn($q) => $q->where('commit', 'Posted'))
      ->get(['id', 'product_item_id', 'total_box_distributes'])
      ->groupBy(fn(StockInItem $i) => $i->productItem->product_code)
      ->map(function (Collection $items) {
        $racks = $items->flatMap(fn(StockInItem $i) => $i->total_box_distributes ?? []);

        return [
          'full'    => (int) $racks->where('status', RackStatus::Full->value)->sum('boxes'),
          'partial' => (int) $racks->where('status', RackStatus::Partial->value)->sum('boxes'),
        ];
      });
  }
}
