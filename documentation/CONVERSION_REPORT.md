# Project Evolution Report

## Current architecture

The system is a plain PHP 8.1+ application using PDO, MySQL/MariaDB, reusable PHP includes, Bootstrap, Bootstrap Icons, custom CSS, vanilla JavaScript and server-side Google Places API (New). It is designed for local XAMPP use and direct upload to InfinityFree.

## Current public journey

1. A public user enters **Location**, selects **Service** and selects **Priority**.
2. Server-side PHP requests relevant Malaysian automotive workshop/repair listings from Google Places when configured.
3. The user reviews, sorts, filters or compares live results and opens the original Google Maps listing when needed.
4. Requesting an appointment requires login or registration.
5. A customer adds or selects a vehicle, including manual Other make/model values when necessary.
6. The customer submits a preferred appointment request.
7. An administrator contacts the independent workshop and records the request status. The system never presents the request as confirmed before the workshop agrees.

The application also retains database-managed workshops, internal booking capacity, payments, receipts, verified reviews, subscriptions and administrative reporting.

## UI/UX update scope

This update did not rebuild the application or change its stack. It improved shared layout components, public pages, customer pages, administrator pages, forms, tables, loading states, empty/error states, responsive behaviour and practical accessibility.

Major shared updates include:

- consistent DH Motorsport colour/spacing/type/card/button/status system;
- semantic header, navigation, main landmark and footer;
- accessible skip navigation, focus rings, live feedback and reduced-motion support;
- mobile-safe public/customer/admin navigation;
- standardized page headings, breadcrumbs, form groups and table patterns;
- duplicate-submit prevention and clearer asynchronous loading;
- role-safe intended redirects after authentication;
- friendly Google API and production database error handling.

See `UI_UX_AUDIT.md` for the detailed audit.

## Functional bugs corrected

- Internal booking JavaScript now restores valid selected service/time values after server-side validation and handles API failures clearly.
- Card last-four input now appears and becomes required only when Card is selected.
- Administrator availability deletion now blocks removal of a slot that already has active bookings on the server, not only in the interface.
- Administrator payment average is calculated from paid transactions rather than all filtered rows.
- Administrators are no longer sent into customer-only appointment flows through an intended URL.
- Google Places technical errors are logged while public pages show safe, useful messages.
- Database connection errors no longer expose configuration instructions in production.
- Database workshop rating copy no longer labels every reviewed workshop as “Excellent”; the description now follows the actual rating.

## Database impact

No database schema change was required for this UI/UX and accessibility update.

For an older pre-live-search installation, the existing one-time schema upgrade remains:

```text
database/upgrade_live_google_search.sql
```

A fresh installation should import:

```text
database/infinityfree.sql
```

## Security retained or improved

- PDO prepared statements with native prepares
- `password_hash()` / `password_verify()`
- CSRF validation on state-changing requests
- session ID regeneration and secure cookie settings
- role and record-ownership checks
- output escaping
- safe redirects
- server-side Google Places key
- upload MIME/size/random-name controls
- no full payment card storage
- generic production-facing errors

## Hosting compatibility

No Composer, npm, Artisan, queue worker, scheduler, SSH deployment or writable Laravel runtime directory is required. The project remains suitable for XAMPP and PHP/MySQL shared hosting.

## Connected approval and payment workflow update

The live Google workshop request flow now supports administrator quotation approval and customer payment without converting the independent workshop into a locally managed workshop record. The update adds `external_booking_requests.quoted_price` and the separate `external_request_payments` table. Customer and administrator dashboards, sidebars, Bookings, Payments, receipts and management reports now include both internal managed bookings and live workshop requests where appropriate.
