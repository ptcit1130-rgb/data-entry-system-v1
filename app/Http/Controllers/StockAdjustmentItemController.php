<?php

namespace App\Http\Controllers;

use App\Enums\RackStatus;
use App\Http\Requests\StoreStockAdjustmentItemRequest;
use App\Http\Requests\UpdateStockAdjustmentItemRequest;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Models\StockIn;
use App\Models\StockInItem;
use App\Models\StockOutItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use App\Models\StockBadOrder;

class StockAdjustmentItemController extends Controller
{
  /**
   * "Search" button: live total boxes of one UNPOSTED stock-in batch.
   */
  public function available(Request $request): JsonResponse
  {
    $uuid = $request->validate(['stock_in_item_uuid' => ['required', 'uuid']])['stock_in_item_uuid'];

    $item = StockInItem::query()
      ->with('stockIn:id,transaction_number')
      ->where('uuid', $uuid)
      ->whereHas('stockIn', fn($q) => $q->unposted())
      ->firstOrFail();

    return response()->json([
      'total_boxes'        => (int) $item->total_boxes,
      'tagging'            => $item->tagging,
      'expiration'         => $item->expiration->toDateString(),
      'transaction_number' => $item->stockIn->transaction_number,
    ]);
  }

  public function store(StoreStockAdjustmentItemRequest $request)
  {
    $data  = $request->validated();
    $boxes = (int) $data['box_adjustment'];

    DB::transaction(function () use ($data, $boxes) {
      $adjustment = StockAdjustment::where('uuid', $data['stock_adjustment_id'])->firstOrFail();

      $out = StockOutItem::with('stockInItem.productItem')
        ->where('uuid', $data['stock_out_item_id'])
        ->lockForUpdate()->firstOrFail();

      $source = StockInItem::with(['productItem', 'stockIn'])
        ->where('uuid', $data['stock_in_item_id'])
        ->lockForUpdate()->firstOrFail();

      $this->assertSourceIsUnposted($source);

      if ($source->product_item_id !== $out->stockInItem->product_item_id) {
        throw ValidationException::withMessages([
          'stock_in_item_id' => __('The replacement must be the same product as the damaged stock.'),
        ]);
      }

      // The damaged line is reduced on every adjustment, so compare against what is left on it.
      if ($boxes > (int) $out->total_boxes) {
        throw ValidationException::withMessages([
          'box_adjustment' => __('Only :n box(es) left on the damaged line.', ['n' => (int) $out->total_boxes]),
        ]);
      }
      $this->assertEnoughStock($source, $boxes);

      // 1. Deduct from the SELECTED rack of the replacement batch
      $rack = $this->deductFromRack($source, $data['rack_number'], $boxes);

      // 2. Stock-out side
      if ($this->differentBatchTraits($out->stockInItem, $source)) {
        $this->reduceOutLine($out, $boxes);
        $this->addOutLine($out->stock_out_id, $source, $rack, $boxes, $data['status']);
      }

      $item = StockAdjustmentItem::create([
        'stock_adjustment_id' => $adjustment->id,
        'stock_out_item_id'   => $out->id,
        'stock_in_item_id'    => $source->id,
        'product_code'        => $source->productItem->product_code,
        'expiration'          => $source->expiration,
        'tagging'             => $source->tagging ?? '',
        'rack_number'         => $rack['rack_number'],
        'box_adjustment'      => $boxes,
        'status'              => $data['status'],
      ]);

      /**
       * Bad order = the DAMAGED stock (stock-out line's batch), not the replacement
       */
      $damaged = $out->stockInItem;

      StockBadOrder::create([
        'stock_adjustment_item_id' => $item->id,
        'product_code'             => $damaged->productItem->product_code,
        'box_damaged'              => $boxes,
        'expiration'               => $damaged->expiration,
        'status'                   => $data['status'],
      ]);

      $this->syncStockInRemarks($source->stock_in_id);
    });

    Inertia::flash('toast', ['type' => 'success', 'message' => __('Stock adjustment item created successfully.')]);
    return back();
  }

  public function update(UpdateStockAdjustmentItemRequest $request, StockAdjustmentItem $stockAdjustmentItem)
  {
    $boxes = (int) $request->validated('box_adjustment');

    DB::transaction(function () use ($request, $stockAdjustmentItem, $boxes) {
      $adjItem = StockAdjustmentItem::lockForUpdate()->findOrFail($stockAdjustmentItem->id);

      $source = StockInItem::with('stockIn')->lockForUpdate()->findOrFail($adjItem->stock_in_item_id);
      $this->assertSourceIsUnposted($source);

      $out = StockOutItem::lockForUpdate()->findOrFail($adjItem->stock_out_item_id);
      $this->assertWithinReleased($out, $boxes, $adjItem->id);

      /** give the old boxes back, then take the new quantity */
      $source->update(['total_boxes' => (int) $source->total_boxes + $adjItem->box_adjustment]);
      $source->refresh();

      $this->assertEnoughStock($source, $boxes);
      $this->deduct($source, $boxes);

      $adjItem->update([
        'box_adjustment' => $boxes,
        'status'         => $request->validated('status'),
      ]);

      StockBadOrder::where('stock_adjustment_item_id', $adjItem->id)->update([
        'box_damaged' => $boxes,
        'status'      => $request->validated('status'),
      ]);

      $this->syncStockInRemarks($source->stock_in_id);
    });

    Inertia::flash('toast', ['type' => 'success', 'message' => __('Stock adjustment item updated successfully.')]);

    return back();
  }

  public function destroy(Request $request, StockAdjustmentItem $stockAdjustmentItem)
  {
    abort_unless($request->user()->hasAnyRole(['admin', 'inventory controller']), 403);

    DB::transaction(function () use ($stockAdjustmentItem) {
      $adj    = StockAdjustmentItem::lockForUpdate()->findOrFail($stockAdjustmentItem->id);
      $source = StockInItem::with(['stockIn', 'productItem'])->lockForUpdate()->findOrFail($adj->stock_in_item_id);
      $out    = StockOutItem::with('stockInItem')->lockForUpdate()->findOrFail($adj->stock_out_item_id);

      $this->assertSourceIsUnposted($source);

      // give the boxes back to the SAME rack
      $this->restoreToRack($source, $adj->rack_number, (int) $adj->box_adjustment);

      // undo the stock-out side
      if ($this->differentBatchTraits($out->stockInItem, $source)) {
        $new = StockOutItem::where('stock_out_id', $out->stock_out_id)
          ->where('stock_in_item_id', $source->id)->lockForUpdate()->first();

        if ($new) {
          $this->takeBackFromOutLine($new, $adj->rack_number, (int) $adj->box_adjustment);
        }
        $out->update(['total_boxes' => (int) $out->total_boxes + (int) $adj->box_adjustment]);
      }

      $adj->delete();
      $this->syncStockInRemarks($source->stock_in_id);
    });

    Inertia::flash('toast', ['type' => 'success', 'message' => __('Stock adjustment item deleted successfully.')]);
    return back();
  }

  /* ----------------------------------------------------------------- */

  private function assertSourceIsUnposted(StockInItem $source): void
  {
    abort_if(
      $source->stockIn->commit === 'Posted',
      403,
      'This stock-in is already posted; the adjustment can no longer be changed.'
    );
  }

  private function assertEnoughStock(StockInItem $source, int $boxes): void
  {
    if ($boxes > (int) $source->total_boxes) {
      throw ValidationException::withMessages([
        'box_adjustment' => __('Not enough stock. Only :n box(es) available.', ['n' => (int) $source->total_boxes]),
      ]);
    }
  }

  /** total adjusted for one stock-out line can't exceed what was released */
  private function assertWithinReleased(StockOutItem $out, int $boxes, ?int $ignoreId = null): void
  {
    $already = (int) StockAdjustmentItem::query()
      ->where('stock_out_item_id', $out->id)
      ->when($ignoreId, fn($q) => $q->whereKeyNot($ignoreId))
      ->sum('box_adjustment');

    if ($already + $boxes > (int) $out->total_boxes) {
      throw ValidationException::withMessages([
        'box_adjustment' => __('Adjustment exceeds the released boxes (:released released, :already already adjusted).', [
          'released' => (int) $out->total_boxes,
          'already'  => $already,
        ]),
      ]);
    }
  }

  /**
   * Remove boxes from the batch and trim its racks from the last rack backwards,
   * so total_boxes and total_box_distributes stay consistent.
   */
  private function deduct(StockInItem $item, int $boxes): void
  {
    $remaining = (int) $item->total_boxes - $boxes;
    $racks     = collect($item->total_box_distributes ?? [])->values()->all();
    $excess    = array_sum(array_column($racks, 'boxes')) - $remaining;

    for ($i = count($racks) - 1; $i >= 0 && $excess > 0; $i--) {
      $cut = min($excess, (int) $racks[$i]['boxes']);

      $racks[$i]['boxes'] = (int) $racks[$i]['boxes'] - $cut;
      $excess            -= $cut;

      if ($cut > 0 && $racks[$i]['boxes'] > 0) {
        $racks[$i]['status'] = RackStatus::Partial->value;
      }
    }

    $racks = array_values(array_filter($racks, fn($r) => (int) $r['boxes'] > 0));

    $item->update([
      'total_boxes'           => $remaining,
      'total_box_distributes' => $racks ?: null,
    ]);
  }

  /** Same rule as StockInItemController::syncStockInRemarks (consider moving it to a shared trait). */

  private function syncStockInRemarks(int $stockInId): void
  {
    $items = StockInItem::where('stock_in_id', $stockInId)
      ->get([
        'id',
        'total_boxes',
        'total_box_distributes',
      ]);

    if ($items->isEmpty()) {
      return;
    }

    if ($items->every(fn($item) => (int) $item->total_boxes === 0)) {
      $remarks = 'This Transaction Has Been Closed';
    } elseif (
      $items->every(
        fn($item) => collect($item->total_box_distributes ?? [])
          ->sum('boxes') >= (int) $item->total_boxes
      )
    ) {
      $remarks = 'Completed';
    } else {
      $remarks = 'Incomplete';
    }

    StockIn::whereKey($stockInId)->update([
      'remarks' => $remarks,
    ]);
  }

  /* ---------------- helpers ---------------- */

  private function differentBatchTraits(StockInItem $a, StockInItem $b): bool
  {
    $tag = fn($v) => strtolower(trim((string) $v));

    return $tag($a->tagging) !== $tag($b->tagging)
      || ! $a->expiration->isSameDay($b->expiration);
  }

  /** Deduct from ONE specific rack. Returns the rack as it was before deduction. */
  private function deductFromRack(StockInItem $item, string $rackNumber, int $boxes): array
  {
    $racks = collect($item->total_box_distributes ?? [])->values();
    $i     = $racks->search(fn($r) => $r['rack_number'] === $rackNumber);

    if ($i === false) {
      throw ValidationException::withMessages([
        'rack_number' => __('Selected rack does not belong to the replacement stock-in item.'),
      ]);
    }

    $rack = $racks[$i];

    if ($boxes > (int) $rack['boxes']) {
      throw ValidationException::withMessages([
        'box_adjustment' => __('Rack :rack only has :n box(es).', ['rack' => $rackNumber, 'n' => (int) $rack['boxes']]),
      ]);
    }

    $left = (int) $rack['boxes'] - $boxes;

    if ($left > 0) {
      $racks[$i] = [...$rack, 'boxes' => $left, 'status' => RackStatus::Partial->value];
    } else {
      $racks->forget($i);
    }

    $item->update([
      'total_boxes'           => (int) $item->total_boxes - $boxes,
      'total_box_distributes' => $racks->isEmpty() ? null : $racks->values()->all(),
    ]);

    return $rack;
  }

  private function restoreToRack(StockInItem $item, string $rackNumber, int $boxes): void
  {
    $racks = collect($item->total_box_distributes ?? [])->values();
    $i     = $racks->search(fn($r) => $r['rack_number'] === $rackNumber);

    if ($i !== false) {
      $racks[$i] = [...$racks[$i], 'boxes' => (int) $racks[$i]['boxes'] + $boxes];
    } else {
      // rack was emptied by the adjustment: recreate it
      $racks->push([
        'rack_number'  => $rackNumber,
        'product_code' => $item->productItem->product_code,
        'tagging'      => $item->tagging,
        'boxes'        => $boxes,
        'status'       => RackStatus::Partial->value,
      ]);
    }

    $item->update([
      'total_boxes'           => (int) $item->total_boxes + $boxes,
      'total_box_distributes' => $racks->all(),
    ]);
  }

  /** Take boxes off the damaged stock-out line (rack list trimmed from the end). */
  private function reduceOutLine(StockOutItem $out, int $boxes): void
  {
    $racks  = collect($out->total_box_distributes ?? [])->values()->all();
    $excess = $boxes;

    for ($i = count($racks) - 1; $i >= 0 && $excess > 0; $i--) {
      $cut = min($excess, (int) $racks[$i]['boxes']);
      $racks[$i]['boxes'] = (int) $racks[$i]['boxes'] - $cut;
      $excess -= $cut;
    }

    $racks = array_values(array_filter($racks, fn($r) => (int) $r['boxes'] > 0));

    // keep the row even at 0: deleting it would cascade-delete its adjustment items
    $out->update([
      'total_boxes'           => (int) $out->total_boxes - $boxes,
      'total_box_distributes' => $racks ?: null,
    ]);
  }

  /** New stock-out row for the replacement batch (merged if it already exists). */
  private function addOutLine(int $stockOutId, StockInItem $source, array $rack, int $boxes, string $status): void
  {
    $taken = [
      'rack_number'  => $rack['rack_number'],
      'product_code' => $rack['product_code'],
      'tagging'      => $rack['tagging'] ?? $source->tagging,
      'boxes'        => $boxes,
    ];

    $existing = StockOutItem::where('stock_out_id', $stockOutId)
      ->where('stock_in_item_id', $source->id)->lockForUpdate()->first();

    if ($existing) {
      $merged = collect($existing->total_box_distributes ?? [])->push($taken)
        ->groupBy('rack_number')
        ->map(fn($g) => [...$g->first(), 'boxes' => $g->sum('boxes')])
        ->values()->all();

      $existing->update([
        'total_boxes'           => (int) $existing->total_boxes + $boxes,
        'total_box_distributes' => $merged,
      ]);
      return;
    }

    StockOutItem::create([
      'stock_out_id'          => $stockOutId,
      'stock_in_item_id'      => $source->id,
      'total_boxes'           => $boxes,
      'total_box_distributes' => [$taken],
      'status'                => $status,
    ]);
  }

  private function takeBackFromOutLine(StockOutItem $line, string $rackNumber, int $boxes): void
  {
    $racks = collect($line->total_box_distributes ?? [])
      ->map(fn($r) => $r['rack_number'] === $rackNumber ? [...$r, 'boxes' => (int) $r['boxes'] - $boxes] : $r)
      ->filter(fn($r) => (int) $r['boxes'] > 0)->values();

    $total = (int) $line->total_boxes - $boxes;

    $total <= 0
      ? $line->delete()   // nothing else depends on this row
      : $line->update(['total_boxes' => $total, 'total_box_distributes' => $racks->all()]);
  }
}
