<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;
use App\Enums\TransactionTypeOut;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class StoreStockOutRequest extends FormRequest
{
  /**
   * Determine if the user is authorized to make this request.
   */
  public function authorize(): bool
  {
    return true;
  }

  /**
   * Get the validation rules that apply to the request.
   *
   * @return array<string, ValidationRule|array<mixed>|string>
   */
  public function rules(): array
  {
    return [
      'widrawal_slip_number' => [
        'required',
        'string',
        'max:255',
        Rule::unique('stock_outs', 'widrawal_slip_number'),
      ],

      'delivery_slip_number' => [
        'required',
        'string',
        'max:255',
        Rule::unique('stock_outs', 'delivery_slip_number'),
      ],

      'return_slip_number' => [
        'required',
        'string',
        'max:255',
        Rule::unique('stock_outs', 'return_slip_number'),
      ],
      'date_released' => [
        'required',
        'date',
      ],

      'transaction_type_out' => [
        'required',
        'string',
        'max:255',
        Rule::enum(TransactionTypeOut::class),
      ],

      'branch_location_id' => [
        'required',
        'integer',
        fn($attr, $value, $fail) => \App\Models\BranchLocation::whereKey($value)->exists()
          || $fail(__('The selected branch is invalid.')),
      ],

      'status' => [
        'required',
        Rule::in(['Active', 'Inactive']),
      ],
    ];
  }
}
