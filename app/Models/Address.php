<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The delivery address of one order (one-to-one with Order).
 */
class Address extends Model
{
    protected $fillable = ['order_id', 'city', 'area', 'street', 'details'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
