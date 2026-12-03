-- =============================================================
--  Migration 012 — Crab everywhere in Malaysia (states instead of two cities)
--
--  Run once:  C:\xampp\mysql\bin\mysql -u root < database\migrations\012_states.sql
--
--  - passengers.state / drivers.state: the state they're from (chosen when registering).
--    Drivers get ride requests in their state (KL, Selangor & Putrajaya share drivers),
--    so the old drivers.city ("I'm driving in …") is removed.
--  - rides.state: the state of the pick-up point (replaces rides.city).
--  Existing rows are filled in from where their trips actually are.
-- =============================================================
USE crab_db;

ALTER TABLE passengers
  ADD COLUMN state ENUM('johor','kedah','kelantan','kuala_lumpur','labuan','melaka','negeri_sembilan','pahang','perak',
                        'perlis','pulau_pinang','putrajaya','sabah','sarawak','selangor','terengganu')
      NOT NULL DEFAULT 'kuala_lumpur' AFTER gender,
  ADD INDEX idx_passengers_state (state);

ALTER TABLE drivers
  ADD COLUMN state ENUM('johor','kedah','kelantan','kuala_lumpur','labuan','melaka','negeri_sembilan','pahang','perak',
                        'perlis','pulau_pinang','putrajaya','sabah','sarawak','selangor','terengganu')
      NOT NULL DEFAULT 'kuala_lumpur' AFTER address,
  ADD INDEX idx_drivers_state (state);

ALTER TABLE rides
  ADD COLUMN state ENUM('johor','kedah','kelantan','kuala_lumpur','labuan','melaka','negeri_sembilan','pahang','perak',
                        'perlis','pulau_pinang','putrajaya','sabah','sarawak','selangor','terengganu')
      NOT NULL DEFAULT 'kuala_lumpur' AFTER service_type;

-- Trips so far were in the Klang Valley or Kota Kinabalu: split the Klang Valley into KL / Putrajaya / Selangor
UPDATE rides SET state = CASE
    WHEN city = 'kota_kinabalu' OR pickup_lat > 4                                                    THEN 'sabah'
    WHEN pickup_lat BETWEEN 2.880 AND 2.995 AND pickup_lng BETWEEN 101.650 AND 101.735               THEN 'putrajaya'
    WHEN pickup_lat BETWEEN 3.030 AND 3.245 AND pickup_lng BETWEEN 101.625 AND 101.760               THEN 'kuala_lumpur'
    ELSE 'selangor' END;

-- Drivers: the state most of their trips started in (no trips yet: Sabah drivers → Sabah, others → Selangor)
UPDATE drivers d SET d.state = COALESCE(
    (SELECT r.state FROM rides r WHERE r.driver_id = d.id GROUP BY r.state ORDER BY COUNT(*) DESC, r.state LIMIT 1),
    IF(d.city = 'kota_kinabalu', 'sabah', 'selangor')), d.updated_at = d.updated_at;

-- Passengers: the state most of their trips started in (no trips yet: from a saved place, else Kuala Lumpur)
UPDATE passengers p SET p.state = COALESCE(
    (SELECT r.state FROM rides r WHERE r.passenger_id = p.id GROUP BY r.state ORDER BY COUNT(*) DESC, r.state LIMIT 1),
    (SELECT IF(sp.lat > 4, 'sabah', 'selangor') FROM passenger_saved_places sp WHERE sp.passenger_id = p.id AND sp.lat IS NOT NULL LIMIT 1),
    'kuala_lumpur'), p.updated_at = p.updated_at;

-- The old two-city columns
ALTER TABLE rides DROP INDEX idx_rides_open, DROP COLUMN city, ADD INDEX idx_rides_open (status, state, service_type);
ALTER TABLE drivers DROP COLUMN city;
