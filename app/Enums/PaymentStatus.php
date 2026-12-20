<?php

namespace App\Enums;

/**
 * Payment status of an order (orders.payment_status).
 * Every order starts Unpaid and can only change to Paid (cash on delivery).
 */
enum PaymentStatus: string
{
    case Unpaid = 'unpaid';
    case Paid = 'paid';

    public function label(): string
    {
        return __('messages.payment_status.'.$this->value);
    }
}
