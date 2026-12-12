-- =============================================================
--  Migration 015 — Crab commission on drivers' earnings
--
--  Run once:  C:\xampp\mysql\bin\mysql -u root < database\migrations\015_commission.sql
--
--  - app_settings: small key/value settings an admin can change (here: commission_rate, in %).
--  - rides.commission_rate / rides.commission: the rate and the amount Crab keeps from a trip,
--    saved when the trip is completed, so changing the rate later never changes past earnings.
--    The driver earns fare - commission.
--  Trips completed before this migration get the default 10%.
-- =============================================================
USE crab_db;

CREATE TABLE IF NOT EXISTS app_settings (
  name        VARCHAR(50)   PRIMARY KEY,
  value       VARCHAR(255)  NOT NULL,
  updated_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  updated_by  INT UNSIGNED  NULL,
  CONSTRAINT fk_settings_admin FOREIGN KEY (updated_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB;
INSERT IGNORE INTO app_settings (name, value) VALUES ('commission_rate', '10');

ALTER TABLE rides
  ADD COLUMN commission_rate DECIMAL(5,2) NULL AFTER discount,   -- % Crab keeps (set when the trip is completed)
  ADD COLUMN commission      DECIMAL(8,2) NULL AFTER commission_rate;

UPDATE rides SET commission_rate = 10.00, commission = ROUND(fare * 0.10, 2)
WHERE status = 'completed' AND commission IS NULL;
