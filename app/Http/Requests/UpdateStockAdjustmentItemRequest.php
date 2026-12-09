<?php

namespace App\Http\Requests;

use App\Enums\StockAdjustmentItemStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStockAdjustmentItemRequest extends FormRequest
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
      'box_adjustment' => ['required', 'integer', 'min:1'],
      'status'         => ['required', Rule::enum(StockAdjustmentItemStatus::class)],
    ];
  }
}
