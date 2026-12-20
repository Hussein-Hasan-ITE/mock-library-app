<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One entry of the in-app notifications page (US-14).
 * $this is Laravel's DatabaseNotification model (table "notifications").
 */
class NotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->data['title'] ?? null,
            'body' => $this->data['body'] ?? null,
            // The app opens this order's details when the notification is tapped.
            'order_id' => $this->data['order_id'] ?? null,
            'book_id' => $this->data['book_id'] ?? null,
            'due_date' => $this->data['due_date'] ?? null,
            'is_read' => $this->read_at !== null,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
