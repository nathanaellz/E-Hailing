-- =============================================================
--  Migration 017 — "OK" on an ended emergency trip + drivers can reject ride requests
--
--  Run once:  C:\xampp\mysql\bin\mysql -u root < database\migrations\017_emergency_dismiss_and_ride_rejections.sql
--
--  - ride_emergencies.passenger_dismissed_at / driver_dismissed_at: when each person pressed "OK"
--    on the "Trip ended because of an emergency" card, so it stops showing for them.
--  - ride_rejections: requests a driver rejected (or handed back). They're hidden for that driver
--    only; other drivers in the area still see them.
-- =============================================================
USE crab_db;

ALTER TABLE ride_emergencies
  ADD COLUMN passenger_dismissed_at DATETIME NULL AFTER driver_called_at,
  ADD COLUMN driver_dismissed_at    DATETIME NULL AFTER passenger_dismissed_at;

CREATE TABLE IF NOT EXISTS ride_rejections (
  ride_id      INT UNSIGNED NOT NULL,
  driver_id    INT UNSIGNED NOT NULL,
  rejected_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (ride_id, driver_id),
  KEY idx_rejection_driver (driver_id),
  CONSTRAINT fk_rejection_ride   FOREIGN KEY (ride_id)   REFERENCES rides(id)   ON DELETE CASCADE,
  CONSTRAINT fk_rejection_driver FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE CASCADE
) ENGINE=InnoDB;
