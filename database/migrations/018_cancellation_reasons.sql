-- =============================================================
--  Migration 018 — why a passenger cancelled a trip
--
--  Run once:  C:\xampp\mysql\bin\mysql -u root < database\migrations\018_cancellation_reasons.sql
--  (On a web host: open your database in phpMyAdmin > SQL and run only the ALTER TABLE below.)
--
--  - rides.cancel_reason: a key of CANCEL_REASONS in includes/booking.php, e.g. 'wait_too_long'.
--  - rides.cancel_note:   the passenger's own words (optional).
--  Trips cancelled before this migration keep NULL ("Not given").
-- =============================================================
USE crab_db;

ALTER TABLE rides
  ADD COLUMN cancel_reason VARCHAR(30)  NULL AFTER cancelled_by,
  ADD COLUMN cancel_note   VARCHAR(150) NULL AFTER cancel_reason;
