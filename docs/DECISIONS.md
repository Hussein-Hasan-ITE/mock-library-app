# Decisions

Every point that was ambiguous, missing, or "left to the team" in the user
stories, and how this mock project answered it. Each entry says the
question, the options, the choice, why, and which files it touches.

The rule used everywhere: **pick the simplest option that is consistent with
the user stories** (`docs/user-stories-v1.0.md`, the Arabic PDF is the
original). Decisions that were already made by the team
(`docs/team-decisions.md`) are marked **(given)**.

Contents

- [A. Sources and project setup](#a-sources-and-project-setup)
- [B. Accounts and login](#b-accounts-and-login)
- [C. Books, categories and search](#c-books-categories-and-search)
- [D. Cart and orders](#d-cart-and-orders)
- [E. Order management](#e-order-management)
- [F. Notifications and reminders](#f-notifications-and-reminders)
- [G. Reports](#g-reports)
- [H. API conventions](#h-api-conventions)
- [I. Docker and tooling](#i-docker-and-tooling)
- [J. Not built](#j-not-built)

---

## A. Sources and project setup

### A1. The database diagram image is missing
- **Question:** the brief says to follow the database diagram image, but no
  image was in the repository or in the project files.
- **Options:** wait for the image; guess its content; derive the schema from
  the user stories and `team-decisions.md`.
- **Choice:** derive the schema from the user stories and team decisions. The
  table names used in the brief and team decisions are kept: `users`,
  `categories`, `books`, `cart_books`, `orders`, `order_books`, `addresses`.
  Two tables were added because stories need them: `favorites` (US-16/17) and
  `sent_reminders` (US-14), plus Laravel's own `notifications` and
  `personal_access_tokens`.
- **Why:** nothing else was available, and the stories describe every field.
  If the image turns up, compare it with the ER diagram in
  `docs/ARCHITECTURE.md` and record any difference here.
- **Files:** `database/migrations/*`.

### A2. Source documents and their names
- **Question:** the brief refers to files such as
  `docs/user-stories-v1.0.md`; the repository had them with spaces in the
  names (`docs/user stories.md`, `docs/library specs`, ...).
- **Choice:** renamed them (with `git mv`, so history is kept) to the names the
  brief uses: `user-stories-v1.0.md`, `user-stories-v1.0-ar.pdf`,
  `library-project-spec-2026-2027.md`, `library-project-spec-2026-2027-ar.pdf`,
  `team-decisions.md`. Their content is unchanged.
- **Files:** `docs/`.

### A3. Repository name and isolation
- **Question:** the brief calls the repository `library-backend-mock`; the
  repository is `mock-library-app`.
- **Choice:** they are the same practice repository. All work was done only in
  it, on the branch `claude/project-thread-7ujl0p`. No other repository was
  opened, read or changed.

### A4. Laravel and PHP versions
- **Choice:** Laravel 13 (the latest stable major, 13.x), Laravel Sanctum 4,
  PHP 8.4 in the Docker image. The code also runs on PHP 8.3 (that is what the
  tests were first run with).
- **Files:** `composer.json`, `Dockerfile`.

### A5. Timezone
- **Question:** "today", "tomorrow", "this month" and the 9:00 reminder depend
  on a timezone. Laravel's default is UTC.
- **Choice:** `APP_TIMEZONE=Asia/Damascus` (the users are in Syria).
- **Why:** with UTC, a reminder "at 9:00" would arrive at 12:00 local time, and
  an order placed at 01:00 local time could count in the previous day's report.
- **Files:** `config/app.php`, `.env.example`, `phpunit.xml`.

## B. Accounts and login

### B1. Owner login by mobile number (given)
- **Choice:** the owner logs in with mobile + password; there is no `email`
  column. The account comes from `OwnerSeeder` (mobile `0900000000`, password
  `owner12345`, changeable in `.env`). There is no sign-up for the owner.
- **Files:** `database/seeders/OwnerSeeder.php`, `config/library.php`, `README.md`.

### B2. Account separation between the app and the dashboard (US-03, left to the team)
- **Options:** one login for everyone; separate logins.
- **Choice:** separate. `POST /api/login` only accepts borrowers,
  `POST /api/owner/login` only accepts the owner. Trying the wrong one gives the
  same generic 401 as a wrong password. On top of that, every borrower route has
  `role:borrower` and every dashboard route has `role:owner` (403 otherwise).
- **Why:** the story suggests it, it is one `where('role', ...)`, and it means
  the owner can never accidentally place orders, while a borrower can never
  reach the dashboard.
- **Files:** `app/Http/Controllers/AuthController.php`,
  `app/Http/Middleware/EnsureUserHasRole.php`, `routes/api.php`.

### B3. Role column
- **Choice:** `users.role` is `borrower` or `owner` (PHP enum `UserRole`). It is
  not mass-assignable, so `"role": "owner"` in a sign-up request is ignored.
- **Files:** `app/Models/User.php`, `app/Enums/UserRole.php`.

### B4. Staying logged in / logout (US-02)
- **Choice:** Sanctum tokens never expire (`expiration => null`), so the user
  stays logged in until logout. Logout deletes only the token of the current
  device. A borrower's saved Firebase token is cleared on logout so the phone
  stops getting reminders.
- **Files:** `AuthController@logout`, `config/sanctum.php`.

### B5. Login rate limit
- **Choice:** at most 10 login attempts per minute per IP (`throttle:10,1`).
- **Why:** one line, and it stops password guessing. Not in the stories.
- **Files:** `routes/api.php`.

### B6. Browsing needs login
- **Question:** may someone browse books without logging in?
- **Choice:** no. US-02 says "after logout no inner page is reachable", so every
  endpoint except sign-up and login requires a token.

## C. Books, categories and search

### C1. Category management
- **Choice:** only adding (US-05) and listing. No editing or deleting categories:
  no story asks for it.
- **Files:** `CategoryController`.

### C2. Default categories
- **Choice:** روايات (novels), علوم (science), تاريخ (history), أطفال (children),
  in Arabic, because category names are not translated (US-18).
- **Files:** `database/seeders/CategorySeeder.php`.

### C3. Book fields and limits
- **Choice:** the six required fields; quantity ≥ 1 on add and ≥ 0 on edit
  (US-04/06); price > 0; text limits of 255 characters (description 5000).
  `price` is `decimal(10,2)` (money must be exact) and is returned as a string
  such as `"5000.00"` so no precision is lost in JSON.
- **Extra safety:** `available_quantity` is an unsigned integer (can't go below
  0) and, on MySQL/MariaDB only, a `CHECK (price > 0)` constraint is added. It is
  skipped on SQLite so the tests keep working.
- **Files:** `StoreBookRequest`, `UpdateBookRequest`,
  `database/migrations/2026_12_20_000003_create_books_table.php`.

### C4. Editing a book: partial updates
- **Choice:** `PUT /api/books/{id}` accepts any subset of the six fields
  (`sometimes` rules). US-06 says "any of the six fields".

### C5. Search (US-08)
- **Choice:** one endpoint, `GET /api/books?search=...&by=name|author|category`,
  `name` by default. Partial match with SQL `LIKE '%text%'`, which is
  case-insensitive for English letters on both MySQL and SQLite. Without
  `search` it returns all books (the dashboard's books table). Results are
  sorted by name.

### C6. What the borrower and the owner see (US-09)
- **Choice:** one `BookResource` for both: the borrower gets `is_available` and
  `availability_label` only; the owner also gets `available_quantity`.
  `is_favorite` is only in the borrower's book details and favorites list
  (hearts in lists are OP-07, not built).
- **Files:** `app/Http/Resources/BookResource.php`.

## D. Cart and orders

### D1. Cart table shape
- **Question:** a `carts` table + `cart_books`, or only `cart_books`?
- **Choice:** only `cart_books (user_id, book_id)`, unique on the pair. Each
  borrower has exactly one cart, so a `carts` table would add nothing.
- **Files:** `2026_12_20_000004_create_cart_books_table.php`,
  `User::cartBooks()`.

### D2. Return dates are not stored in the cart (given)
- **Choice:** the app keeps them and sends them with the confirmation:
  `POST /api/orders` with `books: [{book_id, due_date}]` and `address`.
  The server requires exactly one due date for every book in the cart, and no
  other book (422 otherwise). Then the cart is emptied.
- **Files:** `StoreOrderRequest`, `OrderController@store`.

### D3. Due date range (US-10, adjustable)
- **Choice:** between tomorrow and 30 days after the order day, both included.
  30 is `LIBRARY_MAX_BORROW_DAYS`.
- **Files:** `config/library.php`, `StoreOrderRequest`.

### D4. Adding an unavailable book to the cart
- **Choice:** refused with 422. The app disables the button (US-09); the server
  checks too, because the frontend can't be trusted.

### D5. Address (given: separate table)
- **Choice:** `addresses (order_id unique, city, area, street, details)`. All four
  fields are required, because US-10 says the order is accepted only when the
  information is complete.
- **Files:** `2026_12_20_000008_create_addresses_table.php`, `StoreOrderRequest`.

### D6. Payment option 1, cash on delivery (given)
- **Choice:** no payment columns. Every order JSON still has
  `"payment_method": "cash_on_delivery"` so the app can show it (US-11, US-12).

### D7. Prices on old orders (US-06)
- **Choice:** `order_books.price` copies the book price when the order is placed;
  `orders.total_price` stores the sum. Editing a book later doesn't change old
  orders.

### D8. One copy per book (given)
- **Choice:** unique keys `(user_id, book_id)` on `cart_books` and
  `(order_id, book_id)` on `order_books`, plus `distinct` validation.

### D9. Availability check on confirmation
- **Choice:** inside a database transaction, the books are read with
  `lockForUpdate()` and every book must have quantity ≥ 1. If any doesn't, the
  whole order is refused with a message naming those books, and nothing is
  saved. The quantity is **not** reduced at this point (that happens on
  "Shipped", as the course file requires).

## E. Order management

### E1. How a status change is sent
- **Choice:** `PATCH /api/dashboard/orders/{id}/status` with the **target**
  status (`{"status": "shipped"}`). It must be exactly the next status;
  anything else (skip, same, backwards, after Delivered) is a 422 with a clear
  Arabic message.
- **Why:** sending the target (not "next") means a double click can't move the
  order two steps.
- **Files:** `Dashboard/OrderController@updateStatus`, `app/Enums/OrderStatus.php`.

### E2. Second availability check on "Shipped" (given, recommended)
- **Choice:** built. In one transaction: lock the order and its books, check
  that every book has quantity ≥ 1, then reduce each by 1. If one is missing,
  nothing changes and the order stays "Preparing" with a message naming the
  books.
- **Why:** without it, two "Preparing" orders for the last copy would make the
  quantity −1.

### E3. Recording a return (US-13)
- **Choice:** `POST /api/dashboard/orders/{order}/books/{book}/return`. Only when
  the order is "Delivered"; sets `order_books.returned_at` to today and adds 1
  to the book's quantity, in one transaction. Returning twice is a 422.
- `orders.shipped_at` and `orders.delivered_at` are also saved (useful for the
  owner; "Delivered" is when the borrowing period starts).

### E4. Confirmation dialogs (US-12, US-13)
- **Choice:** they are a frontend job. The server's part is that every change
  is final and validated.

### E5. Payment status
- **Choice:** `PATCH /api/dashboard/orders/{id}/payment-status` with
  `{"payment_status": "paid"}`. Only Unpaid → Paid; independent of the order
  status.

### E6. Order lists and pagination
- **Choice:** lists (orders, books, favorites, notifications) are not paginated.
- **Why:** a university library has few records, and pagination would make the
  Flutter and dashboard code harder. Can be added later with `->paginate()`.

## F. Notifications and reminders

### F1. The owner's bell (US-15, left to the team: polling or push)
- **Choice:** polling. The dashboard calls `GET /api/dashboard/orders/unseen`
  every 30 seconds; it returns `count` and the list (number, borrower name,
  time). An order counts as seen when the owner opens its details
  (`GET /api/dashboard/orders/{id}` sets `orders.seen_at`). Opening the list
  doesn't mark anything as seen.
- **Why:** polling needs nothing extra (no WebSocket server). `seen_at` is a
  column added to `orders` for this.

### F2. Reminder days and hour (US-14, adjustable)
- **Choice:** 3 days before, 1 day before and on the due date, every day at
  09:00 Asia/Damascus. Configurable in `config/library.php` / `.env`.
- Only books whose order is "Delivered" and that are not returned get
  reminders. If the job didn't run on a given day (server off), that day's
  reminder is simply skipped; it is not sent late.
- **Files:** `app/Console/Commands/SendReturnReminders.php`, `routes/console.php`.

### F3. Never the same reminder twice
- **Choice:** a `sent_reminders (order_book_id, days_before)` table with a unique
  key. The command inserts the row **before** sending; if the insert fails
  (already sent), it skips. This works even if two copies of the job run at the
  same time. `withoutOverlapping()` is also set on the schedule.

### F4. In-app notifications page
- **Choice:** Laravel's database notifications (`notifications` table). The
  reminder is saved there and pushed to the phone. Endpoints: list (newest
  first, with `unread_count`), unread count, mark one as read, mark all as
  read. Each entry has `order_id` so the app can open the order.
- Deleting notifications isn't offered (the story says they are kept).

### F5. Firebase (US-14)
- **Package:** `kreait/laravel-firebase` (and through it `kreait/firebase-php`),
  the standard Firebase Admin SDK for Laravel. Writing the Google OAuth and FCM
  HTTP calls by hand would be much longer and easier to get wrong.
- **Choice:** a small custom notification channel (`FcmChannel`). If
  `FIREBASE_CREDENTIALS` doesn't point to an existing file, or the user has no
  device token, or Firebase returns an error, the push is written to
  `storage/logs/laravel.log` and everything else continues. The credentials
  file is git-ignored.
- The app sends its token with `PUT /api/device-token` (a new `users.fcm_token`
  column).
- **How to add the credentials:** see "Firebase" in `README.md`.

### F6. Notifications are sent synchronously
- **Choice:** no queue worker; `QUEUE_CONNECTION=sync`.
- **Why:** reminders are sent once a day by a background command anyway, so a
  queue would add a container without benefit.

### F7. Who gets notifications
- **Choice:** borrowers get reminders; the owner gets only the bell (the story
  says "no notification outside the dashboard"). Order status notifications to
  borrowers are OP-06, not built.

## G. Reports

### G1. Layout (US-19/20, left to the team)
- **Choice:** two endpoints, one per report, both taking the same period, so the
  dashboard can show them stacked or in tabs. Charts are for the frontend; the
  JSON already has the numbers a chart needs.
- **Files:** `Dashboard/ReportController.php`, `ReportRequest.php`.

### G2. The period
- **Choice:** `from` and `to` (YYYY-MM-DD, inclusive), or `period=this_week` /
  `period=this_month`; nothing means this month. `from` after `to` is a 422 with
  the message "تاريخ البداية يجب ألا يكون بعد تاريخ النهاية."
- "This week" starts on **Saturday** and ends on Friday, the usual week in Syria.

### G3. What is counted
- Borrowed books: every `order_books` row whose **order date** is in the period
  (one book in one order = one borrowing). Top books: 5 by default, `?top=` to
  change it (1 to 50); ties are broken by book id.
- Orders: total, by **current** status (preparing, shipped, delivered, all
  listed even when 0), and by payment status.

## H. API conventions

### H1. Error format
- **Choice:** every error is `{"message": "..."}`; validation and business-rule
  errors (422) add `"errors": {"field": ["..."]}`, and `message` is the first
  error. Status codes: 200, 201, 401 (no/invalid token, wrong login), 403
  (wrong role), 404 (missing, or not yours), 405, 422, 429.
- A borrower asking for another borrower's order gets **404**, not 403, so they
  can't even learn that the order exists.
- **Files:** `bootstrap/app.php`.

### H2. Language (US-18, the team chose the mobile app)
- **Choice:** server messages and reminders are Arabic (`APP_LOCALE=ar`,
  `lang/ar/messages.php`, `lang/ar/validation.php`). Statuses are sent both as
  fixed English codes (`preparing`, `paid`, ...) that the app translates, and as
  Arabic labels (`status_label`). Switching the app language, RTL/LTR and
  remembering the choice are app-side; OP-08/OP-09 (server messages in English)
  are not built.

### H3. Success format
- **Choice:** single items and lists are wrapped in `data` (Laravel's API
  Resources). Actions add a `message`. Empty lists return `data: []` plus a
  `message` to show (for example "لا توجد طلبيات بعد.").

## I. Docker and tooling

### I1. Web server inside the container
- **Options:** Nginx + PHP-FPM (two processes/containers); `php artisan serve`.
- **Choice:** `php artisan serve` with `PHP_CLI_SERVER_WORKERS=4`.
- **Why:** one container, nothing extra to explain, good enough for a course
  project and the interview. Not meant for real production traffic.

### I2. Setup on start
- **Choice:** `docker/entrypoint.sh` (app container only) creates `.env`, runs
  `composer install`, `key:generate`, `migrate` and `db:seed`, each only when
  needed. So `docker compose up -d --build` is the only command for a fresh
  clone. Seeders are written so running them again never duplicates rows.

### I3. Scheduler
- **Choice:** a `scheduler` service using the same image, running
  `php artisan schedule:work`. It starts after the app container is healthy (so
  `vendor/` exists and migrations ran).

### I4. Demo data
- **Choice:** `DemoSeeder` (7 books, borrower `0911111111` / `password123`) runs
  only when `APP_ENV=local`, so Postman works straight away.

### I5. Tests use SQLite in memory, always
- **Choice:** `phpunit.xml` forces `DB_CONNECTION=sqlite` and
  `DB_DATABASE=:memory:` (as `<server>` and `<env>` with `force="true"`).
- **Why:** inside Docker `DB_CONNECTION=mysql` is set; without `force`, running
  the tests in the container would have wiped the development database. The
  same suite was also run once against MySQL 8.4 and passed.

### I6. Packages added
| Package | Why |
|---|---|
| `laravel/sanctum` | API tokens (`Authorization: Bearer`), required by the brief. Installed with `php artisan install:api`. |
| `kreait/laravel-firebase` | Firebase Cloud Messaging for US-14 (see F5). |

No other packages were added.

## J. Not built

The optional extras OP-01 to OP-15 are not built (the brief says so, and no
story needs one). In particular: no profile editing, no password change, no
saved address, no book images, no book deletion, no overdue label, no money
totals in reports, no server messages in English. The user stories' "out of
scope" list is also respected: no SMS code, no order cancellation, no map, no
bank cards, no borrower report, no copy tracking.
