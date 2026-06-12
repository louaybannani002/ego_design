<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Order extends Model
{
    public const UNIT_PRICE_MILLIMES = 189_000; // 189 TND per pair

    protected $attributes = [
        'payment_method' => 'cod',
        'status' => 'pending',
        'quantity' => 1,
    ];

    protected $fillable = [
        'reference',
        'design_id',
        'customer_name',
        'phone',
        'email',
        'city',
        'address',
        'shoe_size',
        'quantity',
        'total_millimes',
        'payment_method',
        'status',
        'notes',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->reference ??= 'EGO-'.strtoupper(Str::random(8));
        });
    }

    public function design(): BelongsTo
    {
        return $this->belongsTo(Design::class);
    }

    public function totalTnd(): float
    {
        return $this->total_millimes / 1000;
    }
}
