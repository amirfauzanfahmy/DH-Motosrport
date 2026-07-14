# Final File Structure

```text
dh-motorsport-workshop-finder/
├── index.php                     Public landing page and three-field search
├── search.php                    Workshop results, filtering, sorting and map
├── workshop.php                  Workshop details, services and reviews
├── compare.php                   Compare up to three workshops
├── booking.php                   Customer appointment booking
├── login.php / register.php      Authentication
├── logout.php                    Secure session logout
├── receipt.php                   Printable customer receipt
├── .htaccess                     Security rules and static-asset caching
├── config/
│   ├── app.php                   Application name, URL, timezone and environment
│   ├── constants.php             Status and priority lists
│   └── database.php              PDO/MySQL connection settings
├── includes/
│   ├── bootstrap.php             Session, configuration and shared bootstrapping
│   ├── functions.php             PDO, escaping, upload and utility helpers
│   ├── auth.php                  Login, role and session guards
│   ├── csrf.php                  CSRF token generation and verification
│   ├── validation.php            Reusable server-side validators
│   ├── workshop_search.php       Haversine search, filters and match scoring
│   ├── header.php / footer.php   Shared page layout
│   ├── navbar.php                Public navigation
│   ├── admin_sidebar.php         Admin dashboard navigation
│   └── customer_sidebar.php      Customer dashboard navigation
├── api/
│   ├── get-models.php            Make-dependent vehicle models
│   ├── search-workshops.php      JSON workshop search endpoint
│   ├── workshop-services.php     Services offered by one workshop
│   ├── workshop-slots.php        Remaining appointment capacity
│   ├── toggle-favorite.php       Customer favorite toggle
│   └── submit-review.php         Secured review endpoint
├── customer/
│   ├── dashboard.php
│   ├── vehicles.php
│   ├── vehicle-create.php
│   ├── vehicle-edit.php
│   ├── bookings.php
│   ├── booking-view.php
│   ├── payment-create.php
│   ├── payments.php
│   ├── subscriptions.php
│   ├── reviews.php
│   ├── favorites.php
│   └── profile.php
├── admin/
│   ├── dashboard.php
│   ├── workshops.php
│   ├── workshop-create.php
│   ├── workshop-edit.php
│   ├── workshop-form.php
│   ├── workshop-availability.php
│   ├── services.php
│   ├── bookings.php
│   ├── booking-view.php
│   ├── payments.php
│   ├── customers.php
│   ├── reviews.php
│   ├── subscriptions.php
│   └── reports.php
├── assets/
│   ├── css/app.css               Responsive automotive UI
│   ├── js/app.js                 Shared UI behavior and safe toast messages
│   ├── js/home-search.js         Current-location search feedback
│   ├── js/search.js              Filters, comparison and favorites
│   ├── js/map.js                 Leaflet/OpenStreetMap markers
│   ├── js/booking.js             Dynamic services and appointment slots
│   └── images/workshop-default.svg
├── uploads/
│   ├── .htaccess                 Blocks executable uploads
│   └── workshops/                Uploaded workshop images
├── database/
│   └── infinityfree.sql          Complete schema, indexes and sample data
└── documentation/
    ├── LOCAL_SETUP.md
    ├── INFINITYFREE_DEPLOYMENT.md
    ├── DATABASE_DICTIONARY.md
    ├── TEST_CASES.md
    ├── CONVERSION_REPORT.md
    ├── FILE_STRUCTURE.md
    ├── UI_UX_AUDIT.md
    └── BUILD_VALIDATION.md
```

## Malaysia-wide live search additions

```text
config/google_places.php
includes/google_places.php
google-workshop.php
external-booking.php
privacy.php
terms.php
customer/workshop-requests.php
admin/workshop-requests.php
assets/js/vehicle-form.js
database/upgrade_live_google_search.sql
documentation/GOOGLE_PLACES_SETUP.md
documentation/DATABASE_UPGRADE.md
```

## Connected live-request payment files

```text
customer/external-payment-create.php   Customer payment step after admin approval
external-receipt.php                   Printable receipt for live workshop requests
database/upgrade_external_request_payment_flow.sql
                                       One-time schema upgrade for existing installs
```
