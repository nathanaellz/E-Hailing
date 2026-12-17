-- =============================================================
--  Migration 019 — passengers' IC (MyKad) number
--
--  Run once:  C:\xampp\mysql\bin\mysql -u root < database\migrations\019_passenger_ic.sql
--  (On a web host: open your database in phpMyAdmin > SQL and run only the ALTER TABLE below.)
--
--  New passengers must enter it when they sign up, one account per IC number.
--  Accounts made before this keep NULL; they can add it under Settings.
-- =============================================================
USE crab_db;

ALTER TABLE passengers
  ADD COLUMN ic_no VARCHAR(14) NULL AFTER name,
  ADD UNIQUE KEY uq_passengers_ic (ic_no);
