-- Upgrade existing DH Motorsport installations for the live-workshop payment workflow.
-- Run this file ONCE in phpMyAdmin after backing up the database.
SET NAMES utf8mb4;
SET time_zone = '+08:00';

ALTER TABLE external_booking_requests
  ADD COLUMN IF NOT EXISTS quoted_price DECIMAL(10,2) NULL AFTER status;

CREATE TABLE IF NOT EXISTS external_request_payments (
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
