<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One book inside an order, with the price it was ordered at,
 * its due date and (if returned) its actual return date.
 */
class OrderBookResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'book_id' => $this->book_id,
            'name' => $this->book->name,
            'author' => $this->book->author,
            'price' => $this->price, // the price at order time (US-06)
            'due_date' => $this->due_date->toDateString(),
            'is_returned' => $this->isReturned(),
            'returned_at' => $this->returned_at?->toDateString(),
        ];
    }
}
