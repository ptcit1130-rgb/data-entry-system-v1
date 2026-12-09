<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use App\Enums\RackStatus;
use App\Enums\ProductCode;
use App\Models\StockInItem;
use Carbon\CarbonInterface;
use App\Models\StockOutItem;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;

class DashboardController extends Controller
{
  private const PERIOD_DAYS = 30;

  private function branchScope(Request $request): ?int
  {
    $user = $request->user();

    return $user->hasRole('super admin') ? null : ($user->tenant_branch_id ?? 0);
  }

  /**
   * Restrict a query that already joins `stock_ins`.
   *
   * @param EloquentBuilder|QueryBuilder $query
   * @return EloquentBuilder|QueryBuilder
   */
  private function scoped($query, ?int $branchId)
  {
    return $branchId === null
      ? $query
      : $query->whereIn(
        'stock_ins.user_id',
        User::select('id')->where('tenant_branch_id', $branchId)
      );
  }

  public function index(Request $request)
  {
    $scope = $this->branchScope($request);
    $today = today();

    $onHand   = $this->onHand($scope);
    $racks    = $this->rackTotals();
    $current  = $this->released($today->copy()->subDays(self::PERIOD_DAYS - 1), $today, $scope);
    $previous = $this->released(
      $today->copy()->subDays(self::PERIOD_DAYS * 2 - 1),
      $today->copy()->subDays(self::PERIOD_DAYS),
      $scope,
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
      'timeline' => $this->timeline($scope),
    ]);
  }

  private function onHand(?int $scope): Collection
  {
    return $this->scoped(
      StockInItem::query()
        ->join('product_items', 'product_items.id', '=', 'stock_in_items.product_item_id')
        ->join('stock_ins', 'stock_ins.id', '=', 'stock_in_items.stock_in_id')
        ->where('stock_ins.commit', 'Posted'),
      $scope
    )
      ->groupBy('product_items.product_code')
      ->selectRaw('product_items.product_code as code, SUM(stock_in_items.total_boxes) as boxes')
      ->pluck('boxes', 'code');
  }

  private function released(CarbonInterface $from, CarbonInterface $to, ?int $scope): Collection
  {
    return $this->scoped(
      StockOutItem::query()
        ->join('stock_outs', 'stock_outs.id', '=', 'stock_out_items.stock_out_id')
        ->join('stock_in_items', 'stock_in_items.id', '=', 'stock_out_items.stock_in_item_id')
        ->join('stock_ins', 'stock_ins.id', '=', 'stock_in_items.stock_in_id')
        ->join('product_items', 'product_items.id', '=', 'stock_in_items.product_item_id')
        ->whereBetween('stock_outs.date_released', [$from->toDateString(), $to->toDateString()]),
      $scope
    )
      ->groupBy('product_items.product_code')
      ->selectRaw('product_items.product_code as code, SUM(stock_out_items.total_boxes) as boxes')
      ->pluck('boxes', 'code');
  }

  private function timeline(?int $scope): array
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

    foreach (['in' => $this->receivedRows($from, $scope), 'out' => $this->releasedRows($from, $scope)] as $direction => $rows) {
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

  private function receivedRows(string $from, ?int $scope): Collection
  {
    $releasedPerBatch = StockOutItem::query()
      ->selectRaw('stock_in_item_id, SUM(total_boxes) as released')
      ->groupBy('stock_in_item_id');

    return $this->scoped(
      StockInItem::query()
        ->join('product_items', 'product_items.id', '=', 'stock_in_items.product_item_id')
        ->join('stock_ins', 'stock_ins.id', '=', 'stock_in_items.stock_in_id')
        ->leftJoinSub($releasedPerBatch, 'r', 'r.stock_in_item_id', '=', 'stock_in_items.id')
        ->where('stock_ins.commit', 'Posted')
        ->where('stock_ins.recieved', '>=', $from),
      $scope
    )
      ->groupBy('stock_ins.recieved', 'product_items.product_code')
      ->selectRaw('stock_ins.recieved as moved_on, product_items.product_code as code, SUM(stock_in_items.total_boxes + COALESCE(r.released, 0)) as boxes')
      ->get();
  }

  private function releasedRows(string $from, ?int $scope): Collection
  {
    return $this->scoped(
      StockOutItem::query()
        ->join('stock_outs', 'stock_outs.id', '=', 'stock_out_items.stock_out_id')
        ->join('stock_in_items', 'stock_in_items.id', '=', 'stock_out_items.stock_in_item_id')
        ->join('stock_ins', 'stock_ins.id', '=', 'stock_in_items.stock_in_id')
        ->join('product_items', 'product_items.id', '=', 'stock_in_items.product_item_id')
        ->where('stock_outs.date_released', '>=', $from),
      $scope
    )
      ->groupBy('stock_outs.date_released', 'product_items.product_code')
      ->selectRaw('stock_outs.date_released as moved_on, product_items.product_code as code, SUM(stock_out_items.total_boxes) as boxes')
      ->get();
  }

  /** Already scoped: whereHas('stockIn') applies StockIn's global scope. */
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
