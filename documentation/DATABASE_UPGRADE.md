# Upgrade an Existing Installation

Use these steps when your current XAMPP database already contains the earlier DH Motorsport tables and data.

## 1. Back up the database

In phpMyAdmin:

1. Select `car_workshop_finder`.
2. Open **Export**.
3. Choose **Quick** and **SQL**.
4. Download the backup.

## 2. Import the required upgrades

For a very old database that does not yet have live Google workshop requests, import first:

```text
database/upgrade_live_google_search.sql
```

For the administrator approval → customer payment workflow, import:

```text
database/upgrade_external_request_payment_flow.sql
```

Run each applicable file only once.

## 3. Confirm the changes

Open the `vehicles` table structure and confirm:

```text
custom_make
custom_model
```

Confirm these tables exist:

```text
external_booking_requests
external_request_payments
```

Open `external_booking_requests` and confirm this column exists:

```text
quoted_price
```

Open `vehicle_makes` and confirm `Other` exists.

## 4. Replace the website files

Back up your current project folder. Copy all files from the new package over the existing folder, but preserve your own values in:

```text
config/database.php
config/google_places.php
```

## 5. Clear browser cache

Press `Ctrl + F5`, then test:

- public location/service/priority search
- registration return to appointment request
- Other vehicle make
- Other vehicle model
- customer workshop requests
- admin live workshop requests


## Connected live-request workflow test

1. Customer submits a live workshop request.
2. Administrator changes it from `Pending` to `Contacted`.
3. Administrator contacts the workshop, enters the approved amount and changes it to `Confirmed`.
4. Customer sees **Approved — Payment Required** in Dashboard, Bookings and Payments.
5. Customer records the demonstration payment.
6. The request changes visually to **Paid — Appointment Confirmed**.
7. Administrator can then mark the request `Completed`.
8. The receipt appears in both customer and administrator Payments pages.
