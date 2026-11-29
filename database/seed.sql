-- ============================================================
-- FlameGuard — Synthetic Seed Data
-- Demonstration area: Riau Province, Sumatra, Indonesia
-- ============================================================

USE flameguard;

-- -------------------------------------------------
-- Coordinator accounts  (password = "flameguard123" hashed with bcrypt)
-- -------------------------------------------------
INSERT INTO coordinators (username, password, full_name, email) VALUES
('coordinator1', '$2y$10$eQDN7cqUzNiEU24VnJmHZ.s/W774yQbfOdN2UvId0/KG9Um084X.u', 'Budi Santoso',   'budi@flameguard.local'),
('coordinator2', '$2y$10$eQDN7cqUzNiEU24VnJmHZ.s/W774yQbfOdN2UvId0/KG9Um084X.u', 'Siti Rahayu',    'siti@flameguard.local'),
('admin',        '$2y$10$eQDN7cqUzNiEU24VnJmHZ.s/W774yQbfOdN2UvId0/KG9Um084X.u', 'Admin Utama',    'admin@flameguard.local');

-- -------------------------------------------------
-- Three community posts around Bengkalis, Riau
-- -------------------------------------------------
INSERT INTO community_posts (name, latitude, longitude, address) VALUES
('Posko Desa Teluk Meranti',  1.3425000, 102.5680000, 'Jl. Merdeka No. 12, Desa Teluk Meranti, Bengkalis, Riau'),
('Posko Desa Sungai Pakning', 1.3780000, 102.1370000, 'Jl. Pahlawan No. 5, Desa Sungai Pakning, Bengkalis, Riau'),
('Posko Desa Duri',           1.6150000, 101.4330000, 'Jl. Durian No. 8, Kelurahan Duri, Bengkalis, Riau');

-- -------------------------------------------------
-- Equipment stock per post
-- -------------------------------------------------
-- Post 1: Teluk Meranti
INSERT INTO equipment (post_id, item_name, quantity) VALUES
(1, 'Pompa Air Portable',   3),
(1, 'Selang Pemadam 20m',   5),
(1, 'Cangkul',             10),
(1, 'Masker N95',           50),
(1, 'Tangki Air 200L',      2),
(1, 'Walkie-Talkie',        4);

-- Post 2: Sungai Pakning
INSERT INTO equipment (post_id, item_name, quantity) VALUES
(2, 'Pompa Air Portable',   2),
(2, 'Selang Pemadam 20m',   4),
(2, 'Cangkul',              8),
(2, 'Masker N95',           40),
(2, 'Tangki Air 200L',      1),
(2, 'Walkie-Talkie',        3);

-- Post 3: Duri
INSERT INTO equipment (post_id, item_name, quantity) VALUES
(3, 'Pompa Air Portable',   4),
(3, 'Selang Pemadam 20m',   6),
(3, 'Cangkul',             12),
(3, 'Masker N95',           60),
(3, 'Tangki Air 200L',      3),
(3, 'Walkie-Talkie',        5);

-- -------------------------------------------------
-- Sample fire reports (synthetic)
-- -------------------------------------------------
INSERT INTO fire_reports (reporter_name, reporter_phone, latitude, longitude, severity, description, status, nearest_post_id, distance_km, created_at) VALUES
('Pak Ahmad',     '081234567890', 1.3450000, 102.5700000, 'high',     'Kebakaran lahan gambut di belakang kebun sawit. Asap tebal.', 'verified', 1, 0.356, '2026-11-28 14:30:00'),
('Ibu Marlina',   '081298765432', 1.3500000, 102.5600000, 'medium',   'Api kecil di semak pinggir jalan dekat parit.', 'handled', 1, 1.219, '2026-11-28 15:45:00'),
('Rudi Hartono',  '085312345678', 1.3800000, 102.1400000, 'critical', 'Api besar menjalar ke arah permukiman. Butuh bantuan segera!', 'verified', 2, 0.401, '2026-11-29 08:15:00'),
('Dewi Lestari',  '087654321098', 1.3750000, 102.1300000, 'low',      'Bekas pembakaran lahan, masih ada bara.', 'resolved', 2, 0.847, '2026-11-27 10:00:00'),
('Pak Sugianto',  '081345678901', 1.6200000, 101.4350000, 'medium',   'Asap terlihat dari arah hutan karet. Belum terlihat api.', 'pending', 3, 0.599, '2026-11-29 11:30:00'),
('Ani Wulandari', '089876543210', 1.3400000, 102.5650000, 'high',     'Api di lahan kosong dekat sekolah. Sudah disiram tapi menyala lagi.', 'pending', 1, 0.434, '2026-11-29 13:00:00'),
('Herman Siregar', NULL,          1.6100000, 101.4280000, 'medium',   'Titik api kecil di tepi sawah. Warga sudah coba padamkan.', 'false', 3, 0.786, '2026-11-26 16:20:00');

-- -------------------------------------------------
-- Sample dispatched equipment
-- -------------------------------------------------
INSERT INTO dispatched_equipment (report_id, post_id, equipment_id, quantity_sent, dispatched_by) VALUES
(1, 1, 1, 1, 1),   -- 1 Pompa Air to report 1
(1, 1, 2, 2, 1),   -- 2 Selang to report 1
(1, 1, 4, 10, 1),  -- 10 Masker to report 1
(3, 2, 7, 2, 2),   -- 2 Pompa Air to report 3
(3, 2, 8, 3, 2),   -- 3 Selang to report 3
(3, 2, 10, 20, 2); -- 20 Masker to report 3
