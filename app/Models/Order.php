<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'number',
        'order_date',
        'user_id',
        'created_by',
        'customer_last_name',
        'customer_first_name',
        'customer_middle_name',
        'total_amount',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'order_date' => 'datetime',
            'total_amount' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getCustomerFullNameAttribute(): string
    {
        return trim(
            $this->customer_last_name.' '.
            $this->customer_first_name.
            ($this->customer_middle_name ? ' '.$this->customer_middle_name : '')
        );
    }
}
