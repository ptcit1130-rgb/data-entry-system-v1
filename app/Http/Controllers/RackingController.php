<?php

namespace App\Http\Controllers;

use App\Models\ProductCategory;
use App\Models\StockInItem;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Inertia\Inertia;

class RackingController extends Controller
{
  private const CRITICAL_DAYS = 60;
  private const MID_DAYS      = 120;

  private const SHARED_LAYOUTS = [
    ['150ml', '250ml'],
  ];

  public function index(Request $request)
  {
    $layouts = $this->layouts();
    $current = collect($layouts)->firstWhere('key', $request->query('layout')) ?? ($layouts[0] ?? null);

    $racks = $current ? $this->racks($current['skus']) : collect();

    return Inertia::render('racking/page', [
      'layouts' => $layouts,
      'layout'  => $current,
      'racks'   => $racks,
    ]);
  }

  /**
   * One entry per physical layout (shared SKUs are merged).
   */
  private function layouts(): array
  {
    $skus   = ProductCategory::query()->distinct()->orderBy('sku')->pluck('sku')->all();
    $result = [];
    $used   = [];

    foreach (self::SHARED_LAYOUTS as $group) {
      $found = array_values(array_intersect($group, $skus));
      if ($found) {
        $result[] = ['key' => implode('-', $found), 'label' => implode(' / ', $found), 'skus' => $found];
        $used     = [...$used, ...$found];
      }
    }

    foreach (array_diff($skus, $used) as $sku) {
      $result[] = ['key' => $sku, 'label' => $sku, 'skus' => [$sku]];
    }

    return $result;
  }

  private function racks(array $skus)
  {
    return StockInItem::query()
      ->with([
        'productItem:id,uuid,product_code,description',
        'stockIn:id,uuid,transaction_number',
      ])
      ->whereNotNull('total_box_distributes')
      ->whereHas('stockIn', fn($q) => $q->where('commit', 'Posted'))
      ->whereHas('productItem.productCategory', fn($q) => $q->whereIn('sku', $skus))
      ->get()
      ->flatMap(fn(StockInItem $i) => collect($i->total_box_distributes)->map(fn($rack) => [
        ...$rack,
        'description'        => $i->productItem->description,
        'product_item_uuid'  => $i->productItem->uuid,
        'stock_in_item_uuid' => $i->uuid,
        'stock_in_uuid'      => $i->stockIn->uuid,
        'transaction_number' => $i->stockIn->transaction_number,
        'expiration'         => $i->expiration->toDateString(),
        'days_left'          => $this->daysLeft($i->expiration),
        'tier'               => $this->tier($i->expiration),
      ]))
      ->values();
  }

  private function daysLeft(CarbonInterface $expiration): int
  {
    return (int) now()->startOfDay()->diffInDays($expiration->startOfDay(), false);
  }

  private function tier(CarbonInterface $expiration): string
  {
    $days = $this->daysLeft($expiration);

    return match (true) {
      $days <= self::CRITICAL_DAYS => 'critical',
      $days <= self::MID_DAYS      => 'mid',
      default                      => 'far',
    };
  }
}