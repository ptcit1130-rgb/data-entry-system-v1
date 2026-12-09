<?php

namespace App\Http\Requests;

use App\Enums\StockAdjustmentItemStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockAdjustmentItemRequest extends FormRequest
{
  /**
   * Determine if the user is authorized to make this request.
   */
  public function authorize(): bool
  {
    return $this->user()->hasAnyRole(['admin', 'inventory controller']);
  }

  /**
   * Get the validation rules that apply to the request.
   *
   * @return array<string, ValidationRule|array<mixed>|string>
   */
  public function rules(): array
  {
    return [
      'stock_adjustment_id' => ['required', 'uuid', 'exists:stock_adjustments,uuid'],
      'stock_out_item_id'   => ['required', 'uuid', 'exists:stock_out_items,uuid'],
      'stock_in_item_id'    => ['required', 'uuid', 'exists:stock_in_items,uuid'],
      'box_adjustment'      => ['required', 'integer', 'min:1'],
      'rack_number'         => ['required', 'string', 'max:255'],
      'status'              => ['required', Rule::enum(StockAdjustmentItemStatus::class)],
    ];
  }
}
