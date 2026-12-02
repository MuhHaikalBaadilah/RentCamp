<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'returned_date' => ['nullable', 'date_format:Y-m-d'],
            'conditions' => ['nullable', 'array'],
            'conditions.*.rental_item_id' => ['required', 'integer'],
            'conditions.*.return_condition' => ['required', 'in:baik,rusak,hilang'],
        ];
    }
}
