<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A record that a return reminder was sent, so it is never sent twice (US-14).
 */
class SentReminder extends Model
{
    protected $fillable = ['order_book_id', 'days_before'];

    public function orderBook(): BelongsTo
    {
        return $this->belongsTo(OrderBook::class);
    }
}
