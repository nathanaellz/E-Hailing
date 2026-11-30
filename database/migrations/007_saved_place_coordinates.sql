-- =============================================================
--  Migration 007 — Map coordinates for saved places
--  For databases created before this feature. Fresh installs do NOT need this.
--  Lets a passenger set a saved place (Home, Work …) as the destination in one tap
--  when booking. Places without coordinates still work: the booking page looks the
--  address up on the map instead.
--
--  Run once:  C:\xampp\mysql\bin\mysql -u root < database\migrations\007_saved_place_coordinates.sql
-- =============================================================

USE crab_db;

ALTER TABLE passenger_saved_places
  ADD COLUMN IF NOT EXISTS lat DECIMAL(10,7) NULL AFTER address,
  ADD COLUMN IF NOT EXISTS lng DECIMAL(10,7) NULL AFTER lat;

-- Coordinates for the demo saved places
UPDATE passenger_saved_places sp
JOIN (          SELECT 'Menggatal' AS k, 6.0518 AS lat, 116.1487 AS lng
      UNION ALL SELECT 'Imago Shopping Mall',          5.9700, 116.0667
      UNION ALL SELECT 'Bangsar',                      3.1300, 101.6710
      UNION ALL SELECT 'Taman Desa',                   3.1040, 101.6850
      UNION ALL SELECT 'Tanjung Aru',                  5.9470, 116.0560
      UNION ALL SELECT 'Universiti Malaysia Sabah',    6.0339, 116.1219
      UNION ALL SELECT 'Menara KL',                    3.1528, 101.7038
      UNION ALL SELECT 'Setapak',                      3.1960, 101.7180
      UNION ALL SELECT 'Kota Kinabalu International Airport', 5.9372, 116.0515
      UNION ALL SELECT 'Suria Sabah',                  5.9858, 116.0797
      UNION ALL SELECT 'SS15',                         3.0770, 101.5887
      UNION ALL SELECT 'Puchong Jaya',                 3.0270, 101.6180
      UNION ALL SELECT 'Mid Valley',                   3.1176, 101.6774) c
  ON sp.address LIKE CONCAT('%', c.k, '%')
SET sp.lat = c.lat, sp.lng = c.lng
WHERE sp.lat IS NULL;
