<?php

namespace App\Http\Controllers;

use App\Enums\RackStatus;
use App\Models\ProductCategory;
use App\Models\StockInItem;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class RackingController extends Controller
{
  private const CRITICAL_DAYS = 60;
  private const MID_DAYS      = 120;
  private const RACK_PATTERN  = '/^(#\d{1,3}[ABC]?|P\d{1,2})$/';

  private const SHARED_LAYOUTS = [
    ['150ml', '250ml'],
  ];

  public function index(Request $request)
  {
    $layouts = $this->layouts();
    $current = collect($layouts)->firstWhere('key', $request->query('layout')) ?? ($layouts[0] ?? null);

    $racks = $current ? $this->racks($current['skus']) : collect();

    return Inertia::render('racking/page', [
      'layouts'  => $layouts,
      'layout'   => $current,
      'racks'    => $racks,
      'can_move' => $request->user()->hasRole(['admin', 'inventory controller']),
    ]);
  }

  /**
   * Move a Partial rack to an empty slot, or merge it into a matching rack.
   */
  public function move(Request $request)
  {
    abort_unless($request->user()->hasRole(['admin', 'inventory controller']), 403, __('Only authorized users can move racks.'));
    
    $data = $request->validate([
      'stock_in_item_uuid' => ['required', 'uuid'],
      'from'               => ['required', 'string', 'regex:' . self::RACK_PATTERN],
      'to'                 => ['required', 'string', 'different:from', 'regex:' . self::RACK_PATTERN],
    ]);

    $result = DB::transaction(function () use ($data, $request) {
      $source = StockInItem::query()
        ->with('productItem.productCategory')
        ->where('uuid', $data['stock_in_item_uuid'])
        ->firstOrFail();

      $skus = $this->skusSharing($source->productItem->productCategory->sku);

      /** Lock every posted batch of this layout, in a stable order (no deadlocks). */
      $batches = StockInItem::query()
        ->with('productItem.productCategory')
        ->whereNotNull('total_box_distributes')
        ->whereHas('stockIn', fn($q) => $q->where('commit', 'Posted'))
        ->whereHas('productItem.productCategory', fn($q) => $q->whereIn('sku', $skus))
        ->orderBy('id')
        ->lockForUpdate()
        ->get();

      $work = $batches->mapWithKeys(
        fn(StockInItem $b) => [$b->id => collect($b->total_box_distributes)->values()]
      );

      $find = function (string $rack) use ($batches, $work): ?array {
        foreach ($batches as $batch) {
          $i = $work[$batch->id]->search(fn($r) => $r['rack_number'] === $rack);
          if ($i !== false) {
            return [$batch, $i];
          }
        }
        return null;
      };

      $from = $find($data['from']);

      if (! $from || $from[0]->uuid !== $data['stock_in_item_uuid']) {
        throw $this->blocked(__('The source rack is no longer available.'));
      }

      [$srcBatch, $srcIdx] = $from;
      $srcRack = $work[$srcBatch->id][$srcIdx];

      if ($srcRack['status'] !== RackStatus::Partial->value) {
        throw $this->blocked(__('Only partial racks can be moved.'));
      }

      $to      = $find($data['to']);
      $touched = [$srcBatch->id];
      $deltas  = [];
      $merged  = false;

      if (! $to) {
        /** Empty slot: relocate the rack as-is. */
        $work[$srcBatch->id]->put($srcIdx, [...$srcRack, 'rack_number' => $data['to']]);
        $moved = (int) $srcRack['boxes'];
      } else {
        [$dstBatch, $dstIdx] = $to;
        $dstRack = $work[$dstBatch->id][$dstIdx];
        $merged  = true;

        $mismatch = [];
        if ($srcRack['product_code'] !== $dstRack['product_code']) {
          $mismatch[] = __('product code');
        }
        if ($this->normTag($srcRack['tagging'] ?? null) !== $this->normTag($dstRack['tagging'] ?? null)) {
          $mismatch[] = __('tagging');
        }
        if (! $srcBatch->expiration->isSameDay($dstBatch->expiration)) {
          $mismatch[] = __('expiration');
        }
        if ($mismatch) {
          throw $this->blocked(__('Cannot allocate to :rack: :fields do not match.', [
            'rack'   => $data['to'],
            'fields' => implode(', ', $mismatch),
          ]));
        }

        $stacking = (int) $dstBatch->productItem->productCategory->stacking;
        $room     = $stacking - (int) $dstRack['boxes'];

        if ($stacking <= 0 || $room <= 0) {
          throw $this->blocked(__('Rack :rack is already full.', ['rack' => $data['to']]));
        }

        $moved  = min($room, (int) $srcRack['boxes']);
        $newDst = (int) $dstRack['boxes'] + $moved;
        $left   = (int) $srcRack['boxes'] - $moved;

        $work[$dstBatch->id]->put($dstIdx, [
          ...$dstRack,
          'boxes'  => $newDst,
          'status' => $newDst >= $stacking ? RackStatus::Full->value : RackStatus::Partial->value,
        ]);

        if ($left > 0) {
          $work[$srcBatch->id]->put($srcIdx, [...$srcRack, 'boxes' => $left]);
        } else {
          $work[$srcBatch->id]->forget($srcIdx);
        }

        $touched[] = $dstBatch->id;

        /** Keep each batch's total consistent when boxes cross batches. */
        if (! $srcBatch->is($dstBatch)) {
          $deltas[$srcBatch->id] = -$moved;
          $deltas[$dstBatch->id] = $moved;
        }
      }

      foreach ($batches->whereIn('id', array_unique($touched)) as $batch) {
        $racks = $work[$batch->id]->values();

        $batch->update([
          'total_box_distributes' => $racks->isEmpty() ? null : $racks->all(),
          'total_boxes'           => (int) $batch->total_boxes + ($deltas[$batch->id] ?? 0),
        ]);
      }

      activity('racking')
        ->performedOn($srcBatch)
        ->causedBy($request->user())
        ->withProperties([
          'from'   => $data['from'],
          'to'     => $data['to'],
          'boxes'  => $moved,
          'merged' => $merged,
        ])
        ->log($merged ? 'merged' : 'moved');

      return ['merged' => $merged, 'boxes' => $moved];
    });

    Inertia::flash('toast', [
      'type'    => 'success',
      'message' => $result['merged']
        ? __(':boxes boxes merged into :rack.', ['boxes' => $result['boxes'], 'rack' => $data['to']])
        : __('Moved to :rack.', ['rack' => $data['to']]),
    ]);

    return back();
  }

  private function blocked(string $message): ValidationException
  {
    return ValidationException::withMessages(['move' => $message]);
  }

  private function normTag(?string $tag): string
  {
    $t = strtolower(trim((string) $tag));

    return $t === '-' ? '' : $t;
  }

  private function skusSharing(string $sku): array
  {
    foreach (self::SHARED_LAYOUTS as $group) {
      if (in_array($sku, $group, true)) {
        return $group;
      }
    }

    return [$sku];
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
        'productItem:id,uuid,product_code,description,product_category_id',
        'productItem.productCategory:id,stacking',
        'stockIn:id,uuid,transaction_number',
      ])
      ->whereNotNull('total_box_distributes')
      ->whereHas('stockIn', fn($q) => $q->where('commit', 'Posted'))
      ->whereHas('productItem.productCategory', fn($q) => $q->whereIn('sku', $skus))
      ->get()
      ->flatMap(fn(StockInItem $i) => collect($i->total_box_distributes)->map(fn($rack) => [
        ...$rack,
        'description'        => $i->productItem->description,
        'stacking'           => (int) $i->productItem->productCategory->stacking,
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
