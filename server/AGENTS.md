<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.3. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Follow existing application Enum naming conventions.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>

# Multi-Vendor Booking Platform

Laravel 13 API, backend only, no frontend in this repo. PHP 8.3. This is a portfolio project built to demonstrate production-grade backend skills. Read this whole file before touching anything. It explains not just what the conventions are but why, so you don't accidentally "fix" something that was a deliberate choice.

This file sits alongside the `<laravel-boost-guidelines>` block generated by Laravel Boost. That block is generic Laravel best practice and gets regenerated by `boost:update`, leave it alone. Everything below is specific to this project and is the real source of truth for how this codebase actually works. If the two ever seem to disagree, this section wins for anything project-specific.

## Testing and verification

- Do not create PHPUnit tests or test scaffolding unless the owner explicitly asks for them.
- The generic Boost/PHPUnit rules at the top of this file still appear after `boost:update`, but this section wins for this project.
- Small checks like `php artisan route:list` or `php -l` are fine. Do not run migrations, seeders or database-changing commands without permission.

## What this project actually is

A booking platform where vendors list services (venues, photography, catering), customers book time slots, and payments go through Stripe. Think a scaled-down Airbnb-for-events backend. Four user roles: customer, vendor, super admin, and staff admin.

## Where things stand right now

Implemented:
- Auth (register, login, JWT access + refresh tokens, refresh rotation, logout, session listing/revocation)
- Profile (get, update, change password with old-password check)
- Password reset via OTP (no old password needed, for when the user forgot it)
- Email verification via OTP
- Profile picture upload through Cloudinary
- RBAC: `VendorProfilePolicy`, the `access-admin-api-routes` Gate, and vendor-profile routes wired under `/v1/vendor-profile` and `/v1/admin/vendor-profiles` with the right checks
- Vendor onboarding:
  - Customer: apply, re-apply after rejection, view own profile
  - Admin: list with status/business/user search, show
  - Admin: temporary signed government ID URL
  - Admin: approve/reject, with an email to the applicant
  - Super admin: delete/restore, including vendor role demotion and re-promotion
  - Emails: one job per admin on a new application, one job to the applicant on a decision
- Services and slots: routes, policies, requests, resources, lang files, thin controllers, and the full service layer are implemented.
  - Customer service list supports search (`title`, `description`, `category`, `location`), `category`, `location`, `min_price`/`max_price`, `date` (`Y-m-d`), and `availability` (`available` / `unavailable`).
  - Vendor service list supports `with_trashed`, search, `category`, `location`, and `min_price`/`max_price`.
  - Slot CRUD uses transactions, consistent lock order (service row first, then slot row), time overlap checks, and booked-slot guards.
  - Migrations added: `slots` CHECK constraint (`end_time > start_time`), partial unique index on active `bookings.fk_slot_id`, and search/filter indexes (normal B-tree indexes plus `pg_trgm` GIN trigram indexes on `services.title` and `services.location`).
  - Overlap prevention itself is handled in application code while holding the parent service row lock; the DB CHECK only rejects a single invalid slot range.
- Customer booking creation (`POST /v1/customer/bookings`) is implemented.
  - `StoreBookingRequest` validates `slot_uuid` exists and is not soft-deleted; `BookingPolicy::create` allows customers only.
  - `Customer\BookingService::create()` runs in a transaction, locks the service row first then the slot row, and rechecks that the service is active, its vendor profile is approved, the slot is `available`, and `start_time` is in the future.
  - On success it marks the slot `booked`, inserts a `pending` booking with the current service price snapshot, and returns the booking with its slot loaded.
  - Conflicts throw `409` with messages from `lang/en/booking.php`. A duplicate active booking caught by the partial unique index (PostgreSQL `23505`) is also mapped to `409`.
- Payment initiation scaffold (`POST /v1/customer/bookings/{booking:uuid}/pay`) is ready, but `Customer\PaymentService::pay()` is intentionally not implemented yet.
  - `BookingPolicy::pay` allows only the booking owner while status is `pending`.
  - `PaymentStatusEnum` includes `pending`, and the payments table defaults `status` to `pending`; `stripe_customer_id` and `stripe_payment_method_id` are nullable until the customer confirms the payment. `STRIPE_SECRET` is read through `config('services.stripe.secret')`.
  - `stripe/stripe-php` is installed and ready for the payment implementation.
- Scheduled cleanup commands in `routes/console.php` using `withoutOverlapping()` (app timezone is `Asia/Kolkata`):
  - `app:block-past-slots` (`0 */12 * * *`): `Slot::blockPastSlots()` marks available slots with `start_time <= now` as `blocked`. Public service list also calls it before querying.
  - `app:complete-past-bookings` (`15 0 * * *`): `Booking::completePastBookings()` marks confirmed bookings whose non-deleted slot has ended as `completed`.
  - `app:expire-unpaid-bookings` (`30 */12 * * *`): `BookingService::expireUnpaidBookings()` cancels pending bookings older than 12 hours with no active `authorized`/`captured` payment. Soft-deleted payments count as no payment. Each booking runs in its own transaction with lock order service -> slot -> booking -> payments; locked rows are rechecked, null related rows are skipped, and the slot becomes `available`, or `blocked` if its start time has passed. Stripe payment cancellation and webhook handling are still TODO.

Not started:
- Remaining Stripe flow: webhook handling with signature verification, capture/confirm, and refunds. `payments` is one row per booking via unique `fk_booking_id`; `status` is not fillable and defaults to `pending` at the DB level.
- Booking cancellation and refund lifecycle. Refund rule: full refund if cancelled more than the cutoff before slot start, 50% refund if cancelled within the cutoff (`config('booking.cancellation_refund_cutoff_hours')`, default 4 hours from `CANCELLATION_REFUND_CUTOFF_HOURS`). Cancelled/refunded booking rows stay as history and the slot becomes bookable again, or `blocked` if its start time has passed.
- Booking list/show for customer, vendor, and admin, and booking emails.
- Deployment config beyond local dev.

## Folder structure, follow this exactly

Controllers and Services are both split by actor, not flat:

```
app/Http/Controllers/
    Admin/      - admin-only actions (approve, reject, list all)
    Auth/       - login, register, profile, session management
    Customer/   - customer-only actions (apply, view own, public service browsing)
    Vendor/     - approved vendor service and slot management

app/Services/
    Admin/
    Auth/
    Customer/
    Media/
    Otp/
    Vendor/
```

A controller's namespace tells you who is allowed to hit it, not what the code does technically. `Admin\VendorProfileController` and `Customer\VendorProfileController` are two different classes with the same short name, living in different namespaces, both operating on the same `VendorProfile` model. This is intentional. Don't merge them into one controller "to reduce duplication." The split exists so a route's protection level is obvious just from its controller's namespace. You will follow the same conventions for upcoming sections as well.

Services mirror the same split. When a new feature needs a service, check whether it is admin-only, customer-only, or shared logic used by both. If it's genuinely shared business logic (like `OtpService`, which both admin and customer flows end up calling through their own thin services), it can live flat or in its own topic folder like `Services/Otp/`. Don't put admin-only and customer-only logic in the same service class just because they touch the same table.

Enums live flat at `App\`, directly in `app/`, not in `App\Enums\`. Every enum in this project (`UserRoleEnum`, `VendorProfileApprovalStatusEnum`, `OtpPurposeEnum`, `BookingStatusEnum`, `PaymentStatusEnum`, `SlotStatusEnum`, `ServiceCategoryEnum`, `AvailibilityEnum`, `MediaTypeEnum`, `MediaStorageTypeEnum`) follows this. Keep new ones there too.

Model classes use the `#[Fillable([...])]` attribute, not a `$fillable` property. Follow this pattern for any new model.

## Naming conventions in the database

Foreign keys are always named `fk_<singular_table_name>_id`, for example `fk_vendor_id`, `fk_customer_id`, `fk_service_id`. Not Laravel's default `user_id` style. Follow this for every new table.

Status-style string columns that represent a state machine (approval_status, booking status, payment status, slot status) are plain `string` columns with a length cap and a comment listing the valid values, backed by a PHP enum class for casting, not a native database enum type. The enum's `->value` is used as the migration's `default(...)` in some cases.

## Auth and sessions

JWT-based auth via `tymon/jwt-auth`, not Laravel's default session auth. There is no session table being used for auth state. Access tokens are short-lived (`config('jwt.ttl')`). Refresh tokens are long-lived, stored in the `refresh_tokens` table as a bcrypt hash of the token (never the plaintext), looked up by iterating a user's active (unexpired, unrevoked) tokens and checking each with `Hash::check`, since you can't look up a hash by the plaintext directly. `TokenHelper` in `app/Libraries/` is where token creation lives, reuse it, don't duplicate this logic elsewhere.

Access and refresh JWTs use the same signing secret, so `TokenHelper` adds a `token_type` claim (`access` or `refresh`) to tell them apart. `EnsureAccessToken` rejects anything that is not an access token on protected routes, and `AuthService::refresh()` requires a refresh token. Both tokens also carry `token_version`, which must match `users.token_version`. Why: JWTs cannot be deleted from the server, so when a password is changed or reset we revoke all refresh token rows and increase `users.token_version`. Every JWT issued before that has the old version and is rejected immediately. Refresh tokens rotate: using a refresh token revokes its database row and blacklists the old JWT before a new pair is issued. `RefreshToken::revokeRefreshToken()` uses a conditional update so two simultaneous refresh requests cannot both consume the same old token.

Password reset and email verification both go through the OTP system, not Laravel's built-in password broker or `MustVerifyEmail` notification. See the OTP section below, this is the one system both features are built on.

Changing your password while logged in (`PUT /profile/password`) requires the current password. Forgetting your password (`/auth/forgot-password`, `/auth/reset-password`) does not, since by definition the user forgetting their password can't prove they know it, that's the whole point of the flow. These are two separate code paths, don't merge them.

## The OTP system, read this before touching anything password or verification related

There's one generic `otps` table, reused across password reset, email verification, and any future purpose. It's not one table per feature. New use cases add a new `OtpPurposeEnum` case, not a new table.

Columns: `fk_user_id`, `otp_hash`, `purpose`, `attempts` (unsigned, counts wrong guesses), `is_consumed` (boolean), `expires_at`.

`otp_hash` uses plain `hash('sha256', $otp)`, not bcrypt. This was a deliberate choice: bcrypt bakes in a random salt, so the same input produces a different hash every time, which breaks a simple equality check at verify time. OTPs are short-lived and low-entropy by design anyway, their security comes from expiry, the attempts cap, and the request cooldown, not from hash slowness. If you see bcrypt used anywhere for an OTP, that's a bug, not a style choice to preserve.

`is_consumed` means "this code can never be used again," for any reason, successful verify or exhausted guesses both set it to true. Don't add a second flag for "dead because of too many attempts" versus "dead because it worked." One flag, one meaning.

`OtpService::requestOtp()` locks the user's row with `lockForUpdate()` before checking the cooldown, to stop two concurrent requests from both slipping past the cooldown check at the same time. It generates the OTP, hashes it, saves it, and returns the plaintext. The plaintext never touches the database. The caller (controller) then dispatches the mail job with that plaintext. This ordering matters for idempotency: the OTP is generated and committed to the database before the job is ever dispatched, so if the job retries, it just resends the same code, it doesn't generate a second one.

`OtpService::verifyOtp()` fetches the latest unconsumed OTP for that user and purpose with a row lock, checks expiry explicitly (not as a query filter, this was a deliberate choice so a custom "expired" exception type can be thrown rather than a generic "not found"), checks the attempts cap, compares hashes with `hash_equals()` (timing-safe, never use `===` for this), increments `attempts` on a wrong guess, and marks `is_consumed` on success or as soon as the wrong guess reaches the attempts cap. That last wrong guess returns 403 immediately and the code cannot be tried again.

Both `requestOtp()` and `verifyOtp()` either return a real value or throw. Neither has a path that returns null or false to signal failure. Don't add a `if (!$result)` check after calling them, it will be dead code, since any failure already threw before the call returned. Let the thrown exceptions (`ModelNotFoundException`, `TooManyRequestsHttpException`, `GoneHttpException`, `AccessDeniedHttpException`, `ValidationException`) propagate up to the centralized exception handler.

Cooldown between OTP requests and max guess attempts are both config-driven (`config/otp.php`, backed by `.env` values), not hardcoded numbers.

## Async mail, the job pattern

Every email in this app goes through the same shape: a plain `Mailable` (no `ShouldQueue` on the Mailable itself) wrapped by an explicit `Job` class that implements `ShouldQueue`. We do not use `Mail::to($x)->queue($mailable)`. The reason is control, explicit jobs let you set real retry/backoff behavior, log a `failed()` hook, and keep the pattern consistent as more mail types get added, rather than relying on a Mailable's built-in queueing which hides that logic.

Jobs live in `app/Jobs/Mail/`. They take plain scalar values in the constructor (email, otp, user's name, expiry minutes), not an Eloquent model. This is deliberate: if you pass a `User` model into a queued job, Laravel re-fetches it fresh from the database whenever the worker actually runs, which could be seconds or hours later depending on queue backlog. For something like "send this exact OTP to this exact email," you want a frozen snapshot of the facts as they were at dispatch time, not whatever the database says later. If a future job genuinely needs the freshest version of a model when it runs (for example, checking if an order got cancelled before processing it), that's a different and legitimate use case for passing a model, just don't default to it for anything mail-related in this project.

`$tries` and `$backoff` are the actual property names Laravel's queue worker reads. Don't invent custom property names for these and expect them to do anything, they won't, the worker only looks for these two exact names.

Queue backend is Redis via Upstash, using the `predis` client (not `phpredis`), specifically so there's no compiled PHP extension dependency to worry about on whatever host this eventually deploys to. `REDIS_URL` in `.env` is the single source, don't manually split it into host/port/password env vars, `config/database.php` already parses the URL.

Mail transport is Gmail SMTP for local dev (an app password, not the real Gmail password). `MAIL_SCHEME` should be left empty for port 587, Gmail's STARTTLS negotiates automatically, don't set `MAIL_ENCRYPTION`, Laravel 11+ and the underlying Symfony Mailer ignore that key entirely.

Email templates live in `resources/views/emails/`, extending a shared `layout.blade.php`. All CSS is inline, no `<style>` blocks, no external stylesheets, since most email clients strip them. The layout table is a fixed pixel width, not percentage or max-width, because Outlook's rendering engine doesn't handle percentage-based layout reliably.

After changing a queued job's code, the running `queue:work` process needs `php artisan queue:restart` (or a manual stop and restart) to pick up the change. It loads the application code once at boot and does not hot reload.

## RBAC: roles, Gate, and Policy

Four roles in `UserRoleEnum`: `customer`, `vendor`, `super_admin`, `staff_admin`. `staff_admin` was named deliberately instead of "view only admin," because it has one specific write permission (approving and rejecting vendor applications) alongside otherwise read-heavy access, calling it view-only would have been inaccurate.

Two different authorization tools are used for two different kinds of question:

Gate answers "is this user allowed to do this kind of thing at all," with no specific row involved. There's exactly one Gate so far, `access-admin-api-routes`, defined in `AppServiceProvider::boot()`, used as route middleware (`can:access-admin-api-routes`) to block any non-admin role from reaching anything under `/admin` before the request even reaches a controller.

Policy answers "is this user allowed to do this to this specific row." `VendorProfilePolicy` is the first one. Every method takes the acting user plus (where relevant) the specific model instance, and returns a plain bool, no `Response` object with custom messages yet, that's fine for now. Follow the same shape for any new Policy, method name matches the action, and for admin tier logic, check against `UserRoleEnum::SUPER_ADMIN` and `UserRoleEnum::STAFF_ADMIN` as an array with `in_array` when both admins share the action. Both admin tiers can view, approve, reject, and request the signed government ID URL, but only `super_admin` can delete or restore one. That split already exists in `VendorProfilePolicy`.

Policies are applied at the route level, not inside controllers with `$this->authorize()`. Two forms are both used depending on whether the check is class-level or instance-level:

For a class-level check (no specific row exists yet, like applying to become a vendor, or listing all vendor profiles), chain `->can('methodName', ModelClass::class)` directly on the route definition, using the real class reference via `::class`, not a raw string path.

For an instance-level check (a specific row is bound by a route parameter, like `{vendorProfile}`), use `->middleware('can:methodName,routeParamName')`, where `routeParamName` matches exactly the variable name the route uses, which must also match the controller method's type-hinted parameter name for route-model-binding to resolve correctly.

`Controller.php` intentionally does not use the `AuthorizesRequests` trait, since `$this->authorize()` is not used anywhere in this project. If that ever changes, add the trait then, don't add it preemptively.

## Response and error format

Every controller response goes through `App\Libraries\ApiResponse`, either `::success($data, $message, $statusCode)` or `::error($errors, $message, $statusCode)`. Don't hand-roll `response()->json(...)` in a new controller, use this helper so every endpoint has the same response shape.

The centralized handler returns the real HTTP status for Symfony/Laravel HTTP exceptions (404, 429, 410, 403, etc.). The final `Throwable` fallback always returns a generic 500 message so internal database errors and file paths are not exposed; Laravel still logs the real exception. Validation errors stay 422 with field errors.

User-facing strings go through Laravel's i18n lang files (`lang/en/*.php`), organized by topic (`auth.php`, `otp.php`, `profile.php`, `mail.php`, `media.php`, `general.php`, `validation.php`, `vendor_profile.php`, `service.php`, `slot.php`, `booking.php`). Never hardcode a user-facing message string directly in a controller or service. This was a specific requirement carried over from a past work project and kept here deliberately, even though this app is currently English-only. Email Mailable subjects and the text inside `resources/views/emails/*.blade.php` are currently still hardcoded English; will be English always. Follow the current setup.

## Media and file storage

Media (profile pictures and government ID documents) is stored through a single polymorphic `media` table, not a column on each owning model. `fk_model_id` plus `model_type` point at any owning row, filtered further by a `type` column (`MediaTypeEnum`) for single-purpose lookups like `profilePicture()`. Storage itself happens through Cloudinary (`MediaService` plus `CloudinaryUploader`), with the original and a thumbnail both tracked separately in the row.

A vendor's government ID document reuses the same `media` table with `MediaTypeEnum::GovernmentIdDocument`. Unlike a profile picture, it is uploaded as a Cloudinary authenticated asset (`type => authenticated`, PDFs only) with `media.is_private = true`. The secure URL is never stored or returned, and customers only ever see `has_government_id_document`. Admins request a short-lived signed URL from `GET /v1/admin/vendor-profiles/{vendorProfile}/government-id`, guarded by the `viewGovernmentId` policy; only the URL plus its expiry leaves the API.

## Vendor onboarding

One vendor profile per user, enforced by a unique `fk_vendor_id` on `vendor_profiles` that includes soft-deleted rows. The profile's fillable fields are only `fk_vendor_id` and `business_name`; status and review fields are assigned directly.

- Only customers can apply, and only after verifying their email. Pending, approved, or soft-deleted profiles block applying; a rejected profile re-applies by updating the same row and replacing its PDF.
- Only pending profiles can be approved or rejected; reject requires `review_reason` (max 500). Approve promotes the user to `vendor`; reject leaves them `customer`.
- Super admin delete soft-deletes the profile and demotes an approved vendor to `customer`; restore re-promotes a restored approved profile to `vendor`.
- Customer apply, admin approve/reject, delete, and restore lock the user row first, then the profile row, so concurrent requests cannot deadlock or double-review.
- The PDF upload happens inside the DB transaction. On failure the transaction rolls back and the newly uploaded Cloudinary file is deleted. The replaced old document is deleted only after commit, and admin/applicant emails are dispatched only after commit.

## Services and slots

Routes, policies, requests, resources, lang files, controllers, and the service layer are implemented.

- `Customer\ServiceService`: `listPublic()` returns only active, non-deleted services owned by approved vendor profiles, applies filters, and paginates. It adds `available_slots_count` (future `available` slots only, limited to the requested date when `date` is sent). `viewPublic()` returns 404 for inactive/non-approved services and loads only future available slots ordered by `start_time`. Public `date` filters reject past dates.
- `Vendor\ServiceService`: `listOwn()` is scoped to the authenticated vendor; `with_trashed=1` returns only soft-deleted services (`onlyTrashed()`), otherwise non-deleted ones. `create`, `update`, `toggleActive`, `delete`, and `restore` use model static helpers for ownership/auth checks. `delete()` locks the service then its slots and returns a conflict if any slot is booked or has an active booking (`pending`, `confirmed`).
- `Vendor\SlotService`: `listForService()` paginates through `$service->slots()`. `create`, `update`, `delete`, and `restore` run in transactions and lock the parent service row first, then the slot row. Overlap check is `start_time < new_end AND end_time > new_start` within the same service, ignoring the current slot on update/restore. Vendors can only toggle a slot between `available` and `blocked`; only booking flow sets `booked`.
- Search filters use `ILIKE '%text%'` (PostgreSQL case-insensitive). Normal B-tree indexes cannot use a leading `%`, so `services.title` and `services.location` have `pg_trgm` GIN trigram indexes. `description` and `category` are searched too but are not trigram indexed right now. The index migration also adds normal B-tree indexes for filters, joins, and sorting. If search queries change, check whether these indexes still match the query.
- Customer and vendor URLs use UUIDs (`{service:uuid}` and `{slot:uuid}`) with `whereUuid(...)`. Only admin routes keep integer IDs.
- Public `/v1/services` routes have no policy checks, because guests have no user and a policy would block them. The controller/service must only return active services (and available slots on service detail).
- Viewing services and slots is open to anyone (`viewAny` and `view` return `true`). Slots are always viewed for one service at a time: the service comes from the URL, and the controller must fetch through `$service->slots()`, never list all slots.
- Vendor service create/update/delete/restore routes are for approved vendors and only allow managing their own services. Vendor role is only given after approval, so the role check is enough for create.
- `SlotPolicy::viewAny` and `SlotPolicy::create` need the route's `{service}` as a second argument. The routes pass it with `can('viewAny', [Slot::class, 'service'])` and `can('create', [Slot::class, 'service'])`; the `'service'` string tells Laravel to resolve the route parameter and hand the `Service` model to the policy.
- A slot can be edited, deleted, or restored unless its status is `booked`; both `available` and `blocked` slots are allowed.
- A service cannot be soft-deleted while any of its slots are `booked` or it has active bookings; return a conflict instead. Restoring a service requires it to be soft-deleted first.
- Vendors toggle a service's active flag through `PATCH /v1/vendor/services/{service:uuid}/active`, guarded by `ServicePolicy::toggleActive` (own service, approved vendor).
- Policy comparisons use enum cases directly (`SlotStatusEnum::BOOKED`, `VendorProfileApprovalStatusEnum::APPROVED`) because the models cast those columns to enums. Comparing to `->value` strings would always be false.
- Model static helpers are `VendorProfile::getAuthenticatedVendorProfile()` and `Service::ensureOwnedService()`. Reuse them instead of adding private copies inside services.

## Pagination

Every paginated endpoint uses one fixed page size, read from `config('pagination.max_paginated_data_count')`, backed by `MAX_PAGINATED_DATA_COUNT` (default 15). Clients cannot override it; request validation must not accept `per_page`.

Return Laravel's own paginator array (`$paginator->toArray()`), not a custom `items`/`pagination` wrapper. Format the current page's models with `$paginator->through(...)` using `(new Resource($model))->resolve()` and then call `$paginator->toArray()`.

## A few specific bugs that have already been hit and fixed, so they don't get reintroduced

- `firstOrFail()` was used somewhere a `null`-returning `first()` was actually needed, which made a null check unreachable and threw the wrong exception type. Watch for this pattern anywhere a method's return type claims it can return null.
- A refresh-token revocation helper used to return `false` for "there were zero active sessions to revoke," which is a completely normal state (for example, someone resetting a forgotten password isn't logged in anywhere), not an actual failure. Conflating "nothing to do" with "something went wrong" caused a real bug downstream. Watch for this shape of mistake in any new helper that loops over a possibly-empty collection.
- Changing your email through the profile update endpoint resets `email_verified_at` back to null. This is required, not optional, otherwise someone could verify one email address and then switch to any other address while keeping the verified flag.