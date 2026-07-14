# Database Dictionary

Database: `car_workshop_finder`  
Character set: `utf8mb4`  
Timezone used by the application: `Asia/Kuala_Lumpur`

All monetary values use `DECIMAL`. Passwords store one-way `password_hash()` values. Calculated workshop distance is not stored.

## `users`

Purpose: Stores users records used by the application.

| Column | Data type | Null | Key | Default | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | PK, AUTO | — | Unique row identifier. |
| name | VARCHAR(150) | NO | — | — | Display name. |
| email | VARCHAR(190) | NO | UNIQUE | — | Email address. |
| password | VARCHAR(255) | NO | — | — | Secure password hash. |
| role | ENUM('ADMIN','CUSTOMER') | NO | INDEX | 'customer' | Authorization role. |
| phone | VARCHAR(30) | YES | — | NULL | Contact telephone number. |
| status | ENUM('ACTIVE','INACTIVE') | NO | INDEX | 'Active' | Current record workflow/availability status. |
| created_at | TIMESTAMP | NO | — | CURRENT_TIMESTAMP | Date and time the row was created. |
| updated_at | TIMESTAMP | NO | — | CURRENT_TIMESTAMP | Date and time the row was last updated. |

## `vehicle_makes`

Purpose: Stores vehicle makes records used by the application.

| Column | Data type | Null | Key | Default | Description |
|---|---|---:|---|---|---|
| id | INT UNSIGNED | NO | PK, AUTO | — | Unique row identifier. |
| name | VARCHAR(80) | NO | UNIQUE | — | Display name. |

## `vehicle_models`

Purpose: Stores vehicle models records used by the application.

| Column | Data type | Null | Key | Default | Description |
|---|---|---:|---|---|---|
| id | INT UNSIGNED | NO | PK, AUTO | — | Unique row identifier. |
| vehicle_make_id | INT UNSIGNED | NO | UNIQUE, FK → vehicle_makes.id | — | Related vehicle make identifier. |
| name | VARCHAR(100) | NO | UNIQUE | — | Display name. |

## `vehicles`

Purpose: Stores vehicles records used by the application.

| Column | Data type | Null | Key | Default | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | PK, AUTO | — | Unique row identifier. |
| user_id | BIGINT UNSIGNED | NO | UNIQUE, FK → users.id | — | Related customer/user identifier. |
| vehicle_make_id | INT UNSIGNED | NO | INDEX, FK → vehicle_makes.id | — | Related vehicle make identifier. |
| vehicle_model_id | INT UNSIGNED | YES | INDEX, FK → vehicle_models.id | NULL | Related vehicle model identifier. |
| plate_number | VARCHAR(20) | NO | UNIQUE | — | Vehicle registration plate. |
| year | SMALLINT UNSIGNED | NO | — | — | Vehicle manufacture/model year. |
| color | VARCHAR(50) | YES | — | NULL | Vehicle color. |
| notes | VARCHAR(255) | YES | — | NULL | Notes. |
| created_at | TIMESTAMP | NO | — | CURRENT_TIMESTAMP | Date and time the row was created. |
| updated_at | TIMESTAMP | NO | — | CURRENT_TIMESTAMP | Date and time the row was last updated. |

## `service_categories`

Purpose: Stores service categories records used by the application.

| Column | Data type | Null | Key | Default | Description |
|---|---|---:|---|---|---|
| id | INT UNSIGNED | NO | PK, AUTO | — | Unique row identifier. |
| name | VARCHAR(100) | NO | UNIQUE | — | Display name. |
| description | VARCHAR(255) | YES | — | NULL | Longer descriptive text. |

## `services`

Purpose: Stores services records used by the application.

| Column | Data type | Null | Key | Default | Description |
|---|---|---:|---|---|---|
| id | INT UNSIGNED | NO | PK, AUTO | — | Unique row identifier. |
| service_category_id | INT UNSIGNED | NO | INDEX, FK → service_categories.id | — | Service category id. |
| name | VARCHAR(120) | NO | UNIQUE | — | Display name. |
| description | TEXT | YES | — | NULL | Longer descriptive text. |
| default_duration_minutes | SMALLINT UNSIGNED | NO | — | 60 | Default duration minutes. |
| status | ENUM('ACTIVE','INACTIVE') | NO | INDEX | 'Active' | Current record workflow/availability status. |
| created_at | TIMESTAMP | NO | — | CURRENT_TIMESTAMP | Date and time the row was created. |
| updated_at | TIMESTAMP | NO | — | CURRENT_TIMESTAMP | Date and time the row was last updated. |

## `workshops`

Purpose: Stores workshops records used by the application.

| Column | Data type | Null | Key | Default | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | PK, AUTO | — | Unique row identifier. |
| name | VARCHAR(150) | NO | — | — | Display name. |
| slug | VARCHAR(180) | NO | UNIQUE | — | Slug. |
| description | TEXT | YES | — | NULL | Longer descriptive text. |
| specialization | VARCHAR(255) | YES | — | NULL | Specialization. |
| years_experience | SMALLINT UNSIGNED | NO | — | 1 | Years experience. |
| address | VARCHAR(255) | NO | — | — | Street address. |
| neighborhood | VARCHAR(100) | YES | — | NULL | Neighborhood. |
| city | VARCHAR(100) | NO | INDEX | — | City name. |
| state | VARCHAR(100) | NO | INDEX | 'Selangor' | State/region name. |
| postcode | VARCHAR(10) | YES | — | NULL | Postal code. |
| phone | VARCHAR(30) | YES | — | NULL | Contact telephone number. |
| whatsapp | VARCHAR(30) | YES | — | NULL | Whatsapp. |
| email | VARCHAR(190) | YES | — | NULL | Email address. |
| latitude | DECIMAL(10,7) | YES | — | NULL | Geographic latitude. |
| longitude | DECIMAL(10,7) | YES | — | NULL | Geographic longitude. |
| maps_url | VARCHAR(500) | YES | — | NULL | Maps url. |
| warranty_available | TINYINT(1) | NO | — | 0 | Warranty available. |
| pickup_delivery | TINYINT(1) | NO | — | 0 | Pickup delivery. |
| courtesy_car | TINYINT(1) | NO | — | 0 | Courtesy car. |
| external_place_id | VARCHAR(255) | YES | — | NULL | External place id. |
| external_rating | DECIMAL(2,1) | YES | — | NULL | External rating. |
| external_review_count | INT UNSIGNED | YES | — | NULL | External review count. |
| external_last_synced_at | DATETIME | YES | — | NULL | External last synced at. |
| status | ENUM('ACTIVE','INACTIVE') | NO | INDEX | 'Active' | Current record workflow/availability status. |
| created_at | TIMESTAMP | NO | — | CURRENT_TIMESTAMP | Date and time the row was created. |
| updated_at | TIMESTAMP | NO | — | CURRENT_TIMESTAMP | Date and time the row was last updated. |

## `workshop_images`

Purpose: Stores workshop images records used by the application.

| Column | Data type | Null | Key | Default | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | PK, AUTO | — | Unique row identifier. |
| workshop_id | BIGINT UNSIGNED | NO | INDEX, FK → workshops.id | — | Related workshop identifier. |
| image_path | VARCHAR(255) | NO | — | — | Image path. |
| alt_text | VARCHAR(180) | YES | — | NULL | Alt text. |
| is_primary | TINYINT(1) | NO | INDEX | 0 | Is primary. |
| sort_order | SMALLINT UNSIGNED | NO | INDEX | 0 | Sort order. |

## `workshop_services`

Purpose: Stores workshop services records used by the application.

| Column | Data type | Null | Key | Default | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | PK, AUTO | — | Unique row identifier. |
| workshop_id | BIGINT UNSIGNED | NO | UNIQUE, FK → workshops.id | — | Related workshop identifier. |
| service_id | INT UNSIGNED | NO | UNIQUE, INDEX, FK → services.id | — | Related service identifier. |
| price_min | DECIMAL(10,2) | NO | INDEX | — | Minimum estimated service price. |
| price_max | DECIMAL(10,2) | NO | — | — | Maximum estimated service price. |
| duration_minutes | SMALLINT UNSIGNED | NO | — | 60 | Duration minutes. |
| same_day | TINYINT(1) | NO | — | 0 | Same day. |
| warranty_months | SMALLINT UNSIGNED | NO | — | 0 | Warranty months. |
| notes | VARCHAR(255) | YES | — | NULL | Notes. |
| status | ENUM('ACTIVE','INACTIVE') | NO | INDEX | 'Active' | Current record workflow/availability status. |

## `workshop_vehicle_makes`

Purpose: Stores workshop vehicle makes records used by the application.

| Column | Data type | Null | Key | Default | Description |
|---|---|---:|---|---|---|
| workshop_id | BIGINT UNSIGNED | NO | PK, FK → workshops.id | — | Related workshop identifier. |
| vehicle_make_id | INT UNSIGNED | NO | PK, FK → vehicle_makes.id | — | Related vehicle make identifier. |
| is_specialist | TINYINT(1) | NO | — | 0 | Is specialist. |

## `workshop_vehicle_models`

Purpose: Stores workshop vehicle models records used by the application.

| Column | Data type | Null | Key | Default | Description |
|---|---|---:|---|---|---|
| workshop_id | BIGINT UNSIGNED | NO | PK, FK → workshops.id | — | Related workshop identifier. |
| vehicle_model_id | INT UNSIGNED | NO | PK, FK → vehicle_models.id | — | Related vehicle model identifier. |

## `amenities`

Purpose: Stores amenities records used by the application.

| Column | Data type | Null | Key | Default | Description |
|---|---|---:|---|---|---|
| id | INT UNSIGNED | NO | PK, AUTO | — | Unique row identifier. |
| name | VARCHAR(100) | NO | UNIQUE | — | Display name. |
| icon | VARCHAR(60) | YES | — | NULL | Icon. |

## `workshop_amenities`

Purpose: Stores workshop amenities records used by the application.

| Column | Data type | Null | Key | Default | Description |
|---|---|---:|---|---|---|
| workshop_id | BIGINT UNSIGNED | NO | PK, FK → workshops.id | — | Related workshop identifier. |
| amenity_id | INT UNSIGNED | NO | PK, FK → amenities.id | — | Amenity id. |

## `payment_methods`

Purpose: Stores payment methods records used by the application.

| Column | Data type | Null | Key | Default | Description |
|---|---|---:|---|---|---|
| id | INT UNSIGNED | NO | PK, AUTO | — | Unique row identifier. |
| name | VARCHAR(80) | NO | UNIQUE | — | Display name. |

## `workshop_payment_methods`

Purpose: Stores workshop payment methods records used by the application.

| Column | Data type | Null | Key | Default | Description |
|---|---|---:|---|---|---|
| workshop_id | BIGINT UNSIGNED | NO | PK, FK → workshops.id | — | Related workshop identifier. |
| payment_method_id | INT UNSIGNED | NO | PK, FK → payment_methods.id | — | Payment method id. |

## `workshop_opening_hours`

Purpose: Stores workshop opening hours records used by the application.

| Column | Data type | Null | Key | Default | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | PK, AUTO | — | Unique row identifier. |
| workshop_id | BIGINT UNSIGNED | NO | UNIQUE, FK → workshops.id | — | Related workshop identifier. |
| day_of_week | ENUM('MONDAY','TUESDAY','WEDNESDAY','THURSDAY','FRIDAY','SATURDAY','SUNDAY') | NO | UNIQUE | — | Day represented by opening-hours row. |
| open_time | TIME | YES | — | NULL | Normal opening time. |
| close_time | TIME | YES | — | NULL | Normal closing time. |
| is_closed | TINYINT(1) | NO | — | 0 | Whether the workshop is closed that day. |

## `workshop_availability`

Purpose: Stores workshop availability records used by the application.

| Column | Data type | Null | Key | Default | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | PK, AUTO | — | Unique row identifier. |
| workshop_id | BIGINT UNSIGNED | NO | UNIQUE, INDEX, FK → workshops.id | — | Related workshop identifier. |
| slot_date | DATE | NO | UNIQUE, INDEX | — | Bookable calendar date. |
| start_time | TIME | NO | UNIQUE | — | Slot start time. |
| end_time | TIME | NO | — | — | Slot end time. |
| capacity | SMALLINT UNSIGNED | NO | — | 1 | Maximum concurrent bookings for the slot. |
| status | ENUM('AVAILABLE','BLOCKED') | NO | INDEX | 'Available' | Current record workflow/availability status. |

## `bookings`

Purpose: Stores bookings records used by the application.

| Column | Data type | Null | Key | Default | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | PK, AUTO | — | Unique row identifier. |
| booking_reference | VARCHAR(40) | NO | UNIQUE | — | Unique booking reference. |
| user_id | BIGINT UNSIGNED | NO | INDEX, FK → users.id | — | Related customer/user identifier. |
| vehicle_id | BIGINT UNSIGNED | NO | FK → vehicles.id | — | Vehicle id. |
| workshop_id | BIGINT UNSIGNED | NO | FK → workshops.id | — | Related workshop identifier. |
| service_id | INT UNSIGNED | NO | FK → services.id | — | Related service identifier. |
| preferred_date | DATE | NO | — | — | Requested appointment date. |
| preferred_time | TIME | NO | — | — | Requested appointment start time. |
| problem_description | TEXT | YES | — | NULL | Problem description. |
| status | ENUM('PENDING','APPROVED','REJECTED','RESCHEDULE REQUESTED','IN PROGRESS','READY FOR COLLECTION','COMPLETED','CANCELLED') | NO | INDEX | 'Pending' | Current record workflow/availability status. |
| estimated_price | DECIMAL(10,2) | NO | — | — | Estimated price. |
| final_price | DECIMAL(10,2) | YES | — | NULL | Final price. |
| admin_remarks | TEXT | YES | — | NULL | Admin remarks. |
| created_at | TIMESTAMP | NO | — | CURRENT_TIMESTAMP | Date and time the row was created. |
| updated_at | TIMESTAMP | NO | — | CURRENT_TIMESTAMP | Date and time the row was last updated. |

## `booking_status_logs`

Purpose: Stores booking status logs records used by the application.

| Column | Data type | Null | Key | Default | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | PK, AUTO | — | Unique row identifier. |
| booking_id | BIGINT UNSIGNED | NO | INDEX, FK → bookings.id | — | Related booking identifier. |
| changed_by | BIGINT UNSIGNED | YES | FK → users.id | NULL | Changed by. |
| from_status | VARCHAR(40) | YES | — | NULL | From status. |
| to_status | VARCHAR(40) | NO | — | — | To status. |
| remarks | TEXT | YES | — | NULL | Remarks. |
| created_at | TIMESTAMP | NO | INDEX | CURRENT_TIMESTAMP | Date and time the row was created. |

## `payments`

Purpose: Stores payments records used by the application.

| Column | Data type | Null | Key | Default | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | PK, AUTO | — | Unique row identifier. |
| booking_id | BIGINT UNSIGNED | NO | UNIQUE, FK → bookings.id | — | Related booking identifier. |
| user_id | BIGINT UNSIGNED | NO | FK → users.id | — | Related customer/user identifier. |
| payment_reference | VARCHAR(40) | NO | — | — | Unique payment reference. |
| receipt_number | VARCHAR(40) | NO | — | — | Unique receipt reference. |
| method | ENUM('CASH','CARD','ONLINE BANKING','E-WALLET') | NO | — | — | Method. |
| amount | DECIMAL(10,2) | NO | — | — | Amount. |
| discount_amount | DECIMAL(10,2) | NO | — | 0.00 | Discount deducted from original amount. |
| total_paid | DECIMAL(10,2) | NO | — | — | Final amount recorded as paid. |
| status | ENUM('PENDING','PAID','FAILED','REFUNDED') | NO | INDEX | 'Paid' | Current record workflow/availability status. |
| card_last_four | CHAR(4) | YES | — | NULL | Card last four. |
| transaction_note | VARCHAR(255) | YES | — | NULL | Transaction note. |
| paid_at | DATETIME | YES | INDEX | NULL | Paid at. |
| created_at | TIMESTAMP | NO | — | CURRENT_TIMESTAMP | Date and time the row was created. |

## `reviews`

Purpose: Stores reviews records used by the application.

| Column | Data type | Null | Key | Default | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | PK, AUTO | — | Unique row identifier. |
| booking_id | BIGINT UNSIGNED | NO | UNIQUE, FK → bookings.id | — | Related booking identifier. |
| user_id | BIGINT UNSIGNED | NO | FK → users.id | — | Related customer/user identifier. |
| workshop_id | BIGINT UNSIGNED | NO | INDEX, FK → workshops.id | — | Related workshop identifier. |
| rating | TINYINT UNSIGNED | NO | — | — | Overall rating from 1 to 5. |
| service_quality_rating | TINYINT UNSIGNED | NO | — | — | Service quality rating. |
| price_fairness_rating | TINYINT UNSIGNED | NO | — | — | Price fairness rating. |
| staff_rating | TINYINT UNSIGNED | NO | — | — | Staff rating. |
| title | VARCHAR(150) | NO | — | — | Title. |
| comment | TEXT | NO | — | — | Customer review text. |
| recommended | TINYINT(1) | NO | — | 1 | Recommended. |
| status | ENUM('PENDING','APPROVED','REJECTED') | NO | INDEX | 'Pending' | Current record workflow/availability status. |
| created_at | TIMESTAMP | NO | — | CURRENT_TIMESTAMP | Date and time the row was created. |
| updated_at | TIMESTAMP | NO | — | CURRENT_TIMESTAMP | Date and time the row was last updated. |

## `favorites`

Purpose: Stores favorites records used by the application.

| Column | Data type | Null | Key | Default | Description |
|---|---|---:|---|---|---|
| user_id | BIGINT UNSIGNED | NO | PK, FK → users.id | — | Related customer/user identifier. |
| workshop_id | BIGINT UNSIGNED | NO | PK, FK → workshops.id | — | Related workshop identifier. |
| created_at | TIMESTAMP | NO | — | CURRENT_TIMESTAMP | Date and time the row was created. |

## `subscription_plans`

Purpose: Stores subscription plans records used by the application.

| Column | Data type | Null | Key | Default | Description |
|---|---|---:|---|---|---|
| id | INT UNSIGNED | NO | PK, AUTO | — | Unique row identifier. |
| plan_name | VARCHAR(120) | NO | UNIQUE | — | Plan name. |
| description | TEXT | YES | — | NULL | Longer descriptive text. |
| price | DECIMAL(10,2) | NO | — | — | Plan or item price in Malaysian Ringgit. |
| billing_cycle | ENUM('MONTHLY','YEARLY') | NO | — | 'Monthly' | Billing cycle. |
| discount_percentage | DECIMAL(5,2) | NO | — | 0.00 | Discount percentage. |
| priority_level | TINYINT UNSIGNED | NO | — | 1 | Priority level. |
| benefits | TEXT | NO | — | — | One benefit per line. |
| status | ENUM('ACTIVE','INACTIVE') | NO | INDEX | 'Active' | Current record workflow/availability status. |
| created_at | TIMESTAMP | NO | — | CURRENT_TIMESTAMP | Date and time the row was created. |
| updated_at | TIMESTAMP | NO | — | CURRENT_TIMESTAMP | Date and time the row was last updated. |

## `user_subscriptions`

Purpose: Stores user subscriptions records used by the application.

| Column | Data type | Null | Key | Default | Description |
|---|---|---:|---|---|---|
| id | BIGINT UNSIGNED | NO | PK, AUTO | — | Unique row identifier. |
| user_id | BIGINT UNSIGNED | NO | INDEX, FK → users.id | — | Related customer/user identifier. |
| subscription_plan_id | INT UNSIGNED | NO | FK → subscription_plans.id | — | Related subscription plan identifier. |
| subscription_reference | VARCHAR(40) | NO | UNIQUE | — | Subscription reference. |
| starts_at | DATETIME | NO | — | — | Subscription start date/time. |
| ends_at | DATETIME | NO | — | — | Subscription end date/time. |
| status | ENUM('ACTIVE','EXPIRED','CANCELLED') | NO | INDEX | 'Active' | Current record workflow/availability status. |
| amount_paid | DECIMAL(10,2) | NO | — | — | Amount paid. |
| payment_method | VARCHAR(50) | NO | — | 'Online Banking' | Payment method. |
| auto_renew | TINYINT(1) | NO | — | 0 | Auto renew. |
| created_at | TIMESTAMP | NO | — | CURRENT_TIMESTAMP | Date and time the row was created. |
| updated_at | TIMESTAMP | NO | — | CURRENT_TIMESTAMP | Date and time the row was last updated. |

---

## Live Malaysia Search Upgrade

### Additional columns in `vehicles`

| Column | Type | Null | Description |
|---|---|---:|---|
| custom_make | VARCHAR(80) | Yes | User-entered vehicle brand when make is Other. |
| custom_model | VARCHAR(100) | Yes | User-entered model when the selected model is Other or the make is Other. |

### Table: `external_booking_requests`

| Column | Type | Null | Key | Description |
|---|---|---:|---|---|
| id | BIGINT UNSIGNED | No | PK | Internal request identifier. |
| request_reference | VARCHAR(40) | No | Unique | Human-readable request reference. |
| user_id | BIGINT UNSIGNED | No | FK | Customer who sent the request. |
| vehicle_id | BIGINT UNSIGNED | No | FK | Customer vehicle. |
| service_id | INT UNSIGNED | No | FK | Selected service. |
| google_place_id | VARCHAR(255) | No | Index | Google place ID; live place content is fetched again when displayed. |
| preferred_date | DATE | No | Index | Requested date. |
| preferred_time | TIME | No | Index | Requested time. |
| problem_description | TEXT | Yes |  | Optional customer description. |
| status | ENUM | No | Index | Pending, Contacted, Confirmed, Rejected, Cancelled or Completed. |
| admin_remarks | TEXT | Yes |  | Admin update shown to the customer. |
| created_at | TIMESTAMP | No |  | Creation timestamp. |
| updated_at | TIMESTAMP | No |  | Last update timestamp. |

## Connected External Workshop Payment Upgrade

### Additional column in `external_booking_requests`

| Column | Type | Null | Description |
|---|---|---:|---|
| quoted_price | DECIMAL(10,2) | Yes | Amount approved by the independent workshop and recorded by the administrator before customer payment. |

### Table: `external_request_payments`

| Column | Type | Null | Key | Description |
|---|---|---:|---|---|
| id | BIGINT UNSIGNED | No | PK | Internal payment identifier. |
| external_request_id | BIGINT UNSIGNED | No | Unique, FK | Related live workshop request. One payment per request. |
| user_id | BIGINT UNSIGNED | No | FK | Customer who owns the request and payment. |
| payment_reference | VARCHAR(40) | No | Unique | Human-readable payment reference. |
| receipt_number | VARCHAR(40) | No | Unique | Printable receipt reference. |
| method | ENUM | No |  | Cash, Card, Online Banking or E-Wallet. |
| amount | DECIMAL(10,2) | No |  | Workshop-approved amount before subscription discount. |
| discount_amount | DECIMAL(10,2) | No |  | Subscription discount deducted. |
| total_paid | DECIMAL(10,2) | No |  | Final demonstration payment total. |
| status | ENUM | No | Index | Pending, Paid, Failed or Refunded. |
| card_last_four | CHAR(4) | Yes |  | Final four card digits when Card is selected. |
| transaction_note | VARCHAR(255) | Yes |  | Payment context and demonstration notice. |
| paid_at | DATETIME | Yes | Index | Date and time payment was recorded. |
| created_at | TIMESTAMP | No |  | Creation timestamp. |
