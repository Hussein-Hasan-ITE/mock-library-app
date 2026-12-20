<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The JSON shape of an order. Used both in lists (without books and
 * address) and in details (with them), thanks to whenLoaded().
 */
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, // the order number
            'created_at' => $this->created_at->toIso8601String(), // the order date
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'payment_status' => $this->payment_status->value,
            'payment_status_label' => $this->payment_status->label(),
            // Payment option 1 (team decision): always cash on delivery.
            'payment_method' => 'cash_on_delivery',
            'total_price' => $this->total_price,
            'books_count' => $this->whenCounted('orderBooks'),
            'shipped_at' => $this->shipped_at?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),

            // Owner only: who ordered it, and whether the bell still counts it.
            'borrower' => $this->when(
                $request->user()?->isOwner() && $this->relationLoaded('user'),
                fn () => new UserResource($this->user),
            ),
            'is_seen' => $this->when($request->user()?->isOwner() ?? false, fn () => $this->seen_at !== null),

            'books' => OrderBookResource::collection($this->whenLoaded('orderBooks')),
            'address' => new AddressResource($this->whenLoaded('address')),
        ];
    }
}
