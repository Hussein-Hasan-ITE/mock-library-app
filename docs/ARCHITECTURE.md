# Architecture

The big picture of the Library API, for a beginner. For the Laravel words
used here (model, middleware, resource...), see [CONCEPTS.md](CONCEPTS.md).

## 1. Who talks to what

```mermaid
flowchart LR
    F[Flutter mobile app<br/>borrowers] -- HTTPS JSON<br/>Bearer token --> API
    W[Web dashboard<br/>library owner] -- HTTPS JSON<br/>Bearer token --> API
    subgraph Docker
        API[Laravel API<br/>app container]
        SCH[Scheduler<br/>container]
        DB[(MySQL)]
        PMA[phpMyAdmin]
    end
    API --> DB
    SCH -- every morning: reminders --> DB
    SCH -- push --> FCM[Firebase Cloud Messaging]
    FCM --> F
    PMA --> DB
```

- The API only speaks JSON. It has no web pages; the mobile app and the
  dashboard are separate projects that call it.
- There are two roles: **borrower** (the mobile app) and **owner** (the
  dashboard). The role decides which endpoints you may call.
- The scheduler container runs the daily return reminders (US-14).

## 2. The database

All tables and their relationships. `PK` = primary key, `FK` = foreign key,
`UK` = unique.

```mermaid
erDiagram
    users ||--o{ orders : "places"
    users ||--o{ cart_books : "has in cart"
    users ||--o{ favorites : "likes"
    users ||--o{ notifications : "receives"
    users ||--o{ personal_access_tokens : "logs in with"
    categories ||--o{ books : "contains"
    books ||--o{ cart_books : "is in"
    books ||--o{ favorites : "is in"
    books ||--o{ order_books : "is borrowed in"
    orders ||--|{ order_books : "contains"
    orders ||--|| addresses : "is delivered to"
    order_books ||--o{ sent_reminders : "was reminded"

    users {
        bigint id PK
        string name
        string mobile UK "10 digits, starts with 09"
        string password "hashed"
        enum role "borrower | owner"
        string fcm_token "nullable, phone push token"
        timestamps created_at_updated_at
    }
    categories {
        bigint id PK
        string name UK
        timestamps created_at_updated_at
    }
    books {
        bigint id PK
        bigint category_id FK
        string name
        string author
        int available_quantity "unsigned, >= 0"
        decimal price "10,2 and > 0"
        text description
        timestamps created_at_updated_at
    }
    cart_books {
        bigint id PK
        bigint user_id FK "UK with book_id"
        bigint book_id FK
        timestamps created_at_updated_at
    }
    favorites {
        bigint id PK
        bigint user_id FK "UK with book_id"
        bigint book_id FK
        timestamps created_at_updated_at "created_at = sort order"
    }
    orders {
        bigint id PK "the order number"
        bigint user_id FK
        enum status "preparing | shipped | delivered"
        enum payment_status "unpaid | paid"
        decimal total_price
        timestamp seen_at "nullable, owner opened it (bell)"
        timestamp shipped_at "nullable"
        timestamp delivered_at "nullable"
        timestamps created_at_updated_at "created_at = order date"
    }
    order_books {
        bigint id PK
        bigint order_id FK "UK with book_id"
        bigint book_id FK
        decimal price "price when ordered"
        date due_date
        date returned_at "nullable = not returned"
        timestamps created_at_updated_at
    }
    addresses {
        bigint id PK
        bigint order_id FK "UK: one per order"
        string city
        string area
        string street
        string details
        timestamps created_at_updated_at
    }
    sent_reminders {
        bigint id PK
        bigint order_book_id FK "UK with days_before"
        tinyint days_before "3, 1 or 0"
        timestamps created_at_updated_at
    }
    notifications {
        uuid id PK
        string type
        morphs notifiable "the user"
        text data "JSON: title, body, order_id..."
        timestamp read_at "nullable = unread"
        timestamps created_at_updated_at
    }
    personal_access_tokens {
        bigint id PK
        morphs tokenable "the user"
        string token UK "hashed"
        timestamps created_at_updated_at
    }
```

Laravel also creates its own housekeeping tables: `migrations`, `cache`,
`cache_locks`, `jobs`, `job_batches`, `failed_jobs` and `sessions`.

Important rules the database itself enforces:

| Rule | How |
|---|---|
| A mobile number is used once | `users.mobile` unique |
| Category names are unique | `categories.name` unique |
| One copy of each book per cart / per order | unique `(user_id, book_id)` on `cart_books`; `(order_id, book_id)` on `order_books` |
| One address per order | `addresses.order_id` unique |
| A reminder is never sent twice | unique `(order_book_id, days_before)` on `sent_reminders` |
| Quantity never negative, price positive | `available_quantity` unsigned; `CHECK (price > 0)` on MySQL |
| A category with books can't be deleted, nor a book that was ordered | `restrictOnDelete()` on `books.category_id` and `order_books.book_id` |

## 3. How the models relate

| Model | Relationship | Method | Type |
|---|---|---|---|
| `User` | a borrower has many orders | `orders()` | one-to-many (`hasMany`) |
| `User` | cart books | `cartBooks()` | many-to-many (`belongsToMany`, table `cart_books`) |
| `User` | favorite books | `favoriteBooks()` | many-to-many (`belongsToMany`, table `favorites`) |
| `User` | in-app notifications | `notifications()` (from `Notifiable`) | polymorphic one-to-many |
| `User` | API tokens | `tokens()` (from `HasApiTokens`) | polymorphic one-to-many |
| `Category` | its books | `books()` | one-to-many |
| `Book` | its category | `category()` | inverse (`belongsTo`) |
| `Book` | every order line with it | `orderBooks()` | one-to-many |
| `Book` | users who favorited it | `favoritedBy()` | many-to-many |
| `Order` | the borrower | `user()` | `belongsTo` |
| `Order` | its lines | `orderBooks()` | one-to-many |
| `Order` | its address | `address()` | one-to-one (`hasOne`) |
| `OrderBook` | its order / its book | `order()`, `book()` | `belongsTo` |
| `OrderBook` | reminders sent | `sentReminders()` | one-to-many |
| `Address` | its order | `order()` | `belongsTo` |
| `SentReminder` | its order line | `orderBook()` | `belongsTo` |

Why is `order_books` a model (`OrderBook`) while `cart_books` and `favorites`
are not? Because an order line has its own data (price, due date, return
date) that we read and update often; the cart and favorites only link a user
to a book.

## 4. How a request travels

Example: the owner presses "Shipped",
`PATCH /api/dashboard/orders/12/status` with `{"status": "shipped"}`.

```mermaid
sequenceDiagram
    autonumber
    participant C as Dashboard
    participant R as routes/api.php
    participant M as Middleware
    participant FR as UpdateOrderStatusRequest
    participant CT as Dashboard\OrderController
    participant MD as Models (Order, Book)
    participant DB as MySQL
    participant RS as OrderResource

    C->>R: PATCH /api/dashboard/orders/12/status
    R->>M: auth:sanctum
    M->>DB: find the token
    alt no or bad token
        M-->>C: 401 {"message": "يجب تسجيل الدخول أولًا."}
    end
    R->>M: role:owner
    alt not the owner
        M-->>C: 403 {"message": "ليس لديك صلاحية..."}
    end
    R->>MD: route model binding: Order 12
    alt no such order
        MD-->>C: 404
    end
    R->>FR: validate {"status": "shipped"}
    alt invalid
        FR-->>C: 422 {"message", "errors"}
    end
    FR->>CT: updateStatus(request, order)
    CT->>DB: BEGIN transaction
    CT->>MD: lock order + books, check next status and quantities
    CT->>DB: books.available_quantity - 1, orders.status = shipped
    CT->>DB: COMMIT
    CT->>RS: new OrderResource(order)
    RS-->>C: 200 {"data": {...}, "message": "..."}
```

In words:

1. **Route** (`routes/api.php`) matches the method and URL to a controller
   method and lists the middleware.
2. **Middleware** runs first: `auth:sanctum` finds the user from the Bearer
   token (401 if none); `role:owner` checks the role (403).
3. **Route model binding** turns `{order}` into an `Order` model (404 if it
   doesn't exist).
4. **Form Request** validates the body (422 with errors if it is wrong). The
   controller only runs with valid data.
5. **Controller** does the work: business rules, a transaction, models.
6. **Models** (Eloquent) read and write the database.
7. **API Resource** turns the model into the JSON shape the apps expect.
8. Any exception on the way is turned into the standard error JSON by
   `bootstrap/app.php`.

## 5. Order life cycle

```mermaid
stateDiagram-v2
    [*] --> Preparing: borrower confirms the cart<br/>(availability checked, cart emptied)
    Preparing --> Shipped: owner presses "Shipped"<br/>(2nd availability check, quantity - 1 per book)
    Shipped --> Delivered: owner presses "Delivered"<br/>(borrowing period and reminders start)
    Delivered --> [*]
    note right of Delivered
        Per book: owner presses "Returned"
        returned_at = today, quantity + 1,
        no more reminders for that book.
    end note
```

Payment status is separate: `unpaid → paid`, at any time, by the owner only.

## 6. Folder map

| Folder | Contains |
|---|---|
| `routes/api.php` | all endpoints, grouped by who may call them |
| `routes/console.php` | the schedule (daily reminders) |
| `app/Http/Controllers` | `AuthController`, `CategoryController`, `BookController`, `CartController`, `OrderController`, `FavoriteController`, `NotificationController` |
| `app/Http/Controllers/Dashboard` | `OrderController`, `ReportController` (owner only) |
| `app/Http/Requests` | validation classes, one per form |
| `app/Http/Resources` | JSON shapes |
| `app/Http/Middleware` | `EnsureUserHasRole` |
| `app/Models` | `User`, `Category`, `Book`, `Order`, `OrderBook`, `Address`, `SentReminder` |
| `app/Enums` | `UserRole`, `OrderStatus`, `PaymentStatus` |
| `app/Notifications` | `BookReturnReminder`, `Channels/FcmChannel` |
| `app/Console/Commands` | `SendReturnReminders` |
| `bootstrap/app.php` | middleware alias, JSON error format |
| `config/library.php` | adjustable numbers (30 days, reminder days, 09:00, top 5, owner login) |
| `lang/ar` | Arabic messages and validation texts |
| `database/` | migrations, seeders, factories |
| `tests/Feature` | feature tests |

## 7. Story map <a id="story-map"></a>

Every user story, where it lives in the code, and which tests prove it.
Controller paths are under `app/Http/Controllers/`; tests under `tests/Feature/`.

| Story | Routes | Controller | Models | Tests |
|---|---|---|---|---|
| US-01 Borrower sign-up | `POST /register` | `AuthController@register` | `User` | `AuthTest` |
| US-02 Borrower login/logout | `POST /login`, `POST /logout`, `GET /me` | `AuthController@login`, `@logout`, `@me` | `User`, Sanctum token | `AuthTest` |
| US-03 Owner login/logout | `POST /owner/login`, `POST /logout` | `AuthController@ownerLogin`, `@logout`; `OwnerSeeder` | `User` | `AuthTest` |
| US-04 Add book | `POST /books` | `BookController@store` | `Book`, `Category` | `BookTest` |
| US-05 Add category | `GET /categories`, `POST /categories` | `CategoryController@index`, `@store`; `CategorySeeder` | `Category` | `CategoryTest` |
| US-06 Edit book | `PUT /books/{book}` | `BookController@update` | `Book` | `BookTest`, `ManageOrdersTest` (old price kept) |
| US-07 Browse by category | `GET /categories`, `GET /categories/{category}/books` | `CategoryController@index`, `@books` | `Category`, `Book` | `CategoryTest` |
| US-08 Search | `GET /books?search=&by=` | `BookController@index` | `Book`, `Category` | `BookTest` |
| US-09 Book details | `GET /books/{book}` | `BookController@show` | `Book`, `User` (favorite) | `BookTest`, `FavoritesTest` |
| US-10 Place an order | `GET/POST /cart`, `DELETE /cart/{book}`, `POST /orders` | `CartController`, `OrderController@store` | `User` (cart), `Book`, `Order`, `OrderBook`, `Address` | `CartTest`, `PlaceOrderTest` |
| US-11 My orders | `GET /orders`, `GET /orders/{order}` | `OrderController@index`, `@show` | `Order`, `OrderBook`, `Address` | `MyOrdersTest` |
| US-12 Manage orders | `GET /dashboard/orders`, `GET /dashboard/orders/{order}`, `PATCH .../status`, `PATCH .../payment-status` | `Dashboard\OrderController@index`, `@show`, `@updateStatus`, `@updatePaymentStatus` | `Order`, `OrderBook`, `Book` | `ManageOrdersTest`, `MyOrdersTest` (borrower can't change) |
| US-13 Record a returned book | `POST /dashboard/orders/{order}/books/{book}/return` | `Dashboard\OrderController@returnBook` | `OrderBook`, `Book` | `ReturnBookTest` |
| US-14 Return reminders | `PUT /device-token`, `GET /notifications`, `GET /notifications/unread-count`, `POST /notifications/{id}/read`, `POST /notifications/read-all`; command `library:send-return-reminders` | `NotificationController`, `AuthController@updateDeviceToken`, `Console/Commands/SendReturnReminders`, `Notifications/BookReturnReminder`, `Notifications/Channels/FcmChannel` | `OrderBook`, `SentReminder`, `User` (notifications) | `ReturnRemindersTest` |
| US-15 Owner's new-order bell | `GET /dashboard/orders/unseen`, `GET /dashboard/orders/{order}` (marks seen) | `Dashboard\OrderController@unseen`, `@show` | `Order` (`seen_at`) | `OwnerBellTest` |
| US-16 Add/remove favorite | `POST /favorites/{book}`, `DELETE /favorites/{book}` | `FavoriteController@store`, `@destroy` | `User` (favoriteBooks) | `FavoritesTest` |
| US-17 Favorites page | `GET /favorites` | `FavoriteController@index` | `User`, `Book` | `FavoritesTest` |
| US-18 App language | all (Arabic messages, status codes + labels) | `lang/ar/*`, `bootstrap/app.php`, enums' `label()` | — | `LanguageTest`, Arabic messages checked across all tests |
| US-19 Borrowed books report | `GET /dashboard/reports/borrowed-books` | `Dashboard\ReportController@borrowedBooks` | `OrderBook`, `Order` | `ReportsTest` |
| US-20 Orders report | `GET /dashboard/reports/orders` | `Dashboard\ReportController@orders` | `Order` | `ReportsTest` |

Role checks (borrower vs owner) are tested in `AuthTest` and in each story's
test file (for example "borrower cannot add a category").
