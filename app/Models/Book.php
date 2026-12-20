<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'author',
        'available_quantity',
        'price',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'available_quantity' => 'integer',
            // 'decimal:2' keeps the money value exact and always with 2 digits.
            'price' => 'decimal:2',
        ];
    }

    /** "Available" means at least one copy is on the shelf. */
    public function isAvailable(): bool
    {
        return $this->available_quantity > 0;
    }

    /** The book's category (inverse of one-to-many). */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** Every time this book appeared in an order. */
    public function orderBooks(): HasMany
    {
        return $this->hasMany(OrderBook::class);
    }

    /** Borrowers who added this book to their favorites. */
    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }
}
