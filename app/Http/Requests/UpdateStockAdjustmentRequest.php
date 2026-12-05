<?php

namespace App\Http\Requests;

use App\Enums\StockAdjustmentStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStockAdjustmentRequest extends FormRequest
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
            'transaction_number' => [
                'required',
                'string',
                'max:255',
                Rule::unique('stock_adjustments', 'transaction_number')
                    ->ignore($this->route('stock_adjustment')),
            ],
            'widrawal_slip' => ['required', 'string', 'max:255'],
            'date'          => ['required', 'date'],
            'remarks'       => ['nullable', 'string', 'max:255'],
            'status'        => ['required', Rule::enum(StockAdjustmentStatus::class)],
        ];
    }
}
