<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The JSON shape of a book, which depends on who is asking:
 * - the borrower sees only "available" or "unavailable" (US-09);
 * - the owner also sees the exact available_quantity.
 */
class BookResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isOwner = $request->user()?->isOwner() ?? false;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'author' => $this->author,
            'price' => $this->price,
            'description' => $this->description,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'is_available' => $this->isAvailable(),
            'availability_label' => $this->isAvailable() ? __('messages.available') : __('messages.unavailable'),
            // when(false, ...) removes the key from the JSON completely.
            'available_quantity' => $this->when($isOwner, $this->available_quantity),
            // Only set by BookController@show and FavoriteController (borrower).
            'is_favorite' => $this->whenHas('is_favorite', fn ($value) => (bool) $value),
            // On the favorites page: when the book was added (the sort key).
            'favorited_at' => $this->whenPivotLoadedAs('favorite', 'favorites', fn () => $this->favorite->created_at),
        ];
    }
}
