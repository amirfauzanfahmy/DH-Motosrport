-- Upgrade an existing DH Motorsport database once.
-- Back up your database before running this file in phpMyAdmin.
SET NAMES utf8mb4;
SET time_zone = '+08:00';

ALTER TABLE vehicles
  ADD COLUMN custom_make VARCHAR(80) NULL AFTER vehicle_model_id,
  ADD COLUMN custom_model VARCHAR(100) NULL AFTER custom_make;

INSERT IGNORE INTO vehicle_makes (name) VALUES ('Other');

CREATE TABLE IF NOT EXISTS external_booking_requests (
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
