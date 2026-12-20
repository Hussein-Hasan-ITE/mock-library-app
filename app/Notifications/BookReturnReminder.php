<?php

namespace App\Notifications;

use App\Models\OrderBook;
use App\Notifications\Channels\FcmChannel;
use Illuminate\Notifications\Notification;

/**
 * US-14: "your book is due in N days" reminder.
 *
 * Sent through two channels:
 * - 'database': saved in the notifications table -> the in-app notifications page;
 * - FcmChannel: a push notification to the phone (or a log line without Firebase).
 *
 * Texts are Arabic (US-18: reminders stay in Arabic).
 */
class BookReturnReminder extends Notification
{
    public function __construct(
        public OrderBook $orderBook,
        public int $daysBefore,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', FcmChannel::class];
    }

    public function title(): string
    {
        return __('messages.reminder_title');
    }

    public function body(): string
    {
        $book = $this->orderBook->book->name;
        $date = $this->orderBook->due_date->toDateString();

        if ($this->daysBefore === 0) {
            return __('messages.reminder_body_today', ['book' => $book]);
        }

        return __('messages.reminder_body_days', [
            'days' => trans_choice('messages.days', $this->daysBefore, ['count' => $this->daysBefore]),
            'book' => $book,
            'date' => $date,
        ]);
    }

    /**
     * What is stored in notifications.data (JSON) for the notifications page.
     * order_id lets the app open the order details when it is tapped.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'return_reminder',
            'title' => $this->title(),
            'body' => $this->body(),
            'order_id' => $this->orderBook->order_id,
            'book_id' => $this->orderBook->book_id,
            'book_name' => $this->orderBook->book->name,
            'due_date' => $this->orderBook->due_date->toDateString(),
            'days_before' => $this->daysBefore,
        ];
    }

    /**
     * What FcmChannel sends to the phone.
     */
    public function toFcm(object $notifiable): array
    {
        return [
            'title' => $this->title(),
            'body' => $this->body(),
            'data' => [
                'type' => 'return_reminder',
                'order_id' => (string) $this->orderBook->order_id,
                'book_id' => (string) $this->orderBook->book_id,
            ],
        ];
    }
}
