-- =============================================================
--  Migration 009 — Promotional vouchers
--  For databases created before this feature. Fresh installs do NOT need this.
--
--  Run once:  C:\xampp\mysql\bin\mysql -u root < database\migrations\009_vouchers.sql
-- =============================================================

USE crab_db;

-- -------------------------------------------------------------
-- Promotional vouchers, created and managed by admins (admin/vouchers.php)
--   discount_type: 'percent' (e.g. 20% off, optionally capped by max_discount)
--                  'amount'  (e.g. RM 5 off)
--   Available from starts_at until ends_at; admins can also pause one.
--   A use = a trip booked with it that wasn't cancelled (cancelling gives it back).
--   The discount is paid by Crab: the driver still earns the full fare.
-- -------------------------------------------------------------
CREATE TABLE IF NOT EXISTS vouchers (
  id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code                 VARCHAR(20)   NOT NULL,              -- what passengers type, e.g. WELCOME10
  title                VARCHAR(80)   NOT NULL,              -- e.g. "10% off your first rides"
  description          VARCHAR(255)  NULL,
  discount_type        ENUM('percent','amount') NOT NULL,
  discount_value       DECIMAL(8,2)  NOT NULL,              -- 20 = 20% or RM 20, depending on the type
  max_discount         DECIMAL(8,2)  NULL,                  -- cap for percentage vouchers (NULL = no cap)
  min_fare             DECIMAL(8,2)  NOT NULL DEFAULT 0,    -- only for trips costing at least this much
  service_type         ENUM('car','premium','bike') NULL,   -- NULL = every ride type
  starts_at            DATETIME      NOT NULL,
  ends_at              DATETIME      NOT NULL,
  usage_limit          INT UNSIGNED  NULL,                  -- total uses (NULL = unlimited)
  per_passenger_limit  INT UNSIGNED  NOT NULL DEFAULT 1,
  is_public            TINYINT(1)    NOT NULL DEFAULT 1,    -- listed under "Offers for you" when booking
  is_active            TINYINT(1)    NOT NULL DEFAULT 1,    -- admins can pause a voucher
  created_by           INT UNSIGNED  NULL,
  created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_voucher_admin FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE SET NULL,
  UNIQUE KEY uq_voucher_code (code),
  INDEX idx_voucher_window (is_active, starts_at, ends_at)
) ENGINE=InnoDB;

-- The voucher used on a trip. rides.fare stays the full fare (what the driver earns);
-- the passenger pays fare - discount (payments.amount).
ALTER TABLE rides
  ADD COLUMN IF NOT EXISTS voucher_id   INT UNSIGNED NULL AFTER fare,
  ADD COLUMN IF NOT EXISTS voucher_code VARCHAR(20)  NULL AFTER voucher_id,     -- kept for receipts even if the voucher is deleted
  ADD COLUMN IF NOT EXISTS discount     DECIMAL(8,2) NOT NULL DEFAULT 0 AFTER voucher_code;
ALTER TABLE rides
  ADD CONSTRAINT fk_rides_voucher FOREIGN KEY IF NOT EXISTS (voucher_id) REFERENCES vouchers(id) ON DELETE SET NULL;

-- Demo vouchers (dates are relative to when this runs)
INSERT IGNORE INTO vouchers (code, title, description, discount_type, discount_value, max_discount, min_fare, service_type,
                             starts_at, ends_at, usage_limit, per_passenger_limit, is_public, is_active, created_by)
SELECT * FROM (
          SELECT 'WELCOME10' AS code, '10% off your next rides' AS title, 'Save 10% on any ride, up to RM 5 each time.' AS description,
                 'percent' AS discount_type, 10.00 AS discount_value, 5.00 AS max_discount, 0.00 AS min_fare, NULL AS service_type,
                 CURDATE() - INTERVAL 3 DAY AS starts_at, CURDATE() + INTERVAL 60 DAY AS ends_at, NULL AS usage_limit, 3 AS per_passenger_limit, 1 AS is_public, 1 AS is_active
UNION ALL SELECT 'CRAB5', 'RM 5 off trips from RM 15', 'RM 5 off when your fare is RM 15 or more.',
                 'amount', 5.00, NULL, 15.00, NULL, CURDATE() - INTERVAL 1 DAY, CURDATE() + INTERVAL 30 DAY, 500, 2, 1, 1
UNION ALL SELECT 'PREMIUM20', '20% off Crab Premium', 'Ride in style for less — 20% off Premium, up to RM 10.',
                 'percent', 20.00, 10.00, 0.00, 'premium', CURDATE(), CURDATE() + INTERVAL 14 DAY, 200, 1, 1, 1
UNION ALL SELECT 'BIKE2', 'RM 2 off Crab Bike', 'Beat the jam: RM 2 off every Bike ride.',
                 'amount', 2.00, NULL, 0.00, 'bike', CURDATE() - INTERVAL 10 DAY, CURDATE() + INTERVAL 20 DAY, NULL, 5, 1, 1
UNION ALL SELECT 'YEAREND15', 'Year-end treat: 15% off', 'Coming soon — 15% off any ride over the holidays, up to RM 8.',
                 'percent', 15.00, 8.00, 0.00, NULL, CURDATE() + INTERVAL 10 DAY, CURDATE() + INTERVAL 40 DAY, 1000, 2, 1, 1
UNION ALL SELECT 'MERDEKA69', 'Merdeka RM 6.90 off', 'Celebrated Hari Merdeka with RM 6.90 off.',
                 'amount', 6.90, NULL, 10.00, NULL, CURDATE() - INTERVAL 95 DAY, CURDATE() - INTERVAL 88 DAY, 300, 1, 1, 1
) demo
CROSS JOIN (SELECT MIN(id) AS created_by FROM admins) a;
