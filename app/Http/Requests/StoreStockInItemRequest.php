<?php

namespace App\Http\Requests;

use App\Models\ProductItem;
use App\Models\StockIn;
use App\Models\StockInItem;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreStockInItemRequest extends FormRequest
{
  public function authorize(): bool
  {
    return true;
  }

  /**
   * @return array<string, ValidationRule|array<mixed>|string>
   */
  public function rules(): array
  {
    return [
      'stock_in_id'     => ['required', 'uuid', Rule::exists('stock_ins', 'uuid')],
      'product_item_id' => ['required', 'uuid', Rule::exists('product_items', 'uuid')],
      'unit_of_measure' => ['required', 'string', 'max:255'],
      'tagging'         => ['nullable', 'string', 'max:255'],
      /** unique rule removed */
      'total_boxes'     => ['required', 'integer', 'min:1'],
      'manufactured'    => ['required', 'date'],
      'expiration'      => ['required', 'date'],
      'status'          => ['required', Rule::in(['Active', 'Inactive'])],
    ];
  }

  public function after(): array
  {
    return [
      function (Validator $validator) {
        if ($validator->errors()->isNotEmpty()) {
          return;
        }

        $tagging = $this->input('tagging');

        if (blank($tagging)) {
          return;
        }

        $stockInId = StockIn::where('uuid', $this->input('stock_in_id'))->value('id');

        $productItemId = ProductItem::where('uuid', $this->input('product_item_id'))->value('id');

        $expiration = Carbon::parse($this->input('expiration'))->toDateString();

        /**
         * Same tagging in ANOTHER transaction that still has boxes
         */
        $usedInOtherTransaction = StockInItem::query()
          ->where('stock_in_id', '!=', $stockInId)
          ->where('total_boxes', '>', 0)
          ->where('tagging', $tagging)
          ->exists();

        if ($usedInOtherTransaction) {
          $validator->errors()->add('tagging', __('This tagging already exists.'));
          return;
        }

        /**
         * Same transaction: same tagging but different product code or expiration
         */
        $taggingUsedElsewhere = StockInItem::query()
          ->where('stock_in_id', $stockInId)
          ->where('total_boxes', '>', 0)
          ->where('tagging', $tagging)
          ->where(fn($q) => $q
            ->where('product_item_id', '!=', $productItemId)
            ->orWhereDate('expiration', '!=', $expiration))
          ->exists();

        if ($taggingUsedElsewhere) {
          $validator->errors()->add(
            'tagging',
            __('This tagging already belongs to a different product code or expiration.')
          );
          return;
        }

        /**
         * Same transaction: same product code and expiration but a different tagging
         */
        $batchHasOtherTagging = StockInItem::query()
          ->where('stock_in_id', $stockInId)
          ->where('total_boxes', '>', 0)
          ->where('product_item_id', $productItemId)
          ->whereDate('expiration', $expiration)
          ->where('tagging', '!=', '')
          ->where('tagging', '!=', $tagging)
          ->exists();

        if ($batchHasOtherTagging) {
          $validator->errors()->add(
            'tagging',
            __('This product code and expiration already use a different tagging.')
          );
        }
      },
    ];
  }

  public function messages(): array
  {
    return [
      'product_item_id.required' => __('The product code field is required.'),
    ];
  }
}
