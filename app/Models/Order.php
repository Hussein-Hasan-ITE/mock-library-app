<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'status',
        'payment_status',
        'total_price',
        'seen_at',
        'shipped_at',
        'delivered_at',
    ];

    /**
     * Default values for a new order (they match the database defaults, but
     * setting them here means $order->status is filled right after create()).
     */
    protected $attributes = [
        'status' => 'preparing',
        'payment_status' => 'unpaid',
    ];

    protected function casts(): array
    {
        return [
            // Enum casts: $order->status is an OrderStatus object, not a string.
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'total_price' => 'decimal:2',
            'seen_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    /** The borrower who placed the order. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The order's lines: one per book, with its price, due date and return date. */
    public function orderBooks(): HasMany
    {
        return $this->hasMany(OrderBook::class);
    }

    /** The delivery address (one-to-one). */
    public function address(): HasOne
    {
        return $this->hasOne(Address::class);
    }
}
