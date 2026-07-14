-- DH Motorsport Workshop Finder
-- Plain PHP + MySQL database for XAMPP and InfinityFree
-- Import this file into an empty MySQL database using phpMyAdmin.
SET NAMES utf8mb4;
SET time_zone = '+08:00';
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS user_subscriptions;
DROP TABLE IF EXISTS subscription_plans;
DROP TABLE IF EXISTS favorites;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS external_request_reviews;
DROP TABLE IF EXISTS external_request_payments;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS booking_status_logs;
DROP TABLE IF EXISTS external_booking_requests;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS workshop_availability;
DROP TABLE IF EXISTS workshop_opening_hours;
DROP TABLE IF EXISTS workshop_payment_methods;
DROP TABLE IF EXISTS payment_methods;
DROP TABLE IF EXISTS workshop_amenities;
DROP TABLE IF EXISTS amenities;
DROP TABLE IF EXISTS workshop_vehicle_models;
DROP TABLE IF EXISTS workshop_vehicle_makes;
DROP TABLE IF EXISTS workshop_services;
DROP TABLE IF EXISTS workshop_images;
DROP TABLE IF EXISTS workshops;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS service_categories;
DROP TABLE IF EXISTS vehicles;
DROP TABLE IF EXISTS vehicle_models;
DROP TABLE IF EXISTS vehicle_makes;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','customer') NOT NULL DEFAULT 'customer',
  phone VARCHAR(30) DEFAULT NULL,
  status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_users_email (email), KEY idx_users_role_status (role,status), KEY idx_users_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vehicle_makes (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(80) NOT NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_vehicle_make_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vehicle_models (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  vehicle_make_id INT UNSIGNED NOT NULL,
  name VARCHAR(100) NOT NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_make_model (vehicle_make_id,name),
  CONSTRAINT fk_models_make FOREIGN KEY (vehicle_make_id) REFERENCES vehicle_makes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vehicles (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  vehicle_make_id INT UNSIGNED NOT NULL,
  vehicle_model_id INT UNSIGNED DEFAULT NULL,
  custom_make VARCHAR(80) DEFAULT NULL,
  custom_model VARCHAR(100) DEFAULT NULL,
  plate_number VARCHAR(20) NOT NULL,
  year SMALLINT UNSIGNED NOT NULL,
  color VARCHAR(50) DEFAULT NULL,
  notes VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_user_plate (user_id,plate_number), KEY idx_vehicle_make_model (vehicle_make_id,vehicle_model_id),
  CONSTRAINT fk_vehicles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_vehicles_make FOREIGN KEY (vehicle_make_id) REFERENCES vehicle_makes(id) ON DELETE RESTRICT,
  CONSTRAINT fk_vehicles_model FOREIGN KEY (vehicle_model_id) REFERENCES vehicle_models(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE service_categories (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  description VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_service_category_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE services (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  service_category_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  description TEXT DEFAULT NULL,
  default_duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 60,
  status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_service_name (name), KEY idx_services_status_category (status,service_category_id),
  CONSTRAINT fk_services_category FOREIGN KEY (service_category_id) REFERENCES service_categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE workshops (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(150) NOT NULL,
  slug VARCHAR(180) NOT NULL,
  description TEXT DEFAULT NULL,
  specialization VARCHAR(255) DEFAULT NULL,
  years_experience SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  address VARCHAR(255) NOT NULL,
  neighborhood VARCHAR(100) DEFAULT NULL,
  city VARCHAR(100) NOT NULL,
  state VARCHAR(100) NOT NULL DEFAULT 'Selangor',
  postcode VARCHAR(10) DEFAULT NULL,
  phone VARCHAR(30) DEFAULT NULL,
  whatsapp VARCHAR(30) DEFAULT NULL,
  email VARCHAR(190) DEFAULT NULL,
  latitude DECIMAL(10,7) DEFAULT NULL,
  longitude DECIMAL(10,7) DEFAULT NULL,
  maps_url VARCHAR(500) DEFAULT NULL,
  warranty_available TINYINT(1) NOT NULL DEFAULT 0,
  pickup_delivery TINYINT(1) NOT NULL DEFAULT 0,
  courtesy_car TINYINT(1) NOT NULL DEFAULT 0,
  external_place_id VARCHAR(255) DEFAULT NULL,
  external_rating DECIMAL(2,1) DEFAULT NULL,
  external_review_count INT UNSIGNED DEFAULT NULL,
  external_last_synced_at DATETIME DEFAULT NULL,
  status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_workshop_slug (slug), KEY idx_workshops_location_status (city,state,status), KEY idx_workshops_postcode (postcode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE workshop_images (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  workshop_id BIGINT UNSIGNED NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  alt_text VARCHAR(180) DEFAULT NULL,
  is_primary TINYINT(1) NOT NULL DEFAULT 0,
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id), KEY idx_workshop_images (workshop_id,is_primary,sort_order),
  CONSTRAINT fk_workshop_images_workshop FOREIGN KEY (workshop_id) REFERENCES workshops(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE workshop_services (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  workshop_id BIGINT UNSIGNED NOT NULL,
  service_id INT UNSIGNED NOT NULL,
  price_min DECIMAL(10,2) NOT NULL,
  price_max DECIMAL(10,2) NOT NULL,
  duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 60,
  same_day TINYINT(1) NOT NULL DEFAULT 0,
  warranty_months SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  notes VARCHAR(255) DEFAULT NULL,
  status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  PRIMARY KEY (id), UNIQUE KEY uq_workshop_service (workshop_id,service_id), KEY idx_ws_service_price (service_id,status,price_min),
  CONSTRAINT fk_ws_workshop FOREIGN KEY (workshop_id) REFERENCES workshops(id) ON DELETE CASCADE,
  CONSTRAINT fk_ws_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE workshop_vehicle_makes (
  workshop_id BIGINT UNSIGNED NOT NULL,
  vehicle_make_id INT UNSIGNED NOT NULL,
  is_specialist TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (workshop_id,vehicle_make_id),
  CONSTRAINT fk_wvm_workshop FOREIGN KEY (workshop_id) REFERENCES workshops(id) ON DELETE CASCADE,
  CONSTRAINT fk_wvm_make FOREIGN KEY (vehicle_make_id) REFERENCES vehicle_makes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE workshop_vehicle_models (
  workshop_id BIGINT UNSIGNED NOT NULL,
  vehicle_model_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (workshop_id,vehicle_model_id),
  CONSTRAINT fk_wvmodel_workshop FOREIGN KEY (workshop_id) REFERENCES workshops(id) ON DELETE CASCADE,
  CONSTRAINT fk_wvmodel_model FOREIGN KEY (vehicle_model_id) REFERENCES vehicle_models(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE amenities (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  icon VARCHAR(60) DEFAULT NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_amenity_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE workshop_amenities (
  workshop_id BIGINT UNSIGNED NOT NULL,
  amenity_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (workshop_id,amenity_id),
  CONSTRAINT fk_wa_workshop FOREIGN KEY (workshop_id) REFERENCES workshops(id) ON DELETE CASCADE,
  CONSTRAINT fk_wa_amenity FOREIGN KEY (amenity_id) REFERENCES amenities(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payment_methods (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(80) NOT NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_payment_method_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE workshop_payment_methods (
  workshop_id BIGINT UNSIGNED NOT NULL,
  payment_method_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (workshop_id,payment_method_id),
  CONSTRAINT fk_wpm_workshop FOREIGN KEY (workshop_id) REFERENCES workshops(id) ON DELETE CASCADE,
  CONSTRAINT fk_wpm_method FOREIGN KEY (payment_method_id) REFERENCES payment_methods(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE workshop_opening_hours (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  workshop_id BIGINT UNSIGNED NOT NULL,
  day_of_week ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
  open_time TIME DEFAULT NULL,
  close_time TIME DEFAULT NULL,
  is_closed TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id), UNIQUE KEY uq_workshop_day (workshop_id,day_of_week),
  CONSTRAINT fk_woh_workshop FOREIGN KEY (workshop_id) REFERENCES workshops(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE workshop_availability (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  workshop_id BIGINT UNSIGNED NOT NULL,
  slot_date DATE NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  capacity SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  status ENUM('Available','Blocked') NOT NULL DEFAULT 'Available',
  PRIMARY KEY (id), UNIQUE KEY uq_workshop_slot (workshop_id,slot_date,start_time), KEY idx_availability_search (workshop_id,slot_date,status),
  CONSTRAINT fk_av_workshop FOREIGN KEY (workshop_id) REFERENCES workshops(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bookings (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_reference VARCHAR(40) NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  workshop_id BIGINT UNSIGNED NOT NULL,
  service_id INT UNSIGNED NOT NULL,
  preferred_date DATE NOT NULL,
  preferred_time TIME NOT NULL,
  problem_description TEXT DEFAULT NULL,
  status ENUM('Pending','Approved','Rejected','Reschedule Requested','In Progress','Ready for Collection','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  estimated_price DECIMAL(10,2) NOT NULL,
  final_price DECIMAL(10,2) DEFAULT NULL,
  admin_remarks TEXT DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_booking_reference (booking_reference), KEY idx_booking_user_status (user_id,status), KEY idx_booking_workshop_slot (workshop_id,preferred_date,preferred_time,status),
  CONSTRAINT fk_booking_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_booking_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE RESTRICT,
  CONSTRAINT fk_booking_workshop FOREIGN KEY (workshop_id) REFERENCES workshops(id) ON DELETE RESTRICT,
  CONSTRAINT fk_booking_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE external_booking_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  request_reference VARCHAR(40) NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  service_id INT UNSIGNED NOT NULL,
  google_place_id VARCHAR(255) NOT NULL,
  preferred_date DATE NOT NULL,
  preferred_time TIME NOT NULL,
  problem_description TEXT DEFAULT NULL,
  status ENUM('Pending','Contacted','Confirmed','Rejected','Cancelled','Completed') NOT NULL DEFAULT 'Pending',
  quoted_price DECIMAL(10,2) DEFAULT NULL,
  admin_remarks TEXT DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_external_request_reference (request_reference),
  KEY idx_external_user_status (user_id,status,created_at),
  KEY idx_external_place_date (google_place_id,preferred_date,preferred_time,status),
  CONSTRAINT fk_external_request_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_external_request_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE RESTRICT,
  CONSTRAINT fk_external_request_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE booking_status_logs (

  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_id BIGINT UNSIGNED NOT NULL,
  changed_by BIGINT UNSIGNED DEFAULT NULL,
  from_status VARCHAR(40) DEFAULT NULL,
  to_status VARCHAR(40) NOT NULL,
  remarks TEXT DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), KEY idx_status_logs_booking (booking_id,created_at),
  CONSTRAINT fk_bsl_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  CONSTRAINT fk_bsl_user FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  payment_reference VARCHAR(40) NOT NULL,
  receipt_number VARCHAR(40) NOT NULL,
  method ENUM('Cash','Card','Online Banking','E-Wallet') NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  total_paid DECIMAL(10,2) NOT NULL,
  status ENUM('Pending','Paid','Failed','Refunded') NOT NULL DEFAULT 'Paid',
  card_last_four CHAR(4) DEFAULT NULL,
  transaction_note VARCHAR(255) DEFAULT NULL,
  paid_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_payment_booking (booking_id), UNIQUE KEY uq_payment_reference (payment_reference), UNIQUE KEY uq_receipt_number (receipt_number), KEY idx_payment_status_date (status,paid_at),
  CONSTRAINT fk_payment_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  CONSTRAINT fk_payment_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE external_request_payments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  external_request_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  payment_reference VARCHAR(40) NOT NULL,
  receipt_number VARCHAR(40) NOT NULL,
  method ENUM('Cash','Card','Online Banking','E-Wallet') NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  total_paid DECIMAL(10,2) NOT NULL,
  status ENUM('Pending','Paid','Failed','Refunded') NOT NULL DEFAULT 'Paid',
  card_last_four CHAR(4) DEFAULT NULL,
  transaction_note VARCHAR(255) DEFAULT NULL,
  paid_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_external_payment_request (external_request_id),
  UNIQUE KEY uq_external_payment_reference (payment_reference),
  UNIQUE KEY uq_external_receipt_number (receipt_number),
  KEY idx_external_payment_status_date (status,paid_at),
  CONSTRAINT fk_external_payment_request FOREIGN KEY (external_request_id) REFERENCES external_booking_requests(id) ON DELETE CASCADE,
  CONSTRAINT fk_external_payment_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE external_request_reviews (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  external_request_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  google_place_id VARCHAR(255) NOT NULL,
  workshop_name VARCHAR(255) NOT NULL,
  service_id INT UNSIGNED NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  service_quality_rating TINYINT UNSIGNED NOT NULL,
  price_fairness_rating TINYINT UNSIGNED NOT NULL,
  staff_rating TINYINT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  comment TEXT NOT NULL,
  recommended TINYINT(1) NOT NULL DEFAULT 1,
  status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_external_review_request (external_request_id),
  KEY idx_external_reviews_status_created (status,created_at),
  CONSTRAINT fk_external_review_request FOREIGN KEY (external_request_id) REFERENCES external_booking_requests(id) ON DELETE CASCADE,
  CONSTRAINT fk_external_review_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_external_review_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT,
  CONSTRAINT chk_external_review_rating CHECK (rating BETWEEN 1 AND 5),
  CONSTRAINT chk_external_review_service CHECK (service_quality_rating BETWEEN 1 AND 5),
  CONSTRAINT chk_external_review_price CHECK (price_fairness_rating BETWEEN 1 AND 5),
  CONSTRAINT chk_external_review_staff CHECK (staff_rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reviews (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  workshop_id BIGINT UNSIGNED NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  service_quality_rating TINYINT UNSIGNED NOT NULL,
  price_fairness_rating TINYINT UNSIGNED NOT NULL,
  staff_rating TINYINT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  comment TEXT NOT NULL,
  recommended TINYINT(1) NOT NULL DEFAULT 1,
  status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_review_booking (booking_id), KEY idx_reviews_workshop_status (workshop_id,status),
  CONSTRAINT fk_review_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  CONSTRAINT fk_review_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_review_workshop FOREIGN KEY (workshop_id) REFERENCES workshops(id) ON DELETE CASCADE,
  CONSTRAINT chk_review_rating CHECK (rating BETWEEN 1 AND 5),
  CONSTRAINT chk_review_service CHECK (service_quality_rating BETWEEN 1 AND 5),
  CONSTRAINT chk_review_price CHECK (price_fairness_rating BETWEEN 1 AND 5),
  CONSTRAINT chk_review_staff CHECK (staff_rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE favorites (
  user_id BIGINT UNSIGNED NOT NULL,
  workshop_id BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id,workshop_id),
  CONSTRAINT fk_favorite_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_favorite_workshop FOREIGN KEY (workshop_id) REFERENCES workshops(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE subscription_plans (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  plan_name VARCHAR(120) NOT NULL,
  description TEXT DEFAULT NULL,
  price DECIMAL(10,2) NOT NULL,
  billing_cycle ENUM('Monthly','Yearly') NOT NULL DEFAULT 'Monthly',
  discount_percentage DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  priority_level TINYINT UNSIGNED NOT NULL DEFAULT 1,
  benefits TEXT NOT NULL,
  status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_plan_name (plan_name), KEY idx_plan_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_subscriptions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  subscription_plan_id INT UNSIGNED NOT NULL,
  subscription_reference VARCHAR(40) NOT NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  status ENUM('Active','Expired','Cancelled') NOT NULL DEFAULT 'Active',
  amount_paid DECIMAL(10,2) NOT NULL,
  payment_method VARCHAR(50) NOT NULL DEFAULT 'Online Banking',
  auto_renew TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_subscription_reference (subscription_reference), KEY idx_subscription_user_status (user_id,status),
  CONSTRAINT fk_subscription_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_subscription_plan FOREIGN KEY (subscription_plan_id) REFERENCES subscription_plans(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Test accounts
-- Admin: admin@example.com / Admin123!
-- Customer: customer@example.com / Customer123!
INSERT INTO users (id,name,email,password,role,phone,status) VALUES
(1,'System Administrator','admin@example.com','$2y$12$mrQjgW9ejQUURvfdO1xfJu8JGVhk8hMC6S9Qcab49kB6utQo5p72u','admin','012-0000001','Active'),
(2,'Demo Customer','customer@example.com','$2y$12$KxSsHTNrdaJkWPu9ms53rOAom5hTyzANdy5WhiS8Rhvss.DNBv6RG','customer','012-3456789','Active'),
(3,'Aina Rahman','aina@example.com','$2y$12$KxSsHTNrdaJkWPu9ms53rOAom5hTyzANdy5WhiS8Rhvss.DNBv6RG','customer','013-2255114','Active'),
(4,'Daniel Lee','daniel@example.com','$2y$12$KxSsHTNrdaJkWPu9ms53rOAom5hTyzANdy5WhiS8Rhvss.DNBv6RG','customer','016-8012277','Active');

INSERT INTO vehicle_makes (id,name) VALUES
(1,'Perodua'),(2,'Proton'),(3,'Toyota'),(4,'Honda'),(5,'Nissan'),(6,'Mazda'),(7,'BMW'),(8,'Mercedes-Benz'),(9,'Volkswagen'),(10,'Ford'),(11,'Mitsubishi'),(12,'Other');
INSERT INTO vehicle_models (id,vehicle_make_id,name) VALUES
(1,1,'Myvi'),(2,1,'Axia'),(3,1,'Bezza'),(4,1,'Ativa'),(5,1,'Alza'),
(6,2,'Saga'),(7,2,'Persona'),(8,2,'X50'),(9,2,'X70'),(10,2,'S70'),
(11,3,'Vios'),(12,3,'Corolla'),(13,3,'Hilux'),(14,3,'Camry'),
(15,4,'City'),(16,4,'Civic'),(17,4,'HR-V'),(18,4,'CR-V'),
(19,5,'Almera'),(20,5,'X-Trail'),(21,6,'Mazda 3'),(22,6,'CX-5'),
(23,7,'3 Series'),(24,7,'5 Series'),(25,8,'C-Class'),(26,8,'E-Class'),
(27,9,'Golf'),(28,9,'Passat'),(29,10,'Ranger'),(30,11,'Triton');
INSERT INTO vehicles (id,user_id,vehicle_make_id,vehicle_model_id,plate_number,year,color,notes) VALUES
(1,2,1,1,'ABC1234',2021,'Silver','Primary daily vehicle'),
(2,3,4,15,'VAB8821',2020,'White',NULL),
(3,4,7,23,'WXY3308',2018,'Black','Requires specialist workshop');

INSERT INTO service_categories (id,name,description) VALUES
(1,'Maintenance','Routine servicing and preventive maintenance'),
(2,'Brakes & Suspension','Braking, steering and suspension work'),
(3,'Air Conditioning','Cooling and cabin climate services'),
(4,'Engine & Diagnostics','Engine, electrical and computer diagnostics'),
(5,'Tyres & Alignment','Tyres, balancing and wheel alignment'),
(6,'Body & Glass','Body repair, paint and windscreen work'),
(7,'Emergency & Inspection','Towing and vehicle inspections');
INSERT INTO services (id,service_category_id,name,description,default_duration_minutes,status) VALUES
(1,1,'Routine Service','Scheduled vehicle maintenance and inspection',90,'Active'),
(2,1,'Engine Oil Replacement','Engine oil and filter replacement',45,'Active'),
(3,2,'Brake Inspection','Complete brake system inspection',45,'Active'),
(4,2,'Brake Pad Replacement','Replace brake pads and inspect discs',90,'Active'),
(5,3,'Air-Conditioning Repair','Diagnose and repair air-conditioning faults',120,'Active'),
(6,4,'Battery Replacement','Battery test and replacement',30,'Active'),
(7,5,'Tyre Replacement','Tyre supply and fitting',75,'Active'),
(8,5,'Wheel Alignment','Wheel alignment and steering check',45,'Active'),
(9,4,'Engine Diagnosis','Computer scan and engine diagnosis',90,'Active'),
(10,4,'Transmission Repair','Transmission inspection and repair',240,'Active'),
(11,2,'Suspension Repair','Shock absorber and suspension repair',180,'Active'),
(12,4,'Electrical Diagnosis','Electrical system troubleshooting',120,'Active'),
(13,6,'Body Repair','Panel repair and dent correction',480,'Active'),
(14,6,'Paintwork','Automotive paint repair and refinishing',480,'Active'),
(15,6,'Windscreen Replacement','Remove and replace damaged windscreen',180,'Active'),
(16,7,'Towing','Local towing support',60,'Active'),
(17,7,'Pre-Purchase Inspection','Detailed inspection before buying a vehicle',120,'Active');

INSERT INTO workshops (id,name,slug,description,specialization,years_experience,address,neighborhood,city,state,postcode,phone,whatsapp,email,latitude,longitude,maps_url,warranty_available,pickup_delivery,courtesy_car,status) VALUES
(1,'DH Motorsport Shah Alam HQ','dh-motorsport-shah-alam-hq','Full-service flagship branch with diagnostic equipment, comfortable waiting area and experienced local vehicle technicians.','Perodua, Proton and Japanese vehicles',14,'No. 12, Jalan Penguasa U1/53, Temasya Industrial Park','Temasya Industrial Park','Shah Alam','Selangor','40150','03-5566 7788','601255667788','shahalam@dhmotorsport.test',3.0738000,101.5183000,'https://www.google.com/maps/search/?api=1&query=3.0738,101.5183',1,1,1,'Active'),
(2,'Seksyen 7 AutoCare','seksyen-7-autocare','Popular neighborhood workshop for routine servicing, batteries, brakes and alignment.','Affordable local car maintenance',9,'Lot 7, Jalan Plumbum 7/102, Seksyen 7','Seksyen 7','Shah Alam','Selangor','40000','03-5522 1188','601355221188','hello@seksyen7autocare.test',3.0902000,101.4925000,'https://www.google.com/maps/search/?api=1&query=3.0902,101.4925',1,0,0,'Active'),
(3,'Subang German Auto Specialist','subang-german-auto-specialist','Independent workshop focused on modern European diagnostics and scheduled maintenance.','BMW, Mercedes-Benz and Volkswagen specialist',18,'25, Jalan SS15/4','SS15','Subang Jaya','Selangor','47500','03-5633 2211','601256332211','service@subanggerman.test',3.0744000,101.5889000,'https://www.google.com/maps/search/?api=1&query=3.0744,101.5889',1,1,1,'Active'),
(4,'Klang Value Workshop','klang-value-workshop','Value-focused workshop for tyres, oil service, brakes and cooling system maintenance.','Fair pricing and fleet maintenance',11,'8, Jalan Batu Tiga Lama, Kawasan 16','Kawasan 16','Klang','Selangor','41300','03-3344 9011','601333449011','booking@klangvalue.test',3.0449000,101.4456000,'https://www.google.com/maps/search/?api=1&query=3.0449,101.4456',0,1,0,'Active'),
(5,'PJ Hybrid & Diagnostics Centre','pj-hybrid-diagnostics-centre','Advanced diagnostics, electrical repair and hybrid vehicle inspection in Petaling Jaya.','Hybrid, electrical and computer diagnostics',12,'18, Jalan 51A/223','Seksyen 51A','Petaling Jaya','Selangor','46100','03-7955 6420','601279556420','support@pjhybrid.test',3.1046000,101.6355000,'https://www.google.com/maps/search/?api=1&query=3.1046,101.6355',1,0,0,'Active'),
(6,'Bangi Body & Paint Studio','bangi-body-paint-studio','Body repair, paint restoration and windscreen replacement with written estimates.','Bodywork, paint and accident repair',10,'22, Jalan 7/7C, Seksyen 7','Bandar Baru Bangi','Bangi','Selangor','43650','03-8922 4401','601389224401','estimate@bangibody.test',2.9609000,101.7574000,'https://www.google.com/maps/search/?api=1&query=2.9609,101.7574',1,1,0,'Active');

INSERT INTO workshop_images (workshop_id,image_path,alt_text,is_primary,sort_order) VALUES
(1,'assets/images/workshop-default.svg','DH Motorsport Shah Alam workshop',1,1),(2,'assets/images/workshop-default.svg','Seksyen 7 AutoCare',1,1),(3,'assets/images/workshop-default.svg','Subang German Auto Specialist',1,1),(4,'assets/images/workshop-default.svg','Klang Value Workshop',1,1),(5,'assets/images/workshop-default.svg','PJ Hybrid and Diagnostics Centre',1,1),(6,'assets/images/workshop-default.svg','Bangi Body and Paint Studio',1,1);

INSERT INTO workshop_services (workshop_id,service_id,price_min,price_max,duration_minutes,same_day,warranty_months,notes,status) VALUES
(1,1,150,320,90,1,3,'Includes a multi-point inspection','Active'),(1,2,120,240,45,1,1,NULL,'Active'),(1,3,60,120,45,1,0,NULL,'Active'),(1,4,180,480,90,1,3,NULL,'Active'),(1,5,150,680,120,1,3,NULL,'Active'),(1,6,180,650,30,1,12,NULL,'Active'),(1,8,70,120,45,1,0,NULL,'Active'),(1,9,100,250,90,1,0,NULL,'Active'),(1,11,250,1200,180,0,6,NULL,'Active'),(1,12,100,550,120,1,3,NULL,'Active'),(1,17,180,350,120,0,0,NULL,'Active'),
(2,1,130,260,90,1,1,NULL,'Active'),(2,2,95,190,45,1,1,NULL,'Active'),(2,3,40,80,40,1,0,NULL,'Active'),(2,4,150,380,90,1,1,NULL,'Active'),(2,6,160,500,30,1,6,NULL,'Active'),(2,7,160,650,75,1,0,NULL,'Active'),(2,8,55,90,45,1,0,NULL,'Active'),
(3,1,320,780,120,0,6,'European-approved lubricants available','Active'),(3,5,280,1200,180,0,6,NULL,'Active'),(3,9,250,650,120,1,0,'Dealer-level diagnostic scanner','Active'),(3,10,900,6500,360,0,12,NULL,'Active'),(3,11,650,3800,240,0,12,NULL,'Active'),(3,12,220,1500,180,0,6,NULL,'Active'),(3,17,450,800,180,0,0,NULL,'Active'),
(4,1,115,240,90,1,1,NULL,'Active'),(4,2,85,175,45,1,1,NULL,'Active'),(4,3,35,75,40,1,0,NULL,'Active'),(4,4,140,350,90,1,1,NULL,'Active'),(4,7,140,590,75,1,0,NULL,'Active'),(4,8,50,85,45,1,0,NULL,'Active'),(4,16,90,260,60,1,0,'Within Klang and Shah Alam','Active'),
(5,5,180,850,150,0,3,NULL,'Active'),(5,6,190,780,45,1,12,NULL,'Active'),(5,9,120,380,90,1,0,NULL,'Active'),(5,12,120,980,150,1,3,NULL,'Active'),(5,17,220,450,150,0,0,NULL,'Active'),
(6,13,350,3500,480,0,6,NULL,'Active'),(6,14,450,4800,480,0,12,NULL,'Active'),(6,15,380,1800,180,0,12,NULL,'Active'),(6,16,120,350,60,1,0,NULL,'Active');

INSERT INTO workshop_vehicle_makes (workshop_id,vehicle_make_id,is_specialist) VALUES
(1,1,1),(1,2,1),(1,3,1),(1,4,1),(1,5,0),(1,6,0),(1,11,0),
(2,1,1),(2,2,1),(2,3,0),(2,4,0),(2,5,0),(2,11,0),
(3,7,1),(3,8,1),(3,9,1),(3,6,0),
(4,1,1),(4,2,1),(4,3,0),(4,4,0),(4,5,0),(4,10,0),(4,11,0),
(5,3,0),(5,4,1),(5,5,1),(5,6,0),(5,7,0),(5,8,0),
(6,1,0),(6,2,0),(6,3,0),(6,4,0),(6,5,0),(6,6,0),(6,7,0),(6,8,0),(6,9,0),(6,10,0),(6,11,0);
INSERT INTO workshop_vehicle_models (workshop_id,vehicle_model_id) VALUES (1,1),(1,3),(1,6),(1,8),(1,11),(1,15),(2,1),(2,2),(2,3),(2,6),(2,7),(3,23),(3,24),(3,25),(3,26),(3,27),(3,28),(4,1),(4,6),(4,11),(4,15),(5,16),(5,17),(5,18),(5,20),(6,1),(6,6),(6,11),(6,15);

INSERT INTO amenities (id,name,icon) VALUES
(1,'Air-conditioned waiting room','bi-snow'),(2,'Free Wi-Fi','bi-wifi'),(3,'Courtesy car','bi-car-front'),(4,'Pick-up and delivery','bi-truck'),(5,'Female-friendly waiting area','bi-person-heart'),(6,'Free inspection','bi-clipboard-check'),(7,'Prayer room','bi-moon-stars'),(8,'Refreshments','bi-cup-hot'),(9,'Wheelchair accessible','bi-universal-access');
INSERT INTO workshop_amenities (workshop_id,amenity_id) VALUES
(1,1),(1,2),(1,3),(1,4),(1,5),(1,6),(1,7),(1,8),(2,1),(2,2),(2,5),(2,6),(3,1),(3,2),(3,3),(3,4),(3,8),(4,2),(4,4),(4,6),(5,1),(5,2),(5,5),(5,8),(6,1),(6,2),(6,4),(6,5);
INSERT INTO payment_methods (id,name) VALUES (1,'Cash'),(2,'Card'),(3,'Online Banking'),(4,'E-Wallet');
INSERT INTO workshop_payment_methods (workshop_id,payment_method_id) VALUES
(1,1),(1,2),(1,3),(1,4),(2,1),(2,2),(2,3),(2,4),(3,2),(3,3),(3,4),(4,1),(4,2),(4,3),(4,4),(5,2),(5,3),(5,4),(6,1),(6,2),(6,3);

INSERT INTO workshop_opening_hours (workshop_id,day_of_week,open_time,close_time,is_closed)
SELECT w.id,d.day_name,
  CASE WHEN d.day_name='Sunday' AND w.id IN (1,3,5) THEN NULL ELSE CASE WHEN d.day_name='Saturday' THEN '09:00:00' ELSE '08:30:00' END END,
  CASE WHEN d.day_name='Sunday' AND w.id IN (1,3,5) THEN NULL ELSE CASE WHEN d.day_name='Saturday' THEN '17:00:00' ELSE '18:00:00' END END,
  CASE WHEN d.day_name='Sunday' AND w.id IN (1,3,5) THEN 1 ELSE 0 END
FROM workshops w CROSS JOIN (
 SELECT 'Monday' day_name UNION ALL SELECT 'Tuesday' UNION ALL SELECT 'Wednesday' UNION ALL SELECT 'Thursday' UNION ALL SELECT 'Friday' UNION ALL SELECT 'Saturday' UNION ALL SELECT 'Sunday'
) d;

-- Relative future availability. Re-importing refreshes dates.
INSERT INTO workshop_availability (workshop_id,slot_date,start_time,end_time,capacity,status) VALUES
(1,DATE_ADD(CURDATE(),INTERVAL 1 DAY),'09:00','10:00',2,'Available'),(1,DATE_ADD(CURDATE(),INTERVAL 1 DAY),'11:00','12:00',2,'Available'),(1,DATE_ADD(CURDATE(),INTERVAL 3 DAY),'14:00','15:00',2,'Available'),
(2,DATE_ADD(CURDATE(),INTERVAL 0 DAY),'15:00','16:00',1,'Available'),(2,DATE_ADD(CURDATE(),INTERVAL 2 DAY),'10:00','11:00',2,'Available'),
(3,DATE_ADD(CURDATE(),INTERVAL 4 DAY),'09:30','11:00',1,'Available'),(3,DATE_ADD(CURDATE(),INTERVAL 8 DAY),'14:00','15:30',1,'Available'),
(4,DATE_ADD(CURDATE(),INTERVAL 1 DAY),'10:00','11:00',3,'Available'),(4,DATE_ADD(CURDATE(),INTERVAL 1 DAY),'13:00','14:00',3,'Available'),
(5,DATE_ADD(CURDATE(),INTERVAL 2 DAY),'09:00','10:30',2,'Available'),(5,DATE_ADD(CURDATE(),INTERVAL 5 DAY),'14:30','16:00',2,'Available'),
(6,DATE_ADD(CURDATE(),INTERVAL 6 DAY),'09:00','12:00',1,'Available');

INSERT INTO subscription_plans (id,plan_name,description,price,billing_cycle,discount_percentage,priority_level,benefits,status) VALUES
(1,'Silver Care','Starter benefits for regular servicing.',19.90,'Monthly',5,2,'5% service discount\nPriority booking tag\nDigital receipt history','Active'),
(2,'Gold Performance','Best value for customers who service vehicles frequently.',39.90,'Monthly',10,4,'10% service discount\nPriority booking queue\nFree diagnostic note\nWorkshop recommendation','Active'),
(3,'Platinum Motorsport','Premium annual plan with the strongest service benefits.',399.00,'Yearly',15,6,'15% service discount\nTop priority booking\nFree yearly inspection reminder\nVIP customer tag','Active');
INSERT INTO user_subscriptions (id,user_id,subscription_plan_id,subscription_reference,starts_at,ends_at,status,amount_paid,payment_method,auto_renew) VALUES
(1,2,2,'SUB-DEMO-GOLD',DATE_SUB(NOW(),INTERVAL 5 DAY),DATE_ADD(NOW(),INTERVAL 25 DAY),'Active',39.90,'Online Banking',1);

INSERT INTO bookings (id,booking_reference,user_id,vehicle_id,workshop_id,service_id,preferred_date,preferred_time,problem_description,status,estimated_price,final_price,admin_remarks) VALUES
(1,'BKG-DEMO-0001',2,1,1,1,DATE_ADD(CURDATE(),INTERVAL 3 DAY),'10:00:00','Please inspect a light engine sound.','Pending',150.00,NULL,NULL),
(2,'BKG-DEMO-0002',2,1,1,2,DATE_SUB(CURDATE(),INTERVAL 7 DAY),'14:00:00','Routine oil replacement.','Completed',120.00,120.00,'Service completed successfully.'),
(3,'BKG-DEMO-0003',3,2,2,4,DATE_SUB(CURDATE(),INTERVAL 15 DAY),'10:00:00','Front brake noise.','Completed',180.00,210.00,'Front pads replaced.'),
(4,'BKG-DEMO-0004',4,3,3,9,DATE_SUB(CURDATE(),INTERVAL 20 DAY),'09:30:00','Dashboard warning light.','Completed',250.00,300.00,'Diagnostic and sensor replacement.');
INSERT INTO booking_status_logs (booking_id,changed_by,from_status,to_status,remarks,created_at) VALUES
(1,2,NULL,'Pending','Booking submitted by customer.',NOW()),
(2,2,NULL,'Pending','Booking submitted by customer.',DATE_SUB(NOW(),INTERVAL 10 DAY)),(2,1,'Pending','Approved','Approved by administrator.',DATE_SUB(NOW(),INTERVAL 9 DAY)),(2,1,'Approved','Completed','Service completed.',DATE_SUB(NOW(),INTERVAL 7 DAY)),
(3,3,NULL,'Pending','Booking submitted by customer.',DATE_SUB(NOW(),INTERVAL 18 DAY)),(3,1,'Pending','Approved','Approved by administrator.',DATE_SUB(NOW(),INTERVAL 17 DAY)),(3,1,'Approved','Completed','Service completed.',DATE_SUB(NOW(),INTERVAL 15 DAY)),
(4,4,NULL,'Pending','Booking submitted by customer.',DATE_SUB(NOW(),INTERVAL 23 DAY)),(4,1,'Pending','Approved','Approved by administrator.',DATE_SUB(NOW(),INTERVAL 22 DAY)),(4,1,'Approved','Completed','Service completed.',DATE_SUB(NOW(),INTERVAL 20 DAY));

INSERT INTO payments (booking_id,user_id,payment_reference,receipt_number,method,amount,discount_amount,total_paid,status,card_last_four,transaction_note,paid_at) VALUES
(2,2,'PAY-DEMO-0001','RCP-DEMO-0001','Online Banking',120.00,12.00,108.00,'Paid',NULL,'Gold Performance member discount applied.',DATE_SUB(NOW(),INTERVAL 7 DAY)),
(3,3,'PAY-DEMO-0002','RCP-DEMO-0002','Card',210.00,0.00,210.00,'Paid','4412','Academic demonstration payment.',DATE_SUB(NOW(),INTERVAL 15 DAY)),
(4,4,'PAY-DEMO-0003','RCP-DEMO-0003','E-Wallet',300.00,0.00,300.00,'Paid',NULL,'Academic demonstration payment.',DATE_SUB(NOW(),INTERVAL 20 DAY));
INSERT INTO reviews (booking_id,user_id,workshop_id,rating,service_quality_rating,price_fairness_rating,staff_rating,title,comment,recommended,status,created_at) VALUES
(2,2,1,5,5,4,5,'Smooth and professional service','The booking was clear, the staff explained the work and my car was ready on time.',1,'Approved',DATE_SUB(NOW(),INTERVAL 6 DAY)),
(3,3,2,4,4,5,4,'Fair price for brake service','The estimate was close to the final price and the staff showed the old brake pads.',1,'Approved',DATE_SUB(NOW(),INTERVAL 14 DAY)),
(4,4,3,5,5,4,5,'Strong diagnostic knowledge','They identified the warning-light problem quickly and explained the repair options.',1,'Approved',DATE_SUB(NOW(),INTERVAL 19 DAY));

SET FOREIGN_KEY_CHECKS = 1;
