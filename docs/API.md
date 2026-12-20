# API contract

Base URL (Docker): `http://localhost:8080/api`

The same endpoints are in the Postman collection: `docs/postman_collection.json`.

## Conventions

**Headers** for every request:

| Header | Value | When |
|---|---|---|
| `Accept` | `application/json` | always (so errors come back as JSON) |
| `Content-Type` | `application/json` | when there is a body |
| `Authorization` | `Bearer <token>` | every endpoint except register and the two logins |

**Who may call it**

- **Public**: no token.
- **Any user**: a borrower or the owner token.
- **Borrower**: a borrower token only (the owner gets 403).
- **Owner**: the owner token only (a borrower gets 403).

**Success responses** put the result in `data`. Actions also return a
`message` (Arabic) that the app can show. An empty list returns `"data": []`
and a `message` such as `"لا توجد طلبيات بعد."`.

**Error responses** always have the same shape:

```json
{ "message": "حقل الاسم مطلوب.", "errors": { "name": ["حقل الاسم مطلوب."] } }
```

`errors` is only present with 422. `message` is always there.

| Code | Meaning | Example `message` |
|---|---|---|
| 401 | No token, invalid token, or wrong login | `يجب تسجيل الدخول أولًا.` / `رقم الموبايل أو كلمة السر غير صحيح.` |
| 403 | Logged in with the wrong role | `ليس لديك صلاحية للقيام بهذا الإجراء.` |
| 404 | Not found, or belongs to someone else | `العنصر المطلوب غير موجود.` |
| 405 | Wrong HTTP method for this URL | `طريقة الطلب غير مسموحة لهذا الرابط.` |
| 422 | Invalid data or a business rule refused it | depends |
| 429 | Too many login attempts (more than 10 a minute) | `محاولات كثيرة، يرجى المحاولة لاحقًا.` |

The common errors 401 (missing token) and 403 (wrong role) apply to every
protected endpoint and are not repeated below.

**Fixed codes** (the app translates them; `*_label` fields carry the Arabic name):

| Field | Values |
|---|---|
| `role` | `borrower`, `owner` |
| `status` | `preparing` (قيد التحضير), `shipped` (تم الإرسال), `delivered` (مستلمة) |
| `payment_status` | `unpaid` (غير مدفوع), `paid` (مدفوع) |
| `payment_method` | always `cash_on_delivery` |

Money values are strings with two decimals (`"5000.00"`). Dates are
`YYYY-MM-DD`; date-times are ISO 8601 in the Asia/Damascus timezone.

---

## Contents

| # | Method | URL | Who | Story |
|---|---|---|---|---|
| 1 | POST | `/register` | Public | US-01 |
| 2 | POST | `/login` | Public | US-02 |
| 3 | POST | `/owner/login` | Public | US-03 |
| 4 | POST | `/logout` | Any user | US-02, US-03 |
| 5 | GET | `/me` | Any user | |
| 6 | GET | `/categories` | Any user | US-07 |
| 7 | POST | `/categories` | Owner | US-05 |
| 8 | GET | `/categories/{id}/books` | Any user | US-07 |
| 9 | GET | `/books` | Any user | US-08 |
| 10 | GET | `/books/{id}` | Any user | US-09 |
| 11 | POST | `/books` | Owner | US-04 |
| 12 | PUT | `/books/{id}` | Owner | US-06 |
| 13 | GET | `/cart` | Borrower | US-10 |
| 14 | POST | `/cart` | Borrower | US-10 |
| 15 | DELETE | `/cart/{bookId}` | Borrower | US-10 |
| 16 | POST | `/orders` | Borrower | US-10 |
| 17 | GET | `/orders` | Borrower | US-11 |
| 18 | GET | `/orders/{id}` | Borrower | US-11 |
| 19 | GET | `/favorites` | Borrower | US-17 |
| 20 | POST | `/favorites/{bookId}` | Borrower | US-16 |
| 21 | DELETE | `/favorites/{bookId}` | Borrower | US-16, US-17 |
| 22 | PUT | `/device-token` | Borrower | US-14 |
| 23 | GET | `/notifications` | Borrower | US-14 |
| 24 | GET | `/notifications/unread-count` | Borrower | US-14 |
| 25 | POST | `/notifications/{id}/read` | Borrower | US-14 |
| 26 | POST | `/notifications/read-all` | Borrower | US-14 |
| 27 | GET | `/dashboard/orders` | Owner | US-12 |
| 28 | GET | `/dashboard/orders/unseen` | Owner | US-15 |
| 29 | GET | `/dashboard/orders/{id}` | Owner | US-12, US-15 |
| 30 | PATCH | `/dashboard/orders/{id}/status` | Owner | US-12 |
| 31 | PATCH | `/dashboard/orders/{id}/payment-status` | Owner | US-12 |
| 32 | POST | `/dashboard/orders/{id}/books/{bookId}/return` | Owner | US-13 |
| 33 | GET | `/dashboard/reports/borrowed-books` | Owner | US-19 |
| 34 | GET | `/dashboard/reports/orders` | Owner | US-20 |

---

## Authentication

### 1. POST `/register` (US-01)
Public. Creates a **borrower** and logs them in.

Body:
```json
{ "name": "سامر", "mobile": "0912345678", "password": "secret123" }
```
Rules: `name` required; `mobile` 10 digits starting with `09`, unique;
`password` at least 8 characters. Any `role` field is ignored.

201:
```json
{
  "message": "تم إنشاء الحساب بنجاح.",
  "data": {
    "user": { "id": 2, "name": "سامر", "mobile": "0912345678", "role": "borrower" },
    "token": "3|qJ5u...Xr"
  }
}
```
Errors: 422 (`يجب أن يتكون رقم الموبايل من 10 أرقام وأن يبدأ بـ 09.`,
`رقم الموبايل مستخدم من قبل.`, `يجب أن يتكون كلمة السر من 8 أحرف على الأقل.`).

### 2. POST `/login` (US-02)
Public. Borrowers only.

Body: `{ "mobile": "0911111111", "password": "password123" }`

200: same shape as register (`message`, `data.user`, `data.token`).

Errors: 401 `{"message": "رقم الموبايل أو كلمة السر غير صحيح."}` for a wrong
password, an unknown number, or an owner account. 422 if a field is missing.
429 after 10 attempts in a minute.

### 3. POST `/owner/login` (US-03)
Public. The owner only. Same body, response and errors as `/login`
(a borrower account gets the generic 401).

### 4. POST `/logout`
Any user. Deletes the token used for this request (and, for a borrower, the
saved device token). No body.

200: `{ "message": "تم تسجيل الخروج بنجاح." }`. Using the same token again gives 401.

### 5. GET `/me`
Any user. 200: `{ "data": { "id": 2, "name": "سامر", "mobile": "0911111111", "role": "borrower" } }`

---

## Categories and books

### 6. GET `/categories` (US-07)
Any user. Sorted by name.

200:
```json
{ "data": [ { "id": 4, "name": "أطفال", "books_count": 1 }, { "id": 1, "name": "روايات", "books_count": 3 } ] }
```

### 7. POST `/categories` (US-05)
Owner. Body: `{ "name": "فلسفة" }` (spaces around it are trimmed).

201: `{ "data": { "id": 5, "name": "فلسفة" }, "message": "تمت إضافة التصنيف بنجاح." }`

Errors: 422 `هذا التصنيف موجود من قبل.` / `حقل الاسم مطلوب.`

### 8. GET `/categories/{id}/books` (US-07)
Any user. The category's books sorted by name, including unavailable ones.

200 (as a borrower):
```json
{
  "data": [
    {
      "id": 1,
      "name": "Harry Potter and the Philosopher's Stone",
      "author": "J. K. Rowling",
      "price": "5000.00",
      "description": "وصف تجريبي للكتاب.",
      "category": { "id": 1, "name": "روايات" },
      "is_available": true,
      "availability_label": "متوفر"
    }
  ]
}
```
As the owner, each book also has `"available_quantity": 3`.
An empty category: `{ "data": [], "message": "لا توجد كتب في هذا التصنيف حاليًا." }`.

Errors: 404 for an unknown category.

### 9. GET `/books` (US-08)
Any user. Query parameters (both optional):

| Param | Values | Default |
|---|---|---|
| `search` | any text (partial, case-insensitive for English) | none: all books |
| `by` | `name`, `author`, `category` | `name` |

Example: `/books?search=sagan&by=author`. 200: like endpoint 8.
No match: `{ "data": [], "message": "لا توجد كتب مطابقة." }`.

Errors: 422 if `by` is another value.

### 10. GET `/books/{id}` (US-09)
Any user. 200 (borrower):
```json
{
  "data": {
    "id": 5, "name": "Cosmos", "author": "Carl Sagan", "price": "6500.00",
    "description": "...", "category": { "id": 2, "name": "علوم" },
    "is_available": true, "availability_label": "متوفر", "is_favorite": false
  }
}
```
The owner gets `available_quantity` instead of `is_favorite`.

Errors: 404.

### 11. POST `/books` (US-04)
Owner. All fields required:
```json
{ "name": "Cosmos", "category_id": 2, "author": "Carl Sagan", "available_quantity": 4, "price": 6500, "description": "About the universe." }
```
Rules: `category_id` must exist; `available_quantity` integer ≥ 1; `price` > 0.

201: `{ "data": { ...book, "available_quantity": 4 }, "message": "تمت إضافة الكتاب بنجاح." }`

Errors: 422 with one message per invalid field, e.g. `حقل المؤلف مطلوب.`

### 12. PUT `/books/{id}` (US-06)
Owner. Send any of the six fields; same rules, except
`available_quantity` may be 0. Example: `{ "available_quantity": 0 }`.

200: `{ "data": { ...book }, "message": "تم تعديل الكتاب بنجاح." }`

Errors: 404, 422.

---

## Cart and orders (borrower)

### 13. GET `/cart` (US-10)
Borrower. 200:
```json
{ "data": [ { ...book } ], "total_price": "11500.00", "message": null }
```
Empty cart: `"data": []`, `"total_price": "0.00"`, `"message": "السلة فارغة."`.

### 14. POST `/cart` (US-10)
Borrower. Body: `{ "book_id": 5 }`

201: `{ "message": "تمت إضافة الكتاب إلى السلة." }`

Errors: 422 `هذا الكتاب موجود في السلة من قبل.` /
`هذا الكتاب غير متوفر حاليًا ولا يمكن إضافته إلى السلة.` /
`القيمة المختارة لـ الكتاب غير موجودة.`

### 15. DELETE `/cart/{bookId}` (US-10)
Borrower. 200: `{ "message": "تمت إزالة الكتاب من السلة." }`

Errors: 404 `هذا الكتاب غير موجود في السلة.`

### 16. POST `/orders` (US-10)
Borrower. Confirms the **whole cart**. Every book in the cart needs a due
date (between tomorrow and 30 days from today, inclusive).

```json
{
  "address": { "city": "دمشق", "area": "المزة", "street": "شارع الجلاء", "details": "بناء 5، الطابق 2" },
  "books": [
    { "book_id": 5, "due_date": "2027-01-05" },
    { "book_id": 7, "due_date": "2027-01-10" }
  ]
}
```

201:
```json
{
  "data": {
    "id": 12,
    "created_at": "2026-12-20T23:14:29+03:00",
    "status": "preparing",
    "status_label": "قيد التحضير",
    "payment_status": "unpaid",
    "payment_status_label": "غير مدفوع",
    "payment_method": "cash_on_delivery",
    "total_price": "9500.00",
    "books_count": 2,
    "shipped_at": null,
    "delivered_at": null,
    "books": [
      { "book_id": 5, "name": "Cosmos", "author": "Carl Sagan", "price": "6500.00", "due_date": "2027-01-05", "is_returned": false, "returned_at": null }
    ],
    "address": { "city": "دمشق", "area": "المزة", "street": "شارع الجلاء", "details": "بناء 5، الطابق 2" }
  },
  "message": "تم تأكيد الطلبية بنجاح، وهي الآن قيد التحضير."
}
```
The cart is emptied. Quantities don't change yet (they change on "Shipped").

Errors (422):
- `السلة فارغة.`
- `يجب تحديد تاريخ إرجاع لكل كتاب في السلة، ولكتب السلة فقط.`
- `لا يمكن تأكيد الطلبية لأن هذه الكتب غير متوفرة حاليًا: Cosmos` (nothing is saved)
- `يجب أن يكون تاريخ الإرجاع بين الغد و30 يومًا من اليوم.`
- `لا يمكن طلب أكثر من نسخة واحدة من الكتاب نفسه.`
- a missing address field, e.g. `حقل المدينة مطلوب.`

### 17. GET `/orders` (US-11)
Borrower. Only the caller's orders, newest first, without books and address:
```json
{ "data": [ { "id": 12, "created_at": "...", "status": "shipped", "status_label": "تم الإرسال", "payment_status": "unpaid", "payment_status_label": "غير مدفوع", "payment_method": "cash_on_delivery", "total_price": "9500.00", "books_count": 2, "shipped_at": "...", "delivered_at": null } ] }
```
None: `{ "data": [], "message": "لا توجد طلبيات بعد." }`.

### 18. GET `/orders/{id}` (US-11)
Borrower. Like the 201 of endpoint 16 (with `books` and `address`). Returned
books have `"is_returned": true` and `"returned_at": "2027-01-04"`.

Errors: 404 if the order doesn't exist **or belongs to another borrower**.

---

## Favorites (borrower)

### 19. GET `/favorites` (US-17)
Borrower. The most recently added first; unavailable books stay (with
`is_available: false`).
```json
{ "data": [ { ...book, "is_favorite": true, "favorited_at": "2026-12-20T23:20:00+03:00" } ] }
```
None: `{ "data": [], "message": "لا توجد كتب في المفضلة بعد." }`.

### 20. POST `/favorites/{bookId}` (US-16)
Borrower. No body. Adding twice is harmless.
201: `{ "message": "تمت إضافة الكتاب إلى المفضلة.", "is_favorite": true }`

Errors: 404.

### 21. DELETE `/favorites/{bookId}` (US-16, US-17)
Borrower. 200: `{ "message": "تمت إزالة الكتاب من المفضلة.", "is_favorite": false }`

Errors: 404 for an unknown book.

---

## Notifications (borrower, US-14)

### 22. PUT `/device-token`
Borrower. The app sends its Firebase Cloud Messaging token after login.
Body: `{ "fcm_token": "eYJ...the-token" }`

200: `{ "message": "تم حفظ رمز الجهاز." }`. Errors: 422 if missing.

### 23. GET `/notifications`
Borrower. Newest first.
```json
{
  "data": [
    {
      "id": "01aac40c-0bf8-4b94-a060-036dda5ffef5",
      "title": "تذكير بموعد إرجاع كتاب",
      "body": "بقي يوم واحد على موعد إرجاع كتاب \"Cosmos\" (2026-12-21).",
      "order_id": 1,
      "book_id": 5,
      "due_date": "2026-12-21",
      "is_read": false,
      "created_at": "2026-12-20T09:00:01+03:00"
    }
  ],
  "unread_count": 1,
  "message": null
}
```
Tapping a notification should open `GET /orders/{order_id}`.

### 24. GET `/notifications/unread-count`
Borrower. 200: `{ "unread_count": 1 }`

### 25. POST `/notifications/{id}/read`
Borrower. 200: `{ "message": "تم تعليم الإشعار كمقروء." }`. Errors: 404 (also for
someone else's notification).

### 26. POST `/notifications/read-all`
Borrower. 200: `{ "message": "تم تعليم كل الإشعارات كمقروءة." }`

The push itself (title + body + `data.order_id`) is sent by the daily job; see
`README.md` for Firebase.

---

## Dashboard: orders (owner)

### 27. GET `/dashboard/orders` (US-12)
Owner. All orders, newest first. Optional `?status=preparing|shipped|delivered`.
Each order also has the borrower and whether it was opened:
```json
{ "data": [ { "id": 12, "...": "...", "borrower": { "id": 2, "name": "سامر", "mobile": "0911111111", "role": "borrower" }, "is_seen": false } ] }
```
Errors: 422 for an unknown status.

### 28. GET `/dashboard/orders/unseen` (US-15)
Owner. For the bell; call it every ~30 seconds.
```json
{ "count": 1, "data": [ { "id": 12, "borrower_name": "سامر", "created_at": "2026-12-20T23:14:29+03:00" } ] }
```

### 29. GET `/dashboard/orders/{id}` (US-12, US-15)
Owner. Full details (books with due dates and return dates, address,
borrower). **Opening it marks the order as seen**, so the bell count drops by one.

Errors: 404.

### 30. PATCH `/dashboard/orders/{id}/status` (US-12)
Owner. Body: the next status, `{ "status": "shipped" }` or `{ "status": "delivered" }`.

- `preparing → shipped`: checks every book has a copy, then reduces each book's
  quantity by 1 (one transaction).
- `shipped → delivered`: the borrowing period and reminders start.

200: the order details + `"message": "تم تغيير حالة الطلبية إلى \"تم الإرسال\"."`

Errors (422):
- `لا يمكن تغيير الحالة من "قيد التحضير" إلى "مستلمة"، الحالة التالية المسموحة هي "تم الإرسال".`
- `الطلبية "مستلمة" ولا يمكن تغيير حالتها بعد ذلك.`
- `لا يمكن تغيير الحالة إلى "تم الإرسال" لأن هذه الكتب غير متوفرة حاليًا: Cosmos` (nothing changes)
- 404 for an unknown order.

### 31. PATCH `/dashboard/orders/{id}/payment-status` (US-12)
Owner. Body: `{ "payment_status": "paid" }` (the only allowed value).

200: order details + `"message": "تم تغيير حالة الدفع إلى \"مدفوع\"."`

Errors: 422 `الطلبية مدفوعة من قبل.` or for any other value; 404.

### 32. POST `/dashboard/orders/{id}/books/{bookId}/return` (US-13)
Owner. No body. Only when the order is `delivered`. Saves today as the return
date and adds 1 to the book's quantity.

200: order details + `"message": "تم تسجيل إرجاع الكتاب."`

Errors: 422 `لا يمكن تسجيل الإرجاع إلا إذا كانت الطلبية "مستلمة".` /
`تم تسجيل إرجاع هذا الكتاب من قبل.`; 404 if the book isn't in this order.

---

## Dashboard: reports (owner)

Both reports take the same period:

| Param | Meaning |
|---|---|
| `from`, `to` | `YYYY-MM-DD`, both included; send both or neither |
| `period` | `this_week` (Saturday to Friday) or `this_month` |
| none | this month |

Both count by the **order date**. Error: 422
`تاريخ البداية يجب ألا يكون بعد تاريخ النهاية.` when `from` > `to`.

### 33. GET `/dashboard/reports/borrowed-books` (US-19)
Owner. Optional `top` (1 to 50, default 5).
`/dashboard/reports/borrowed-books?from=2027-03-01&to=2027-03-31&top=5`
```json
{
  "data": {
    "from": "2027-03-01",
    "to": "2027-03-31",
    "total_borrowed_books": 3,
    "top_books": [
      { "book_id": 1, "name": "A", "author": "...", "borrow_count": 2 },
      { "book_id": 2, "name": "B", "author": "...", "borrow_count": 1 }
    ]
  },
  "message": null
}
```
None: `total_borrowed_books: 0`, `message: "لا توجد استعارات في هذه الفترة."`.

### 34. GET `/dashboard/reports/orders` (US-20)
Owner.
```json
{
  "data": {
    "from": "2027-03-01",
    "to": "2027-03-31",
    "total_orders": 4,
    "by_status": { "preparing": 1, "shipped": 1, "delivered": 2 },
    "by_payment_status": { "unpaid": 2, "paid": 2 }
  },
  "message": null
}
```
None: `total_orders: 0`, `message: "لا توجد طلبيات في هذه الفترة."`.
