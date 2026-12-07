-- =============================================================
--  Migration 016 — SOS ends the trip + drivers rate passengers (reviews)
--
--  Run once:  C:\xampp\mysql\bin\mysql -u root < database\migrations\016_emergency_end_and_ratings.sql
--
--  - rides.cancelled_by 'emergency': pressing the SOS button ends the trip straight away
--    (shown with an "Emergency" tag); the passenger isn't charged.
--  - rides.rating_comment / rated_at: the passenger's review of the driver (comment optional).
--  - rides.passenger_rating / passenger_rating_comment / passenger_rated_at: the driver's review of the passenger.
--  - passengers.rating: average of the ratings drivers gave them (like drivers.rating).
--  Demo trips get some driver → passenger ratings and a few comments so the Reviews page has data.
-- =============================================================
USE crab_db;

ALTER TABLE rides
  MODIFY cancelled_by ENUM('passenger','driver','admin','system','emergency') NULL,
  ADD COLUMN rating_comment           VARCHAR(300)     NULL AFTER rating,
  ADD COLUMN rated_at                 DATETIME         NULL AFTER rating_comment,
  ADD COLUMN passenger_rating         TINYINT UNSIGNED NULL AFTER rated_at,
  ADD COLUMN passenger_rating_comment VARCHAR(300)     NULL AFTER passenger_rating,
  ADD COLUMN passenger_rated_at       DATETIME         NULL AFTER passenger_rating_comment;

ALTER TABLE passengers ADD COLUMN rating DECIMAL(3,2) NULL AFTER wallet_balance;

-- When the existing passenger ratings were given (shortly after each trip), plus a few comments
UPDATE rides SET rated_at = completed_at + INTERVAL (10 + id % 50) MINUTE WHERE rating IS NOT NULL AND rated_at IS NULL;
UPDATE rides SET rating_comment = CASE rating
      WHEN 5 THEN ELT(1 + id % 4, 'Very friendly driver and a clean car.', 'Smooth ride, arrived early. Thank you!', 'Great conversation and safe driving.', 'Helped me with my luggage, excellent.')
      WHEN 4 THEN ELT(1 + id % 3, 'Good trip, a little late for pick-up.', 'Nice driver, the car was a bit warm.', 'Safe driving, would ride again.')
      ELSE ELT(1 + id % 3, 'Took a longer route than the map showed.', 'Driver was on the phone during the trip.', 'Car smelled of smoke.') END
WHERE rating IS NOT NULL AND rating_comment IS NULL AND id % 3 = 0;

-- Demo: drivers rated about two thirds of their completed trips' passengers
UPDATE rides SET passenger_rating = CASE WHEN id % 11 = 0 THEN 3 WHEN id % 5 = 0 THEN 4 ELSE 5 END,
                 passenger_rated_at = completed_at + INTERVAL (2 + id % 9) MINUTE,
                 passenger_rating_comment = CASE
                     WHEN id % 11 = 0 THEN 'Kept me waiting at the pick-up for 10 minutes.'
                     WHEN id % 7 = 0 THEN 'Polite passenger, ready at the pick-up point.'
                     WHEN id % 13 = 0 THEN 'Friendly and easy to find. Thanks!' ELSE NULL END
WHERE status = 'completed' AND driver_id IS NOT NULL AND passenger_rating IS NULL AND id % 3 <> 0;

UPDATE passengers p SET p.rating = (SELECT ROUND(AVG(r.passenger_rating), 2) FROM rides r WHERE r.passenger_id = p.id AND r.passenger_rating IS NOT NULL),
                        p.updated_at = p.updated_at;
