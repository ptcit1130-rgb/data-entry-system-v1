<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStockInRequest extends FormRequest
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
      'transaction_number'  => [
        'required',
        'string',
        'max:255',
        Rule::unique('stock_ins', 'transaction_number')
          ->ignore($this->route('stock_in'))
      ],
      'source'              => ['required', 'string', 'max:255'],
      'transaction_type_in' => ['required', 'string', 'max:255'],
      'recieved'            => ['required', 'date_format:Y-m-d'],
      'status'              => ['required', 'string', 'max:255', Rule::in(['Active', 'Inactive'])],
    ];
  }
}
