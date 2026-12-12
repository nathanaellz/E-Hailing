-- =============================================================
-- Crab E-Hailing — demo seed data (run AFTER schema.sql)
-- Trips are in the Klang Valley (KL, Selangor, Putrajaya) and Kota Kinabalu (Sabah). Every passenger and
-- driver has a state (where most of their trips start); drivers get requests in their state.
-- All demo passenger/driver accounts use the password: password
-- Ride timestamps are relative to NOW() so the dashboard always
-- shows recent activity.
-- =============================================================

USE crab_db;

INSERT INTO passengers (name, email, phone, password_hash, status, created_at) VALUES
('Aisyah Rahman', 'aisyah.rahman@mail.com', '017-2126067', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'active', NOW() - INTERVAL 113 DAY),
('Wei Jie Tan', 'wei.jie.tan@mail.com', '015-3890026', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'active', NOW() - INTERVAL 92 DAY),
('Priya Nair', 'priya.nair@mail.com', '018-8451924', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'active', NOW() - INTERVAL 123 DAY),
('Muhammad Haziq', 'muhammad.haziq@mail.com', '013-4991378', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'active', NOW() - INTERVAL 59 DAY),
('Chloe Lim', 'chloe.lim@mail.com', '019-2458954', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'active', NOW() - INTERVAL 172 DAY),
('Arjun Pillai', 'arjun.pillai@mail.com', '015-8769315', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'active', NOW() - INTERVAL 140 DAY),
('Nurul Izzah', 'nurul.izzah@mail.com', '014-6544706', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'suspended', NOW() - INTERVAL 26 DAY),
('Jason Wong', 'jason.wong@mail.com', '019-8731073', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'active', NOW() - INTERVAL 44 DAY),
('Siti Aminah', 'siti.aminah@mail.com', '019-9053213', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'active', NOW() - INTERVAL 138 DAY),
('Daniel Ong', 'daniel.ong@mail.com', '011-7932287', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'active', NOW() - INTERVAL 64 DAY),
('Mei Ling Chew', 'mei.ling.chew@mail.com', '014-7062880', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'active', NOW() - INTERVAL 64 DAY),
('Hafiz Ismail', 'hafiz.ismail@mail.com', '018-4811733', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'active', NOW() - INTERVAL 129 DAY),
('Kavitha Rao', 'kavitha.rao@mail.com', '013-1052376', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'active', NOW() - INTERVAL 133 DAY),
('Ryan Teo', 'ryan.teo@mail.com', '014-9888186', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'active', NOW() - INTERVAL 131 DAY),
('Farah Aziz', 'farah.aziz@mail.com', '012-3427519', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'active', NOW() - INTERVAL 16 DAY),
('Marcus Lee', 'marcus.lee@mail.com', '019-8512143', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'suspended', NOW() - INTERVAL 179 DAY),
('Liyana Hamid', 'liyana.hamid@mail.com', '011-3151677', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'active', NOW() - INTERVAL 51 DAY),
('Kelvin Goh', 'kelvin.goh@mail.com', '011-3592370', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'active', NOW() - INTERVAL 64 DAY),
('Deepa Menon', 'deepa.menon@mail.com', '018-2944499', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'active', NOW() - INTERVAL 20 DAY),
('Amir Firdaus', 'amir.firdaus@mail.com', '016-2502978', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'active', NOW() - INTERVAL 121 DAY);

INSERT INTO drivers (name, email, phone, password_hash, license_no, vehicle_type, vehicle_model, plate_no, status, is_online, rating, created_at) VALUES
('Ahmad Faizal', 'ahmad.faizal@crabdriver.com', '013-6898630', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'D22395540', 'car', 'Perodua Myvi', 'WXY 1234', 'approved', 1, 4.89, NOW() - INTERVAL 116 DAY),
('Lim Chee Keong', 'lim.chee.keong@crabdriver.com', '017-6725720', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'D17358011', 'car', 'Proton Saga', 'BKL 8821', 'approved', 1, 4.42, NOW() - INTERVAL 62 DAY),
('Rajesh Kumar', 'rajesh.kumar@crabdriver.com', '018-6574553', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'D69498548', 'premium', 'Honda Accord', 'VAB 7777', 'approved', 0, 4.65, NOW() - INTERVAL 150 DAY),
('Nor Azlina', 'nor.azlina@crabdriver.com', '019-1594491', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'D84150214', 'car', 'Perodua Bezza', 'SAA 4410', 'approved', 1, 4.21, NOW() - INTERVAL 77 DAY),
('Tan Boon Huat', 'tan.boon.huat@crabdriver.com', '015-7595490', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'D45501389', 'car', 'Proton X50', 'SAB 3021', 'approved', 0, 4.85, NOW() - INTERVAL 115 DAY),
('Zulkifli Hassan', 'zulkifli.hassan@crabdriver.com', '015-5252547', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'D88788865', 'bike', 'Yamaha Y15ZR', 'SA 5512A', 'approved', 0, 4.46, NOW() - INTERVAL 157 DAY),
('Wong Kah Wai', 'wong.kah.wai@crabdriver.com', '018-9254339', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'D83943861', 'premium', 'Toyota Camry', 'SAE 9090', 'approved', 1, 4.38, NOW() - INTERVAL 113 DAY),
('Saravanan Muthu', 'saravanan.muthu@crabdriver.com', '011-6679275', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'D85117217', 'car', 'Honda City', 'BNM 6634', 'approved', 1, 4.84, NOW() - INTERVAL 166 DAY),
('Hidayah Yusof', 'hidayah.yusof@crabdriver.com', '018-1609438', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'D99419695', 'car', 'Perodua Axia', 'SAA 2287', 'suspended', 0, 4.75, NOW() - INTERVAL 104 DAY),
('Ong Jun Hao', 'ong.jun.hao@crabdriver.com', '011-5739990', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'D86966139', 'car', 'Proton Persona', 'VCR 1189', 'pending', 0, NULL, NOW() - INTERVAL 0 DAY),
('Mohd Ridzuan', 'mohd.ridzuan@crabdriver.com', '018-3283111', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'D37245268', 'bike', 'Honda RS-X', 'ST 4421', 'pending', 0, NULL, NOW() - INTERVAL 3 DAY),
('Cheryl Ng', 'cheryl.ng@crabdriver.com', '015-5435217', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'D77960046', 'car', 'Toyota Vios', 'WRR 3355', 'pending', 0, NULL, NOW() - INTERVAL 0 DAY),
('Ganesh Pillay', 'ganesh.pillay@crabdriver.com', '014-3243865', '$2y$10$xD74Fqzu6eFC8pNcTaIkn.07TYCmNFgJOTw.H7wgR3gwnXnEN4RwC', 'D15739992', 'car', 'Perodua Ativa', 'BQF 7712', 'rejected', 0, NULL, NOW() - INTERVAL 96 DAY);

INSERT INTO rides (passenger_id, driver_id, pickup_address, dropoff_address, pickup_lat, pickup_lng, dropoff_lat, dropoff_lng, distance_km, fare, payment_method, status, rating, requested_at, completed_at) VALUES
(7, 5, 'Inanam Town', 'Oceanus Waterfront Mall', 6.0130, 116.1290, 5.9800, 116.0720, 9.50, 15.40, 'cash', 'completed', NULL, NOW() - INTERVAL 18907 MINUTE, NOW() - INTERVAL 18881 MINUTE),
(16, 1, 'Pavilion KL', 'TAR UMT, Setapak', 3.149, 101.7134, 3.216, 101.7266, 9.85, 15.82, 'wallet', 'completed', 5, NOW() - INTERVAL 20070 MINUTE, NOW() - INTERVAL 20040 MINUTE),
(17, 6, 'Universiti Malaysia Sabah (UMS)', '1Borneo Hypermall', 6.0339, 116.1219, 6.0377, 116.1179, 1.50, 3.70, 'wallet', 'completed', 5, NOW() - INTERVAL 18928 MINUTE, NOW() - INTERVAL 18856 MINUTE),
(4, 9, 'Tanjung Aru Beach', 'Damai Plaza, Luyang', 5.9497, 116.0430, 5.9650, 116.0880, 6.86, 12.23, 'wallet', 'cancelled', NULL, NOW() - INTERVAL 20040 MINUTE, NULL),
(5, 2, '1 Utama, Petaling Jaya', 'IOI City Mall, Putrajaya', 3.1503, 101.6157, 2.9701, 101.7135, 29.59, 39.51, 'wallet', 'completed', 5, NOW() - INTERVAL 18959 MINUTE, NOW() - INTERVAL 18880 MINUTE),
(3, 3, 'KLCC, Kuala Lumpur', 'Sunway Pyramid', 3.1579, 101.7116, 3.0731, 101.607, 19.43, 47.8, 'card', 'cancelled', NULL, NOW() - INTERVAL 19746 MINUTE, NULL),
(10, 8, 'Cheras Leisure Mall', '1 Utama, Petaling Jaya', 3.0889, 101.7425, 3.1503, 101.6157, 20.33, 28.4, 'wallet', 'completed', NULL, NOW() - INTERVAL 18916 MINUTE, NOW() - INTERVAL 18860 MINUTE),
(12, 3, 'Damansara Heights', 'Cheras Leisure Mall', 3.152, 101.6599, 3.0889, 101.7425, 15, 38.5, 'cash', 'cancelled', NULL, NOW() - INTERVAL 19630 MINUTE, NULL),
(13, 7, 'Damai Plaza, Luyang', 'Imago Shopping Mall, Kota Kinabalu', 5.9650, 116.0880, 5.9700, 116.0667, 3.16, 13.64, 'wallet', 'completed', 5, NOW() - INTERVAL 20159 MINUTE, NOW() - INTERVAL 20119 MINUTE),
(1, 3, 'Wangsa Maju LRT', 'Damansara Heights', 3.2056, 101.7319, 3.152, 101.6599, 12.95, 34.2, 'wallet', 'completed', 5, NOW() - INTERVAL 18790 MINUTE, NOW() - INTERVAL 18753 MINUTE),
(2, 3, 'Bangsar South', 'Kepong Metropolitan Park', 3.1106, 101.6656, 3.2139, 101.6347, 15.56, 39.68, 'cash', 'completed', NULL, NOW() - INTERVAL 19858 MINUTE, NOW() - INTERVAL 19814 MINUTE),
(20, NULL, 'Bangsar South', 'Kepong Metropolitan Park', 3.1106, 101.6656, 3.2139, 101.6347, 15.56, 22.67, 'wallet', 'cancelled', NULL, NOW() - INTERVAL 19988 MINUTE, NULL),
(4, 7, 'Menggatal Town', 'Donggongon Town, Penampang', 6.0560, 116.1505, 5.9175, 116.1092, 20.86, 50.81, 'cash', 'completed', 5, NOW() - INTERVAL 18570 MINUTE, NOW() - INTERVAL 18461 MINUTE),
(16, 4, 'Lintas Square, Luyang', 'Putatan Town', 5.9590, 116.0940, 5.8890, 116.0560, 11.49, 17.79, 'cash', 'completed', 5, NOW() - INTERVAL 17432 MINUTE, NOW() - INTERVAL 17368 MINUTE),
(5, 1, 'Subang Jaya SS15', 'Pavilion KL', 3.077, 101.5887, 3.149, 101.7134, 20.78, 28.94, 'cash', 'completed', 5, NOW() - INTERVAL 17511 MINUTE, NOW() - INTERVAL 17454 MINUTE),
(8, 7, 'Lintas Square, Luyang', 'Sutera Harbour', 5.9590, 116.0940, 5.9674, 116.0581, 5.32, 18.17, 'wallet', 'completed', 4, NOW() - INTERVAL 18350 MINUTE, NOW() - INTERVAL 18315 MINUTE),
(14, 6, 'Donggongon Town, Penampang', 'Kota Kinabalu International Airport', 5.9175, 116.1092, 5.9372, 116.0515, 8.80, 9.54, 'wallet', 'completed', 5, NOW() - INTERVAL 18672 MINUTE, NOW() - INTERVAL 18641 MINUTE),
(5, 8, 'TAR UMT, Setapak', 'KLCC, Kuala Lumpur', 3.216, 101.7266, 3.1579, 101.7116, 8.66, 14.39, 'card', 'completed', 5, NOW() - INTERVAL 18512 MINUTE, NOW() - INTERVAL 18485 MINUTE),
(3, 5, 'Menggatal Town', 'Imago Shopping Mall, Kota Kinabalu', 6.0560, 116.1505, 5.9700, 116.0667, 17.33, 24.80, 'card', 'completed', NULL, NOW() - INTERVAL 17924 MINUTE, NOW() - INTERVAL 17825 MINUTE),
(8, 3, 'Cheras Leisure Mall', 'Setia Alam', 3.0889, 101.7425, 3.1046, 101.4553, 41.5, 94.15, 'wallet', 'cancelled', NULL, NOW() - INTERVAL 18315 MINUTE, NULL),
(7, 2, 'TAR UMT, Setapak', 'Subang Jaya SS15', 3.216, 101.7266, 3.077, 101.5887, 28.25, 37.9, 'card', 'completed', NULL, NOW() - INTERVAL 18698 MINUTE, NOW() - INTERVAL 18622 MINUTE),
(20, 2, 'Bangsar South', 'Subang Jaya SS15', 3.1106, 101.6656, 3.077, 101.5887, 12.11, 18.53, 'wallet', 'cancelled', NULL, NOW() - INTERVAL 16929 MINUTE, NULL),
(1, 1, 'Subang Jaya SS15', 'Bangsar South', 3.077, 101.5887, 3.1106, 101.6656, 12.11, 18.53, 'wallet', 'completed', 5, NOW() - INTERVAL 17019 MINUTE, NOW() - INTERVAL 16984 MINUTE),
(15, 2, 'Cheras Leisure Mall', 'Sunway Pyramid', 3.0889, 101.7425, 3.0731, 101.607, 19.69, 27.63, 'wallet', 'completed', 5, NOW() - INTERVAL 16018 MINUTE, NOW() - INTERVAL 15964 MINUTE),
(18, 1, 'TAR UMT, Setapak', 'Setia Alam', 3.216, 101.7266, 3.1046, 101.4553, 42.32, 54.78, 'wallet', 'completed', 5, NOW() - INTERVAL 15936 MINUTE, NOW() - INTERVAL 15825 MINUTE),
(18, 1, 'Mid Valley Megamall', '1 Utama, Petaling Jaya', 3.1176, 101.6774, 3.1503, 101.6157, 10.08, 16.1, 'card', 'completed', 5, NOW() - INTERVAL 17240 MINUTE, NOW() - INTERVAL 17210 MINUTE),
(12, 1, 'Setia Alam', 'Pavilion KL', 3.1046, 101.4553, 3.149, 101.7134, 37.79, 49.35, 'cash', 'completed', NULL, NOW() - INTERVAL 16057 MINUTE, NOW() - INTERVAL 15958 MINUTE),
(5, 2, 'IOI City Mall, Putrajaya', 'Kepong Metropolitan Park', 2.9701, 101.7135, 3.2139, 101.6347, 36.97, 48.36, 'wallet', 'completed', 5, NOW() - INTERVAL 17007 MINUTE, NOW() - INTERVAL 16910 MINUTE),
(3, NULL, 'Sunway Pyramid', 'Setia Alam', 3.0731, 101.607, 3.1046, 101.4553, 22.36, 53.96, 'wallet', 'cancelled', NULL, NOW() - INTERVAL 16002 MINUTE, NULL),
(19, 1, 'KLCC, Kuala Lumpur', 'TAR UMT, Setapak', 3.1579, 101.7116, 3.216, 101.7266, 8.66, 14.39, 'cash', 'completed', 5, NOW() - INTERVAL 16439 MINUTE, NOW() - INTERVAL 16412 MINUTE),
(18, 7, 'Putatan Town', '1Borneo Hypermall', 5.8890, 116.0560, 6.0377, 116.1179, 23.24, 55.80, 'cash', 'completed', NULL, NOW() - INTERVAL 16019 MINUTE, NOW() - INTERVAL 15961 MINUTE),
(2, 9, 'Suria Sabah Shopping Mall', 'Menggatal Town', 5.9858, 116.0797, 6.0560, 116.1505, 14.39, 21.27, 'card', 'completed', 5, NOW() - INTERVAL 16956 MINUTE, NOW() - INTERVAL 16871 MINUTE),
(17, 1, 'KL Sentral', 'KLCC, Kuala Lumpur', 3.134, 101.6865, 3.1579, 101.7116, 5, 10, 'card', 'completed', 4, NOW() - INTERVAL 16232 MINUTE, NOW() - INTERVAL 16214 MINUTE),
(13, 9, 'Universiti Malaysia Sabah (UMS)', 'Damai Plaza, Luyang', 6.0339, 116.1219, 5.9650, 116.0880, 11.08, 17.30, 'wallet', 'completed', 5, NOW() - INTERVAL 16703 MINUTE, NOW() - INTERVAL 16651 MINUTE),
(18, 6, 'Damai Plaza, Luyang', 'Sutera Harbour', 5.9650, 116.0880, 5.9674, 116.0581, 4.33, 5.96, 'card', 'completed', NULL, NOW() - INTERVAL 15797 MINUTE, NOW() - INTERVAL 15769 MINUTE),
(15, 6, 'Sutera Harbour', 'Universiti Malaysia Sabah (UMS)', 5.9674, 116.0581, 6.0339, 116.1219, 13.30, 13.14, 'card', 'completed', 5, NOW() - INTERVAL 14418 MINUTE, NOW() - INTERVAL 14369 MINUTE),
(4, 7, 'Menggatal Town', 'Imago Shopping Mall, Kota Kinabalu', 6.0560, 116.1505, 5.9700, 116.0667, 17.33, 43.39, 'cash', 'completed', 4, NOW() - INTERVAL 15438 MINUTE, NOW() - INTERVAL 15339 MINUTE),
(20, 7, 'Imago Shopping Mall, Kota Kinabalu', 'Menggatal Town', 5.9700, 116.0667, 6.0560, 116.1505, 17.33, 43.39, 'wallet', 'completed', NULL, NOW() - INTERVAL 15327 MINUTE, NOW() - INTERVAL 15228 MINUTE),
(8, NULL, 'Gaya Street, Kota Kinabalu', 'Sutera Harbour', 5.9839, 116.0767, 5.9674, 116.0581, 3.59, 8.31, 'cash', 'cancelled', NULL, NOW() - INTERVAL 14669 MINUTE, NULL),
(19, 5, 'Imago Shopping Mall, Kota Kinabalu', 'Putatan Town', 5.9700, 116.0667, 5.8890, 116.0560, 11.79, 18.15, 'wallet', 'cancelled', NULL, NOW() - INTERVAL 14716 MINUTE, NULL),
(20, 1, 'Damansara Heights', 'Wangsa Maju LRT', 3.152, 101.6599, 3.2056, 101.7319, 12.95, 19.54, 'wallet', 'completed', 5, NOW() - INTERVAL 15795 MINUTE, NOW() - INTERVAL 15758 MINUTE),
(10, 3, 'Pavilion KL', 'Cheras Leisure Mall', 3.149, 101.7134, 3.0889, 101.7425, 9.64, 27.24, 'card', 'completed', 3, NOW() - INTERVAL 15665 MINUTE, NOW() - INTERVAL 15636 MINUTE),
(15, 9, 'Menggatal Town', 'Likas Bay', 6.0560, 116.1505, 5.9980, 116.0960, 11.48, 17.78, 'card', 'completed', 5, NOW() - INTERVAL 14897 MINUTE, NOW() - INTERVAL 14816 MINUTE),
(17, 6, 'Imago Shopping Mall, Kota Kinabalu', 'Universiti Malaysia Sabah (UMS)', 5.9700, 116.0667, 6.0339, 116.1219, 12.18, 12.24, 'wallet', 'completed', 5, NOW() - INTERVAL 14585 MINUTE, NOW() - INTERVAL 14558 MINUTE),
(17, 8, 'Cheras Leisure Mall', 'Sunway Pyramid', 3.0889, 101.7425, 3.0731, 101.607, 19.69, 27.63, 'wallet', 'completed', 5, NOW() - INTERVAL 13942 MINUTE, NOW() - INTERVAL 13888 MINUTE),
(5, NULL, 'KL Sentral', 'Wangsa Maju LRT', 3.134, 101.6865, 3.2056, 101.7319, 12.23, 32.68, 'wallet', 'cancelled', NULL, NOW() - INTERVAL 13848 MINUTE, NULL),
(7, 2, 'IOI City Mall, Putrajaya', 'Kepong Metropolitan Park', 2.9701, 101.7135, 3.2139, 101.6347, 36.97, 48.36, 'wallet', 'completed', 5, NOW() - INTERVAL 13103 MINUTE, NOW() - INTERVAL 13006 MINUTE),
(1, 2, 'Damansara Heights', 'Bangsar South', 3.152, 101.6599, 3.1106, 101.6656, 6.03, 11.24, 'card', 'completed', 5, NOW() - INTERVAL 13974 MINUTE, NOW() - INTERVAL 13954 MINUTE),
(8, 7, 'Donggongon Town, Penampang', 'Sutera Harbour', 5.9175, 116.1092, 5.9674, 116.0581, 10.31, 28.65, 'card', 'completed', 5, NOW() - INTERVAL 14169 MINUTE, NOW() - INTERVAL 14135 MINUTE),
(1, 5, 'Gaya Street, Kota Kinabalu', 'Imago Shopping Mall, Kota Kinabalu', 5.9839, 116.0767, 5.9700, 116.0667, 2.47, 6.96, 'wallet', 'completed', 4, NOW() - INTERVAL 14043 MINUTE, NOW() - INTERVAL 14034 MINUTE),
(12, 1, 'Bangsar South', 'Wangsa Maju LRT', 3.1106, 101.6656, 3.2056, 101.7319, 16.72, 24.06, 'card', 'completed', 4, NOW() - INTERVAL 13987 MINUTE, NOW() - INTERVAL 13940 MINUTE),
(16, 3, 'Setia Alam', 'Wangsa Maju LRT', 3.1046, 101.4553, 3.2056, 101.7319, 42.49, 96.23, 'card', 'completed', 5, NOW() - INTERVAL 14067 MINUTE, NOW() - INTERVAL 13956 MINUTE),
(7, 4, '1Borneo Hypermall', 'Tanjung Aru Beach', 6.0377, 116.1179, 5.9497, 116.0430, 16.68, 24.02, 'card', 'completed', 5, NOW() - INTERVAL 13918 MINUTE, NOW() - INTERVAL 13861 MINUTE),
(1, 6, 'Likas Bay', 'Oceanus Waterfront Mall', 5.9980, 116.0960, 5.9800, 116.0720, 4.33, 5.96, 'cash', 'completed', 4, NOW() - INTERVAL 14166 MINUTE, NOW() - INTERVAL 14142 MINUTE),
(8, 8, 'Setia Alam', 'IOI City Mall, Putrajaya', 3.1046, 101.4553, 2.9701, 101.7135, 42.01, 54.41, 'cash', 'completed', NULL, NOW() - INTERVAL 13697 MINUTE, NOW() - INTERVAL 13587 MINUTE),
(11, 2, 'KLCC, Kuala Lumpur', 'Setia Alam', 3.1579, 101.7116, 3.1046, 101.4553, 37.78, 49.34, 'wallet', 'completed', NULL, NOW() - INTERVAL 13492 MINUTE, NOW() - INTERVAL 13393 MINUTE),
(12, 5, 'Inanam Town', 'Damai Plaza, Luyang', 6.0130, 116.1290, 5.9650, 116.0880, 9.11, 14.93, 'card', 'completed', 5, NOW() - INTERVAL 13237 MINUTE, NOW() - INTERVAL 13186 MINUTE),
(19, 1, 'IOI City Mall, Putrajaya', 'Kepong Metropolitan Park', 2.9701, 101.7135, 3.2139, 101.6347, 36.97, 48.36, 'cash', 'completed', 5, NOW() - INTERVAL 12732 MINUTE, NOW() - INTERVAL 12635 MINUTE),
(2, 2, 'Kepong Metropolitan Park', 'Setia Alam', 3.2139, 101.6347, 3.1046, 101.4553, 30.31, 40.37, 'wallet', 'completed', 5, NOW() - INTERVAL 12804 MINUTE, NOW() - INTERVAL 12723 MINUTE),
(14, 2, 'IOI City Mall, Putrajaya', 'Bukit Bintang', 2.9701, 101.7135, 3.1466, 101.7108, 25.47, 34.56, 'card', 'completed', NULL, NOW() - INTERVAL 12445 MINUTE, NOW() - INTERVAL 12376 MINUTE),
(10, 5, 'Suria Sabah Shopping Mall', 'Kota Kinabalu International Airport', 5.9858, 116.0797, 5.9372, 116.0515, 8.11, 13.73, 'card', 'completed', 5, NOW() - INTERVAL 11907 MINUTE, NOW() - INTERVAL 11895 MINUTE),
(4, 5, 'Gaya Street, Kota Kinabalu', 'Inanam Town', 5.9839, 116.0767, 6.0130, 116.1290, 8.64, 14.37, 'wallet', 'completed', 5, NOW() - INTERVAL 12823 MINUTE, NOW() - INTERVAL 12795 MINUTE),
(16, 9, 'Menggatal Town', 'Lintas Square, Luyang', 6.0560, 116.1505, 5.9590, 116.0940, 16.20, 23.44, 'wallet', 'completed', 5, NOW() - INTERVAL 12347 MINUTE, NOW() - INTERVAL 12293 MINUTE),
(9, 1, 'Wangsa Maju LRT', 'Sunway Pyramid', 3.2056, 101.7319, 3.0731, 101.607, 26.28, 35.54, 'wallet', 'completed', NULL, NOW() - INTERVAL 12192 MINUTE, NOW() - INTERVAL 12121 MINUTE),
(4, 9, 'Universiti Malaysia Sabah (UMS)', 'Donggongon Town, Penampang', 6.0339, 116.1219, 5.9175, 116.1092, 16.90, 24.28, 'cash', 'completed', 5, NOW() - INTERVAL 12256 MINUTE, NOW() - INTERVAL 12205 MINUTE),
(7, 5, 'Inanam Town', '1Borneo Hypermall', 6.0130, 116.1290, 6.0377, 116.1179, 3.91, 8.69, 'wallet', 'completed', 5, NOW() - INTERVAL 12545 MINUTE, NOW() - INTERVAL 12474 MINUTE),
(3, 8, 'Cheras Leisure Mall', 'IOI City Mall, Putrajaya', 3.0889, 101.7425, 2.9701, 101.7135, 17.65, 25.18, 'cash', 'completed', 5, NOW() - INTERVAL 11465 MINUTE, NOW() - INTERVAL 11416 MINUTE),
(12, 7, 'Inanam Town', 'Lintas Square, Luyang', 6.0130, 116.1290, 5.9590, 116.0940, 9.29, 26.51, 'wallet', 'completed', NULL, NOW() - INTERVAL 10641 MINUTE, NOW() - INTERVAL 10567 MINUTE),
(9, 2, 'Pavilion KL', 'KL Sentral', 3.149, 101.7134, 3.134, 101.6865, 4.44, 9.33, 'cash', 'completed', 5, NOW() - INTERVAL 10684 MINUTE, NOW() - INTERVAL 10668 MINUTE),
(5, 8, 'Setia Alam', 'KL Sentral', 3.1046, 101.4553, 3.134, 101.6865, 33.63, 44.36, 'wallet', 'completed', 4, NOW() - INTERVAL 10690 MINUTE, NOW() - INTERVAL 10601 MINUTE),
(15, 6, 'Gaya Street, Kota Kinabalu', 'Tanjung Aru Beach', 5.9839, 116.0767, 5.9497, 116.0430, 6.93, 8.04, 'cash', 'completed', NULL, NOW() - INTERVAL 11071 MINUTE, NOW() - INTERVAL 11029 MINUTE),
(5, 1, 'Pavilion KL', 'IOI City Mall, Putrajaya', 3.149, 101.7134, 2.9701, 101.7135, 25.82, 34.98, 'card', 'completed', 5, NOW() - INTERVAL 10082 MINUTE, NOW() - INTERVAL 10012 MINUTE),
(4, 4, 'Lintas Square, Luyang', '1Borneo Hypermall', 5.9590, 116.0940, 6.0377, 116.1179, 11.87, 18.24, 'wallet', 'completed', NULL, NOW() - INTERVAL 10764 MINUTE, NOW() - INTERVAL 10752 MINUTE),
(8, 7, 'Tanjung Aru Beach', 'Oceanus Waterfront Mall', 5.9497, 116.0430, 5.9800, 116.0720, 6.05, 19.71, 'card', 'completed', 5, NOW() - INTERVAL 11314 MINUTE, NOW() - INTERVAL 11272 MINUTE),
(9, 9, 'Likas Bay', 'Menggatal Town', 5.9980, 116.0960, 6.0560, 116.1505, 11.48, 17.78, 'wallet', 'completed', NULL, NOW() - INTERVAL 10521 MINUTE, NOW() - INTERVAL 10440 MINUTE),
(13, 9, 'Lintas Square, Luyang', 'Gaya Street, Kota Kinabalu', 5.9590, 116.0940, 5.9839, 116.0767, 4.38, 9.26, 'wallet', 'completed', NULL, NOW() - INTERVAL 11059 MINUTE, NOW() - INTERVAL 11003 MINUTE),
(18, 5, 'Inanam Town', 'Gaya Street, Kota Kinabalu', 6.0130, 116.1290, 5.9839, 116.0767, 8.64, 14.37, 'wallet', 'completed', 5, NOW() - INTERVAL 10598 MINUTE, NOW() - INTERVAL 10570 MINUTE),
(7, 6, 'Damai Plaza, Luyang', 'Inanam Town', 5.9650, 116.0880, 6.0130, 116.1290, 9.11, 9.79, 'card', 'completed', 5, NOW() - INTERVAL 10306 MINUTE, NOW() - INTERVAL 10255 MINUTE),
(2, 9, 'Tanjung Aru Beach', 'Imago Shopping Mall, Kota Kinabalu', 5.9497, 116.0430, 5.9700, 116.0667, 4.50, 9.40, 'wallet', 'completed', NULL, NOW() - INTERVAL 11513 MINUTE, NOW() - INTERVAL 11474 MINUTE),
(19, 2, 'Cheras Leisure Mall', 'Pavilion KL', 3.0889, 101.7425, 3.149, 101.7134, 9.64, 15.57, 'card', 'completed', NULL, NOW() - INTERVAL 10119 MINUTE, NOW() - INTERVAL 10090 MINUTE),
(16, 2, 'Bangsar South', 'Sunway Pyramid', 3.1106, 101.6656, 3.0731, 101.607, 10.04, 16.05, 'cash', 'completed', 5, NOW() - INTERVAL 9124 MINUTE, NOW() - INTERVAL 9094 MINUTE),
(20, NULL, '1 Utama, Petaling Jaya', 'Pavilion KL', 3.1503, 101.6157, 3.149, 101.7134, 14.1, 20.92, 'wallet', 'cancelled', NULL, NOW() - INTERVAL 9982 MINUTE, NULL),
(10, 5, '1Borneo Hypermall', 'Inanam Town', 6.0377, 116.1179, 6.0130, 116.1290, 3.91, 8.69, 'wallet', 'completed', 5, NOW() - INTERVAL 9502 MINUTE, NOW() - INTERVAL 9431 MINUTE),
(13, 3, 'IOI City Mall, Putrajaya', 'Sunway Pyramid', 2.9701, 101.7135, 3.0731, 101.607, 21.38, 51.9, 'card', 'completed', 5, NOW() - INTERVAL 9222 MINUTE, NOW() - INTERVAL 9164 MINUTE),
(1, 4, 'Universiti Malaysia Sabah (UMS)', 'Inanam Town', 6.0339, 116.1219, 6.0130, 116.1290, 3.19, 7.83, 'wallet', 'completed', 5, NOW() - INTERVAL 8987 MINUTE, NOW() - INTERVAL 8978 MINUTE),
(1, 9, 'Oceanus Waterfront Mall', 'Likas Bay', 5.9800, 116.0720, 5.9980, 116.0960, 4.33, 9.20, 'cash', 'completed', NULL, NOW() - INTERVAL 9245 MINUTE, NOW() - INTERVAL 9221 MINUTE),
(12, 4, 'Gaya Street, Kota Kinabalu', 'Sutera Harbour', 5.9839, 116.0767, 5.9674, 116.0581, 3.59, 8.31, 'cash', 'completed', NULL, NOW() - INTERVAL 9445 MINUTE, NOW() - INTERVAL 9419 MINUTE),
(18, 4, 'Likas Bay', 'Gaya Street, Kota Kinabalu', 5.9980, 116.0960, 5.9839, 116.0767, 3.45, 8.14, 'cash', 'completed', 5, NOW() - INTERVAL 9308 MINUTE, NOW() - INTERVAL 9285 MINUTE),
(6, 9, '1Borneo Hypermall', 'Kota Kinabalu International Airport', 6.0377, 116.1179, 5.9372, 116.0515, 17.38, 24.86, 'wallet', 'completed', NULL, NOW() - INTERVAL 9698 MINUTE, NOW() - INTERVAL 9657 MINUTE),
(6, 9, 'Likas Bay', 'Imago Shopping Mall, Kota Kinabalu', 5.9980, 116.0960, 5.9700, 116.0667, 5.85, 11.02, 'card', 'completed', 5, NOW() - INTERVAL 9069 MINUTE, NOW() - INTERVAL 9045 MINUTE),
(12, 2, 'Cheras Leisure Mall', 'Setia Alam', 3.0889, 101.7425, 3.1046, 101.4553, 41.5, 53.8, 'card', 'completed', 5, NOW() - INTERVAL 7691 MINUTE, NOW() - INTERVAL 7582 MINUTE),
(18, 8, 'Cheras Leisure Mall', 'Kepong Metropolitan Park', 3.0889, 101.7425, 3.2139, 101.6347, 23.82, 32.58, 'wallet', 'completed', 5, NOW() - INTERVAL 8071 MINUTE, NOW() - INTERVAL 8006 MINUTE),
(12, 5, 'Gaya Street, Kota Kinabalu', 'Oceanus Waterfront Mall', 5.9839, 116.0767, 5.9800, 116.0720, 1.50, 5.80, 'wallet', 'completed', 5, NOW() - INTERVAL 8059 MINUTE, NOW() - INTERVAL 8050 MINUTE),
(12, 8, 'Bukit Bintang', 'KL Sentral', 3.1466, 101.7108, 3.134, 101.6865, 3.95, 8.74, 'wallet', 'completed', NULL, NOW() - INTERVAL 7296 MINUTE, NOW() - INTERVAL 7281 MINUTE),
(10, 2, 'Sunway Pyramid', 'Wangsa Maju LRT', 3.0731, 101.607, 3.2056, 101.7319, 26.28, 35.54, 'wallet', 'completed', NULL, NOW() - INTERVAL 7437 MINUTE, NOW() - INTERVAL 7366 MINUTE),
(8, 9, 'Oceanus Waterfront Mall', 'Suria Sabah Shopping Mall', 5.9800, 116.0720, 5.9858, 116.0797, 1.50, 5.80, 'card', 'completed', 5, NOW() - INTERVAL 7310 MINUTE, NOW() - INTERVAL 7288 MINUTE),
(13, 7, 'Universiti Malaysia Sabah (UMS)', 'Imago Shopping Mall, Kota Kinabalu', 6.0339, 116.1219, 5.9700, 116.0667, 12.18, 32.58, 'card', 'completed', 5, NOW() - INTERVAL 8022 MINUTE, NOW() - INTERVAL 7995 MINUTE),
(14, 4, 'Donggongon Town, Penampang', 'Likas Bay', 5.9175, 116.1092, 5.9980, 116.0960, 11.77, 18.12, 'wallet', 'completed', NULL, NOW() - INTERVAL 8468 MINUTE, NOW() - INTERVAL 8425 MINUTE),
(15, 2, 'KLCC, Kuala Lumpur', 'Mid Valley Megamall', 3.1579, 101.7116, 3.1176, 101.6774, 7.63, 13.16, 'wallet', 'completed', NULL, NOW() - INTERVAL 8300 MINUTE, NOW() - INTERVAL 8276 MINUTE),
(9, 4, 'Damai Plaza, Luyang', 'Sutera Harbour', 5.9650, 116.0880, 5.9674, 116.0581, 4.33, 9.20, 'cash', 'completed', NULL, NOW() - INTERVAL 7887 MINUTE, NOW() - INTERVAL 7859 MINUTE),
(9, 7, 'Gaya Street, Kota Kinabalu', 'Damai Plaza, Luyang', 5.9839, 116.0767, 5.9650, 116.0880, 3.18, 13.68, 'cash', 'completed', 5, NOW() - INTERVAL 7106 MINUTE, NOW() - INTERVAL 7067 MINUTE),
(5, 4, 'Putatan Town', 'Oceanus Waterfront Mall', 5.8890, 116.0560, 5.9800, 116.0720, 13.33, 20.00, 'wallet', 'completed', NULL, NOW() - INTERVAL 6516 MINUTE, NOW() - INTERVAL 6446 MINUTE),
(4, 6, 'Putatan Town', 'Imago Shopping Mall, Kota Kinabalu', 5.8890, 116.0560, 5.9700, 116.0667, 11.79, 11.93, 'wallet', 'completed', 5, NOW() - INTERVAL 6531 MINUTE, NOW() - INTERVAL 6458 MINUTE),
(10, 2, 'Cheras Leisure Mall', 'Mid Valley Megamall', 3.0889, 101.7425, 3.1176, 101.6774, 10.27, 16.32, 'wallet', 'completed', 5, NOW() - INTERVAL 6566 MINUTE, NOW() - INTERVAL 6535 MINUTE),
(18, 7, 'Tanjung Aru Beach', 'Gaya Street, Kota Kinabalu', 5.9497, 116.0430, 5.9839, 116.0767, 6.93, 21.55, 'wallet', 'completed', NULL, NOW() - INTERVAL 6133 MINUTE, NOW() - INTERVAL 6091 MINUTE),
(17, 1, 'Damansara Heights', '1 Utama, Petaling Jaya', 3.152, 101.6599, 3.1503, 101.6157, 6.38, 11.66, 'cash', 'completed', 5, NOW() - INTERVAL 7183 MINUTE, NOW() - INTERVAL 7162 MINUTE),
(10, 4, 'Sutera Harbour', 'Menggatal Town', 5.9674, 116.0581, 6.0560, 116.1505, 18.47, 26.16, 'card', 'completed', 5, NOW() - INTERVAL 7142 MINUTE, NOW() - INTERVAL 7061 MINUTE),
(10, NULL, 'Subang Jaya SS15', 'Sunway Pyramid', 3.077, 101.5887, 3.0731, 101.607, 2.7, 12.67, 'wallet', 'cancelled', NULL, NOW() - INTERVAL 5774 MINUTE, NULL),
(10, 8, 'TAR UMT, Setapak', 'Damansara Heights', 3.216, 101.7266, 3.152, 101.6599, 13.34, 20.01, 'wallet', 'completed', 5, NOW() - INTERVAL 6880 MINUTE, NOW() - INTERVAL 6842 MINUTE),
(9, 2, 'KL Sentral', 'Cheras Leisure Mall', 3.134, 101.6865, 3.0889, 101.7425, 10.38, 16.46, 'card', 'completed', 5, NOW() - INTERVAL 6652 MINUTE, NOW() - INTERVAL 6621 MINUTE),
(18, 5, 'Suria Sabah Shopping Mall', 'Sutera Harbour', 5.9858, 116.0797, 5.9674, 116.0581, 4.09, 8.91, 'cash', 'completed', 4, NOW() - INTERVAL 6532 MINUTE, NOW() - INTERVAL 6522 MINUTE),
(19, 1, 'Sunway Pyramid', 'Damansara Heights', 3.0731, 101.607, 3.152, 101.6599, 13.71, 20.45, 'wallet', 'completed', 5, NOW() - INTERVAL 7146 MINUTE, NOW() - INTERVAL 7107 MINUTE),
(8, 7, 'Kota Kinabalu International Airport', 'Universiti Malaysia Sabah (UMS)', 5.9372, 116.0515, 6.0339, 116.1219, 17.26, 43.25, 'cash', 'completed', 3, NOW() - INTERVAL 4871 MINUTE, NOW() - INTERVAL 4833 MINUTE),
(6, 3, 'Setia Alam', 'Mid Valley Megamall', 3.1046, 101.4553, 3.1176, 101.6774, 32.1, 74.41, 'wallet', 'completed', NULL, NOW() - INTERVAL 5052 MINUTE, NOW() - INTERVAL 4967 MINUTE),
(9, 3, 'Mid Valley Megamall', 'Kepong Metropolitan Park', 3.1176, 101.6774, 3.2139, 101.6347, 15.2, 38.92, 'card', 'completed', 5, NOW() - INTERVAL 4964 MINUTE, NOW() - INTERVAL 4921 MINUTE),
(18, 2, 'Kepong Metropolitan Park', 'Cheras Leisure Mall', 3.2139, 101.6347, 3.0889, 101.7425, 23.82, 32.58, 'cash', 'completed', 5, NOW() - INTERVAL 4616 MINUTE, NOW() - INTERVAL 4551 MINUTE),
(1, 2, 'Cheras Leisure Mall', 'Pavilion KL', 3.0889, 101.7425, 3.149, 101.7134, 9.64, 15.57, 'card', 'completed', 5, NOW() - INTERVAL 4360 MINUTE, NOW() - INTERVAL 4331 MINUTE),
(2, 7, 'Menggatal Town', 'Inanam Town', 6.0560, 116.1505, 6.0130, 116.1290, 6.94, 21.57, 'wallet', 'completed', 5, NOW() - INTERVAL 5662 MINUTE, NOW() - INTERVAL 5551 MINUTE),
(7, NULL, 'Kota Kinabalu International Airport', 'Likas Bay', 5.9372, 116.0515, 5.9980, 116.0960, 10.87, 17.04, 'wallet', 'cancelled', NULL, NOW() - INTERVAL 4860 MINUTE, NULL),
(20, 1, 'Kepong Metropolitan Park', '1 Utama, Petaling Jaya', 3.2139, 101.6347, 3.1503, 101.6157, 9.58, 15.5, 'card', 'completed', 5, NOW() - INTERVAL 5305 MINUTE, NOW() - INTERVAL 5276 MINUTE),
(19, 6, '1Borneo Hypermall', 'Damai Plaza, Luyang', 6.0377, 116.1179, 5.9650, 116.0880, 11.34, 11.57, 'wallet', 'completed', 4, NOW() - INTERVAL 5079 MINUTE, NOW() - INTERVAL 5046 MINUTE),
(11, NULL, 'Mid Valley Megamall', 'Cheras Leisure Mall', 3.1176, 101.6774, 3.0889, 101.7425, 10.27, 16.32, 'wallet', 'cancelled', NULL, NOW() - INTERVAL 5708 MINUTE, NULL),
(10, 2, '1 Utama, Petaling Jaya', 'Bukit Bintang', 3.1503, 101.6157, 3.1466, 101.7108, 13.73, 20.48, 'wallet', 'completed', NULL, NOW() - INTERVAL 4632 MINUTE, NOW() - INTERVAL 4593 MINUTE),
(4, 1, 'Bangsar South', 'Cheras Leisure Mall', 3.1106, 101.6656, 3.0889, 101.7425, 11.53, 17.84, 'cash', 'completed', NULL, NOW() - INTERVAL 4678 MINUTE, NOW() - INTERVAL 4644 MINUTE),
(3, 6, 'Oceanus Waterfront Mall', 'Kota Kinabalu International Airport', 5.9800, 116.0720, 5.9372, 116.0515, 6.85, 7.98, 'cash', 'completed', 5, NOW() - INTERVAL 4979 MINUTE, NOW() - INTERVAL 4963 MINUTE),
(12, 8, 'Bangsar South', 'Mid Valley Megamall', 3.1106, 101.6656, 3.1176, 101.6774, 1.98, 6.38, 'wallet', 'completed', 5, NOW() - INTERVAL 5262 MINUTE, NOW() - INTERVAL 5252 MINUTE),
(14, 8, 'Bukit Bintang', 'Bangsar South', 3.1466, 101.7108, 3.1106, 101.6656, 8.34, 14.01, 'wallet', 'completed', 5, NOW() - INTERVAL 5192 MINUTE, NOW() - INTERVAL 5166 MINUTE),
(1, 7, 'Gaya Street, Kota Kinabalu', 'Oceanus Waterfront Mall', 5.9839, 116.0767, 5.9800, 116.0720, 1.50, 10.15, 'card', 'completed', 4, NOW() - INTERVAL 3909 MINUTE, NOW() - INTERVAL 3900 MINUTE),
(14, 7, 'Kota Kinabalu International Airport', 'Putatan Town', 5.9372, 116.0515, 5.8890, 116.0560, 6.99, 21.68, 'card', 'completed', 5, NOW() - INTERVAL 3471 MINUTE, NOW() - INTERVAL 3406 MINUTE),
(19, 9, 'Damai Plaza, Luyang', '1Borneo Hypermall', 5.9650, 116.0880, 6.0377, 116.1179, 11.34, 17.61, 'wallet', 'completed', 5, NOW() - INTERVAL 3560 MINUTE, NOW() - INTERVAL 3527 MINUTE),
(19, 5, 'Suria Sabah Shopping Mall', 'Kota Kinabalu International Airport', 5.9858, 116.0797, 5.9372, 116.0515, 8.11, 13.73, 'wallet', 'completed', 5, NOW() - INTERVAL 3269 MINUTE, NOW() - INTERVAL 3257 MINUTE),
(2, 7, 'Universiti Malaysia Sabah (UMS)', 'Sutera Harbour', 6.0339, 116.1219, 5.9674, 116.0581, 13.30, 34.93, 'cash', 'completed', 5, NOW() - INTERVAL 3261 MINUTE, NOW() - INTERVAL 3212 MINUTE),
(13, 9, '1Borneo Hypermall', 'Inanam Town', 6.0377, 116.1179, 6.0130, 116.1290, 3.91, 8.69, 'card', 'completed', 5, NOW() - INTERVAL 4313 MINUTE, NOW() - INTERVAL 4242 MINUTE),
(20, 3, 'KLCC, Kuala Lumpur', 'KL Sentral', 3.1579, 101.7116, 3.134, 101.6865, 5, 17.5, 'wallet', 'completed', 3, NOW() - INTERVAL 3731 MINUTE, NOW() - INTERVAL 3713 MINUTE),
(15, 9, 'Gaya Street, Kota Kinabalu', 'Putatan Town', 5.9839, 116.0767, 5.8890, 116.0560, 14.02, 20.82, 'wallet', 'completed', 5, NOW() - INTERVAL 3013 MINUTE, NOW() - INTERVAL 2944 MINUTE),
(13, 5, 'Suria Sabah Shopping Mall', 'Universiti Malaysia Sabah (UMS)', 5.9858, 116.0797, 6.0339, 116.1219, 9.23, 15.08, 'wallet', 'completed', 5, NOW() - INTERVAL 4037 MINUTE, NOW() - INTERVAL 3992 MINUTE),
(11, 4, 'Suria Sabah Shopping Mall', 'Kota Kinabalu International Airport', 5.9858, 116.0797, 5.9372, 116.0515, 8.11, 13.73, 'cash', 'completed', NULL, NOW() - INTERVAL 3111 MINUTE, NOW() - INTERVAL 3099 MINUTE),
(10, 5, 'Lintas Square, Luyang', 'Likas Bay', 5.9590, 116.0940, 5.9980, 116.0960, 5.64, 10.77, 'wallet', 'completed', 5, NOW() - INTERVAL 3688 MINUTE, NOW() - INTERVAL 3646 MINUTE),
(2, 9, 'Putatan Town', 'Tanjung Aru Beach', 5.8890, 116.0560, 5.9497, 116.0430, 8.96, 14.75, 'card', 'completed', 5, NOW() - INTERVAL 3556 MINUTE, NOW() - INTERVAL 3459 MINUTE),
(13, NULL, 'Tanjung Aru Beach', '1Borneo Hypermall', 5.9497, 116.0430, 6.0377, 116.1179, 16.68, 24.02, 'wallet', 'cancelled', NULL, NOW() - INTERVAL 3905 MINUTE, NULL),
(19, 2, 'Setia Alam', 'Wangsa Maju LRT', 3.1046, 101.4553, 3.2056, 101.7319, 42.49, 54.99, 'cash', 'completed', 4, NOW() - INTERVAL 4123 MINUTE, NOW() - INTERVAL 4012 MINUTE),
(2, 4, 'Gaya Street, Kota Kinabalu', '1Borneo Hypermall', 5.9839, 116.0767, 6.0377, 116.1179, 9.78, 15.74, 'card', 'completed', 5, NOW() - INTERVAL 2978 MINUTE, NOW() - INTERVAL 2927 MINUTE),
(16, NULL, 'Oceanus Waterfront Mall', 'Suria Sabah Shopping Mall', 5.9800, 116.0720, 5.9858, 116.0797, 1.50, 5.80, 'wallet', 'cancelled', NULL, NOW() - INTERVAL 2889 MINUTE, NULL),
(5, 4, '1Borneo Hypermall', 'Inanam Town', 6.0377, 116.1179, 6.0130, 116.1290, 3.91, 8.69, 'wallet', 'completed', 5, NOW() - INTERVAL 3871 MINUTE, NOW() - INTERVAL 3800 MINUTE),
(14, 9, 'Likas Bay', 'Damai Plaza, Luyang', 5.9980, 116.0960, 5.9650, 116.0880, 4.90, 9.88, 'cash', 'completed', 3, NOW() - INTERVAL 2400 MINUTE, NOW() - INTERVAL 2379 MINUTE),
(19, 2, 'Bangsar South', 'Sunway Pyramid', 3.1106, 101.6656, 3.0731, 101.607, 10.04, 16.05, 'wallet', 'completed', 5, NOW() - INTERVAL 2866 MINUTE, NOW() - INTERVAL 2836 MINUTE),
(6, 8, 'Wangsa Maju LRT', 'KLCC, Kuala Lumpur', 3.2056, 101.7319, 3.1579, 101.7116, 7.48, 12.98, 'wallet', 'completed', 5, NOW() - INTERVAL 2030 MINUTE, NOW() - INTERVAL 2006 MINUTE),
(19, 3, 'KLCC, Kuala Lumpur', 'Wangsa Maju LRT', 3.1579, 101.7116, 3.2056, 101.7319, 7.48, 22.71, 'wallet', 'completed', 5, NOW() - INTERVAL 2488 MINUTE, NOW() - INTERVAL 2464 MINUTE),
(18, 8, 'Cheras Leisure Mall', 'Bukit Bintang', 3.0889, 101.7425, 3.1466, 101.7108, 9.5, 15.4, 'cash', 'completed', 5, NOW() - INTERVAL 1537 MINUTE, NOW() - INTERVAL 1508 MINUTE),
(16, 9, 'Kota Kinabalu International Airport', 'Inanam Town', 5.9372, 116.0515, 6.0130, 116.1290, 15.64, 22.77, 'wallet', 'completed', NULL, NOW() - INTERVAL 1902 MINUTE, NOW() - INTERVAL 1866 MINUTE),
(12, 4, 'Gaya Street, Kota Kinabalu', 'Inanam Town', 5.9839, 116.0767, 6.0130, 116.1290, 8.64, 14.37, 'wallet', 'completed', 5, NOW() - INTERVAL 1543 MINUTE, NOW() - INTERVAL 1515 MINUTE),
(2, 6, '1Borneo Hypermall', 'Kota Kinabalu International Airport', 6.0377, 116.1179, 5.9372, 116.0515, 17.38, 16.40, 'wallet', 'completed', NULL, NOW() - INTERVAL 2706 MINUTE, NOW() - INTERVAL 2665 MINUTE),
(12, 4, 'Lintas Square, Luyang', 'Putatan Town', 5.9590, 116.0940, 5.8890, 116.0560, 11.49, 17.79, 'card', 'completed', 5, NOW() - INTERVAL 2259 MINUTE, NOW() - INTERVAL 2195 MINUTE),
(2, NULL, 'Putatan Town', 'Lintas Square, Luyang', 5.8890, 116.0560, 5.9590, 116.0940, 11.49, 17.79, 'cash', 'cancelled', NULL, NOW() - INTERVAL 2201 MINUTE, NULL),
(16, 4, 'Oceanus Waterfront Mall', 'Imago Shopping Mall, Kota Kinabalu', 5.9800, 116.0720, 5.9700, 116.0667, 1.63, 5.96, 'wallet', 'completed', 5, NOW() - INTERVAL 2321 MINUTE, NOW() - INTERVAL 2312 MINUTE),
(17, NULL, 'KL Sentral', 'Bukit Bintang', 3.134, 101.6865, 3.1466, 101.7108, 3.95, 8.74, 'wallet', 'cancelled', NULL, NOW() - INTERVAL 1679 MINUTE, NULL),
(13, 6, 'Tanjung Aru Beach', 'Likas Bay', 5.9497, 116.0430, 5.9980, 116.0960, 10.35, 10.78, 'card', 'completed', NULL, NOW() - INTERVAL 2576 MINUTE, NOW() - INTERVAL 2547 MINUTE),
(9, 5, 'Sutera Harbour', 'Lintas Square, Luyang', 5.9674, 116.0581, 5.9590, 116.0940, 5.32, 10.38, 'card', 'accepted', NULL, NOW() - INTERVAL 3 MINUTE, NULL),
(5, 4, 'Kota Kinabalu International Airport', 'Sutera Harbour', 5.9372, 116.0515, 5.9674, 116.0581, 4.46, 9.35, 'cash', 'ongoing', NULL, NOW() - INTERVAL 18 MINUTE, NULL),
(3, NULL, 'TAR UMT, Setapak', 'Damansara Heights', 3.216, 101.7266, 3.152, 101.6599, 13.34, 20.01, 'cash', 'requested', NULL, NOW() - INTERVAL 5 MINUTE, NULL),
(1, 8, 'Pavilion KL', 'Bukit Bintang', 3.149, 101.7134, 3.1466, 101.7108, 1.5, 5.8, 'wallet', 'accepted', NULL, NOW() - INTERVAL 19 MINUTE, NULL),
(11, NULL, 'Subang Jaya SS15', 'Bangsar South', 3.077, 101.5887, 3.1106, 101.6656, 12.11, 18.53, 'card', 'cancelled', NULL, NOW() - INTERVAL 550 MINUTE, NULL),
(8, 9, 'Menggatal Town', 'Lintas Square, Luyang', 6.0560, 116.1505, 5.9590, 116.0940, 16.20, 23.44, 'wallet', 'completed', 5, NOW() - INTERVAL 203 MINUTE, NOW() - INTERVAL 149 MINUTE),
(13, 1, 'Bangsar South', 'Bukit Bintang', 3.1106, 101.6656, 3.1466, 101.7108, 8.34, 14.01, 'cash', 'completed', 5, NOW() - INTERVAL 376 MINUTE, NOW() - INTERVAL 350 MINUTE),
(11, 7, 'Suria Sabah Shopping Mall', 'Gaya Street, Kota Kinabalu', 5.9858, 116.0797, 5.9839, 116.0767, 1.50, 10.15, 'cash', 'completed', NULL, NOW() - INTERVAL 73 MINUTE, NOW() - INTERVAL 52 MINUTE),
(13, 8, 'Bangsar South', 'Kepong Metropolitan Park', 3.1106, 101.6656, 3.2139, 101.6347, 15.56, 22.67, 'wallet', 'completed', 4, NOW() - INTERVAL 338 MINUTE, NOW() - INTERVAL 294 MINUTE),
(4, 9, 'Damai Plaza, Luyang', '1Borneo Hypermall', 5.9650, 116.0880, 6.0377, 116.1179, 11.34, 17.61, 'wallet', 'completed', 5, NOW() - INTERVAL 44 MINUTE, NOW() - INTERVAL 11 MINUTE),
(4, 1, 'Wangsa Maju LRT', 'IOI City Mall, Putrajaya', 3.2056, 101.7319, 2.9701, 101.7135, 34.09, 44.91, 'wallet', 'completed', NULL, NOW() - INTERVAL 87 MINUTE, NOW() - INTERVAL 0 MINUTE),
(2, 4, 'Likas Bay', 'Suria Sabah Shopping Mall', 5.9980, 116.0960, 5.9858, 116.0797, 2.94, 7.53, 'wallet', 'completed', 5, NOW() - INTERVAL 179 MINUTE, NOW() - INTERVAL 160 MINUTE),
(5, 6, 'Kota Kinabalu International Airport', 'Imago Shopping Mall, Kota Kinabalu', 5.9372, 116.0515, 5.9700, 116.0667, 5.22, 6.68, 'wallet', 'completed', 5, NOW() - INTERVAL 541 MINUTE, NOW() - INTERVAL 523 MINUTE),
(1, 4, 'Putatan Town', 'Suria Sabah Shopping Mall', 5.8890, 116.0560, 5.9858, 116.0797, 14.38, 21.26, 'wallet', 'completed', 5, NOW() - INTERVAL 209 MINUTE, NOW() - INTERVAL 149 MINUTE),
(11, 1, 'TAR UMT, Setapak', 'KLCC, Kuala Lumpur', 3.216, 101.7266, 3.1579, 101.7116, 8.66, 14.39, 'wallet', 'completed', 5, NOW() - INTERVAL 332 MINUTE, NOW() - INTERVAL 305 MINUTE),
(5, 7, 'Sutera Harbour', 'Oceanus Waterfront Mall', 5.9674, 116.0581, 5.9800, 116.0720, 2.71, 12.69, 'wallet', 'completed', NULL, NOW() - INTERVAL 228 MINUTE, NOW() - INTERVAL 201 MINUTE);

-- -------------------------------------------------------------
-- Driver profile details (driver portal)
-- -------------------------------------------------------------
UPDATE drivers SET ic_no='900514-10-1283', date_of_birth='1990-05-14', gender='male', address='No. 44, Shah Alam, 40000 Selangor', emergency_name='Ravi (parent)', emergency_phone='018-9316631', license_expiry=CURDATE() + INTERVAL 803 DAY, vehicle_color='Silver', vehicle_year=2021 WHERE email='ahmad.faizal@crabdriver.com';
UPDATE drivers SET ic_no='831003-14-1667', date_of_birth='1983-10-03', gender='male', address='No. 9, Shah Alam, 40000 Selangor', emergency_name='Siti (sibling)', emergency_phone='016-8943751', license_expiry=CURDATE() + INTERVAL 732 DAY, vehicle_color='White', vehicle_year=2019 WHERE email='lim.chee.keong@crabdriver.com';
UPDATE drivers SET ic_no='830908-08-4931', date_of_birth='1983-09-08', gender='male', address='No. 71, Setapak, 53300 Kuala Lumpur', emergency_name='Siti (sibling)', emergency_phone='012-6293176', license_expiry=CURDATE() + INTERVAL 322 DAY, vehicle_color='Black', vehicle_year=2023 WHERE email='rajesh.kumar@crabdriver.com';
UPDATE drivers SET ic_no='911214-12-1978', date_of_birth='1991-12-14', gender='female', address='No. 38, Jalan Lintas, 88300 Kota Kinabalu', emergency_name='Mei (sibling)', emergency_phone='018-4303398', license_expiry=CURDATE() + INTERVAL 1115 DAY, vehicle_color='Red', vehicle_year=2020 WHERE email='nor.azlina@crabdriver.com';
UPDATE drivers SET ic_no='871102-12-2907', date_of_birth='1987-11-02', gender='male', address='No. 20, Jalan Lintas, 88300 Kota Kinabalu', emergency_name='Aminah (parent)', emergency_phone='012-2983232', license_expiry=CURDATE() + INTERVAL 20 DAY, vehicle_color='Grey', vehicle_year=2022 WHERE email='tan.boon.huat@crabdriver.com';
UPDATE drivers SET ic_no='821108-49-7333', date_of_birth='1982-11-08', gender='male', address='No. 37, Sepanggar, 88400 Kota Kinabalu', emergency_name='Lee (parent)', emergency_phone='016-8830371', license_expiry=CURDATE() + INTERVAL 967 DAY, vehicle_color='Blue', vehicle_year=2021 WHERE email='zulkifli.hassan@crabdriver.com';
UPDATE drivers SET ic_no='920624-48-4893', date_of_birth='1992-06-24', gender='male', address='No. 80, Jalan Lintas, 88300 Kota Kinabalu', emergency_name='Ravi (sibling)', emergency_phone='015-5030531', license_expiry=CURDATE() + INTERVAL 314 DAY, vehicle_color='Black', vehicle_year=2024 WHERE email='wong.kah.wai@crabdriver.com';
UPDATE drivers SET ic_no='800402-07-3147', date_of_birth='1980-04-02', gender='male', address='No. 69, Setapak, 53300 Kuala Lumpur', emergency_name='Aminah (parent)', emergency_phone='011-6058277', license_expiry=CURDATE() + INTERVAL 366 DAY, vehicle_color='White', vehicle_year=2018 WHERE email='saravanan.muthu@crabdriver.com';
UPDATE drivers SET ic_no='931006-49-4526', date_of_birth='1993-10-06', gender='female', address='No. 3, Inanam, 88450 Kota Kinabalu', emergency_name='Mei (sibling)', emergency_phone='017-5865027', license_expiry=CURDATE() + INTERVAL 184 DAY, vehicle_color='Silver', vehicle_year=2017 WHERE email='hidayah.yusof@crabdriver.com';
UPDATE drivers SET ic_no='841116-14-3181', date_of_birth='1984-11-16', gender='male', address='No. 38, Setapak, 53300 Kuala Lumpur', emergency_name='Kumar (sibling)', emergency_phone='016-2986414', license_expiry=CURDATE() + INTERVAL 343 DAY, vehicle_color='White', vehicle_year=2022 WHERE email='ong.jun.hao@crabdriver.com';
UPDATE drivers SET ic_no='930517-47-4917', date_of_birth='1993-05-17', gender='male', address='No. 64, Inanam, 88450 Kota Kinabalu', emergency_name='Mei (spouse)', emergency_phone='013-2834440', license_expiry=CURDATE() + INTERVAL 702 DAY, vehicle_color='Black', vehicle_year=2023 WHERE email='mohd.ridzuan@crabdriver.com';
UPDATE drivers SET ic_no='890719-10-3510', date_of_birth='1989-07-19', gender='female', address='No. 24, Cheras, 56000 Kuala Lumpur', emergency_name='Kumar (sibling)', emergency_phone='013-6115916', license_expiry=CURDATE() + INTERVAL 919 DAY, vehicle_color='Silver', vehicle_year=2021 WHERE email='cheryl.ng@crabdriver.com';
UPDATE drivers SET ic_no='770418-10-3799', date_of_birth='1977-04-18', gender='male', address='No. 47, Cheras, 56000 Kuala Lumpur', emergency_name='Aminah (sibling)', emergency_phone='016-9478151', license_expiry=CURDATE() + INTERVAL 664 DAY, vehicle_color='Grey', vehicle_year=2019 WHERE email='ganesh.pillay@crabdriver.com';
UPDATE drivers SET status_note='Vehicle is older than the allowed age for Crab Car.' WHERE email='ganesh.pillay@crabdriver.com';
UPDATE drivers SET status_note='Repeated passenger complaints — under investigation.' WHERE email='hidayah.yusof@crabdriver.com';

-- A pending profile change request for the admin to review
INSERT INTO driver_change_requests (driver_id, changes, created_at)
SELECT id, '{"vehicle_model":"Proton X70","plate_no":"SAB 3388","vehicle_color":"Black","vehicle_year":2024}', NOW() - INTERVAL 3 HOUR
FROM drivers WHERE email='tan.boon.huat@crabdriver.com';

-- -------------------------------------------------------------
-- Passenger profile details (passenger portal)
-- -------------------------------------------------------------
UPDATE passengers SET date_of_birth='1981-04-01', gender='female', preferred_payment='wallet', emergency_name=NULL, emergency_phone=NULL WHERE email='aisyah.rahman@mail.com';
UPDATE passengers SET date_of_birth='2003-02-16', gender='male', preferred_payment='wallet', emergency_name='Ahmad (sibling)', emergency_phone='012-6245104' WHERE email='wei.jie.tan@mail.com';
UPDATE passengers SET date_of_birth='1978-09-14', gender='female', preferred_payment='cash', emergency_name='Lina (parent)', emergency_phone='015-9017868' WHERE email='priya.nair@mail.com';
UPDATE passengers SET date_of_birth='1987-02-12', gender='male', preferred_payment='cash', emergency_name=NULL, emergency_phone=NULL WHERE email='muhammad.haziq@mail.com';
UPDATE passengers SET date_of_birth='2000-05-21', gender='female', preferred_payment='card', emergency_name='Grace (spouse)', emergency_phone='014-3927794' WHERE email='chloe.lim@mail.com';
UPDATE passengers SET date_of_birth='1977-08-25', gender='male', preferred_payment='wallet', emergency_name='Hassan (sibling)', emergency_phone='019-4213611' WHERE email='arjun.pillai@mail.com';
UPDATE passengers SET date_of_birth='1982-02-08', gender='female', preferred_payment='cash', emergency_name=NULL, emergency_phone=NULL WHERE email='nurul.izzah@mail.com';
UPDATE passengers SET date_of_birth='1990-04-09', gender='male', preferred_payment='cash', emergency_name='Kumar (sibling)', emergency_phone='017-7042079' WHERE email='jason.wong@mail.com';
UPDATE passengers SET date_of_birth='2002-06-04', gender='female', preferred_payment='wallet', emergency_name='Lina (spouse)', emergency_phone='015-9363760' WHERE email='siti.aminah@mail.com';
UPDATE passengers SET date_of_birth='1995-06-13', gender='male', preferred_payment='cash', emergency_name=NULL, emergency_phone=NULL WHERE email='daniel.ong@mail.com';
UPDATE passengers SET date_of_birth='1991-11-24', gender='female', preferred_payment='card', emergency_name='Kumar (spouse)', emergency_phone='011-4350779' WHERE email='mei.ling.chew@mail.com';
UPDATE passengers SET date_of_birth='1986-06-21', gender='male', preferred_payment='wallet', emergency_name='Hassan (spouse)', emergency_phone='016-6530604' WHERE email='hafiz.ismail@mail.com';
UPDATE passengers SET date_of_birth='1977-05-05', gender='female', preferred_payment='card', emergency_name=NULL, emergency_phone=NULL WHERE email='kavitha.rao@mail.com';
UPDATE passengers SET date_of_birth='2000-12-27', gender='male', preferred_payment='cash', emergency_name='Lina (sibling)', emergency_phone='016-1100274' WHERE email='ryan.teo@mail.com';
UPDATE passengers SET date_of_birth='2004-08-06', gender='female', preferred_payment='cash', emergency_name='Lina (sibling)', emergency_phone='014-6477623' WHERE email='farah.aziz@mail.com';
UPDATE passengers SET date_of_birth='1999-07-17', gender='male', preferred_payment='cash', emergency_name=NULL, emergency_phone=NULL WHERE email='marcus.lee@mail.com';
UPDATE passengers SET date_of_birth='1998-02-10', gender='female', preferred_payment='cash', emergency_name='Kumar (parent)', emergency_phone='012-6081364' WHERE email='liyana.hamid@mail.com';
UPDATE passengers SET date_of_birth='1993-02-03', gender='male', preferred_payment='cash', emergency_name='Kumar (parent)', emergency_phone='018-8128291' WHERE email='kelvin.goh@mail.com';
UPDATE passengers SET date_of_birth='2002-08-12', gender='female', preferred_payment='card', emergency_name=NULL, emergency_phone=NULL WHERE email='deepa.menon@mail.com';
UPDATE passengers SET date_of_birth='1978-03-10', gender='male', preferred_payment='wallet', emergency_name='Lina (spouse)', emergency_phone='012-5669605' WHERE email='amir.firdaus@mail.com';
UPDATE passengers SET status_note='Multiple unpaid cash fares reported by drivers.' WHERE status='suspended';

INSERT INTO passenger_saved_places (passenger_id, label, address, note)
SELECT id, 'Home', 'No. 114, Menggatal, 88450 Kota Kinabalu', NULL FROM passengers WHERE email='aisyah.rahman@mail.com'
UNION ALL SELECT id, 'Work', 'Imago Shopping Mall, Jalan Coastal', 'Main lobby drop-off' FROM passengers WHERE email='aisyah.rahman@mail.com'
UNION ALL SELECT id, 'Home', 'No. 50, Bangsar, 59100 Kuala Lumpur', NULL FROM passengers WHERE email='priya.nair@mail.com'
UNION ALL SELECT id, 'Work', 'Imago Shopping Mall, Jalan Coastal', 'Main lobby drop-off' FROM passengers WHERE email='muhammad.haziq@mail.com'
UNION ALL SELECT id, 'Home', 'No. 91, Taman Desa, 58100 Kuala Lumpur', NULL FROM passengers WHERE email='chloe.lim@mail.com'
UNION ALL SELECT id, 'Home', 'No. 102, Tanjung Aru, 88100 Kota Kinabalu', NULL FROM passengers WHERE email='nurul.izzah@mail.com'
UNION ALL SELECT id, 'Work', 'Universiti Malaysia Sabah, Jalan UMS', 'Main lobby drop-off' FROM passengers WHERE email='nurul.izzah@mail.com'
UNION ALL SELECT id, 'Home', 'No. 20, Taman Desa, 58100 Kuala Lumpur', NULL FROM passengers WHERE email='siti.aminah@mail.com'
UNION ALL SELECT id, 'Work', 'Menara KL, Jalan Punchak', 'Main lobby drop-off' FROM passengers WHERE email='daniel.ong@mail.com'
UNION ALL SELECT id, 'Home', 'No. 74, Setapak, 53300 Kuala Lumpur', NULL FROM passengers WHERE email='mei.ling.chew@mail.com'
UNION ALL SELECT id, 'Home', 'No. 98, Menggatal, 88450 Kota Kinabalu', NULL FROM passengers WHERE email='kavitha.rao@mail.com'
UNION ALL SELECT id, 'Work', 'Kota Kinabalu International Airport, Jalan Kepayan', 'Main lobby drop-off' FROM passengers WHERE email='kavitha.rao@mail.com'
UNION ALL SELECT id, 'Home', 'No. 47, Menggatal, 88450 Kota Kinabalu', NULL FROM passengers WHERE email='farah.aziz@mail.com'
UNION ALL SELECT id, 'Work', 'Suria Sabah, Jalan Tun Fuad Stephens', 'Main lobby drop-off' FROM passengers WHERE email='marcus.lee@mail.com'
UNION ALL SELECT id, 'Home', 'No. 43, SS15, 47500 Subang Jaya', NULL FROM passengers WHERE email='liyana.hamid@mail.com'
UNION ALL SELECT id, 'Home', 'No. 79, Puchong Jaya, 47100 Puchong', NULL FROM passengers WHERE email='deepa.menon@mail.com'
UNION ALL SELECT id, 'Work', 'Mid Valley City, Lingkaran Syed Putra', 'Main lobby drop-off' FROM passengers WHERE email='deepa.menon@mail.com';

-- Map coordinates for the saved places (one-tap destination when booking)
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

-- Keep each driver's overall rating consistent with the ratings passengers gave their trips
UPDATE drivers SET rating = (SELECT ROUND(AVG(r.rating), 2) FROM rides r WHERE r.driver_id = drivers.id AND r.rating IS NOT NULL);

-- Demo data loading above should not count as "profile updated"
UPDATE drivers    SET updated_at = NULL;
UPDATE passengers SET updated_at = NULL;

-- -------------------------------------------------------------
-- In-app chat demo conversations
-- (looked up by email so they attach to the right people/trips)
-- -------------------------------------------------------------
SET @admin = (SELECT id FROM admins ORDER BY id LIMIT 1);

-- 1. Chloe and her driver during her current trip (last driver message still unread by Chloe)
SET @ride1 = (SELECT r.id FROM rides r JOIN passengers p ON p.id = r.passenger_id
              WHERE p.email = 'chloe.lim@mail.com' AND r.status IN ('accepted','ongoing') AND r.driver_id IS NOT NULL
              ORDER BY r.id DESC LIMIT 1);
INSERT INTO chat_conversations (type, passenger_id, driver_id, ride_id, created_at, last_message_at)
SELECT 'ride', passenger_id, driver_id, id, NOW() - INTERVAL 12 MINUTE, NOW() - INTERVAL 4 MINUTE FROM rides WHERE id = @ride1;
SET @c1 = (SELECT id FROM chat_conversations WHERE ride_id = @ride1);
INSERT INTO chat_messages (conversation_id, sender_role, sender_id, body, created_at)
SELECT c.id, x.role, IF(x.role = 'driver', c.driver_id, c.passenger_id), x.body, NOW() - INTERVAL x.mins MINUTE
FROM chat_conversations c
JOIN (SELECT 'driver' AS role, 'Hi Chloe! I''m on my way, about 5 minutes. Look out for a red Perodua Bezza.' AS body, 12 AS mins
      UNION ALL SELECT 'passenger', 'Great, thank you! I''m waiting at the main entrance.', 11
      UNION ALL SELECT 'driver', 'Noted. Traffic is a bit slow at the junction, sorry!', 8
      UNION ALL SELECT 'passenger', 'No worries, take your time.', 7
      UNION ALL SELECT 'driver', 'I''m here now, hazard lights on near the taxi bay.', 4) x
WHERE c.id = @c1 ORDER BY x.mins DESC;
UPDATE chat_conversations c
SET c.driver_last_read    = (SELECT MAX(id) FROM chat_messages WHERE conversation_id = c.id),
    c.passenger_last_read = (SELECT IFNULL(MAX(id), 0) FROM chat_messages WHERE conversation_id = c.id AND created_at < NOW() - INTERVAL 5 MINUTE)
WHERE c.id = @c1;

-- 2. Lost umbrella after a completed trip (everything read)
SET @ride2 = (SELECT r.id FROM rides r JOIN passengers p ON p.id = r.passenger_id
              WHERE p.email = 'wei.jie.tan@mail.com' AND r.status = 'completed' AND r.driver_id IS NOT NULL
              ORDER BY r.id DESC LIMIT 1);
INSERT INTO chat_conversations (type, passenger_id, driver_id, ride_id, created_at, last_message_at)
SELECT 'ride', passenger_id, driver_id, id, NOW() - INTERVAL 26 HOUR, NOW() - INTERVAL 25 HOUR FROM rides WHERE id = @ride2;
SET @c2 = (SELECT id FROM chat_conversations WHERE ride_id = @ride2);
INSERT INTO chat_messages (conversation_id, sender_role, sender_id, body, created_at)
SELECT c.id, x.role, IF(x.role = 'driver', c.driver_id, c.passenger_id), x.body, NOW() - INTERVAL x.mins MINUTE
FROM chat_conversations c
JOIN (SELECT 'passenger' AS role, 'Hi, I think I left a black umbrella on the back seat. Did you see it?' AS body, 1560 AS mins
      UNION ALL SELECT 'driver', 'Yes, I found it! I can drop it off at the same place tomorrow morning around 9am, is that ok?', 1530
      UNION ALL SELECT 'passenger', 'Perfect, thank you so much!', 1500) x
WHERE c.id = @c2 ORDER BY x.mins DESC;
UPDATE chat_conversations c SET c.driver_last_read = (SELECT MAX(id) FROM chat_messages WHERE conversation_id = c.id),
                                c.passenger_last_read = (SELECT MAX(id) FROM chat_messages WHERE conversation_id = c.id)
WHERE c.id = @c2;

-- 3. Support: Priya asks about a charge (admin replied; her latest message is waiting for an admin)
INSERT INTO chat_conversations (type, passenger_id, created_at, last_message_at)
SELECT 'support', id, NOW() - INTERVAL 3 HOUR, NOW() - INTERVAL 40 MINUTE FROM passengers WHERE email = 'priya.nair@mail.com';
SET @c3 = (SELECT c.id FROM chat_conversations c JOIN passengers p ON p.id = c.passenger_id WHERE c.type = 'support' AND p.email = 'priya.nair@mail.com');
INSERT INTO chat_messages (conversation_id, sender_role, sender_id, body, created_at)
SELECT c.id, x.role, IF(x.role = 'admin', @admin, c.passenger_id), x.body, NOW() - INTERVAL x.mins MINUTE
FROM chat_conversations c
JOIN (SELECT 'passenger' AS role, 'Hi, I was charged for a trip that I cancelled yesterday evening. Can I get a refund?' AS body, 180 AS mins
      UNION ALL SELECT 'admin', 'Hi Priya, sorry about that! Could you tell us the trip number or the pick-up place so we can check?', 150
      UNION ALL SELECT 'passenger', 'It was from KL Sentral to Bangsar South, around 7pm. The driver never arrived.', 40) x
WHERE c.id = @c3 ORDER BY x.mins DESC;
UPDATE chat_conversations c
SET c.passenger_last_read = (SELECT MAX(id) FROM chat_messages WHERE conversation_id = c.id),
    c.admin_last_read     = (SELECT MAX(id) FROM chat_messages WHERE conversation_id = c.id AND sender_role = 'admin')
WHERE c.id = @c3;

-- 4. Support: Jason asked how to change his payment method — resolved
INSERT INTO chat_conversations (type, passenger_id, status, created_at, last_message_at)
SELECT 'support', id, 'resolved', NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 3 DAY + INTERVAL 20 MINUTE FROM passengers WHERE email = 'jason.wong@mail.com';
SET @c4 = (SELECT c.id FROM chat_conversations c JOIN passengers p ON p.id = c.passenger_id WHERE c.type = 'support' AND p.email = 'jason.wong@mail.com');
INSERT INTO chat_messages (conversation_id, sender_role, sender_id, body, created_at)
SELECT c.id, x.role, IF(x.role = 'admin', @admin, c.passenger_id), x.body, NOW() - INTERVAL 3 DAY + INTERVAL x.mins MINUTE
FROM chat_conversations c
JOIN (SELECT 'passenger' AS role, 'How do I change my default payment from cash to card?' AS body, 0 AS mins
      UNION ALL SELECT 'admin', 'Hi Jason! Go to Settings → Profile, choose "Card" under Preferred payment and press Save profile. It will be used for your next trip.', 12
      UNION ALL SELECT 'passenger', 'Done, thanks for the quick help!', 20) x
WHERE c.id = @c4 ORDER BY x.mins ASC;
UPDATE chat_conversations c SET c.passenger_last_read = (SELECT MAX(id) FROM chat_messages WHERE conversation_id = c.id),
                                c.admin_last_read     = (SELECT MAX(id) FROM chat_messages WHERE conversation_id = c.id)
WHERE c.id = @c4;

-- 5. Support: Farah's new complaint, not answered yet
INSERT INTO chat_conversations (type, passenger_id, created_at, last_message_at)
SELECT 'support', id, NOW() - INTERVAL 15 MINUTE, NOW() - INTERVAL 15 MINUTE FROM passengers WHERE email = 'farah.aziz@mail.com';
SET @c5 = (SELECT c.id FROM chat_conversations c JOIN passengers p ON p.id = c.passenger_id WHERE c.type = 'support' AND p.email = 'farah.aziz@mail.com');
INSERT INTO chat_messages (conversation_id, sender_role, sender_id, body, created_at)
SELECT c.id, 'passenger', c.passenger_id, 'Hello, my driver this morning took a much longer route than the app showed and the fare was higher than usual. Can someone look into it?', NOW() - INTERVAL 15 MINUTE
FROM chat_conversations c WHERE c.id = @c5;
UPDATE chat_conversations c SET c.passenger_last_read = (SELECT MAX(id) FROM chat_messages WHERE conversation_id = c.id) WHERE c.id = @c5;

-- -------------------------------------------------------------
-- Ride booking & payments: fill in details for the demo trips
-- (service type, state, timestamps, payments, saved cards, wallet)
-- -------------------------------------------------------------

-- Service type comes from the driver's vehicle; state from where the trip starts
UPDATE rides r LEFT JOIN drivers d ON d.id = r.driver_id SET r.service_type = COALESCE(d.vehicle_type, 'car');
UPDATE rides SET state = CASE
    WHEN pickup_lat > 4                                                                THEN 'sabah'
    WHEN pickup_lat BETWEEN 2.880 AND 2.995 AND pickup_lng BETWEEN 101.650 AND 101.735 THEN 'putrajaya'
    WHEN pickup_lat BETWEEN 3.030 AND 3.245 AND pickup_lng BETWEEN 101.625 AND 101.760 THEN 'kuala_lumpur'
    ELSE 'selangor' END;
UPDATE rides SET accepted_at  = requested_at + INTERVAL 1 MINUTE WHERE driver_id IS NOT NULL AND status IN ('accepted','ongoing','completed');
UPDATE rides SET started_at   = requested_at + INTERVAL 3 MINUTE WHERE status IN ('ongoing','completed');
UPDATE rides SET cancelled_at = requested_at + INTERVAL 4 MINUTE, cancelled_by = 'passenger' WHERE status = 'cancelled';

-- Drivers and passengers are from the state most of their trips start in
-- (drivers with no trips: Sabah plates -> Sabah, others -> Selangor; passengers with no trips -> Kuala Lumpur)
UPDATE drivers d SET d.state = COALESCE(
    (SELECT r.state FROM rides r WHERE r.driver_id = d.id GROUP BY r.state ORDER BY COUNT(*) DESC, r.state LIMIT 1),
    IF(d.plate_no LIKE 'S%', 'sabah', 'selangor')), d.updated_at = d.updated_at;
UPDATE passengers p SET p.state = COALESCE(
    (SELECT r.state FROM rides r WHERE r.passenger_id = p.id GROUP BY r.state ORDER BY COUNT(*) DESC, r.state LIMIT 1),
    'kuala_lumpur'), p.updated_at = p.updated_at;

-- A saved (demo) Visa card for every passenger who has paid by card
INSERT INTO payment_cards (passenger_id, brand, last4, exp_month, exp_year, holder_name, is_default, created_at)
SELECT p.id, 'Visa', LPAD(MOD(p.id * 7919, 10000), 4, '0'), 1 + MOD(p.id, 12), YEAR(CURDATE()) + 2, UPPER(p.name), 1, p.created_at
FROM passengers p
WHERE EXISTS (SELECT 1 FROM rides r WHERE r.passenger_id = p.id AND r.payment_method = 'card');

-- One payment per trip: completed = paid, cancelled = cancelled, live = pending (charged when the trip ends)
INSERT INTO payments (ride_id, passenger_id, method, card_id, amount, status, reference, paid_at, created_at)
SELECT r.id, r.passenger_id, r.payment_method,
       IF(r.payment_method = 'card', (SELECT c.id FROM payment_cards c WHERE c.passenger_id = r.passenger_id ORDER BY c.is_default DESC, c.id LIMIT 1), NULL),
       r.fare,
       CASE r.status WHEN 'completed' THEN 'paid' WHEN 'cancelled' THEN 'cancelled' ELSE 'pending' END,
       CONCAT('CRB', DATE_FORMAT(r.requested_at, '%y%m%d'), LPAD(r.id, 7, '0')),
       IF(r.status = 'completed', r.completed_at, NULL),
       r.requested_at
FROM rides r;

-- CrabPay wallet: one top-up before the first trip (enough for every wallet trip + some spare),
-- then a deduction for each completed wallet trip. Balances are worked out from the history.
INSERT INTO wallet_transactions (passenger_id, type, amount, balance_after, description, created_at)
SELECT p.id, 'topup',
       CEIL((COALESCE((SELECT SUM(r.fare) FROM rides r WHERE r.passenger_id = p.id AND r.payment_method = 'wallet' AND r.status <> 'cancelled'), 0)
             + 30 + MOD(p.id * 37, 120)) / 10) * 10,
       0, 'Top-up via online banking (FPX)',
       LEAST(p.created_at, COALESCE((SELECT MIN(r.requested_at) FROM rides r WHERE r.passenger_id = p.id), p.created_at)) - INTERVAL 1 DAY
FROM passengers p;

INSERT INTO wallet_transactions (passenger_id, type, amount, balance_after, ride_id, description, created_at)
SELECT r.passenger_id, 'ride', -r.fare, 0, r.id, CONCAT('Trip #', r.id, ' · ', r.pickup_address, ' → ', r.dropoff_address), r.completed_at
FROM rides r WHERE r.payment_method = 'wallet' AND r.status = 'completed';

UPDATE wallet_transactions w
JOIN (SELECT id, SUM(amount) OVER (PARTITION BY passenger_id ORDER BY created_at, id) AS bal FROM wallet_transactions) t ON t.id = w.id
SET w.balance_after = t.bal;

UPDATE passengers p
SET p.wallet_balance = COALESCE((SELECT SUM(w.amount) FROM wallet_transactions w WHERE w.passenger_id = p.id), 0),
    p.updated_at = p.updated_at;   -- a wallet change is not a "profile update"

-- Demo data loading above should not count as "profile updated"
UPDATE drivers    SET updated_at = NULL;
UPDATE passengers SET updated_at = NULL;

-- -------------------------------------------------------------
-- Promotional vouchers
-- -------------------------------------------------------------
-- Demo vouchers (dates are relative to when this runs)
INSERT INTO vouchers (code, title, description, discount_type, discount_value, max_discount, min_fare, service_type,
                             starts_at, ends_at, usage_limit, per_passenger_limit, is_public, is_active, created_by)
SELECT * FROM (
          SELECT 'WELCOME10' AS code, '10% off your next rides' AS title, 'Save 10% on any ride, up to RM 5 each time.' AS description,
                 'percent' AS discount_type, 10.00 AS discount_value, 5.00 AS max_discount, 0.00 AS min_fare, NULL AS service_type,
                 CURDATE() - INTERVAL 3 DAY AS starts_at, CURDATE() + INTERVAL 60 DAY AS ends_at, NULL AS usage_limit, 3 AS per_passenger_limit, 1 AS is_public, 1 AS is_active
UNION ALL SELECT 'CRAB5', 'RM 5 off trips from RM 15', 'RM 5 off when your fare is RM 15 or more.',
                 'amount', 5.00, NULL, 15.00, NULL, CURDATE() - INTERVAL 1 DAY, CURDATE() + INTERVAL 30 DAY, 500, 2, 1, 1
UNION ALL SELECT 'PREMIUM20', '20% off Crab Premium', 'Ride in style for less — 20% off Premium, up to RM 10.',
                 'percent', 20.00, 10.00, 0.00, 'premium', CURDATE(), CURDATE() + INTERVAL 14 DAY, 200, 1, 1, 1
UNION ALL SELECT 'BIKE2', 'RM 2 off Crab Bike', 'Beat the jam: RM 2 off every Bike ride.',
                 'amount', 2.00, NULL, 0.00, 'bike', CURDATE() - INTERVAL 10 DAY, CURDATE() + INTERVAL 20 DAY, NULL, 5, 1, 1
UNION ALL SELECT 'YEAREND15', 'Year-end treat: 15% off', 'Coming soon — 15% off any ride over the holidays, up to RM 8.',
                 'percent', 15.00, 8.00, 0.00, NULL, CURDATE() + INTERVAL 10 DAY, CURDATE() + INTERVAL 40 DAY, 1000, 2, 1, 1
UNION ALL SELECT 'MERDEKA69', 'Merdeka RM 6.90 off', 'Celebrated Hari Merdeka with RM 6.90 off.',
                 'amount', 6.90, NULL, 10.00, NULL, CURDATE() - INTERVAL 95 DAY, CURDATE() - INTERVAL 88 DAY, 300, 1, 1, 1
) demo
CROSS JOIN (SELECT MIN(id) AS created_by FROM admins) a;

-- -------------------------------------------------------------
-- Driver documents: SAMPLE car photos, PUSPAKOM certificate, medical report and PSV licence
--   for every demo driver (assets/samples/drivers/*.jpg, made by database/samples/make-sample-files.ps1)
-- -------------------------------------------------------------
INSERT INTO driver_documents (driver_id, doc_type, file_path, original_name, mime_type, file_size, uploaded_at)
SELECT d.id, s.doc_type, s.file_path, s.original_name, 'image/jpeg', s.file_size, d.created_at
FROM (
          SELECT 'ahmad.faizal@crabdriver.com' AS email, 'car_front' AS doc_type, 'assets/samples/drivers/ahmad-faizal-car_front.jpg' AS file_path, 'front.jpg' AS original_name, 56216 AS file_size
 UNION ALL SELECT 'ahmad.faizal@crabdriver.com' AS email, 'car_back' AS doc_type, 'assets/samples/drivers/ahmad-faizal-car_back.jpg' AS file_path, 'back.jpg' AS original_name, 54953 AS file_size
 UNION ALL SELECT 'ahmad.faizal@crabdriver.com' AS email, 'car_left' AS doc_type, 'assets/samples/drivers/ahmad-faizal-car_left.jpg' AS file_path, 'left-side.jpg' AS original_name, 57526 AS file_size
 UNION ALL SELECT 'ahmad.faizal@crabdriver.com' AS email, 'car_right' AS doc_type, 'assets/samples/drivers/ahmad-faizal-car_right.jpg' AS file_path, 'right-side.jpg' AS original_name, 57874 AS file_size
 UNION ALL SELECT 'ahmad.faizal@crabdriver.com' AS email, 'puspakom' AS doc_type, 'assets/samples/drivers/ahmad-faizal-puspakom.jpg' AS file_path, 'puspakom-certificate.jpg' AS original_name, 152968 AS file_size
 UNION ALL SELECT 'ahmad.faizal@crabdriver.com' AS email, 'medical' AS doc_type, 'assets/samples/drivers/ahmad-faizal-medical.jpg' AS file_path, 'medical-report.jpg' AS original_name, 142514 AS file_size
 UNION ALL SELECT 'ahmad.faizal@crabdriver.com' AS email, 'psv' AS doc_type, 'assets/samples/drivers/ahmad-faizal-psv.jpg' AS file_path, 'psv-licence.jpg' AS original_name, 108720 AS file_size
 UNION ALL SELECT 'lim.chee.keong@crabdriver.com' AS email, 'car_front' AS doc_type, 'assets/samples/drivers/lim-chee-keong-car_front.jpg' AS file_path, 'front.jpg' AS original_name, 56500 AS file_size
 UNION ALL SELECT 'lim.chee.keong@crabdriver.com' AS email, 'car_back' AS doc_type, 'assets/samples/drivers/lim-chee-keong-car_back.jpg' AS file_path, 'back.jpg' AS original_name, 53989 AS file_size
 UNION ALL SELECT 'lim.chee.keong@crabdriver.com' AS email, 'car_left' AS doc_type, 'assets/samples/drivers/lim-chee-keong-car_left.jpg' AS file_path, 'left-side.jpg' AS original_name, 58162 AS file_size
 UNION ALL SELECT 'lim.chee.keong@crabdriver.com' AS email, 'car_right' AS doc_type, 'assets/samples/drivers/lim-chee-keong-car_right.jpg' AS file_path, 'right-side.jpg' AS original_name, 58124 AS file_size
 UNION ALL SELECT 'lim.chee.keong@crabdriver.com' AS email, 'puspakom' AS doc_type, 'assets/samples/drivers/lim-chee-keong-puspakom.jpg' AS file_path, 'puspakom-certificate.jpg' AS original_name, 152578 AS file_size
 UNION ALL SELECT 'lim.chee.keong@crabdriver.com' AS email, 'medical' AS doc_type, 'assets/samples/drivers/lim-chee-keong-medical.jpg' AS file_path, 'medical-report.jpg' AS original_name, 142695 AS file_size
 UNION ALL SELECT 'lim.chee.keong@crabdriver.com' AS email, 'psv' AS doc_type, 'assets/samples/drivers/lim-chee-keong-psv.jpg' AS file_path, 'psv-licence.jpg' AS original_name, 108924 AS file_size
 UNION ALL SELECT 'rajesh.kumar@crabdriver.com' AS email, 'car_front' AS doc_type, 'assets/samples/drivers/rajesh-kumar-car_front.jpg' AS file_path, 'front.jpg' AS original_name, 53283 AS file_size
 UNION ALL SELECT 'rajesh.kumar@crabdriver.com' AS email, 'car_back' AS doc_type, 'assets/samples/drivers/rajesh-kumar-car_back.jpg' AS file_path, 'back.jpg' AS original_name, 51851 AS file_size
 UNION ALL SELECT 'rajesh.kumar@crabdriver.com' AS email, 'car_left' AS doc_type, 'assets/samples/drivers/rajesh-kumar-car_left.jpg' AS file_path, 'left-side.jpg' AS original_name, 54521 AS file_size
 UNION ALL SELECT 'rajesh.kumar@crabdriver.com' AS email, 'car_right' AS doc_type, 'assets/samples/drivers/rajesh-kumar-car_right.jpg' AS file_path, 'right-side.jpg' AS original_name, 54451 AS file_size
 UNION ALL SELECT 'rajesh.kumar@crabdriver.com' AS email, 'puspakom' AS doc_type, 'assets/samples/drivers/rajesh-kumar-puspakom.jpg' AS file_path, 'puspakom-certificate.jpg' AS original_name, 152760 AS file_size
 UNION ALL SELECT 'rajesh.kumar@crabdriver.com' AS email, 'medical' AS doc_type, 'assets/samples/drivers/rajesh-kumar-medical.jpg' AS file_path, 'medical-report.jpg' AS original_name, 142707 AS file_size
 UNION ALL SELECT 'rajesh.kumar@crabdriver.com' AS email, 'psv' AS doc_type, 'assets/samples/drivers/rajesh-kumar-psv.jpg' AS file_path, 'psv-licence.jpg' AS original_name, 108694 AS file_size
 UNION ALL SELECT 'nor.azlina@crabdriver.com' AS email, 'car_front' AS doc_type, 'assets/samples/drivers/nor-azlina-car_front.jpg' AS file_path, 'front.jpg' AS original_name, 59440 AS file_size
 UNION ALL SELECT 'nor.azlina@crabdriver.com' AS email, 'car_back' AS doc_type, 'assets/samples/drivers/nor-azlina-car_back.jpg' AS file_path, 'back.jpg' AS original_name, 56609 AS file_size
 UNION ALL SELECT 'nor.azlina@crabdriver.com' AS email, 'car_left' AS doc_type, 'assets/samples/drivers/nor-azlina-car_left.jpg' AS file_path, 'left-side.jpg' AS original_name, 59408 AS file_size
 UNION ALL SELECT 'nor.azlina@crabdriver.com' AS email, 'car_right' AS doc_type, 'assets/samples/drivers/nor-azlina-car_right.jpg' AS file_path, 'right-side.jpg' AS original_name, 59339 AS file_size
 UNION ALL SELECT 'nor.azlina@crabdriver.com' AS email, 'puspakom' AS doc_type, 'assets/samples/drivers/nor-azlina-puspakom.jpg' AS file_path, 'puspakom-certificate.jpg' AS original_name, 152877 AS file_size
 UNION ALL SELECT 'nor.azlina@crabdriver.com' AS email, 'medical' AS doc_type, 'assets/samples/drivers/nor-azlina-medical.jpg' AS file_path, 'medical-report.jpg' AS original_name, 143314 AS file_size
 UNION ALL SELECT 'nor.azlina@crabdriver.com' AS email, 'psv' AS doc_type, 'assets/samples/drivers/nor-azlina-psv.jpg' AS file_path, 'psv-licence.jpg' AS original_name, 108661 AS file_size
 UNION ALL SELECT 'tan.boon.huat@crabdriver.com' AS email, 'car_front' AS doc_type, 'assets/samples/drivers/tan-boon-huat-car_front.jpg' AS file_path, 'front.jpg' AS original_name, 55623 AS file_size
 UNION ALL SELECT 'tan.boon.huat@crabdriver.com' AS email, 'car_back' AS doc_type, 'assets/samples/drivers/tan-boon-huat-car_back.jpg' AS file_path, 'back.jpg' AS original_name, 52144 AS file_size
 UNION ALL SELECT 'tan.boon.huat@crabdriver.com' AS email, 'car_left' AS doc_type, 'assets/samples/drivers/tan-boon-huat-car_left.jpg' AS file_path, 'left-side.jpg' AS original_name, 56949 AS file_size
 UNION ALL SELECT 'tan.boon.huat@crabdriver.com' AS email, 'car_right' AS doc_type, 'assets/samples/drivers/tan-boon-huat-car_right.jpg' AS file_path, 'right-side.jpg' AS original_name, 56886 AS file_size
 UNION ALL SELECT 'tan.boon.huat@crabdriver.com' AS email, 'puspakom' AS doc_type, 'assets/samples/drivers/tan-boon-huat-puspakom.jpg' AS file_path, 'puspakom-certificate.jpg' AS original_name, 153096 AS file_size
 UNION ALL SELECT 'tan.boon.huat@crabdriver.com' AS email, 'medical' AS doc_type, 'assets/samples/drivers/tan-boon-huat-medical.jpg' AS file_path, 'medical-report.jpg' AS original_name, 142941 AS file_size
 UNION ALL SELECT 'tan.boon.huat@crabdriver.com' AS email, 'psv' AS doc_type, 'assets/samples/drivers/tan-boon-huat-psv.jpg' AS file_path, 'psv-licence.jpg' AS original_name, 109394 AS file_size
 UNION ALL SELECT 'zulkifli.hassan@crabdriver.com' AS email, 'car_front' AS doc_type, 'assets/samples/drivers/zulkifli-hassan-car_front.jpg' AS file_path, 'front.jpg' AS original_name, 46951 AS file_size
 UNION ALL SELECT 'zulkifli.hassan@crabdriver.com' AS email, 'car_back' AS doc_type, 'assets/samples/drivers/zulkifli-hassan-car_back.jpg' AS file_path, 'back.jpg' AS original_name, 49012 AS file_size
 UNION ALL SELECT 'zulkifli.hassan@crabdriver.com' AS email, 'car_left' AS doc_type, 'assets/samples/drivers/zulkifli-hassan-car_left.jpg' AS file_path, 'left-side.jpg' AS original_name, 56087 AS file_size
 UNION ALL SELECT 'zulkifli.hassan@crabdriver.com' AS email, 'car_right' AS doc_type, 'assets/samples/drivers/zulkifli-hassan-car_right.jpg' AS file_path, 'right-side.jpg' AS original_name, 56306 AS file_size
 UNION ALL SELECT 'zulkifli.hassan@crabdriver.com' AS email, 'puspakom' AS doc_type, 'assets/samples/drivers/zulkifli-hassan-puspakom.jpg' AS file_path, 'puspakom-certificate.jpg' AS original_name, 154612 AS file_size
 UNION ALL SELECT 'zulkifli.hassan@crabdriver.com' AS email, 'medical' AS doc_type, 'assets/samples/drivers/zulkifli-hassan-medical.jpg' AS file_path, 'medical-report.jpg' AS original_name, 143316 AS file_size
 UNION ALL SELECT 'zulkifli.hassan@crabdriver.com' AS email, 'psv' AS doc_type, 'assets/samples/drivers/zulkifli-hassan-psv.jpg' AS file_path, 'psv-licence.jpg' AS original_name, 109915 AS file_size
 UNION ALL SELECT 'wong.kah.wai@crabdriver.com' AS email, 'car_front' AS doc_type, 'assets/samples/drivers/wong-kah-wai-car_front.jpg' AS file_path, 'front.jpg' AS original_name, 53690 AS file_size
 UNION ALL SELECT 'wong.kah.wai@crabdriver.com' AS email, 'car_back' AS doc_type, 'assets/samples/drivers/wong-kah-wai-car_back.jpg' AS file_path, 'back.jpg' AS original_name, 52390 AS file_size
 UNION ALL SELECT 'wong.kah.wai@crabdriver.com' AS email, 'car_left' AS doc_type, 'assets/samples/drivers/wong-kah-wai-car_left.jpg' AS file_path, 'left-side.jpg' AS original_name, 54521 AS file_size
 UNION ALL SELECT 'wong.kah.wai@crabdriver.com' AS email, 'car_right' AS doc_type, 'assets/samples/drivers/wong-kah-wai-car_right.jpg' AS file_path, 'right-side.jpg' AS original_name, 54451 AS file_size
 UNION ALL SELECT 'wong.kah.wai@crabdriver.com' AS email, 'puspakom' AS doc_type, 'assets/samples/drivers/wong-kah-wai-puspakom.jpg' AS file_path, 'puspakom-certificate.jpg' AS original_name, 153772 AS file_size
 UNION ALL SELECT 'wong.kah.wai@crabdriver.com' AS email, 'medical' AS doc_type, 'assets/samples/drivers/wong-kah-wai-medical.jpg' AS file_path, 'medical-report.jpg' AS original_name, 143152 AS file_size
 UNION ALL SELECT 'wong.kah.wai@crabdriver.com' AS email, 'psv' AS doc_type, 'assets/samples/drivers/wong-kah-wai-psv.jpg' AS file_path, 'psv-licence.jpg' AS original_name, 109166 AS file_size
 UNION ALL SELECT 'saravanan.muthu@crabdriver.com' AS email, 'car_front' AS doc_type, 'assets/samples/drivers/saravanan-muthu-car_front.jpg' AS file_path, 'front.jpg' AS original_name, 57071 AS file_size
 UNION ALL SELECT 'saravanan.muthu@crabdriver.com' AS email, 'car_back' AS doc_type, 'assets/samples/drivers/saravanan-muthu-car_back.jpg' AS file_path, 'back.jpg' AS original_name, 54503 AS file_size
 UNION ALL SELECT 'saravanan.muthu@crabdriver.com' AS email, 'car_left' AS doc_type, 'assets/samples/drivers/saravanan-muthu-car_left.jpg' AS file_path, 'left-side.jpg' AS original_name, 58162 AS file_size
 UNION ALL SELECT 'saravanan.muthu@crabdriver.com' AS email, 'car_right' AS doc_type, 'assets/samples/drivers/saravanan-muthu-car_right.jpg' AS file_path, 'right-side.jpg' AS original_name, 58124 AS file_size
 UNION ALL SELECT 'saravanan.muthu@crabdriver.com' AS email, 'puspakom' AS doc_type, 'assets/samples/drivers/saravanan-muthu-puspakom.jpg' AS file_path, 'puspakom-certificate.jpg' AS original_name, 153068 AS file_size
 UNION ALL SELECT 'saravanan.muthu@crabdriver.com' AS email, 'medical' AS doc_type, 'assets/samples/drivers/saravanan-muthu-medical.jpg' AS file_path, 'medical-report.jpg' AS original_name, 143186 AS file_size
 UNION ALL SELECT 'saravanan.muthu@crabdriver.com' AS email, 'psv' AS doc_type, 'assets/samples/drivers/saravanan-muthu-psv.jpg' AS file_path, 'psv-licence.jpg' AS original_name, 109314 AS file_size
 UNION ALL SELECT 'hidayah.yusof@crabdriver.com' AS email, 'car_front' AS doc_type, 'assets/samples/drivers/hidayah-yusof-car_front.jpg' AS file_path, 'front.jpg' AS original_name, 56171 AS file_size
 UNION ALL SELECT 'hidayah.yusof@crabdriver.com' AS email, 'car_back' AS doc_type, 'assets/samples/drivers/hidayah-yusof-car_back.jpg' AS file_path, 'back.jpg' AS original_name, 54757 AS file_size
 UNION ALL SELECT 'hidayah.yusof@crabdriver.com' AS email, 'car_left' AS doc_type, 'assets/samples/drivers/hidayah-yusof-car_left.jpg' AS file_path, 'left-side.jpg' AS original_name, 57526 AS file_size
 UNION ALL SELECT 'hidayah.yusof@crabdriver.com' AS email, 'car_right' AS doc_type, 'assets/samples/drivers/hidayah-yusof-car_right.jpg' AS file_path, 'right-side.jpg' AS original_name, 57874 AS file_size
 UNION ALL SELECT 'hidayah.yusof@crabdriver.com' AS email, 'puspakom' AS doc_type, 'assets/samples/drivers/hidayah-yusof-puspakom.jpg' AS file_path, 'puspakom-certificate.jpg' AS original_name, 152478 AS file_size
 UNION ALL SELECT 'hidayah.yusof@crabdriver.com' AS email, 'medical' AS doc_type, 'assets/samples/drivers/hidayah-yusof-medical.jpg' AS file_path, 'medical-report.jpg' AS original_name, 143211 AS file_size
 UNION ALL SELECT 'hidayah.yusof@crabdriver.com' AS email, 'psv' AS doc_type, 'assets/samples/drivers/hidayah-yusof-psv.jpg' AS file_path, 'psv-licence.jpg' AS original_name, 108890 AS file_size
 UNION ALL SELECT 'ong.jun.hao@crabdriver.com' AS email, 'car_front' AS doc_type, 'assets/samples/drivers/ong-jun-hao-car_front.jpg' AS file_path, 'front.jpg' AS original_name, 56531 AS file_size
 UNION ALL SELECT 'ong.jun.hao@crabdriver.com' AS email, 'car_back' AS doc_type, 'assets/samples/drivers/ong-jun-hao-car_back.jpg' AS file_path, 'back.jpg' AS original_name, 54022 AS file_size
 UNION ALL SELECT 'ong.jun.hao@crabdriver.com' AS email, 'car_left' AS doc_type, 'assets/samples/drivers/ong-jun-hao-car_left.jpg' AS file_path, 'left-side.jpg' AS original_name, 58162 AS file_size
 UNION ALL SELECT 'ong.jun.hao@crabdriver.com' AS email, 'car_right' AS doc_type, 'assets/samples/drivers/ong-jun-hao-car_right.jpg' AS file_path, 'right-side.jpg' AS original_name, 58124 AS file_size
 UNION ALL SELECT 'ong.jun.hao@crabdriver.com' AS email, 'puspakom' AS doc_type, 'assets/samples/drivers/ong-jun-hao-puspakom.jpg' AS file_path, 'puspakom-certificate.jpg' AS original_name, 152613 AS file_size
 UNION ALL SELECT 'ong.jun.hao@crabdriver.com' AS email, 'medical' AS doc_type, 'assets/samples/drivers/ong-jun-hao-medical.jpg' AS file_path, 'medical-report.jpg' AS original_name, 142442 AS file_size
 UNION ALL SELECT 'ong.jun.hao@crabdriver.com' AS email, 'psv' AS doc_type, 'assets/samples/drivers/ong-jun-hao-psv.jpg' AS file_path, 'psv-licence.jpg' AS original_name, 108715 AS file_size
 UNION ALL SELECT 'mohd.ridzuan@crabdriver.com' AS email, 'car_front' AS doc_type, 'assets/samples/drivers/mohd-ridzuan-car_front.jpg' AS file_path, 'front.jpg' AS original_name, 46447 AS file_size
 UNION ALL SELECT 'mohd.ridzuan@crabdriver.com' AS email, 'car_back' AS doc_type, 'assets/samples/drivers/mohd-ridzuan-car_back.jpg' AS file_path, 'back.jpg' AS original_name, 48095 AS file_size
 UNION ALL SELECT 'mohd.ridzuan@crabdriver.com' AS email, 'car_left' AS doc_type, 'assets/samples/drivers/mohd-ridzuan-car_left.jpg' AS file_path, 'left-side.jpg' AS original_name, 55154 AS file_size
 UNION ALL SELECT 'mohd.ridzuan@crabdriver.com' AS email, 'car_right' AS doc_type, 'assets/samples/drivers/mohd-ridzuan-car_right.jpg' AS file_path, 'right-side.jpg' AS original_name, 55333 AS file_size
 UNION ALL SELECT 'mohd.ridzuan@crabdriver.com' AS email, 'puspakom' AS doc_type, 'assets/samples/drivers/mohd-ridzuan-puspakom.jpg' AS file_path, 'puspakom-certificate.jpg' AS original_name, 154047 AS file_size
 UNION ALL SELECT 'mohd.ridzuan@crabdriver.com' AS email, 'medical' AS doc_type, 'assets/samples/drivers/mohd-ridzuan-medical.jpg' AS file_path, 'medical-report.jpg' AS original_name, 143021 AS file_size
 UNION ALL SELECT 'mohd.ridzuan@crabdriver.com' AS email, 'psv' AS doc_type, 'assets/samples/drivers/mohd-ridzuan-psv.jpg' AS file_path, 'psv-licence.jpg' AS original_name, 109374 AS file_size
 UNION ALL SELECT 'cheryl.ng@crabdriver.com' AS email, 'car_front' AS doc_type, 'assets/samples/drivers/cheryl-ng-car_front.jpg' AS file_path, 'front.jpg' AS original_name, 56382 AS file_size
 UNION ALL SELECT 'cheryl.ng@crabdriver.com' AS email, 'car_back' AS doc_type, 'assets/samples/drivers/cheryl-ng-car_back.jpg' AS file_path, 'back.jpg' AS original_name, 53989 AS file_size
 UNION ALL SELECT 'cheryl.ng@crabdriver.com' AS email, 'car_left' AS doc_type, 'assets/samples/drivers/cheryl-ng-car_left.jpg' AS file_path, 'left-side.jpg' AS original_name, 57580 AS file_size
 UNION ALL SELECT 'cheryl.ng@crabdriver.com' AS email, 'car_right' AS doc_type, 'assets/samples/drivers/cheryl-ng-car_right.jpg' AS file_path, 'right-side.jpg' AS original_name, 57564 AS file_size
 UNION ALL SELECT 'cheryl.ng@crabdriver.com' AS email, 'puspakom' AS doc_type, 'assets/samples/drivers/cheryl-ng-puspakom.jpg' AS file_path, 'puspakom-certificate.jpg' AS original_name, 152436 AS file_size
 UNION ALL SELECT 'cheryl.ng@crabdriver.com' AS email, 'medical' AS doc_type, 'assets/samples/drivers/cheryl-ng-medical.jpg' AS file_path, 'medical-report.jpg' AS original_name, 142678 AS file_size
 UNION ALL SELECT 'cheryl.ng@crabdriver.com' AS email, 'psv' AS doc_type, 'assets/samples/drivers/cheryl-ng-psv.jpg' AS file_path, 'psv-licence.jpg' AS original_name, 108529 AS file_size
 UNION ALL SELECT 'ganesh.pillay@crabdriver.com' AS email, 'car_front' AS doc_type, 'assets/samples/drivers/ganesh-pillay-car_front.jpg' AS file_path, 'front.jpg' AS original_name, 55357 AS file_size
 UNION ALL SELECT 'ganesh.pillay@crabdriver.com' AS email, 'car_back' AS doc_type, 'assets/samples/drivers/ganesh-pillay-car_back.jpg' AS file_path, 'back.jpg' AS original_name, 51839 AS file_size
 UNION ALL SELECT 'ganesh.pillay@crabdriver.com' AS email, 'car_left' AS doc_type, 'assets/samples/drivers/ganesh-pillay-car_left.jpg' AS file_path, 'left-side.jpg' AS original_name, 56949 AS file_size
 UNION ALL SELECT 'ganesh.pillay@crabdriver.com' AS email, 'car_right' AS doc_type, 'assets/samples/drivers/ganesh-pillay-car_right.jpg' AS file_path, 'right-side.jpg' AS original_name, 56886 AS file_size
 UNION ALL SELECT 'ganesh.pillay@crabdriver.com' AS email, 'puspakom' AS doc_type, 'assets/samples/drivers/ganesh-pillay-puspakom.jpg' AS file_path, 'puspakom-certificate.jpg' AS original_name, 152379 AS file_size
 UNION ALL SELECT 'ganesh.pillay@crabdriver.com' AS email, 'medical' AS doc_type, 'assets/samples/drivers/ganesh-pillay-medical.jpg' AS file_path, 'medical-report.jpg' AS original_name, 142457 AS file_size
 UNION ALL SELECT 'ganesh.pillay@crabdriver.com' AS email, 'psv' AS doc_type, 'assets/samples/drivers/ganesh-pillay-psv.jpg' AS file_path, 'psv-licence.jpg' AS original_name, 108478 AS file_size
) s
JOIN drivers d ON d.email = s.email;

-- -------------------------------------------------------------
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

-- -------------------------------------------------------------
-- Crab's commission on the demo trips (10%, the default rate)
-- -------------------------------------------------------------
UPDATE rides SET commission_rate = 10.00, commission = ROUND(fare * 0.10, 2) WHERE status = 'completed';

-- -------------------------------------------------------------
-- Reviews both ways: when passengers rated their drivers (plus a few comments),
-- and drivers' ratings of their passengers
-- -------------------------------------------------------------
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
