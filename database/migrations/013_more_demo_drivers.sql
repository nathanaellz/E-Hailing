-- =============================================================
--  Migration 013 — Demo drivers in more states
--
--  Run once (after 012_states.sql):  C:\xampp\mysql\bin\mysql -u root < database\migrations\013_more_demo_drivers.sql
--  Adds 8 approved demo drivers (password: password) with sample documents. Safe to run twice.
-- =============================================================
USE crab_db;

-- Demo drivers outside the Klang Valley and Sabah: one each in Penang, Johor, Perak, Melaka, Sarawak,
-- Pahang, Kedah and Terengganu (approved, with SAMPLE documents from database/samples/make-sample-files.ps1)
INSERT IGNORE INTO drivers (name, email, phone, password_hash, ic_no, date_of_birth, gender, address, emergency_name, emergency_phone,
                            license_no, license_expiry, vehicle_type, vehicle_model, vehicle_color, vehicle_year, plate_no, status, is_online, state, created_at) VALUES
('Teoh Wei Ming', 'teoh.wei.ming@crabdriver.com', '016-4421873', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', '880917-07-5521', '1988-09-17', 'male', 'No. 12, Jalan Burma, 10350 George Town, Pulau Pinang', 'Grace (spouse)', '016-4421090', 'D30418827', CURDATE() + INTERVAL 640 DAY, 'car', 'Perodua Bezza', 'Grey', 2020, 'PQR 5528', 'approved', 1, 'pulau_pinang', NOW() - INTERVAL 41 DAY),
('Nurul Huda Kamal', 'nurul.huda@crabdriver.com', '017-7305264', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', '950302-01-6244', '1995-03-02', 'female', 'No. 8, Jalan Harimau, Taman Century, 80250 Johor Bahru, Johor', 'Kamal (parent)', '019-7713350', 'D52260931', CURDATE() + INTERVAL 910 DAY, 'car', 'Proton Persona', 'Blue', 2022, 'JTV 3307', 'approved', 1, 'johor', NOW() - INTERVAL 33 DAY),
('Muthu Krishnan', 'muthu.krishnan@crabdriver.com', '012-5098812', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', '860611-08-5113', '1986-06-11', 'male', 'No. 21, Jalan Sultan Iskandar, 30000 Ipoh, Perak', 'Lakshmi (spouse)', '012-5031177', 'D41877206', CURDATE() + INTERVAL 455 DAY, 'premium', 'Toyota Camry', 'Black', 2019, 'AKC 7712', 'approved', 0, 'perak', NOW() - INTERVAL 58 DAY),
('Tan Mei Ling', 'tan.mei.ling@crabdriver.com', '013-6214470', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', '920725-04-5086', '1992-07-25', 'female', 'No. 5, Jalan Merdeka, 75000 Melaka', 'Tan (parent)', '013-6200918', 'D63390154', CURDATE() + INTERVAL 720 DAY, 'car', 'Perodua Axia', 'Red', 2021, 'MDA 2214', 'approved', 1, 'melaka', NOW() - INTERVAL 26 DAY),
('Jonathan Jugah', 'jonathan.jugah@crabdriver.com', '019-8826135', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', '900130-13-5427', '1990-01-30', 'male', 'No. 30, Jalan Padungan, 93100 Kuching, Sarawak', 'Mary (sibling)', '019-8840271', 'D74125593', CURDATE() + INTERVAL 1030 DAY, 'car', 'Toyota Vios', 'White', 2020, 'QAA 6619', 'approved', 1, 'sarawak', NOW() - INTERVAL 47 DAY),
('Faris Iskandar', 'faris.iskandar@crabdriver.com', '011-2087346', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', '980404-06-5291', '1998-04-04', 'male', 'No. 17, Jalan Beserah, 25300 Kuantan, Pahang', 'Iskandar (parent)', '011-2093328', 'D85003317', CURDATE() + INTERVAL 580 DAY, 'bike', 'Yamaha NVX', 'Blue', 2022, 'CEH 4821', 'approved', 0, 'pahang', NOW() - INTERVAL 19 DAY),
('Amirul Hakim', 'amirul.hakim@crabdriver.com', '014-4419627', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', '940812-02-5379', '1994-08-12', 'male', 'No. 3, Jalan Langgar, 05460 Alor Setar, Kedah', 'Hakim (parent)', '014-4405512', 'D29944760', CURDATE() + INTERVAL 390 DAY, 'car', 'Proton Iriz', 'Orange', 2018, 'KEL 1906', 'approved', 0, 'kedah', NOW() - INTERVAL 64 DAY),
('Wan Nur Aisyah', 'wan.nur.aisyah@crabdriver.com', '018-9037154', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', '970219-11-5302', '1997-02-19', 'female', 'No. 14, Jalan Sultan Zainal Abidin, 20000 Kuala Terengganu, Terengganu', 'Wan (sibling)', '018-9011246', 'D18867432', CURDATE() + INTERVAL 845 DAY, 'car', 'Perodua Myvi', 'White', 2023, 'TBN 7340', 'approved', 1, 'terengganu', NOW() - INTERVAL 12 DAY);

INSERT INTO driver_documents (driver_id, doc_type, file_path, original_name, mime_type, file_size, uploaded_at)
SELECT d.id, s.doc_type, s.file_path, s.original_name, 'image/jpeg', s.file_size, d.created_at
FROM (
          SELECT 'teoh.wei.ming@crabdriver.com' AS email, 'car_front' AS doc_type, 'assets/samples/drivers/teoh-wei-ming-car_front.jpg' AS file_path, 'front.jpg' AS original_name, 55052 AS file_size
 UNION ALL SELECT 'teoh.wei.ming@crabdriver.com', 'car_back', 'assets/samples/drivers/teoh-wei-ming-car_back.jpg', 'back.jpg', 53410
 UNION ALL SELECT 'teoh.wei.ming@crabdriver.com', 'car_left', 'assets/samples/drivers/teoh-wei-ming-car_left.jpg', 'left-side.jpg', 56776
 UNION ALL SELECT 'teoh.wei.ming@crabdriver.com', 'car_right', 'assets/samples/drivers/teoh-wei-ming-car_right.jpg', 'right-side.jpg', 56700
 UNION ALL SELECT 'teoh.wei.ming@crabdriver.com', 'puspakom', 'assets/samples/drivers/teoh-wei-ming-puspakom.jpg', 'puspakom-certificate.jpg', 153230
 UNION ALL SELECT 'teoh.wei.ming@crabdriver.com', 'medical', 'assets/samples/drivers/teoh-wei-ming-medical.jpg', 'medical-report.jpg', 142790
 UNION ALL SELECT 'teoh.wei.ming@crabdriver.com', 'psv', 'assets/samples/drivers/teoh-wei-ming-psv.jpg', 'psv-licence.jpg', 110140
 UNION ALL SELECT 'nurul.huda@crabdriver.com', 'car_front', 'assets/samples/drivers/nurul-huda-kamal-car_front.jpg', 'front.jpg', 58148
 UNION ALL SELECT 'nurul.huda@crabdriver.com', 'car_back', 'assets/samples/drivers/nurul-huda-kamal-car_back.jpg', 'back.jpg', 55804
 UNION ALL SELECT 'nurul.huda@crabdriver.com', 'car_left', 'assets/samples/drivers/nurul-huda-kamal-car_left.jpg', 'left-side.jpg', 58588
 UNION ALL SELECT 'nurul.huda@crabdriver.com', 'car_right', 'assets/samples/drivers/nurul-huda-kamal-car_right.jpg', 'right-side.jpg', 58593
 UNION ALL SELECT 'nurul.huda@crabdriver.com', 'puspakom', 'assets/samples/drivers/nurul-huda-kamal-puspakom.jpg', 'puspakom-certificate.jpg', 153378
 UNION ALL SELECT 'nurul.huda@crabdriver.com', 'medical', 'assets/samples/drivers/nurul-huda-kamal-medical.jpg', 'medical-report.jpg', 143736
 UNION ALL SELECT 'nurul.huda@crabdriver.com', 'psv', 'assets/samples/drivers/nurul-huda-kamal-psv.jpg', 'psv-licence.jpg', 111377
 UNION ALL SELECT 'muthu.krishnan@crabdriver.com', 'car_front', 'assets/samples/drivers/muthu-krishnan-car_front.jpg', 'front.jpg', 53313
 UNION ALL SELECT 'muthu.krishnan@crabdriver.com', 'car_back', 'assets/samples/drivers/muthu-krishnan-car_back.jpg', 'back.jpg', 52012
 UNION ALL SELECT 'muthu.krishnan@crabdriver.com', 'car_left', 'assets/samples/drivers/muthu-krishnan-car_left.jpg', 'left-side.jpg', 54521
 UNION ALL SELECT 'muthu.krishnan@crabdriver.com', 'car_right', 'assets/samples/drivers/muthu-krishnan-car_right.jpg', 'right-side.jpg', 54451
 UNION ALL SELECT 'muthu.krishnan@crabdriver.com', 'puspakom', 'assets/samples/drivers/muthu-krishnan-puspakom.jpg', 'puspakom-certificate.jpg', 152487
 UNION ALL SELECT 'muthu.krishnan@crabdriver.com', 'medical', 'assets/samples/drivers/muthu-krishnan-medical.jpg', 'medical-report.jpg', 142462
 UNION ALL SELECT 'muthu.krishnan@crabdriver.com', 'psv', 'assets/samples/drivers/muthu-krishnan-psv.jpg', 'psv-licence.jpg', 110049
 UNION ALL SELECT 'tan.mei.ling@crabdriver.com', 'car_front', 'assets/samples/drivers/tan-mei-ling-car_front.jpg', 'front.jpg', 60571
 UNION ALL SELECT 'tan.mei.ling@crabdriver.com', 'car_back', 'assets/samples/drivers/tan-mei-ling-car_back.jpg', 'back.jpg', 58214
 UNION ALL SELECT 'tan.mei.ling@crabdriver.com', 'car_left', 'assets/samples/drivers/tan-mei-ling-car_left.jpg', 'left-side.jpg', 59738
 UNION ALL SELECT 'tan.mei.ling@crabdriver.com', 'car_right', 'assets/samples/drivers/tan-mei-ling-car_right.jpg', 'right-side.jpg', 59958
 UNION ALL SELECT 'tan.mei.ling@crabdriver.com', 'puspakom', 'assets/samples/drivers/tan-mei-ling-puspakom.jpg', 'puspakom-certificate.jpg', 152349
 UNION ALL SELECT 'tan.mei.ling@crabdriver.com', 'medical', 'assets/samples/drivers/tan-mei-ling-medical.jpg', 'medical-report.jpg', 142739
 UNION ALL SELECT 'tan.mei.ling@crabdriver.com', 'psv', 'assets/samples/drivers/tan-mei-ling-psv.jpg', 'psv-licence.jpg', 109413
 UNION ALL SELECT 'jonathan.jugah@crabdriver.com', 'car_front', 'assets/samples/drivers/jonathan-jugah-car_front.jpg', 'front.jpg', 56768
 UNION ALL SELECT 'jonathan.jugah@crabdriver.com', 'car_back', 'assets/samples/drivers/jonathan-jugah-car_back.jpg', 'back.jpg', 54362
 UNION ALL SELECT 'jonathan.jugah@crabdriver.com', 'car_left', 'assets/samples/drivers/jonathan-jugah-car_left.jpg', 'left-side.jpg', 58162
 UNION ALL SELECT 'jonathan.jugah@crabdriver.com', 'car_right', 'assets/samples/drivers/jonathan-jugah-car_right.jpg', 'right-side.jpg', 58124
 UNION ALL SELECT 'jonathan.jugah@crabdriver.com', 'puspakom', 'assets/samples/drivers/jonathan-jugah-puspakom.jpg', 'puspakom-certificate.jpg', 152693
 UNION ALL SELECT 'jonathan.jugah@crabdriver.com', 'medical', 'assets/samples/drivers/jonathan-jugah-medical.jpg', 'medical-report.jpg', 142562
 UNION ALL SELECT 'jonathan.jugah@crabdriver.com', 'psv', 'assets/samples/drivers/jonathan-jugah-psv.jpg', 'psv-licence.jpg', 110110
 UNION ALL SELECT 'faris.iskandar@crabdriver.com', 'car_front', 'assets/samples/drivers/faris-iskandar-car_front.jpg', 'front.jpg', 46951
 UNION ALL SELECT 'faris.iskandar@crabdriver.com', 'car_back', 'assets/samples/drivers/faris-iskandar-car_back.jpg', 'back.jpg', 49001
 UNION ALL SELECT 'faris.iskandar@crabdriver.com', 'car_left', 'assets/samples/drivers/faris-iskandar-car_left.jpg', 'left-side.jpg', 56087
 UNION ALL SELECT 'faris.iskandar@crabdriver.com', 'car_right', 'assets/samples/drivers/faris-iskandar-car_right.jpg', 'right-side.jpg', 56306
 UNION ALL SELECT 'faris.iskandar@crabdriver.com', 'puspakom', 'assets/samples/drivers/faris-iskandar-puspakom.jpg', 'puspakom-certificate.jpg', 153842
 UNION ALL SELECT 'faris.iskandar@crabdriver.com', 'medical', 'assets/samples/drivers/faris-iskandar-medical.jpg', 'medical-report.jpg', 142627
 UNION ALL SELECT 'faris.iskandar@crabdriver.com', 'psv', 'assets/samples/drivers/faris-iskandar-psv.jpg', 'psv-licence.jpg', 110308
 UNION ALL SELECT 'amirul.hakim@crabdriver.com', 'car_front', 'assets/samples/drivers/amirul-hakim-car_front.jpg', 'front.jpg', 60399
 UNION ALL SELECT 'amirul.hakim@crabdriver.com', 'car_back', 'assets/samples/drivers/amirul-hakim-car_back.jpg', 'back.jpg', 57417
 UNION ALL SELECT 'amirul.hakim@crabdriver.com', 'car_left', 'assets/samples/drivers/amirul-hakim-car_left.jpg', 'left-side.jpg', 61016
 UNION ALL SELECT 'amirul.hakim@crabdriver.com', 'car_right', 'assets/samples/drivers/amirul-hakim-car_right.jpg', 'right-side.jpg', 60979
 UNION ALL SELECT 'amirul.hakim@crabdriver.com', 'puspakom', 'assets/samples/drivers/amirul-hakim-puspakom.jpg', 'puspakom-certificate.jpg', 152791
 UNION ALL SELECT 'amirul.hakim@crabdriver.com', 'medical', 'assets/samples/drivers/amirul-hakim-medical.jpg', 'medical-report.jpg', 142580
 UNION ALL SELECT 'amirul.hakim@crabdriver.com', 'psv', 'assets/samples/drivers/amirul-hakim-psv.jpg', 'psv-licence.jpg', 109828
 UNION ALL SELECT 'wan.nur.aisyah@crabdriver.com', 'car_front', 'assets/samples/drivers/wan-nur-aisyah-car_front.jpg', 'front.jpg', 56570
 UNION ALL SELECT 'wan.nur.aisyah@crabdriver.com', 'car_back', 'assets/samples/drivers/wan-nur-aisyah-car_back.jpg', 'back.jpg', 55062
 UNION ALL SELECT 'wan.nur.aisyah@crabdriver.com', 'car_left', 'assets/samples/drivers/wan-nur-aisyah-car_left.jpg', 'left-side.jpg', 58026
 UNION ALL SELECT 'wan.nur.aisyah@crabdriver.com', 'car_right', 'assets/samples/drivers/wan-nur-aisyah-car_right.jpg', 'right-side.jpg', 58516
 UNION ALL SELECT 'wan.nur.aisyah@crabdriver.com', 'puspakom', 'assets/samples/drivers/wan-nur-aisyah-puspakom.jpg', 'puspakom-certificate.jpg', 153966
 UNION ALL SELECT 'wan.nur.aisyah@crabdriver.com', 'medical', 'assets/samples/drivers/wan-nur-aisyah-medical.jpg', 'medical-report.jpg', 143592
 UNION ALL SELECT 'wan.nur.aisyah@crabdriver.com', 'psv', 'assets/samples/drivers/wan-nur-aisyah-psv.jpg', 'psv-licence.jpg', 112681
) s
JOIN drivers d ON d.email = s.email
WHERE NOT EXISTS (SELECT 1 FROM driver_documents x WHERE x.driver_id = d.id AND x.doc_type = s.doc_type);
