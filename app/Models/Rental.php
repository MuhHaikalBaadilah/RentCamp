<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rental extends Model
{
    protected $fillable = [
        'rental_code', 'renter_id', 'handled_by', 'rental_date', 'due_date',
        'returned_date', 'total_amount', 'fine_amount', 'status',
    ];

    protected function casts(): array
    {
        return [
            'rental_date' => 'date:Y-m-d',
            'due_date' => 'date:Y-m-d',
            'returned_date' => 'date:Y-m-d',
        ];
    }

    public function renter(): BelongsTo
    {
        return $this->belongsTo(Renter::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(RentalItem::class);
    }
}
