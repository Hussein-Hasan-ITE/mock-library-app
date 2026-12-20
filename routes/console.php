<?php

use Illuminate\Support\Facades\Schedule;

/*
| Scheduled tasks. In Docker the "scheduler" service runs
| `php artisan schedule:work`, which checks this list every minute.
| List them with: php artisan schedule:list
*/

// US-14: the return reminders, every morning at LIBRARY_REMINDER_TIME (09:00)
// in the app's timezone (APP_TIMEZONE, Asia/Damascus by default).
Schedule::command('library:send-return-reminders')
    ->dailyAt(config('library.reminder_time'))
    ->withoutOverlapping();
