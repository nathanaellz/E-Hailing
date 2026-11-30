-- =============================================================
--  Migration 010 — Driver date of birth & gender
--  For databases created before this feature. Fresh installs do NOT need this.
--  Both are filled in from each driver's MyKad number (YYMMDD-PB-###G: the first
--  6 digits are the birth date, the last digit is odd for male, even for female).
--
--  Run once:  C:\xampp\mysql\bin\mysql -u root < database\migrations\010_driver_birth_date_gender.sql
-- =============================================================

USE crab_db;

ALTER TABLE drivers
  ADD COLUMN IF NOT EXISTS date_of_birth DATE NULL AFTER ic_no,
  ADD COLUMN IF NOT EXISTS gender ENUM('male','female') NULL AFTER date_of_birth;

-- Demo drivers: their sample IC numbers didn't follow the odd/even gender rule — fix the last digit.
-- (Only rows still holding the original demo IC are touched.)
UPDATE drivers d
JOIN (          SELECT 'lim.chee.keong@crabdriver.com' AS email, '831003-14-1666' AS old_ic, '831003-14-1667' AS new_ic
      UNION ALL SELECT 'rajesh.kumar@crabdriver.com',    '830908-08-4930', '830908-08-4931'
      UNION ALL SELECT 'nor.azlina@crabdriver.com',      '911214-12-1979', '911214-12-1978'
      UNION ALL SELECT 'zulkifli.hassan@crabdriver.com', '821108-49-7332', '821108-49-7333'
      UNION ALL SELECT 'wong.kah.wai@crabdriver.com',    '920624-48-4892', '920624-48-4893'
      UNION ALL SELECT 'hidayah.yusof@crabdriver.com',   '931006-49-4527', '931006-49-4526'
      UNION ALL SELECT 'ong.jun.hao@crabdriver.com',     '841116-14-3180', '841116-14-3181'
      UNION ALL SELECT 'mohd.ridzuan@crabdriver.com',    '930517-47-4916', '930517-47-4917'
      UNION ALL SELECT 'cheryl.ng@crabdriver.com',       '890719-10-3511', '890719-10-3510'
      UNION ALL SELECT 'ganesh.pillay@crabdriver.com',   '770418-10-3798', '770418-10-3799') fix
  ON fix.email = d.email AND fix.old_ic = d.ic_no
SET d.ic_no = fix.new_ic;

-- Everyone: birth date and gender from the IC number (19xx / 20xx worked out from this year)
UPDATE drivers
SET date_of_birth = STR_TO_DATE(CONCAT(IF(LEFT(ic_no, 2) <= DATE_FORMAT(CURDATE(), '%y'), '20', '19'), LEFT(ic_no, 6)), '%Y%m%d')
WHERE date_of_birth IS NULL AND ic_no REGEXP '^[0-9]{6}-[0-9]{2}-[0-9]{4}$'
  AND STR_TO_DATE(CONCAT(IF(LEFT(ic_no, 2) <= DATE_FORMAT(CURDATE(), '%y'), '20', '19'), LEFT(ic_no, 6)), '%Y%m%d') IS NOT NULL;

UPDATE drivers
SET gender = IF(RIGHT(ic_no, 1) IN ('1','3','5','7','9'), 'male', 'female')
WHERE gender IS NULL AND ic_no REGEXP '^[0-9]{6}-[0-9]{2}-[0-9]{4}$';
