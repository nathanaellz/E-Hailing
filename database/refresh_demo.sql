-- =============================================================
--  Refresh the demo data — run it shortly before a presentation
--
--  C:\xampp\mysql\bin\mysql -u root --default-character-set=utf8mb4 < database\refresh_demo.sql
--
--  The sample trips that come with the project (rides 1-173) are moved forward together, so the newest
--  ones happened a few minutes ago: "today" on the dashboard has numbers and the three live trips look
--  live. Their payments, receipts, wallet entries, ratings and sample chats move with them.
--  Trips made later by real accounts (174 and up) are not touched. Safe to run as often as you like.
--  It also fills in missing details (IC number, emergency contact) on the sample accounts.
--  Needs migrations 018 and 019.
-- =============================================================
USE crab_db;

SET @last_sample := 173;
-- The sample data was made "4 minutes after" its newest trip
SET @shift := (SELECT TIMESTAMPDIFF(SECOND, MAX(requested_at), NOW() - INTERVAL 4 MINUTE) FROM rides WHERE id <= @last_sample);
SET @shift := GREATEST(COALESCE(@shift, 0), 0);

START TRANSACTION;

UPDATE rides SET
  requested_at       = requested_at + INTERVAL @shift SECOND,
  accepted_at        = LEAST(accepted_at        + INTERVAL @shift SECOND, NOW()),
  started_at         = LEAST(started_at         + INTERVAL @shift SECOND, NOW()),
  completed_at       = LEAST(completed_at       + INTERVAL @shift SECOND, NOW()),
  cancelled_at       = LEAST(cancelled_at       + INTERVAL @shift SECOND, NOW()),
  rated_at           = LEAST(rated_at           + INTERVAL @shift SECOND, NOW()),
  passenger_rated_at = LEAST(passenger_rated_at + INTERVAL @shift SECOND, NOW())
WHERE id <= @last_sample;

UPDATE payments SET
  created_at  = LEAST(created_at  + INTERVAL @shift SECOND, NOW()),
  paid_at     = LEAST(paid_at     + INTERVAL @shift SECOND, NOW()),
  refunded_at = LEAST(refunded_at + INTERVAL @shift SECOND, NOW())
WHERE ride_id <= @last_sample;
-- Receipt numbers contain the date
UPDATE payments SET reference = CONCAT('CRB', DATE_FORMAT(created_at, '%y%m%d'), LPAD(ride_id, 7, '0'))
WHERE ride_id <= @last_sample;

UPDATE wallet_transactions SET created_at = LEAST(created_at + INTERVAL @shift SECOND, NOW())
WHERE ride_id <= @last_sample;

-- Chats about sample trips start 2 minutes after the trip was requested
UPDATE chat_messages m
JOIN (SELECT c.id, TIMESTAMPDIFF(SECOND, MIN(x.created_at), r.requested_at + INTERVAL 2 MINUTE) AS s
      FROM chat_conversations c JOIN rides r ON r.id = c.ride_id JOIN chat_messages x ON x.conversation_id = c.id
      WHERE c.ride_id <= @last_sample GROUP BY c.id, r.requested_at) t ON t.id = m.conversation_id
SET m.edited_at  = LEAST(m.edited_at  + INTERVAL t.s SECOND, NOW()),
    m.deleted_at = LEAST(m.deleted_at + INTERVAL t.s SECOND, NOW()),
    m.created_at = LEAST(m.created_at + INTERVAL t.s SECOND, NOW());
UPDATE chat_conversations c
JOIN (SELECT conversation_id, MIN(created_at) AS a, MAX(created_at) AS b FROM chat_messages GROUP BY conversation_id) t ON t.conversation_id = c.id
SET c.created_at = t.a, c.last_message_at = t.b
WHERE c.ride_id <= @last_sample;

-- Sample reasons for the sample trips passengers cancelled (so "Why passengers cancel" has something to show)
UPDATE rides SET cancel_reason = ELT(1 + id % 7, 'wait_too_long', 'changed_plans', 'wrong_details', 'wait_too_long', 'other_transport', 'changed_plans', 'wait_too_long')
WHERE id <= @last_sample AND status = 'cancelled' AND cancelled_by = 'passenger' AND cancel_reason IS NULL;

-- Sample voucher and licence dates that have run out
UPDATE vouchers SET ends_at = CURDATE() + INTERVAL 14 DAY WHERE code = 'PREMIUM20' AND ends_at < NOW();
UPDATE drivers  SET license_expiry = CURDATE() + INTERVAL 26 DAY
WHERE email LIKE '%@crabdriver.com' AND status = 'approved' AND license_expiry < CURDATE();

-- Missing details on the sample accounts (only fills what is empty; made-up people and numbers).
-- The IC number is built from the date of birth, with an odd last digit for men and an even one for women.
UPDATE passengers SET ic_no = CONCAT(DATE_FORMAT(date_of_birth, '%y%m%d'), '-', IF(state = 'sabah', '12', '14'), '-',
                                     500 + MOD(id * 37, 400), IF(gender = 'male', 1, 2) + 2 * MOD(id, 4))
WHERE email LIKE '%@mail.com' AND ic_no IS NULL AND date_of_birth IS NOT NULL;

UPDATE passengers p
JOIN (SELECT 'aisyah.rahman@mail.com' AS email, 'Rahman (parent)' AS who, '017-2126011' AS tel
      UNION ALL SELECT 'muhammad.haziq@mail.com', 'Aiman (sibling)',    '013-4991302'
      UNION ALL SELECT 'nurul.izzah@mail.com',    'Izzati (sibling)',   '014-6544733'
      UNION ALL SELECT 'daniel.ong@mail.com',     'Grace (parent)',     '011-7932244'
      UNION ALL SELECT 'kavitha.rao@mail.com',    'Suresh (spouse)',    '013-1052355'
      UNION ALL SELECT 'marcus.lee@mail.com',     'Michelle (sibling)', '019-8512166'
      UNION ALL SELECT 'deepa.menon@mail.com',    'Anita (parent)',     '018-2944477') c ON c.email = p.email
SET p.emergency_name = c.who, p.emergency_phone = c.tel
WHERE p.emergency_name IS NULL AND p.emergency_phone IS NULL;

UPDATE passengers SET status_note = 'Multiple unpaid cash fares reported by drivers.'
WHERE email LIKE '%@mail.com' AND status = 'suspended' AND status_note IS NULL;
UPDATE drivers SET status_note = 'The PUSPAKOM certificate is not readable. Please upload a clearer copy.'
WHERE email LIKE '%@crabdriver.com' AND status = 'rejected' AND status_note IS NULL;
COMMIT;

SELECT ROUND(@shift / 86400, 1) AS days_moved,
       (SELECT COUNT(*) FROM rides WHERE DATE(requested_at) = CURDATE()) AS rides_today,
       (SELECT COALESCE(SUM(fare), 0) FROM rides WHERE status = 'completed' AND DATE(completed_at) = CURDATE()) AS fares_today;
