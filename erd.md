# Database ERD of Multi-Vendor Booking Platform

```mermaid
erDiagram
    USERS ||--o| VENDOR_PROFILES : "has (if vendor)"
    VENDOR_PROFILES ||--o{ SERVICES : "offers"
    SERVICES ||--o{ SLOTS : "has"
    SLOTS ||--o{ BOOKINGS : "booked as (one active at a time)"
    USERS ||--o{ BOOKINGS : "makes"
    BOOKINGS ||--o| PAYMENTS : "paid via"
    USERS ||--o{ VENDOR_PROFILES : "reviewed by (admin)"
    USERS ||--o{ REFRESH_TOKENS : "has"
    USERS ||--o{ MEDIA : "owns (polymorphic)"
    USERS ||--o{ OTPS : "requests"

    USERS {
        bigint id PK
        uuid uuid UK
        string name
        string email UK
        timestamp email_verified_at "nullable"
        string password
        int token_version "default 0, bumped to revoke old JWTs"
        string phone "nullable"
        string role "customer, vendor, super_admin, staff_admin"
        timestamp deleted_at
    }

    VENDOR_PROFILES {
        bigint id PK
        uuid uuid UK
        bigint fk_vendor_id FK "unique"
        string business_name
        string approval_status "pending, approved, rejected"
        bigint reviewed_by FK "nullable"
        timestamp reviewed_at "nullable"
        string review_reason "nullable, used on reject"
        timestamp deleted_at
    }

    SERVICES {
        bigint id PK
        uuid uuid UK
        bigint fk_vendor_profile_id FK
        string title
        text description
        string category "venue, photography, catering"
        string location
        decimal price_per_slot
        boolean is_active "default true"
        timestamp deleted_at
    }

    SLOTS {
        bigint id PK
        uuid uuid UK
        bigint fk_service_id FK
        datetime start_time
        datetime end_time
        string status "available, booked, blocked"
        timestamp deleted_at
    }

    BOOKINGS {
        bigint id PK
        uuid uuid UK
        bigint fk_slot_id FK "partial unique when active"
        bigint fk_customer_id FK
        string status "pending, confirmed, completed, cancelled, refunded, disputed"
        decimal amount "price snapshot at booking time"
        timestamp deleted_at
    }

    PAYMENTS {
        bigint id PK
        bigint fk_booking_id FK "unique"
        string stripe_payment_intent_id
        string stripe_customer_id
        string stripe_payment_method_id
        string status "authorized, captured, refunded, partially_refunded, failed"
        decimal amount
        decimal refunded_amount "default 0"
        timestamp deleted_at
    }

    REFRESH_TOKENS {
        bigint id PK
        uuid uuid UK
        bigint fk_user_id FK
        string token_hash UK
        string ip_address "nullable"
        string user_agent "nullable"
        timestamp expires_at
        timestamp revoked_at "nullable"
        timestamp created_at
    }

    MEDIA {
        bigint id PK
        uuid uuid UK
        bigint fk_model_id "polymorphic owner id"
        string model_type "polymorphic owner class"
        string type "e.g. profile_picture"
        boolean is_private "true for private government ID PDFs"
        string cloudinary_original_file_public_id
        string cloudinary_thumbnail_file_public_id
        string cloudinary_original_secure_url
        string cloudinary_thumbnail_secure_url
    }

    OTPS {
        bigint id PK
        bigint fk_user_id FK
        string otp_hash "sha256, not bcrypt"
        string purpose "e.g. password_reset"
        tinyint attempts "unsigned, default 0"
        boolean is_consumed "default false"
        timestamp expires_at
    }
```

## How to read this

- `||--o{` means "one to many", one `VENDOR_PROFILES` row can have many `SERVICES` rows.
- `||--o|` means "one to zero or one to one", one `BOOKINGS` row has exactly one `PAYMENTS` row.
- `FK "unique"` means that foreign key column is unique. `payments.fk_booking_id` means one payment per booking. `vendor_profiles.fk_vendor_id` means one vendor profile per user, even soft-deleted profile rows count because of the unique key.
- `partial unique when active` on `bookings.fk_slot_id` means the unique rule only applies to active bookings. Rows that are soft-deleted or have status `cancelled`/`refunded` are ignored, so the same slot can be booked again later.
- `MEDIA` is **polymorphic** — `fk_model_id` + `model_type` together point at a row in *any* table, not a fixed foreign key to one table.
- I did not show normal Laravel columns like `created_at`/`updated_at` and framework tables like `cache`/`jobs` to keep the diagram clean.

## Relationship summary

- **users → vendor_profiles**: one-to-one (including soft-deleted profiles). A customer gets a row when applying, and after approval also gets the `vendor` role. `approval_status` tracks pending/approved/rejected.
- **vendor_profiles → services**: one-to-many. One vendor can list many venues/services.
- **services → slots**: one-to-many. One listing has many bookable time slots.
- **slots → bookings**: one slot can have many booking rows over time, but only one active booking at a time. Active means not soft-deleted and status is not `cancelled` or `refunded`. Cancelled/refunded rows stay as history, and the partial unique index on `bookings.fk_slot_id` stops two active bookings on the same slot.
- **users → bookings**: one-to-many. A customer can have many bookings.
- **bookings → payments**: one-to-one. Each booking has exactly one payment record.
- **users → vendor_profiles (reviewed_by)**: a second relationship from `users`, representing which admin reviewed (approved or rejected) a given vendor profile.
- **users → refresh_tokens**: one-to-many. Each login issues a new refresh token row; a user can have several active sessions (e.g. logged in on phone and laptop at once).
- **users → media (polymorphic)**: one-to-many, filtered by `type` for single-purpose queries (e.g. `profilePicture()` fetches only the row where `type = profile_picture`).
- **users → otps**: one-to-many. A user can have multiple OTP records over time (password reset, future use cases), each scoped by `purpose` and self-expiring.

## Why this is normalized

No table stores data that belongs to another table. `bookings.amount` is the one intentional exception, it's a price snapshot at time of booking, not a normalization mistake, since the live price lives in `services.price_per_slot` and can change independently.

## Note on auth/session storage

This project uses JWT for authentication, not Laravel's default session-based auth. The `refresh_tokens` table tracks active logins (used for refresh-token rotation and logout/revocation).

Access and refresh tokens both carry a `token_version` claim. Why: JWTs cannot be removed from the server, so when a user changes or resets their password, all active `refresh_tokens` rows are revoked and `users.token_version` is increased. Old tokens still have the old version number, so they are rejected immediately.

## Indexes and constraints (simple notes)

- `slots` has a CHECK constraint `end_time > start_time`. This only stops a single slot with end time before start time. Overlap between two slots is checked in app code.
- These are the simple B-tree indexes we added, same type as MySQL uses:
  - `services (is_active, deleted_at, category, price_per_slot)` for public service filters
  - `services (fk_vendor_profile_id, created_at)` for vendor service list and joins
  - `vendor_profiles (approval_status, deleted_at)` for approved vendor check
  - `slots (fk_service_id, start_time, end_time)` for slot list, overlap check, and date availability
  - `slots (fk_service_id, status, start_time)` for available slots fetching
- Search and location filters use `LIKE '%text%'`. A normal index cannot help when `%` is at the start, so we added pg_trgm trigram GIN indexes on `services (title)` and `services (location)` for that.
