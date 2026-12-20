<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Models\OrderBook;
use App\Models\SentReminder;
use App\Notifications\BookReturnReminder;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * US-14: the daily return reminders.
 *
 * Runs every morning (see routes/console.php) and can also be run by hand:
 *   php artisan library:send-return-reminders
 *
 * For every book that is out with a borrower (order "Delivered", book not
 * returned) whose due date is 3 days away, 1 day away or today, it sends one
 * reminder. Running it twice on the same day sends nothing new, because
 * every reminder is first recorded in sent_reminders, whose unique key
 * (order_book_id, days_before) refuses a second copy.
 */
class SendReturnReminders extends Command
{
    protected $signature = 'library:send-return-reminders';

    protected $description = 'Send the daily book return reminders (US-14)';

    public function handle(): int
    {
        $sent = 0;

        foreach (config('library.reminder_days') as $daysBefore) {
            $dueDate = today()->addDays($daysBefore)->toDateString();

            $orderBooks = OrderBook::query()
                ->with(['book', 'order.user'])
                ->whereDate('due_date', $dueDate)
                ->whereNull('returned_at')
                ->whereHas('order', fn ($q) => $q->where('status', OrderStatus::Delivered))
                ->get();

            foreach ($orderBooks as $orderBook) {
                try {
                    // Claim this reminder first. If it was already sent
                    // (e.g. the job ran earlier today), this insert fails.
                    SentReminder::create([
                        'order_book_id' => $orderBook->id,
                        'days_before' => $daysBefore,
                    ]);
                } catch (UniqueConstraintViolationException) {
                    continue;
                }

                $orderBook->order->user->notify(new BookReturnReminder($orderBook, $daysBefore));
                $sent++;
            }
        }

        $this->info("Sent {$sent} reminder(s).");

        return self::SUCCESS;
    }
}
