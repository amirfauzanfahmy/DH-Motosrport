-- Add review support for completed live Google workshop requests.
-- Import this file once into an existing DH Motorsport database.
SET NAMES utf8mb4;
SET time_zone = '+08:00';

CREATE TABLE IF NOT EXISTS external_request_reviews (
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
