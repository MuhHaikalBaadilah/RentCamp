<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RentalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Customer menyewa atas namanya sendiri; admin/petugas wajib menyebut penyewa.
            'renter_id' => [Rule::requiredIf(fn () => $this->user()->role !== 'customer'), 'exists:renters,id'],
            'rental_date' => ['required', 'date_format:Y-m-d'],
            'due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:rental_date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'distinct', 'exists:items,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
        ];
    }
}
