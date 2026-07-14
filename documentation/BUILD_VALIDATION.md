# Build Validation

Validation was performed on the UI/UX and accessibility edition before packaging.

## Automated/static checks — PASS

- **63 PHP files** passed `php -l` with no syntax errors.
- **6 JavaScript files** passed `node --check` with no syntax errors.
- `assets/css/app.css` parsed into **224 CSS rules** with **0 parser errors**.
- All detected POST forms include `csrf_field()`.
- All state-changing page handlers detected by the scan call `verify_csrf()`.
- Every customer page is protected by `require_role('customer')`.
- Every administrator page controller is protected by `require_role('admin')`; `admin/workshop-form.php` is a protected-page include rather than a standalone controller.
- Static label scan found no `<label>` elements without an associated `for` attribute.
- Static image scan confirmed the project images include alternative text.
- External links opening a new tab include `rel="noopener"`.
- No malformed PHP/HTML attribute remnants were found.
- No raw exception message candidate was found in rendered page output; technical exceptions are logged.
- The public homepage search contains hidden coordinates plus only the three user-facing controls: **location**, **service_id** and **priority**.
- No vehicle make/model/year field appears in public search pages.
- The Google Places API key remains the placeholder in `config/google_places.php` and is not present in public JavaScript.
- The SQL schema contains **25 tables**, including `external_booking_requests`, `custom_make` and `custom_model` support.
- Demonstration administrator and customer password hashes were verified against the documented demonstration passwords.
- Upload execution protection remains in `uploads/.htaccess`.
- Configuration, includes, database and documentation folders remain protected by the root `.htaccess` rules.
- No database schema change was introduced by this UI/UX update.

## Code paths inspected — PASS

- Public Google Places search, error handling, sorting/filtering, comparison and attribution
- Login/registration intended redirects and administrator/customer role separation
- Vehicle Other make/model validation, storage and display helpers
- External workshop request submission, customer ownership and administrator status updates
- Internal booking capacity transaction and administrator rescheduling checks
- Card last-four conditional validation and safe payment storage
- Receipt ownership
- Verified-booking review eligibility and moderation
- Subscription, customer, workshop, service, availability, payment and report administration

## Runtime acceptance — REQUIRES LOCAL/HOSTED ENVIRONMENT

A MySQL/MariaDB server and a real Google Places API key were not available in the build container. Therefore, database writes, live provider responses and full browser acceptance were not claimed as executed here.

Complete runtime testing in XAMPP using `TEST_CASES.md`, then repeat the hosting smoke tests after deploying to InfinityFree. A billing-enabled, restricted Places API (New) key is required for live Malaysian workshop results.
