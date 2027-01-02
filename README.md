# Multi-Vendor Booking Platform

Backend API for a multi-vendor booking platform. Vendors list services like venues, photography, catering etc. Customers browse services and check available slots. Admins review vendor applications. Built with Laravel 13 and PHP 8.3. There is no frontend in this repo.

Extra notes are in `erd.md` and `project-story.md`.

## Features

- JWT auth: register, login, refresh, logout, active sessions, session revoke
- Profile view and update with Cloudinary profile picture
- Change password, forgot password, reset password with OTP
- Email verification with OTP
- Roles: `customer`, `vendor`, `super_admin`, `staff_admin`
- Vendor onboarding: apply, view, approve, reject, delete, restore
- Vendor services: create, list, view, update, toggle active, delete, restore
- Vendor slots: list, create, update, delete, restore
- Public service list with filters and available slot count
- Public service detail with future available slots
- Customer booking creation for available future slots with double-booking protection
- Scheduled cleanup: blocks past slots, completes past bookings, expires unpaid bookings
- Queued email jobs for OTP and vendor application emails

## Tech stack

- PHP 8.3, Laravel 13
- PostgreSQL with `pg_trgm` (Neon)
- Redis using `predis` (Upstash)
- JWT auth using `tymon/jwt-auth`
- Cloudinary for images and private PDF files
- Intervention Image for resizing
- Bruno collection in `bruno/`

## Requirements

- PHP 8.3+
- Composer 2
- Neon PostgreSQL account
- Upstash Redis account
- Cloudinary account
- Bruno, if you want to use the API collection

PHP extensions: `pdo_pgsql`, `pgsql`, `gd` or `imagick`, `mbstring`, `openssl`, `fileinfo`, `curl`, `xml`, `ctype`, `tokenizer`, `bcmath`.

This project uses Neon for PostgreSQL and Upstash for Redis. You do not need to install Postgres or Redis locally. Other providers like AWS RDS, Supabase, or local Redis also work, but the setup below follows Neon and Upstash.

## Local setup

Run commands inside `server/`.

### 1. Install and create keys

```bash
cd server
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret --force
```

### 2. Update `.env`

Neon PostgreSQL. Create a project in the Neon dashboard and copy the connection details:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=your-neon-host.neon.tech
DB_PORT=5432
DB_DATABASE=your_database
DB_USERNAME=your_user
DB_PASSWORD=your_password
DB_SSLMODE=require
```

Upstash Redis. Create a database in the Upstash dashboard and copy the Redis URL:

```dotenv
QUEUE_CONNECTION=redis
REDIS_CLIENT=predis
REDIS_URL=rediss://default:your_password@your-upstash-host:6379
```

Use the full URL from the Upstash dashboard. Upstash usually uses `rediss://` for TLS. `predis` reads `REDIS_URL` directly, so no PHP Redis extension is needed.

Mail for local testing:

```dotenv
MAIL_MAILER=log
MAIL_FROM_ADDRESS=hello@example.com
```

With `MAIL_MAILER=log`, emails go to `storage/logs/laravel.log`. OTP mails can be read from there without sending real email.

Cloudinary:

```dotenv
CLOUDINARY_CLOUD_NAME=your_cloud_name
CLOUDINARY_API_KEY=your_api_key
CLOUDINARY_API_SECRET=your_api_secret
```

Cloudinary is needed for profile picture upload and vendor government ID PDF upload.

Stripe test secret key:

```dotenv
STRIPE_SECRET=sk_test_your_key_here
```

Useful `.env` values:

- `OTP_EXPIRY_MINUTES`: default 15
- `MAX_OTP_GUESS_ATTEMPTS`: default 3
- `REQUEST_OTP_COOLDOWN_TIME_IN_SECONDS`: default 60
- `MAX_PAGINATED_DATA_COUNT`: page size, default 15
- `JWT_TTL`: access token minutes, default 60
- `JWT_REFRESH_TTL`: refresh token minutes, default 20160
- `CANCELLATION_REFUND_CUTOFF_HOURS`: late cancellation refund cutoff in hours, default 4

### 3. Set up Neon database

Create the database in the Neon dashboard and fill the `DB_*` values in `.env`.

Run migrations and seed the test user:

```bash
php artisan migrate --seed
```

The search migration creates the `pg_trgm` extension. If Neon does not allow extension creation with your user, enable `pg_trgm` from the Neon dashboard first.

Seeded test user:

- Email: `test@example.com`
- Password: `password`

### 4. Create an admin

Admins are not created from the API. Register a user first, then update the role.

Super admin:

```bash
php artisan tinker --execute 'App\Models\User::where("email", "admin@example.com")->update(["role" => "super_admin"]);'
```

Staff admin:

```bash
php artisan tinker --execute 'App\Models\User::where("email", "staff@example.com")->update(["role" => "staff_admin"]);'
```

Super admin can approve, reject, delete, and restore vendor profiles. Staff admin can view and approve or reject, but cannot delete or restore.

### 5. Run the app

Start the API:

```bash
php artisan serve
```

API base URL: `http://127.0.0.1:8000/v1`

Start the queue worker in another terminal:

```bash
php artisan queue:work
```

The queue worker is required for OTP and vendor application emails.

Start the scheduler in another terminal if needed:

```bash
php artisan schedule:work
```

The scheduler runs these cleanup commands (times use `Asia/Kolkata`):

- `app:block-past-slots`: every 12 hours at 12 AM and 12 PM, marks past available slots blocked
- `app:complete-past-bookings`: daily at 12:15 AM, marks confirmed bookings completed after slot end time
- `app:expire-unpaid-bookings`: every 12 hours at 12:30 AM and 12:30 PM, cancels pending bookings unpaid for 12 hours and frees the slot

To read log emails:

```bash
tail -f storage/logs/laravel.log
```

## API basics

Success response:

```json
{
  "success": true,
  "message": "Success message",
  "data": {}
}
```

Error response:

```json
{
  "success": false,
  "message": "Error message",
  "errors": {}
}
```

Protected routes need:

```text
Authorization: Bearer <access_token>
Accept: application/json
```

The refresh token is stored in a cookie. Use a cookie aware client (such as Bruno, Postman) for `/v1/auth/refresh`.

Paginated APIs use a fixed page size from `MAX_PAGINATED_DATA_COUNT`. Clients cannot send `per_page`. Responses use Laravel's normal paginator format.

### Routes

Public:

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/ping` | Health check |
| POST | `/auth/register` | Register customer |
| POST | `/auth/login` | Login |
| POST | `/auth/refresh` | Refresh tokens using cookie |
| POST | `/auth/forgot-password` | Send reset password OTP |
| POST | `/auth/reset-password` | Reset password with OTP |
| GET | `/services` | Public service list |
| GET | `/services/{service_uuid}` | Public service detail |

Logged in:

| Method | Path | Purpose |
| --- | --- | --- |
| GET, PUT | `/auth/profile` | Get or update profile |
| PUT | `/auth/profile/password` | Change password |
| POST | `/auth/profile/verify-email/request` | Send verification OTP |
| POST | `/auth/profile/verify-email/confirm` | Verify email with OTP |
| POST | `/auth/logout` | Logout |
| GET | `/auth/sessions` | List active sessions |
| DELETE | `/auth/sessions/{uuid}` | Revoke a session |
| POST | `/vendor-profile/apply` | Apply as vendor |
| GET | `/vendor-profile` | View own vendor profile |

Customer only:

| Method | Path | Purpose |
| --- | --- | --- |
| POST | `/customer/bookings` | Create a booking for a slot |

Vendor only:

| Method | Path | Purpose |
| --- | --- | --- |
| GET, POST | `/vendor/services` | List or create own service |
| GET, PATCH, DELETE | `/vendor/services/{service_uuid}` | View, update, or delete service |
| PUT | `/vendor/services/{service_uuid}/restore` | Restore service |
| PATCH | `/vendor/services/{service_uuid}/active` | Toggle service active |
| GET, POST | `/vendor/services/{service_uuid}/slots` | List or create slots |
| PATCH, DELETE | `/vendor/slots/{slot_uuid}` | Update or delete slot |
| PUT | `/vendor/slots/{slot_uuid}/restore` | Restore slot |

Admin only:

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/admin/vendor-profiles` | List vendor profiles |
| GET | `/admin/vendor-profiles/{id}` | View vendor profile |
| GET | `/admin/vendor-profiles/{id}/government-id` | Signed government ID URL |
| PUT | `/admin/vendor-profiles/{id}/approve` | Approve profile |
| PUT | `/admin/vendor-profiles/{id}/reject` | Reject profile |
| DELETE | `/admin/vendor-profiles/{id}` | Delete profile |
| PUT | `/admin/vendor-profiles/{id}/restore` | Restore profile |

Service categories: `venue`, `photography`, `catering`. Slot statuses: `available`, `booked`, `blocked`.

### Public service filters

`GET /v1/services` supports:

- `search`: searches title, description, category, location
- `category`: exact category match
- `location`: partial location match
- `min_price`, `max_price`: price range
- `date`: `Y-m-d`, past dates rejected, matches future available slots that day
- `availability`: `available` or `unavailable`

Response includes `available_slots_count` for future available slots. If `date` is sent, it counts that day only.

Public service detail returns active services from approved vendors only, with future available slots only.

## Bruno collection

Open `bruno/` in Bruno and select the `local` environment. It points to `http://127.0.0.1:8000/v1`.

After login, copy the access token into `access_token`, `admin_access_token`, or `vendor_access_token`.

Customer booking requests use `slot_uuid` and save the created booking's `uuid` into `booking_uuid`.

## Common commands

Run inside `server/`:

```bash
php artisan serve
php artisan queue:work
php artisan schedule:work
php artisan migrate
php artisan migrate:status
php artisan db:seed
php artisan route:list
php artisan tinker
php artisan optimize:clear
php artisan config:clear
php artisan cache:clear
php artisan queue:restart
php artisan jwt:secret --force
```

If `.env` changes do not show up, clear the config cache:

```bash
php artisan config:clear
```