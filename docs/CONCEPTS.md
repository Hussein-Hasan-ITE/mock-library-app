# Laravel concepts used in this project

Each concept: **what it is**, **why it is used here**, and **where** to look.
Read the files next to this text; every one has comments.

Contents: [Routes](#routes) · [Migrations](#migrations) ·
[Eloquent models](#eloquent-models) · [Fillable](#fillable-and-mass-assignment) ·
[Casts](#casts) · [Relationships](#relationships) · [Enums](#enums) ·
[Middleware](#middleware) · [Sanctum](#sanctum) · [Form Requests](#form-requests) ·
[API Resources](#api-resources) · [Route model binding](#route-model-binding) ·
[Exception handling](#exception-handling) · [Transactions and locks](#transactions-and-locks) ·
[Translations](#translations) · [Config](#config-and-env) ·
[Notifications](#notifications) · [Commands and the scheduler](#artisan-commands-and-the-scheduler) ·
[Seeders](#seeders) · [Factories](#factories) · [Tests](#feature-tests)

---

## Routes
- **What:** the list of URLs the app answers, and which controller method
  handles each. `Route::post('/register', [AuthController::class, 'register'])`.
  Routes in `routes/api.php` automatically start with `/api`.
- **Why here:** the whole contract of the API is readable in one file, grouped
  by who may call it (public, any user, borrower, owner).
- **Where:** `routes/api.php`; `routes/web.php` (just a "running" message).
  List them: `php artisan route:list --path=api`.

## Migrations
- **What:** PHP files that create or change tables. They are version control for
  the database: everyone runs the same files (`php artisan migrate`) and gets the
  same schema. Each has `up()` (apply) and `down()` (undo).
- **Why here:** the schema is created identically in MySQL (Docker) and SQLite
  (tests). Column types, foreign keys (`foreignId()->constrained()`), unique keys
  (`unique(['user_id', 'book_id'])`) and defaults all live here.
- **Database-specific SQL:** `CHECK (price > 0)` only runs on MySQL/MariaDB
  (`if (in_array(DB::getDriverName(), ['mysql', 'mariadb']))`), so SQLite tests
  don't break.
- **Where:** `database/migrations/`. The books migration has the CHECK example.

## Eloquent models
- **What:** one PHP class per table. A model object is one row:
  `$book->name`, `$book->save()`, `Book::where('author', 'like', '%x%')->get()`.
  Eloquent is Laravel's ORM (it writes the SQL for you).
- **Why here:** every controller reads and writes data through models, never
  raw SQL (except two small `selectRaw` counts in the reports).
- **Where:** `app/Models/`.

## Fillable and mass assignment
- **What:** `protected $fillable = [...]` lists the columns that may be set in
  one go from an array, e.g. `User::create($request->validated())`. Other columns
  are silently ignored. This protects against a request that sends extra fields.
- **Why here:** `role` is deliberately **not** fillable in `User`, so sending
  `"role": "owner"` to `/register` can't create an owner (tested in `AuthTest`).
  The role is set explicitly in `OwnerSeeder`.
- **Also:** `$hidden` hides `password` and `fcm_token` from JSON; `$attributes`
  gives default values (`role` = borrower, `status` = preparing).
- **Where:** every model in `app/Models/`, especially `User.php`.

## Casts
- **What:** automatic conversion between database values and PHP types,
  declared in `casts()`.
- **Why here:**
  - `'password' => 'hashed'`: assigning a password hashes it automatically.
  - `'status' => OrderStatus::class`: `$order->status` is an enum, not a string.
  - `'price' => 'decimal:2'`: money stays exact (`"5000.00"`).
  - `'due_date' => 'date'`, `'seen_at' => 'datetime'`: Carbon date objects, so
    `$orderBook->due_date->toDateString()` works.
  - `'available_quantity' => 'integer'`.
- **Where:** `User.php`, `Book.php`, `Order.php`, `OrderBook.php`.

## Relationships
Defined as methods on the models; used like `$order->orderBooks` or
`$user->orders()->create([...])`.

| Type | What it means | Example here |
|---|---|---|
| `hasMany` (one-to-many) | one row owns many rows of another table, which hold its id | `Category::books()`, `User::orders()`, `Order::orderBooks()` |
| `belongsTo` (inverse) | this row holds the other row's id | `Book::category()`, `Order::user()`, `OrderBook::book()` |
| `hasOne` (one-to-one) | like hasMany but exactly one | `Order::address()` (`addresses.order_id` is unique) |
| `belongsToMany` (many-to-many) | linked through a middle (pivot) table | `User::cartBooks()` (`cart_books`), `User::favoriteBooks()` and `Book::favoritedBy()` (`favorites`) |
| polymorphic `morphMany` | a table that can belong to several kinds of model | `User::notifications()` and `User::tokens()` (from the `Notifiable` / `HasApiTokens` traits) |

Useful methods seen in the code:
- `with('category')` **eager loading**: load relations in one extra query
  instead of one per row (avoids the "N+1 queries" problem).
- `withCount('orderBooks')` adds `order_books_count` without loading the rows.
- `attach`, `detach`, `syncWithoutDetaching` add/remove pivot rows (cart, favorites).
- `withTimestamps()` and `as('favorite')` on `favoriteBooks()` give access to
  `$book->favorite->created_at` (when it was favorited).
- `whereHas('order', fn ($q) => ...)` filters by a related table.
- **Where:** `app/Models/`; used in every controller.

## Enums
- **What:** PHP 8.1+ "backed enums": a fixed list of named values, each stored as
  a string in the database.
- **Why here:** statuses can't be misspelled, and the rules live with them:
  `OrderStatus::next()` says which status may follow, `label()` gives the Arabic
  name. `Rule::enum(OrderStatus::class)` validates input against the list.
- **Where:** `app/Enums/`; used in models (casts), `Dashboard/OrderController`,
  `ReportController`, `ListOrdersRequest`, `UpdateOrderStatusRequest`.

## Middleware
- **What:** code that runs before (or after) a controller, for every request on
  a route. It can stop the request early.
- **Why here:**
  - `auth:sanctum` (built in) requires a valid token, else 401.
  - `role:owner` / `role:borrower` is our own `EnsureUserHasRole`, else 403.
    The `:owner` part is a parameter passed to `handle()`.
  - `throttle:10,1` (built in) limits login attempts to 10 per minute.
- **Where:** `app/Http/Middleware/EnsureUserHasRole.php`; the `role` alias is
  registered in `bootstrap/app.php`; applied in `routes/api.php`.

## Sanctum
- **What:** Laravel's package for API tokens. After login,
  `$user->createToken('mobile-app')->plainTextToken` returns a token like
  `3|qJ5u...`. The app sends it in every request:
  `Authorization: Bearer 3|qJ5u...`. Only a hash of it is stored
  (`personal_access_tokens`).
- **Why here:** the mobile app and the dashboard are separate clients, so
  tokens are simpler than cookies/sessions. Logout deletes the current token:
  `$request->user()->currentAccessToken()->delete()`.
- **Where:** `AuthController`, `User` (`HasApiTokens`), `config/sanctum.php`,
  the `auth:sanctum` middleware. Installed with `php artisan install:api`. In
  tests, `Sanctum::actingAs($user)` (`tests/TestCase.php`).

## Form Requests
- **What:** a class per form that holds its validation rules. Type-hint it in a
  controller method and Laravel validates **before** the method runs; on failure
  it answers 422 with the errors. `$request->validated()` returns only the
  validated fields.
- **Why here:** controllers stay short and only deal with valid data. Custom
  Arabic messages go in `messages()`; `prepareForValidation()` trims the
  category name.
- **Where:** `app/Http/Requests/` (e.g. `RegisterRequest` with the `09` regex,
  `StoreOrderRequest` with the date range, `ReportRequest` with a `period()` helper).

## API Resources
- **What:** classes that turn a model into an array for the JSON response,
  e.g. `new BookResource($book)` or `BookResource::collection($books)`.
- **Why here:** the JSON shape is decided in one place, independent of the
  table. It also lets the shape depend on who asks: `BookResource` shows the
  exact `available_quantity` only to the owner (`$this->when($isOwner, ...)`).
  `whenLoaded()`, `whenCounted()` and `whenHas()` include a field only if it was
  loaded. `->additional(['message' => ...])` adds keys next to `data`.
- **Where:** `app/Http/Resources/`.

## Route model binding
- **What:** a route parameter named like a type-hinted model (`{book}` and
  `Book $book`) is replaced by the model with that id. A missing id becomes 404.
- **Why here:** saves a `Book::findOrFail($id)` in every method.
- **Where:** `BookController@show`, `Dashboard\OrderController@show`, ...
  On purpose **not** used in `OrderController@show` (borrower): there the order
  is searched from `$request->user()->orders()`, so another borrower's order is
  a 404.

## Exception handling
- **What:** in `bootstrap/app.php`, `withExceptions()` decides how errors are
  turned into responses.
- **Why here:** one error format for the whole API (`{"message": ..., "errors": ...}`)
  with Arabic messages for 401, 403, 404, 405, 422 and 429. Controllers just
  `throw ValidationException::withMessages([...])` for business rules
  ("already in the cart", "status must move forward") and get a 422.
- **Where:** `bootstrap/app.php`.

## Transactions and locks
- **What:** `DB::transaction(function () { ... })` runs several queries as one
  unit: if anything throws, everything is undone (rollback). `lockForUpdate()`
  locks the selected rows until the transaction ends, so two requests can't
  change them at the same time.
- **Why here:**
  - Placing an order writes the order, its books, its address and empties the
    cart: all or nothing. If a book is unavailable, nothing is saved.
  - "Shipped" changes the status **and** several quantities; locking the order
    and books stops a double click (or two orders for the last copy) from
    making a quantity negative.
  - "Returned" sets the return date and adds 1 to the quantity together.
- **Where:** `OrderController@store`, `Dashboard\OrderController@updateStatus`,
  `@returnBook`.

## Translations
- **What:** `__('messages.cart_added')` returns the text for the key in the
  current language (`APP_LOCALE=ar` → `lang/ar/messages.php`). Validation
  messages come from `lang/ar/validation.php`, with field names translated in
  its `attributes` array. `trans_choice()` picks the right plural.
- **Why here:** US-18: server messages are Arabic. All texts are in two files,
  so changing a message never means hunting in the code.
- **Where:** `lang/ar/`; `BookReturnReminder::body()` uses `trans_choice` for
  "يوم واحد / يومان / 3 أيام".

## Config and .env
- **What:** `config/*.php` files hold settings; they read secrets and
  per-machine values from `.env` with `env('NAME', default)`. Code reads them
  with `config('library.max_borrow_days')`.
- **Why here:** the "adjustable numbers" of the stories (30 days, reminder days,
  09:00, top 5) and the owner's login are in `config/library.php`, changeable
  from `.env` without touching code.
- **Where:** `config/library.php`, `config/app.php` (timezone, locale), `.env.example`.

## Notifications
- **What:** a Notification class describes a message once and sends it through
  one or more **channels** (`via()`): `database` saves it in the `notifications`
  table; mail, SMS, or custom channels deliver it elsewhere.
  `$user->notify(new BookReturnReminder(...))` sends it.
- **Why here:** one reminder is both saved for the in-app notifications page
  (`database` channel, `toArray()`) and pushed to the phone (our custom
  `FcmChannel`, `toFcm()`). `$user->notifications`, `unreadNotifications`
  and `markAsRead()` come for free.
- **Custom channel:** `FcmChannel::send()` uses Firebase if credentials exist;
  otherwise it logs the message, so nothing crashes.
- **Where:** `app/Notifications/BookReturnReminder.php`,
  `app/Notifications/Channels/FcmChannel.php`, `NotificationController`.

## Artisan commands and the scheduler
- **What:** an Artisan command is a class you can run from the terminal
  (`php artisan library:send-return-reminders`). The scheduler
  (`routes/console.php`) says when commands run automatically
  (`->dailyAt('09:00')`); `php artisan schedule:work` keeps checking it every
  minute.
- **Why here:** US-14 reminders must go out every morning by themselves. The
  `scheduler` Docker service runs `schedule:work`.
- **Never twice:** the command inserts into `sent_reminders` (unique key)
  before sending; a second run that day fails the insert and skips.
- **Where:** `app/Console/Commands/SendReturnReminders.php`, `routes/console.php`,
  `docker-compose.yml` (scheduler). Check with `php artisan schedule:list`.

## Seeders
- **What:** classes that put starting data in the database (`php artisan db:seed`).
- **Why here:** US-03 says the owner account already exists (no sign-up page),
  and US-05 says default categories exist from the first run. Both come from
  seeders, written with `firstOrCreate` / `firstOrNew` so running them again
  never makes duplicates (the Docker container runs them on every start).
  `DemoSeeder` adds sample books and a borrower, only when `APP_ENV=local`.
- **Where:** `database/seeders/`.

## Factories
- **What:** recipes for fake model rows, used in tests:
  `Book::factory()->unavailable()->create()`, `User::factory()->owner()->create()`.
- **Why here:** each test builds exactly the data it needs in one line.
- **Where:** `database/factories/`.

## Feature tests
- **What:** tests that send real HTTP requests to the app
  (`$this->postJson('/api/orders', [...])`) and check the response
  (`->assertCreated()->assertJsonPath('data.status', 'preparing')`) and the
  database (`assertDatabaseHas`). `RefreshDatabase` gives every test an empty
  database. `travelTo()` fakes the current date; `Log::spy()` checks log calls.
- **Why here:** every story's acceptance criteria is a test, so you can change
  code and know in two seconds if something broke. They run on in-memory SQLite
  (forced in `phpunit.xml`), so they are fast and never touch MySQL data.
- **Where:** `tests/Feature/` (one file per story group), helpers in
  `tests/TestCase.php`. Run: `php artisan test` or
  `php artisan test --filter=PlaceOrderTest`.
