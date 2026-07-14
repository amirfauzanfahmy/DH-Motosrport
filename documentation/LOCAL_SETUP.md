# Local XAMPP Setup Guide

## 1. Install and start XAMPP
Install XAMPP with PHP, Apache, MySQL and phpMyAdmin. Open the XAMPP Control Panel and start:
- Apache
- MySQL

If Apache cannot start, another program may be using port 80 or 443. Stop that program or change Apache's port in XAMPP.

## 2. Copy the project
Extract the final ZIP. Copy the folder to:

```text
C:\xampp\htdocs\dh-motorsport-workshop-finder
```

The correct structure should include:

```text
C:\xampp\htdocs\dh-motorsport-workshop-finder\index.php
C:\xampp\htdocs\dh-motorsport-workshop-finder\config\database.php
C:\xampp\htdocs\dh-motorsport-workshop-finder\database\infinityfree.sql
```

Do not create an accidental double folder such as:

```text
C:\xampp\htdocs\dh-motorsport-workshop-finder\dh-motorsport-workshop-finder\index.php
```

## 3. Create the database
1. Open `http://localhost/phpmyadmin/`.
2. Select **New**.
3. Enter database name: `car_workshop_finder`.
4. Choose `utf8mb4_unicode_ci` when available.
5. Select **Create**.
6. Select the new database.
7. Open the **Import** tab.
8. Choose `database/infinityfree.sql`.
9. Select **Import** or **Go**.

After import, confirm tables such as `users`, `workshops`, `workshop_services`, `bookings`, `payments` and `reviews` exist.

## 4. Configure the database connection
Open `config/database.php` and use:

```php
return [
    'host' => 'localhost',
    'port' => '3306',
    'dbname' => 'car_workshop_finder',
    'username' => 'root',
    'password' => '',
    'charset' => 'utf8mb4',
];
```

If your local MySQL root account has a password, enter it in `password`.

## 5. Development error display
Open `config/app.php` and temporarily change:

```php
'environment' => 'development',
```

Change it back to `production` before deployment.

## 6. Open the website
Use:

```text
http://localhost/dh-motorsport-workshop-finder/
```

Demo logins:
- Admin: `admin@example.com` / `Admin123!`
- Customer: `customer@example.com` / `Customer123!`

## 7. Recommended test order
1. Open the landing page.
2. Search using Shah Alam, Perodua and Routine Service.
3. Compare two or three workshops.
4. Sign in as customer.
5. Add or edit a vehicle.
6. Open a workshop and create a booking using an available date/time.
7. Sign in as admin and approve the booking.
8. Sign in as customer and record a demo payment.
9. Print or save the receipt as PDF.
10. Mark the booking completed as admin and submit a customer review.
11. Approve the review as admin.

## Common local errors

### Database connection failed
- Make sure MySQL is running in XAMPP.
- Confirm the database is named exactly `car_workshop_finder`.
- Confirm the username/password in `config/database.php`.

### Page not found
Confirm the folder is directly inside `htdocs` and `index.php` is inside that folder.

### CSS does not load
Open browser developer tools and check the requested CSS path. The application automatically detects the base folder when placed inside XAMPP `htdocs`.

### `.htaccess` causes 500 error
Ensure Apache `mod_rewrite` and `mod_headers` are enabled. For diagnosis, temporarily rename `.htaccess`, but restore it because it protects configuration and SQL files.

### No booking time appears
The selected workshop/date must have an available row in `workshop_availability`. Admin can add slots through **Workshops → Edit → Manage schedule**.

### Uploaded workshop image does not save
- Ensure `uploads/workshops` exists.
- Use JPG, PNG or WEBP.
- Keep the image at or below 2 MB.
- Confirm Apache can write to the folder.


## Malaysia-wide live workshop search

After the database works, follow `GOOGLE_PLACES_SETUP.md`. Existing databases must import `../database/upgrade_live_google_search.sql` once. New databases should import the complete `../database/infinityfree.sql`.
