<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One book inside one order. It has its own columns (price, due date,
 * return date), so it gets its own model instead of being a plain pivot.
 */
class OrderBook extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'book_id',
        'price',
        'due_date',
        'returned_at',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'due_date' => 'date',
            'returned_at' => 'date',
        ];
    }

    public function isReturned(): bool
    {
        return $this->returned_at !== null;
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /** Reminders already sent for this book (US-14). */
    public function sentReminders(): HasMany
    {
        return $this->hasMany(SentReminder::class);
    }
}
