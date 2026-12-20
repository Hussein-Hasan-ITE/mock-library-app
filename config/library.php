<?php

/*
|--------------------------------------------------------------------------
| Library settings
|--------------------------------------------------------------------------
|
| The user stories leave some numbers "adjustable" (US-10, US-14, US-19).
| They live here, in one place, so the team can change them without
| touching the code. Each one can also be overridden from .env.
|
*/

return [

    // US-10: a return date must be between tomorrow and this many days
    // after the order day.
    'max_borrow_days' => (int) env('LIBRARY_MAX_BORROW_DAYS', 30),

    // US-14: send a reminder this many days before the due date
    // (0 = on the due date itself).
    'reminder_days' => [3, 1, 0],

    // US-14: the hour of the daily reminders job (24h clock, app timezone).
    'reminder_time' => env('LIBRARY_REMINDER_TIME', '09:00'),

    // US-19: how many "most borrowed" books the report shows.
    'report_top_books' => (int) env('LIBRARY_REPORT_TOP_BOOKS', 5),

    // US-03: the seeded library owner account (see OwnerSeeder).
    'owner' => [
        'name' => env('OWNER_NAME', 'صاحب المكتبة'),
        'mobile' => env('OWNER_MOBILE', '0900000000'),
        'password' => env('OWNER_PASSWORD', 'owner12345'),
    ],

];
