# Library Borrowing API

REST API (Laravel 12 + Sanctum) and a small web dashboard for the library owner, built for the book-borrowing app. The Flutter mobile app is in the `library-mobile` repository.

Arabic version: README.ar.md

## Tech stack

- PHP 8.2+, Laravel 12, Laravel Sanctum (token auth for the API, session auth for the dashboard)
- MySQL / MariaDB (database name `library`)
- Dashboard: Blade + Bootstrap 5.3.3 from the jsDelivr CDN (an internet connection is needed to load the styles; Node.js is not required)
- Tests: PHPUnit on in-memory SQLite (MySQL is not needed to run them)

Tested on: PHP 8.2.12 (XAMPP), Composer 2.10.3, MariaDB 10.4.32, Windows PowerShell 5.1.

## Quick start

~~~powershell
git clone https://github.com/janaabouhousin-jna/library-backend.git
cd library-backend
composer install
copy .env.example .env
php artisan key:generate
~~~

1. Start MySQL / MariaDB (in XAMPP, start the MySQL module) and create an empty database named `library`.
2. Check the `DB_*` values in `.env`. Defaults: host `127.0.0.1`, port `3306`, user `root`, empty password.
3. Create the tables and the demo data. This drops every table in the database:

~~~powershell
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
~~~

The API is now at `http://127.0.0.1:8000/api/v1` and the dashboard at `http://127.0.0.1:8000/login`.

Notes:

- Book covers are uploaded from the dashboard and stored in `storage/app/public/covers`. Run `php artisan storage:link` once on every machine so the images are served from `/storage`.
- `cover_image_url` in the API is built from `APP_URL`. For a phone or an emulator set `APP_URL` to an address the device can reach (not `localhost`).
- Sessions, cache and queue use the `database` driver (see `.env.example`), so run the migrations before opening the dashboard.
- The seeders refuse to run when `APP_ENV=production`.
- `copy` is the Windows command; on macOS/Linux use `cp`.

## Demo accounts

| Role | Name | Phone | Password |
|---|---|---|---|
| owner | Library Owner | `0990000001` | `123456` |
| borrower | Ahmad | `0991234567` | `123456` |

These passwords are for local development only.

Both demo accounts are already email-verified (`owner@readrelay.test`, `ahmad@readrelay.test`) and log in with the phone number. New accounts created with `POST /auth/register` must verify their email first; with `MAIL_MAILER=log` the code is written to `storage/logs/laravel.log`.

Demo data: 5 categories, 15 books ("The Selfish Gene" has quantity 0 to test out-of-stock), and one sample order for Ahmad (`preparing`, `unpaid`, cash): Clean Code x1 and 1984 x2, total 35.48.

## Using the API

- Base URL: `http://127.0.0.1:8000/api/v1`
- Send `Accept: application/json`. Choose the language with `Accept-Language: ar` or `en`.
- Auth: `POST /auth/register` creates an unverified account and emails a 6-digit code (no token yet), and `POST /auth/verify-email` confirms it and returns the token. `POST /auth/login` returns a token for verified accounts (older accounts without an email can still log in); send it as `Authorization: Bearer <token>`. Tokens expire after `SANCTUM_EXPIRATION` minutes (default 10080, which is 7 days).
- Responses: success `{ "success": true, "message": "...", "data": ... }`, error `{ "success": false, "message": "...", "errors": ... }`. Status codes used: 200, 201, 401, 403, 404, 422, 429, 500.
- Rate limits: login 5 per minute per phone + IP, register 10 per minute per IP, verify-email 10 per minute per phone + IP, resend-code 3 per minute per phone + IP (plus a 60-second cooldown between codes), order creation 10 per minute per user, payment proof upload 10 per minute per user.

## Endpoints

| Method | Path | Access | Purpose |
|---|---|---|---|
| POST | `/auth/register` | Public | Register a new borrower account (emails a verification code, no token yet) |
| POST | `/auth/verify-email` | Public | Confirm the email with the 6-digit code (returns a token) |
| POST | `/auth/resend-code` | Public | Resend the verification code |
| POST | `/auth/login` | Public | Log in with phone and password (returns a token; the email must be verified) |
| POST | `/auth/logout` | Any logged-in user | Revoke the current token |
| GET | `/auth/me` | Any logged-in user | Current user data |
| PUT | `/profile` | Any logged-in user | Update name and language |
| POST | `/device-token` | Any logged-in user | Save the device token for push notifications |
| GET | `/categories` | Any logged-in user | List categories |
| POST | `/categories` | Owner | Create a category |
| GET | `/books` | Any logged-in user | List books (pagination, category filter, search) |
| GET | `/books/{book}` | Any logged-in user | Book details |
| POST | `/books` | Owner | Create a book |
| PUT | `/books/{book}` | Owner | Update a book |
| DELETE | `/books/{book}` | Owner | Delete a book |
| GET | `/orders` | Any logged-in user | List orders (borrower: own orders, owner: all) |
| POST | `/orders` | Borrower | Create an order |
| GET | `/orders/{order}` | Owner / Borrower (own order) | Order details |
| PATCH | `/orders/{order}/status` | Owner | Move the status forward: preparing, sent, received, returned. Moving to returned restores the stock. A borrower only follows the status (403 on change) |
| PATCH | `/orders/{order}/payment` | Owner | Set the payment status (paid / unpaid) |
| GET | `/payment-info` | Any logged-in user | Library account details for transfer payments (`instructions` follows `Accept-Language`) |
| POST | `/orders/{order}/payment-proof` | Borrower (own order) | Upload a payment proof PDF (`multipart/form-data`, field `proof`, PDF only, max 5 MB). Only for unpaid `transfer` orders; uploading again replaces the file |
| GET | `/orders/{order}/payment-proof` | Owner / Borrower (own order) | Download the proof PDF (the response is the file itself, not JSON, so send the Bearer token; 404 if there is no proof) |
| GET | `/notifications` | Any logged-in user | List my notifications |
| PATCH | `/notifications/{notification}/read` | Any logged-in user | Mark a notification as read |
| GET | `/favorites` | Borrower | List favorite books |
| POST | `/favorites/{book}` | Borrower | Add a book to favorites |
| DELETE | `/favorites/{book}` | Borrower | Remove a book from favorites |
| GET | `/reports/summary` | Owner | Orders and borrowed books summary for a date range |
| GET | `/reports/top-books` | Owner | Most borrowed books for a date range (ranked by quantity, `limit` 1-50, default 10) |

Full request and response details: `docs/api/openapi.json`.

## Business rules

- Roles: `owner` and `borrower`. Registration always creates a `borrower`.
- Email verification: registration needs an email. The account stays unverified (no token) until the 6-digit code sent to that email is confirmed (valid 10 minutes, 5 attempts, 60 seconds between codes). Older accounts without an email can still log in.
- Only a borrower can create an order. The server computes prices and totals and never trusts values from the app. The whole operation runs in one DB transaction. Asking for more than the available quantity returns 422.
- Order status only moves forward: `preparing` to `sent` to `received` to `returned`. Stock is deducted once at `sent` and restored once at `returned`. Only the owner changes the status. A borrower only follows it and gets 403 if they try to change it.
- Stock is deducted once, when the order moves to `sent`, inside a transaction with row locks. If the stock is not enough the request returns 422.
- Payment status (`unpaid` / `paid`) is changed by the owner only. Payment method is `cash`, `card` or `transfer` (a choice only, no card data is stored).
- Transfer payments: with `transfer` the borrower sends the money to the library account shown by `GET /payment-info`, then uploads the receipt as a PDF (optional, PDF only, max 5 MB, stored privately and served only to the owner and the order's borrower). The server does not verify the receipt: the owner decides when the order becomes `paid`.
- Notifications: a new order notifies the owner, a status change notifies the borrower. The text follows the recipient's language.

## Web dashboard (owner)

- Open `/login` and sign in with an owner account. Borrower accounts are rejected.
- After login you land on `/dashboard/report`: an orders report for a date range (`from` / `to`) with total orders, borrowed books, orders by status and a daily table. By default it shows the current month up to today (UTC); the maximum range is 366 days.
- The language button (Arabic / English) switches the page direction (RTL / LTR). Arabic is the default.
- The dashboard uses the same services as the API.
- Known limitation: the two date-range errors (`to` before `from`, or a range over 366 days) are shown in English even on the Arabic page.

## Return reminders

`php artisan reminders:send-returns` sends the borrower a `return_reminder` notification for order items that are close to their return date or already overdue, once per item (tracked with `reminder_sent_at`). The text differs for before the due date, due today and overdue.

It is scheduled daily at 08:00 (in `app.timezone`, currently UTC). For local testing run `php artisan schedule:work`; on a real server add a cron entry that runs `php artisan schedule:run` every minute.

## Tests

~~~powershell
php artisan test
~~~

When this file was written: 73 tests passing (371 assertions).

## API documentation

`docs/api/openapi.json` is an OpenAPI 3.0.3 file ("Library Borrowing API", version 1.0.0, 30 operations). Import it into ApiDog, Postman or Swagger. Example payloads are in `docs/api/examples/`: `books_list_response.json`, `create_order_request.json`, `create_order_transfer_request.json`, `login_response.json`, `notification.json`, `order_response.json`, `payment_info.json`, `register_response.json`, `report_summary.json`, `report_top_books.json`, `validation_error.json`, `verify_email_request.json`.

## Sharing the server with the team (ngrok)

Install ngrok, create a free account and add your authtoken once. Then:

~~~powershell
ngrok config add-authtoken YOUR_AUTHTOKEN
php artisan serve
ngrok http 8000
~~~

In the mobile app, use the HTTPS forwarding URL that ngrok prints, followed by `/api/v1`, as the base URL. The URL may change when ngrok restarts.

## Git workflow

- No direct push to `main` or `develop`; every change goes through a Pull Request with a review from another member.
- One branch per feature (`feature/...`), commit prefixes `feat:`, `fix:`, `docs:`, `test:`, `chore:`.
- Never commit `.env` or `vendor/`.