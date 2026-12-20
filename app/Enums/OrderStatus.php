<?php

namespace App\Enums;

/**
 * The status of a whole order (orders.status).
 *
 * Statuses only move forward, one step at a time:
 * Preparing -> Shipped -> Delivered. "Returned" is NOT an order status: it is
 * recorded per book in order_books.returned_at (US-13).
 */
enum OrderStatus: string
{
    case Preparing = 'preparing';
    case Shipped = 'shipped';
    case Delivered = 'delivered';

    /**
     * The only status this one may move to, or null if it is the last one.
     */
    public function next(): ?self
    {
        return match ($this) {
            self::Preparing => self::Shipped,
            self::Shipped => self::Delivered,
            self::Delivered => null,
        };
    }

    /**
     * The Arabic name shown in server messages and notifications.
     */
    public function label(): string
    {
        return __('messages.order_status.'.$this->value);
    }
}
