-- =============================================================
--  Migration 020 — recovery codes (forgot password without email or SMS)
--
--  Run once:  C:\xampp\mysql\bin\mysql -u root < database\migrations\020_recovery_codes.sql
--  (On a web host: open your database in phpMyAdmin > SQL and run only the two ALTER TABLEs below.)
--
--  Only a hash of the code is stored. Accounts made before this have no code until they
--  make one in Settings > Password, or reset their password by SMS.
-- =============================================================
USE crab_db;

ALTER TABLE passengers
  ADD COLUMN recovery_code_hash VARCHAR(255) NULL AFTER password_hash,
  ADD COLUMN recovery_code_at   DATETIME     NULL AFTER recovery_code_hash;

ALTER TABLE drivers
  ADD COLUMN recovery_code_hash VARCHAR(255) NULL AFTER password_hash,
  ADD COLUMN recovery_code_at   DATETIME     NULL AFTER recovery_code_hash;
