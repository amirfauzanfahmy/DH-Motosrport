# DH Motorsport Workshop Finder

A Malaysian automotive workshop finder and appointment management system built with PHP, MySQL, Google Places API, Bootstrap, and JavaScript.

## 🌐 Live Website

You can view and test the deployed website here:

### [Open DH Motorsport Workshop Finder](https://dhmotorsport.infinityfreeapp.com/)

> The live website allows visitors to explore the system without installing XAMPP or setting up the database locally.

## Public search flow

Public users select only:

1. Malaysian location, area, town, city or postcode
2. Required service
3. Main priority

Vehicle information is not required for searching. After a guest selects a live workshop and requests an appointment, the system asks for login or registration, restores the intended request, then asks the customer to add or select a vehicle.

## Real Malaysian workshop search

Server-side PHP uses Google Places API (New) to request real automotive workshop and repair listings for Malaysian locations. Live result pages retain Google attribution and links to the original listing.

A restricted Places API (New) key and billing-enabled Google Cloud project are required. Follow:

```text
documentation/GOOGLE_PLACES_SETUP.md
```

Provider search is relevance-based and result-limited. The website supports Malaysia-wide location queries but does not claim that one query returns every workshop.

## Vehicle Other support

- `Other` is available in the make list.
- Selecting it reveals manual brand and model fields.
- Every listed make also has `Other — enter model manually`.
- Custom values are validated and stored in `vehicles.custom_make` and `vehicles.custom_model`.

## Appointment requests for Google workshops

The live listing content is not copied into the database. The request stores the Google place ID plus customer, vehicle, service, preferred date/time, problem description, request status and administrator remarks.

A request remains pending until the administrator contacts the independent workshop. After the workshop approves the service, date and quotation, the administrator records the approved amount. The customer is then asked to complete a demonstration payment before the appointment is shown as confirmed.

## UI/UX and accessibility

The project includes a consistent DH Motorsport design system, keyboard-visible focus, semantic landmarks, accessible labels and feedback, responsive public/customer/admin navigation, mobile filters, loading/error/empty states, duplicate-submit prevention and reduced-motion support.

See:

```text
documentation/UI_UX_AUDIT.md
```

## Database installation

For a new empty database, import:

```text
database/infinityfree.sql
```

For an existing earlier database that does not yet support live Google requests, back it up and import once:

```text
database/upgrade_live_google_search.sql
```

For an existing Malaysia-live or connected installation, also import once:

```text
database/upgrade_external_request_payment_flow.sql
```

This adds the approved quotation amount and live-request payment records.

## Requirements

- PHP 8.1+
- PDO MySQL
- MySQL 8 or MariaDB
- Apache
- Internet access for live Google Places requests
- Billing-enabled Google Cloud project with a restricted Places API (New) key

## Local URL

```text
http://localhost/dh-motorsport-workshop-finder/
```

## Demonstration accounts

```text
Admin: admin@example.com / Admin123!
Customer: customer@example.com / Customer123!
```

The login page does not display these credentials by default. Change both passwords before publishing.

## Main documentation

- `documentation/LOCAL_SETUP.md`
- `documentation/INFINITYFREE_DEPLOYMENT.md`
- `documentation/GOOGLE_PLACES_SETUP.md`
- `documentation/DATABASE_UPGRADE.md`
- `documentation/TEST_CASES.md`
- `documentation/UI_UX_AUDIT.md`
- `documentation/BUILD_VALIDATION.md`
