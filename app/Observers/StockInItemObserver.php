<?php

namespace App\Observers;

use App\Enums\StockInItemStatus;
use App\Enums\StockInStatus;
use App\Models\StockIn;
use App\Models\StockInItem;

class StockInItemObserver
{
  /**
   * 1. Handle the StockInItem "updating" event.
   * Automatically sets the ITEM's own status to Inactive if its boxes reach 0.
   */
  public function updating(StockInItem $stockInItem): void
  {
    if ($stockInItem->isDirty('total_boxes') && (int) $stockInItem->total_boxes <= 0) {
      $stockInItem->status  = StockInItemStatus::Inactive->value;
      $stockInItem->tagging = '';
    }
  }

  /**
   * 2. Handle the StockInItem "updated" event.
   * Checks if the PARENT StockIn should be marked Inactive.
   */
  public function updated(StockInItem $stockInItem): void
  {
    $this->syncParentStockInStatus($stockInItem);
  }

  /**
   * 3. Handle the StockInItem "created" event (just in case).
   */
  public function created(StockInItem $stockInItem): void
  {
    $this->syncParentStockInStatus($stockInItem);
  }

  /**
   * 4. Handle the StockInItem "deleted" event (just in case).
   */
  public function deleted(StockInItem $stockInItem): void
  {
    $this->syncParentStockInStatus($stockInItem);
  }

  /**
   * Core Logic: Check if all items for the parent StockIn have 0 boxes, 
   * and if so, update the parent StockIn status to Inactive.
   */
  private function syncParentStockInStatus(StockInItem $stockInItem): void
  {
    $stockIn = StockIn::find($stockInItem->stock_in_id);
    if (! $stockIn) return;

    $items = StockInItem::where('stock_in_id', $stockIn->id)
      ->get(['total_boxes', 'total_box_distributes']);

    $allZero = $items->isNotEmpty()
      && $items->every(fn($i) => (int) $i->total_boxes === 0);

    if ($allZero) {
      $remarks = 'This Transaction Has Been Closed';
    } elseif (
      $items->isNotEmpty()
      && $items->every(fn($i) => collect($i->total_box_distributes ?? [])->sum('boxes') >= (int) $i->total_boxes)
    ) {
      $remarks = 'Completed';
    } else {
      $remarks = 'Incomplete';
    }

    $data = ['remarks' => $remarks];

    if ($allZero && $stockIn->status !== StockInStatus::Inactive) {
      $data['status'] = StockInStatus::Inactive->value;
    }

    StockIn::whereKey($stockIn->id)->update($data);
  }
}
