# Library API (mock)

> This file is a copy of the README at the repository root, with links adjusted for the docs/ folder.

A Laravel 13 JSON REST API for a book-borrowing app: the university project
of the "Programming Languages" course, 2026-2027. Borrowers use a Flutter
mobile app; the library owner uses a web dashboard. This repository is a
private practice copy, written to learn from.

It covers every user story at the mandatory, basic and additional levels
(US-01 to US-20). Optional extras (OP-01 to OP-15) are not built.

| Document | What's inside |
|---|---|
| [DOCKER.md](DOCKER.md) | Docker for beginners, using this project as the example |
| [ARCHITECTURE.md](ARCHITECTURE.md) | Big picture, ER diagram, request flow, story → code map |
| [CONCEPTS.md](CONCEPTS.md) | Every Laravel concept used, and where |
| [API.md](API.md) | Every endpoint: body, responses, errors |
| [DECISIONS.md](DECISIONS.md) | Every choice made where the stories were open |
| [postman_collection.json](postman_collection.json) | Postman collection of all endpoints |
| [user-stories-v1.0.md](user-stories-v1.0.md) | The specification (Arabic PDF: `docs/user-stories-v1.0-ar.pdf`) |

## Run it with Docker (Windows, Docker Desktop)

You need [Docker Desktop](https://www.docker.com/products/docker-desktop/)
(with the WSL 2 backend, the default) and Git. Nothing else: PHP, Composer and
MySQL all run inside containers, so XAMPP and Herd can keep running.

```powershell
git clone https://github.com/Hussein-Hasan-ITE/mock-library-app.git
cd mock-library-app
docker compose up -d --build
```

That one command builds the image, starts four containers, and on the first
start creates `.env`, installs the Composer packages, generates the app key,
creates the tables and seeds the owner account and the default categories.
The first start takes a few minutes; follow it with:

```powershell
docker compose logs -f app      # wait for "Server running on [http://0.0.0.0:8000]", then Ctrl+C
```

| What | Where |
|---|---|
| The API | http://localhost:8080/api (http://localhost:8080 says "Library API is running") |
| phpMyAdmin | http://localhost:8081 (server `mysql`, user `library`, password `secret`; or `root` / `rootsecret`) |
| MySQL from your computer (e.g. HeidiSQL, DBeaver) | host `127.0.0.1`, port **3307**, user `library`, password `secret`, database `library` |

The ports are 8080, 8081 and 3307 so they don't clash with Herd (80) and
XAMPP's MySQL (3306).

### Accounts for testing

| Role | Mobile | Password | Login endpoint |
|---|---|---|---|
| Library owner (dashboard) | `0900000000` | `owner12345` | `POST /api/owner/login` |
| Demo borrower (mobile app) | `0911111111` | `password123` | `POST /api/login` |

The owner comes from `OwnerSeeder` and can be changed with `OWNER_MOBILE` and
`OWNER_PASSWORD` in `.env` (before the first start). The demo borrower and 7
sample books come from `DemoSeeder`, which only runs when `APP_ENV=local`.

### Everyday commands

Run these in the project folder. `docker compose exec app <command>` runs a
command inside the running app container.

| Task | Command |
|---|---|
| Start everything | `docker compose up -d` |
| Stop everything (data is kept) | `docker compose down` |
| See the logs | `docker compose logs -f app` (or `scheduler`, `mysql`) |
| Run the migrations | `docker compose exec app php artisan migrate` |
| Run the seeders | `docker compose exec app php artisan db:seed` |
| Start the database from zero | `docker compose exec app php artisan migrate:fresh --seed` |
| Run the tests | `docker compose exec app php artisan test` |
| Open Tinker | `docker compose exec app php artisan tinker` |
| Send the return reminders now | `docker compose exec app php artisan library:send-return-reminders` |
| List scheduled tasks | `docker compose exec scheduler php artisan schedule:list` |
| Rebuild after changing the Dockerfile | `docker compose up -d --build` |
| Delete everything, including the database | `docker compose down -v` |

[DOCKER.md](DOCKER.md) explains each of these and has a
troubleshooting section for Windows.

## Run the tests

The tests always use a temporary in-memory SQLite database, so they never
touch your MySQL data.

```powershell
docker compose exec app php artisan test
```

Without Docker (needs PHP 8.3+ with `pdo_sqlite`, and Composer):

```bash
composer install
php artisan test
```

95 feature tests in `tests/Feature/` cover the acceptance criteria of every
story; the table in [ARCHITECTURE.md](ARCHITECTURE.md#story-map) shows
which test file belongs to which story.

## Try the API

Import `docs/postman_collection.json` into Postman. Run **"US-02 Login
(borrower)"** and **"US-03 Login (owner)"** first: they store the tokens in the
collection variables `borrower_token` and `owner_token`, which every other
request uses. `base_url` is `http://localhost:8080/api`.

Or with curl:

```bash
curl -X POST http://localhost:8080/api/login -H "Accept: application/json" -H "Content-Type: application/json" -d "{\"mobile\":\"0911111111\",\"password\":\"password123\"}"
curl http://localhost:8080/api/categories -H "Accept: application/json" -H "Authorization: Bearer <token from the login>"
```

## Daily reminders (US-14)

The `scheduler` container runs `php artisan schedule:work`, which starts
`library:send-return-reminders` every day at 09:00 (Asia/Damascus). Each
reminder is saved for the app's notifications page and pushed to the phone
through Firebase. A reminder is never sent twice.

## Firebase push notifications

Without credentials the app works normally: reminders are still saved for the
in-app notifications page, and the push is written to
`storage/logs/laravel.log` instead of being sent. To send real pushes:

1. In the [Firebase console](https://console.firebase.google.com/), open the
   project the Flutter app uses → Project settings → Service accounts →
   **Generate new private key**. A JSON file downloads.
2. Save it as `storage/app/firebase/service-account.json` in this project.
   That path is in `.gitignore`: **never commit this file**.
3. Check that `.env` has
   `FIREBASE_CREDENTIALS=storage/app/firebase/service-account.json`, then
   `docker compose restart app scheduler`.
4. The Flutter app sends its FCM token after login with
   `PUT /api/device-token` (`{"fcm_token": "..."}`).

## Project layout

```
app/
  Console/Commands/SendReturnReminders.php   daily reminders (US-14)
  Enums/                                     UserRole, OrderStatus, PaymentStatus
  Http/Controllers/                          one controller per area; Dashboard/ for the owner
  Http/Middleware/EnsureUserHasRole.php      role:owner / role:borrower
  Http/Requests/                             validation (Form Requests)
  Http/Resources/                            JSON shapes (API Resources)
  Models/                                    Eloquent models
  Notifications/                             BookReturnReminder + FcmChannel
bootstrap/app.php                            middleware alias + JSON error format
config/library.php                           adjustable numbers from the stories
database/migrations, seeders, factories
lang/ar/                                     Arabic messages
routes/api.php                               every endpoint
routes/console.php                           the schedule
tests/Feature/                               one test file per story group
docker/entrypoint.sh, Dockerfile, docker-compose.yml
docs/                                        documentation and the source documents
```
