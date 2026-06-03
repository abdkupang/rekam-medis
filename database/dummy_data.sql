-- ============================================================
-- DUMMY DATA - Sistem Rekam Medis (VERSI BERSIH)
-- Sesuai kondisi database aktual (2026-05-25)
-- Password semua akun: "password"
-- ============================================================
-- Kondisi existing:
--   pasien      : max id=7  (Abdillah Mukhair Ismail)
--   dokter      : max id=6  (semua sudah ada)
--   staff       : max id=4  (semua sudah ada)
--   users       : max id=12 (admin id=1, dokter id=10, pasien id=12)
--   rekam_medis : kosong
--   resep       : kosong
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- 1. TAMBAH USER untuk dokter-dokter yang sudah ada tapi belum punya akun
--    (id=10 sudah untuk dokter id=1, sisanya belum ada)
-- ============================================================
INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `id_referensi`, `status`, `verification_token`, `verification_sent_at`, `reset_token`, `reset_token_expiry`, `reset_requested_at`, `created_at`) VALUES
(13, 'dr.siti',   'siti.rahmawati@klinik.id',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'dokter', 2, 1, NULL, NULL, NULL, NULL, NULL, '2026-04-03 08:00:00'),
(14, 'dr.budi',   'budi.santoso@klinik.id',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'dokter', 3, 1, NULL, NULL, NULL, NULL, NULL, '2026-04-03 08:05:00'),
(15, 'dr.maya',   'maya.lestari@klinik.id',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'dokter', 4, 1, NULL, NULL, NULL, NULL, NULL, '2026-04-03 08:10:00'),
(16, 'dr.hendra', 'hendra.wijaya@klinik.id',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'dokter', 5, 1, NULL, NULL, NULL, NULL, NULL, '2026-04-03 08:15:00');

-- ============================================================
-- 2. TAMBAH DATA PASIEN BARU (mulai id=8)
-- ============================================================
INSERT INTO `pasien` (`id`, `nik`, `nama`, `jenis_kelamin`, `tanggal_lahir`, `alamat`, `no_telepon`, `created_at`) VALUES
(8,  '7371041505900001', 'Budi Setiawan',         'Laki-laki', '1990-05-15', 'Jl. Sudirman No. 12, Makassar',        '082111222333', '2026-04-03 09:10:00'),
(9,  '7371024504850002', 'Sari Dewi Anggraeni',   'Perempuan', '1985-04-25', 'Jl. Urip Sumoharjo No. 45, Makassar', '082222333444', '2026-04-03 09:20:00'),
(10, '7371031203750003', 'Hasan Basri',           'Laki-laki', '1975-03-12', 'Jl. AP Pettarani No. 78, Makassar',   '082333444555', '2026-04-03 09:30:00'),
(11, '7371062808920004', 'Nur Aisyah',            'Perempuan', '1992-08-28', 'Jl. Veteran No. 33, Makassar',        '082444555666', '2026-04-03 09:40:00'),
(12, '7371050907680005', 'Agus Salim',            'Laki-laki', '1968-07-09', 'Jl. Sam Ratulangi No. 21, Makassar',  '082555666777', '2026-04-03 09:50:00'),
(13, '7371071501980006', 'Fitri Handayani',       'Perempuan', '1998-01-15', 'Jl. Bandang No. 56, Makassar',        '082666777888', '2026-04-03 10:00:00'),
(14, '7371041010820007', 'Rahmat Hidayat',        'Laki-laki', '1982-10-10', 'Jl. Poros Malino KM 5, Makassar',     '082777888999', '2026-04-03 10:10:00'),
(15, '7371032502950008', 'Yuliana Putri',         'Perempuan', '1995-02-25', 'Jl. Pengayoman No. 9, Makassar',      '082888999000', '2026-04-03 10:20:00'),
(16, '7371050305880009', 'Muhammad Iqbal',        'Laki-laki', '1988-05-03', 'Jl. Hertasning No. 17, Makassar',     '082999000111', '2026-04-03 10:30:00'),
(17, '7371062207010010', 'Rina Marlina',          'Perempuan', '2001-07-22', 'Jl. Tamalate No. 88, Makassar',       '083000111222', '2026-04-03 10:40:00');

-- ============================================================
-- 3. TAMBAH DATA PASIEN_DETAIL
-- ============================================================
INSERT INTO `pasien_detail` (`id_pasien`, `golongan_darah`, `tinggi_badan`, `berat_badan`, `riwayat_alergi`) VALUES
(8,  'O',              172, 68,  NULL),
(9,  'A',              158, 55,  'Alergi Penisilin'),
(10, 'B',              168, 80,  'Alergi debu'),
(11, 'AB',             160, 52,  NULL),
(12, 'O',              165, 90,  'Alergi seafood'),
(13, 'A',              155, 48,  NULL),
(14, 'B',              170, 75,  'Alergi Sulfa'),
(15, 'O',              162, 58,  NULL),
(16, 'AB',             175, 73,  'Alergi Aspirin'),
(17, 'Tidak Diketahui',157, 50,  NULL);

-- ============================================================
-- 4. TAMBAH AKUN USERS untuk pasien baru (id mulai 17)
-- ============================================================
INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `id_referensi`, `status`, `verification_token`, `verification_sent_at`, `reset_token`, `reset_token_expiry`, `reset_requested_at`, `created_at`) VALUES
(17, 'budi.s',     'budi.setiawan@email.com',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pasien', 8,  1, NULL, NULL, NULL, NULL, NULL, '2026-04-03 09:10:00'),
(18, 'sari.d',     'sari.dewi@email.com',         '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pasien', 9,  1, NULL, NULL, NULL, NULL, NULL, '2026-04-03 09:20:00'),
(19, 'hasan.b',    'hasan.basri@email.com',       '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pasien', 10, 1, NULL, NULL, NULL, NULL, NULL, '2026-04-03 09:30:00'),
(20, 'nur.a',      'nur.aisyah@email.com',        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pasien', 11, 1, NULL, NULL, NULL, NULL, NULL, '2026-04-03 09:40:00'),
(21, 'agus.s',     'agus.salim@email.com',        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pasien', 12, 1, NULL, NULL, NULL, NULL, NULL, '2026-04-03 09:50:00'),
(22, 'fitri.h',    'fitri.handayani@email.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pasien', 13, 1, NULL, NULL, NULL, NULL, NULL, '2026-04-03 10:00:00'),
(23, 'rahmat.h',   'rahmat.hidayat@email.com',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pasien', 14, 1, NULL, NULL, NULL, NULL, NULL, '2026-04-03 10:10:00'),
(24, 'yuliana.p',  'yuliana.putri@email.com',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pasien', 15, 1, NULL, NULL, NULL, NULL, NULL, '2026-04-03 10:20:00'),
(25, 'muhammad.i', 'muhammad.iqbal@email.com',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pasien', 16, 1, NULL, NULL, NULL, NULL, NULL, '2026-04-03 10:30:00'),
(26, 'rina.m',     'rina.marlina@email.com',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pasien', 17, 1, NULL, NULL, NULL, NULL, NULL, '2026-04-03 10:40:00');

-- ============================================================
-- 5. TAMBAH DATA REKAM MEDIS (rekam_medis kosong, mulai id=1)
-- ============================================================
INSERT INTO `rekam_medis` (`id`, `no_rm`, `id_pasien`, `id_dokter`, `tanggal_pemeriksaan`, `keluhan`, `diagnosa`, `tindakan`, `keterangan`, `created_at`) VALUES
-- Pasien: Abdillah (id=7) - pasien lama
(1,  'RM-202604-0001', 7,  1, '2026-04-05', 'Nyeri kepala berdenyut sebelah kanan, mual, sensitif terhadap cahaya', 'Migrain', 'Pemberian analgesik dan antiemetik', 'Identifikasi dan hindari pemicu migrain', '2026-04-05 08:30:00'),
-- Pasien: Budi Setiawan (id=8)
(2,  'RM-202604-0002', 8,  1, '2026-04-05', 'Demam tinggi sudah 3 hari, batuk berdahak, dan pilek', 'ISPA (Infeksi Saluran Pernapasan Atas)', 'Pemberian obat antipiretik dan ekspektoran, anjuran istirahat', 'Kontrol kembali jika demam tidak turun dalam 3 hari', '2026-04-05 09:00:00'),
-- Pasien: Sari Dewi (id=9)
(3,  'RM-202604-0003', 9,  2, '2026-04-05', 'Nyeri perut bagian atas, mual, tidak nafsu makan sejak 2 hari', 'Gastritis Akut', 'Pemberian antasida dan inhibitor pompa proton', 'Hindari makanan pedas dan asam', '2026-04-05 09:30:00'),
-- Pasien: Hasan Basri (id=10) ke dr. Hendra Jantung
(4,  'RM-202604-0004', 10, 5, '2026-04-06', 'Nyeri dada sebelah kiri, sesak nafas saat beraktivitas, mudah lelah', 'Penyakit Jantung Koroner (PJK)', 'EKG, pemberian antiplatelet dan beta-bloker', 'Rujuk ke RS untuk pemeriksaan lebih lanjut', '2026-04-06 10:00:00'),
-- Pasien: Nur Aisyah (id=11) ke dr. Siti
(5,  'RM-202604-0005', 11, 2, '2026-04-07', 'Gula darah tinggi, sering haus dan buang air kecil, lemas', 'Diabetes Mellitus Tipe 2', 'Pemberian metformin, edukasi diet diabetes', 'Monitor gula darah secara rutin', '2026-04-07 09:30:00'),
-- Pasien: Agus Salim (id=12) ke dr. Siti
(6,  'RM-202604-0006', 12, 2, '2026-04-07', 'Tekanan darah tinggi, pusing dan sakit kepala di belakang leher', 'Hipertensi Grade II', 'Pemberian amlodipine dan captopril, edukasi pola hidup sehat', 'Kurangi konsumsi garam, kontrol tiap 2 minggu', '2026-04-07 10:15:00'),
-- Pasien: Fitri Handayani (id=13)
(7,  'RM-202604-0007', 13, 1, '2026-04-08', 'Gatal-gatal di kulit, kemerahan, berair setelah makan udang', 'Urtikaria (Alergi Makanan)', 'Pemberian antihistamin dan kortikosteroid topikal', 'Hindari makanan pemicu alergi', '2026-04-08 11:00:00'),
-- Pasien: Rahmat Hidayat (id=14)
(8,  'RM-202604-0008', 14, 1, '2026-04-09', 'Nyeri punggung bawah, menjalar ke kaki kanan, susah berdiri lama', 'Low Back Pain (LBP)', 'Pemberian analgesik dan muscle relaxant, fisioterapi', 'Kompres hangat, istirahat cukup', '2026-04-09 09:00:00'),
-- Pasien: Yuliana Putri (id=15) ke dr. Maya kandungan
(9,  'RM-202604-0009', 15, 4, '2026-04-10', 'Nyeri haid yang sangat hebat, perut kembung, mual', 'Dismenore Primer', 'Pemberian asam mefenamat dan antispasmodik', 'Kompres hangat di perut', '2026-04-10 08:00:00'),
-- Pasien: Muhammad Iqbal (id=16)
(10, 'RM-202604-0010', 16, 1, '2026-04-10', 'Batuk kering sudah 2 minggu, tidak disertai demam, lebih parah di malam hari', 'Bronkitis Kronis', 'Pemberian bronkodilator dan ekspektoran', 'Hindari paparan asap dan debu', '2026-04-10 09:30:00'),
-- Pasien: Rina Marlina (id=17)
(11, 'RM-202604-0011', 17, 2, '2026-04-11', 'Lemas, pucat, mudah pusing, jantung berdebar', 'Anemia Defisiensi Besi', 'Pemberian suplemen zat besi dan vitamin C', 'Konsumsi makanan kaya zat besi', '2026-04-11 10:00:00'),
-- Kunjungan ke-2: Budi Setiawan (id=8)
(12, 'RM-202604-0012', 8,  1, '2026-04-12', 'Demam sudah turun, namun batuk masih ada dan tenggorokan masih sakit', 'ISPA - Follow Up', 'Melanjutkan terapi batuk, tambah obat antinyeri tenggorokan', 'Kontrol 1 minggu lagi jika batuk tidak membaik', '2026-04-12 09:00:00'),
-- Kunjungan ke-2: Agus Salim (id=12) - ke dr. Hendra
(13, 'RM-202604-0013', 12, 5, '2026-04-14', 'Sesak nafas mendadak saat istirahat, kaki bengkak', 'Gagal Jantung Kongestif (CHF)', 'EKG dan echo jantung, pemberian diuretik dan ACE inhibitor', 'Batasi cairan, pantau berat badan harian', '2026-04-14 14:00:00'),
-- Kunjungan ke-2: Nur Aisyah (id=11)
(14, 'RM-202604-0014', 11, 2, '2026-04-15', 'Luka di kaki tidak kunjung sembuh sudah 2 minggu, kemerahan di sekitar luka', 'Ulkus Diabetikum Grade I', 'Perawatan luka, pemberian antibiotik, optimasi kadar gula darah', 'Kontrol gula darah ketat, jaga kebersihan luka', '2026-04-15 09:00:00'),
-- Kunjungan ke-2: Hasan Basri (id=10)
(15, 'RM-202604-0015', 10, 5, '2026-04-16', 'Kontrol jantung, keluhan nyeri dada berkurang, tidak ada sesak', 'PJK - Follow Up Stabil', 'Melanjutkan obat jantung, EKG ulang', 'Pertahankan pola hidup sehat', '2026-04-16 10:30:00'),
-- Kunjungan ke-2: Sari Dewi (id=9)
(16, 'RM-202604-0016', 9,  2, '2026-04-17', 'Perut masih kadang terasa perih, terutama saat telat makan, mual sudah berkurang', 'Gastritis Kronis', 'Lanjut terapi, tambah sucralfate', 'Makan tepat waktu, hindari kafein', '2026-04-17 11:00:00'),
-- Kunjungan ke-2: Fitri Handayani (id=13)
(17, 'RM-202604-0017', 13, 1, '2026-04-19', 'Gatal sudah berkurang, muncul kemerahan baru di lengan', 'Dermatitis Atopik', 'Pemberian kortikosteroid topikal dan emolien', 'Gunakan pelembap, hindari sabun keras', '2026-04-19 10:00:00'),
-- Kunjungan ke-2: Rahmat Hidayat (id=14)
(18, 'RM-202604-0018', 14, 1, '2026-04-21', 'Nyeri punggung sudah berkurang 50%, masih terasa saat membungkuk', 'LBP - Follow Up', 'Lanjut fisioterapi, kurangi dosis analgesik', 'Latihan peregangan ringan setiap pagi', '2026-04-21 09:30:00'),
-- Kunjungan ke-2: Yuliana Putri (id=15)
(19, 'RM-202604-0019', 15, 4, '2026-04-22', 'Haid tidak teratur, sering terlambat hingga 2 minggu, kram perut', 'Sindrom Ovarium Polikistik (PCOS)', 'USG transvaginal, pemeriksaan hormon, edukasi PCOS', 'Jaga berat badan ideal, kelola stress', '2026-04-22 08:30:00'),
-- Kunjungan ke-2: Muhammad Iqbal (id=16)
(20, 'RM-202604-0020', 16, 1, '2026-04-24', 'Batuk berkurang, dahak sudah tidak ada, masih sedikit sesak di pagi hari', 'Bronkitis Kronis - Follow Up', 'Lanjut bronkodilator inhalasi, kurangi dosis', 'Terus hindari asap rokok dan polusi', '2026-04-24 09:00:00'),
-- Kunjungan ke-3: Budi Setiawan (id=8)
(21, 'RM-202604-0021', 8,  2, '2026-04-25', 'Badan lemas, mual sejak 2 hari, tinja berwarna gelap', 'Dispepsia dengan kemungkinan Gastritis', 'Pemberian antasida, inhibitor pompa proton, dan antiemetik', 'Puasa dari makanan berat 12 jam, banyak minum air', '2026-04-25 10:00:00'),
-- Kunjungan ke-2: Rina Marlina (id=17)
(22, 'RM-202604-0022', 17, 2, '2026-04-28', 'Lemas sudah berkurang, namun masih pucat, detak jantung masih sering berdebar', 'Anemia Defisiensi Besi - Follow Up', 'Lanjut suplemen besi, cek Hb ulang', 'Pertahankan asupan makanan bergizi', '2026-04-28 10:30:00'),
-- Kunjungan ke-3: Agus Salim (id=12)
(23, 'RM-202604-0023', 12, 2, '2026-04-29', 'Tekanan darah terkontrol di 140/90, masih kadang pusing ringan', 'Hipertensi Grade II - Follow Up', 'Lanjut obat antihipertensi, edukasi monitoring TD', 'Monitor tekanan darah harian di rumah', '2026-04-29 09:00:00'),
-- Bulan Mei - berbagai kunjungan
(24, 'RM-202605-0024', 11, 2, '2026-05-02', 'Luka di kaki membaik, gula darah terkontrol 130 mg/dL', 'Ulkus Diabetikum - Membaik', 'Lanjut perawatan luka dan metformin', 'Pertahankan diet dan olahraga ringan', '2026-05-02 09:30:00'),
(25, 'RM-202605-0025', 8,  1, '2026-05-08', 'Hidung tersumbat, bersin-bersin terus, mata berair saat musim hujan', 'Rinitis Alergi', 'Pemberian antihistamin dan dekongestan nasal spray', 'Hindari paparan debu dan serbuk sari', '2026-05-08 08:30:00'),
(26, 'RM-202605-0026', 9,  2, '2026-05-10', 'Nyeri sendi lutut kiri, kaku di pagi hari lebih dari 1 jam', 'Osteoartritis Lutut Awal', 'Pemberian NSAID, fisioterapi, suplemen glucosamine', 'Jaga berat badan, hindari olahraga berat', '2026-05-10 10:00:00'),
(27, 'RM-202605-0027', 10, 5, '2026-05-12', 'Kontrol rutin jantung, tidak ada keluhan baru', 'PJK - Stabil, Kontrol Rutin', 'EKG, pertahankan obat', 'Konsisten minum obat', '2026-05-12 11:00:00'),
(28, 'RM-202605-0028', 14, 1, '2026-05-14', 'Batuk pilek, demam ringan 37.8 derajat, tenggorokan gatal', 'Common Cold (Pilek Biasa)', 'Simtomatik: antipiretik, dekongestan, vitamin C', 'Istirahat cukup dan banyak minum', '2026-05-14 08:00:00'),
(29, 'RM-202605-0029', 15, 4, '2026-05-16', 'Kontrol bulanan PCOS, tidak ada keluhan tambahan, siklus haid masih belum teratur', 'PCOS - Follow Up Bulanan', 'Monitoring hormon, edukasi pola hidup', 'Olahraga rutin dan diet rendah karbohidrat', '2026-05-16 09:00:00'),
(30, 'RM-202605-0030', 16, 1, '2026-05-19', 'Sesak nafas ringan kambuh, batuk muncul lagi setelah terpapar asap knalpot', 'Bronkitis Akut Eksaserbasi', 'Nebulisasi, antiinflamasi, antibiotik', 'Pakai masker di luar ruangan', '2026-05-19 10:30:00'),
(31, 'RM-202605-0031', 13, 2, '2026-05-20', 'Pusing berputar (vertigo), mual, tidak bisa berdiri tegak', 'Vertigo Paroksismal Jinak (BPPV)', 'Manuver Epley, pemberian betahistin', 'Hindari gerakan kepala mendadak', '2026-05-20 09:00:00'),
(32, 'RM-202605-0032', 17, 2, '2026-05-21', 'Kontrol anemia, sudah lebih berenergi, tidak pusing, muka sudah tidak terlalu pucat', 'Anemia - Membaik Signifikan', 'Cek Hb: 11.2 g/dL (normal). Hentikan suplemen besi, lanjut vitamin', 'Pertahankan pola makan bergizi seimbang', '2026-05-21 10:00:00'),
(33, 'RM-202605-0033', 12, 5, '2026-05-22', 'Kaki sudah tidak bengkak, sesak nafas membaik', 'CHF - Terkontrol', 'Lanjut diuretik, kurangi dosis', 'Pantau berat badan, batasi cairan 1.5L/hari', '2026-05-22 14:00:00'),
(34, 'RM-202605-0034', 7,  1, '2026-05-24', 'Demam 3 hari, batuk, pilek, nyeri otot seluruh tubuh', 'Influenza', 'Antipiretik, antiviral, istirahat total', 'Banyak minum air putih, makan bergizi', '2026-05-24 08:00:00');

-- ============================================================
-- 6. TAMBAH DATA RESEP
-- ============================================================
INSERT INTO `resep` (`id`, `id_rekam_medis`, `id_obat`, `nama_obat`, `dosis`, `aturan_pakai`, `jumlah`, `keterangan`, `status`, `diklaim_oleh`, `created_at`) VALUES
-- RM 1 (Migrain - Abdillah)
(1,  1,  10, 'Ibuprofen 400mg (Tablet)',               '400mg', '3x1 saat nyeri, maks 3 hari',          9,  'Minum segera saat migrain muncul',     'diklaim', 1, '2026-04-05 08:45:00'),
(2,  1,  1,  'Paracetamol 500mg (Tablet)',             '500mg', '3x1 setelah makan jika perlu',         9,  'Cadangan jika ibuprofen tidak cocok',  'diklaim', 1, '2026-04-05 08:46:00'),
-- RM 2 (ISPA - Budi Setiawan)
(3,  2,  1,  'Paracetamol 500mg (Tablet)',             '500mg', '3x1 setelah makan',                   10,  'Untuk demam',                         'diklaim', 1, '2026-04-05 09:15:00'),
(4,  2,  3,  'Ambroxol 30mg (Tablet)',                 '30mg',  '3x1 setelah makan',                   10,  'Untuk batuk berdahak',                'diklaim', 1, '2026-04-05 09:16:00'),
(5,  2,  14, 'Vitamin C 50mg (Tablet)',                '50mg',  '1x1 setelah makan',                   10,  'Suplemen imun',                       'diklaim', 1, '2026-04-05 09:17:00'),
-- RM 3 (Gastritis - Sari Dewi)
(6,  3,  5,  'Antasida Doen (Tablet)',                 '1 tab', '3x1 sebelum makan',                   15,  'Minum 30 menit sebelum makan',        'diklaim', 2, '2026-04-05 09:45:00'),
(7,  3,  4,  'Omeprazole 20mg (Kapsul)',               '20mg',  '1x1 sebelum makan pagi',              10,  'Diminum tiap pagi',                   'diklaim', 2, '2026-04-05 09:46:00'),
-- RM 4 (PJK - Hasan Basri)
(8,  4,  6,  'Amlodipine 5mg (Tablet)',                '5mg',   '1x1 pagi hari',                       30,  'Jangan dihentikan tiba-tiba',         'diklaim', 5, '2026-04-06 10:15:00'),
(9,  4,  10, 'Ibuprofen 400mg (Tablet)',               '400mg', '3x1 setelah makan jika nyeri dada',   10,  'Untuk nyeri ringan',                  'diklaim', 5, '2026-04-06 10:16:00'),
-- RM 5 (Diabetes - Nur Aisyah)
(10, 5,  9,  'Metformin 500mg (Tablet)',               '500mg', '2x1 saat makan pagi dan malam',       30,  'Selalu diminum bersama makanan',      'diklaim', 2, '2026-04-07 09:45:00'),
(11, 5,  13, 'Vitamin B Complex (Tablet)',             '1 tab', '1x1 setelah makan',                   30,  'Suplemen saraf',                      'diklaim', 2, '2026-04-07 09:46:00'),
-- RM 6 (Hipertensi - Agus Salim)
(12, 6,  6,  'Amlodipine 5mg (Tablet)',                '5mg',   '1x1 pagi hari',                       30,  'Obat tekanan darah',                  'diklaim', 2, '2026-04-07 10:30:00'),
(13, 6,  7,  'Captopril 12.5mg (Tablet)',              '12.5mg','2x1 pagi dan sore',                   30,  'Minum 1 jam sebelum makan',           'diklaim', 2, '2026-04-07 10:31:00'),
-- RM 7 (Urtikaria - Fitri Handayani)
(14, 7,  8,  'Cetirizine 10mg (Tablet)',               '10mg',  '1x1 malam hari',                      10,  'Antihistamin',                        'diklaim', 1, '2026-04-08 11:15:00'),
(15, 7,  11, 'Dexamethasone 0.5mg (Tablet)',           '0.5mg', '1x1 pagi hari',                        5,  'Gunakan max 5 hari',                  'diklaim', 1, '2026-04-08 11:16:00'),
-- RM 8 (LBP - Rahmat Hidayat)
(16, 8,  10, 'Ibuprofen 400mg (Tablet)',               '400mg', '3x1 setelah makan',                   15,  'Jangan diminum saat perut kosong',    'diklaim', 1, '2026-04-09 09:15:00'),
(17, 8,  17, 'Asam Mefenamat 500mg (Tablet)',          '500mg', '3x1 setelah makan',                   10,  'Anti nyeri punggung',                 'diklaim', 1, '2026-04-09 09:16:00'),
-- RM 9 (Dismenore - Yuliana Putri)
(18, 9,  17, 'Asam Mefenamat 500mg (Tablet)',          '500mg', '3x1 saat nyeri, maks 3 hari',          9,  'Mulai minum saat haid dimulai',       'diklaim', 4, '2026-04-10 08:15:00'),
(19, 9,  1,  'Paracetamol 500mg (Tablet)',             '500mg', '3x1 jika perlu',                      10,  'Cadangan jika nyeri ringan',          'diklaim', 4, '2026-04-10 08:16:00'),
-- RM 10 (Bronkitis - Muhammad Iqbal)
(20, 10, 15, 'Salbutamol Inhaler 100mcg (Inhaler)',   '2 puff', '3-4x sehari saat sesak',               1,  'Kocok sebelum digunakan',            'diklaim', 1, '2026-04-10 09:45:00'),
(21, 10, 3,  'Ambroxol 30mg (Tablet)',                 '30mg',  '3x1 setelah makan',                   10,  'Ekspektoran',                         'diklaim', 1, '2026-04-10 09:46:00'),
-- RM 11 (Anemia - Rina Marlina)
(22, 11, 13, 'Vitamin B Complex (Tablet)',             '1 tab', '1x1 setelah makan',                   30,  'Suplemen darah',                      'diklaim', 2, '2026-04-11 10:15:00'),
(23, 11, 14, 'Vitamin C 50mg (Tablet)',                '50mg',  '1x1 setelah makan',                   30,  'Membantu penyerapan zat besi',        'diklaim', 2, '2026-04-11 10:16:00'),
-- RM 12 (ISPA FU - Budi)
(24, 12, 3,  'Ambroxol 30mg (Tablet)',                 '30mg',  '3x1 setelah makan',                   10,  'Lanjut obat batuk',                   'diklaim', 1, '2026-04-12 09:15:00'),
(25, 12, 17, 'Asam Mefenamat 500mg (Tablet)',          '500mg', '3x1 setelah makan jika perlu',         6,  'Untuk sakit tenggorokan',             'diklaim', 1, '2026-04-12 09:16:00'),
-- RM 13 (CHF - Agus Salim)
(26, 13, 6,  'Amlodipine 5mg (Tablet)',                '5mg',   '1x1 pagi hari',                       30,  'Lanjut obat jantung',                 'diklaim', 5, '2026-04-14 14:15:00'),
-- RM 14 (Ulkus Diabetikum - Nur Aisyah)
(27, 14, 9,  'Metformin 500mg (Tablet)',               '500mg', '2x1 saat makan',                      30,  'Optimasi gula darah',                 'diklaim', 2, '2026-04-15 09:15:00'),
(28, 14, 19, 'Ciprofloxacin 500mg (Tablet)',           '500mg', '2x1 selama 7 hari',                   14,  'Antibiotik untuk luka',               'diklaim', 2, '2026-04-15 09:16:00'),
(29, 14, 20, 'Betadine 30ml (Cairan)',                 '-',     'Oleskan pada luka 2x sehari',          1,  'Untuk perawatan luka',                'diklaim', 2, '2026-04-15 09:17:00'),
-- RM 16 (Gastritis FU - Sari Dewi)
(30, 16, 4,  'Omeprazole 20mg (Kapsul)',               '20mg',  '1x1 pagi sebelum makan',              14,  'Lanjut 2 minggu',                     'diklaim', 2, '2026-04-17 11:15:00'),
-- RM 17 (Dermatitis - Fitri)
(31, 17, 8,  'Cetirizine 10mg (Tablet)',               '10mg',  '1x1 malam hari',                      10,  'Antihistamin',                        'diklaim', 1, '2026-04-19 10:15:00'),
-- RM 20 (Bronkitis FU - Muhammad Iqbal)
(32, 20, 15, 'Salbutamol Inhaler 100mcg (Inhaler)',   '2 puff', '2x sehari (preventif)',                1,  'Lanjut inhaler dosis lebih rendah',  'diklaim', 1, '2026-04-24 09:15:00'),
-- RM 21 (Dispepsia - Budi)
(33, 21, 5,  'Antasida Doen (Tablet)',                 '1 tab', '3x1 sebelum makan',                   15,  'Kunyah sebelum ditelan',              'diklaim', 2, '2026-04-25 10:15:00'),
(34, 21, 4,  'Omeprazole 20mg (Kapsul)',               '20mg',  '1x1 pagi sebelum makan',              14,  'Lanjut 2 minggu',                     'diklaim', 2, '2026-04-25 10:16:00'),
-- RM 22 (Anemia FU - Rina)
(35, 22, 13, 'Vitamin B Complex (Tablet)',             '1 tab', '1x1 setelah makan',                   30,  'Lanjut suplemen darah',               'diklaim', 2, '2026-04-28 10:45:00'),
-- RM 25 (Rinitis Alergi - Budi)
(36, 25, 8,  'Cetirizine 10mg (Tablet)',               '10mg',  '1x1 malam hari',                      10,  'Antihistamin',                        'diklaim', 1, '2026-05-08 08:45:00'),
-- RM 26 (Osteoartritis - Sari Dewi)
(37, 26, 10, 'Ibuprofen 400mg (Tablet)',               '400mg', '3x1 setelah makan',                   20,  'Anti inflamasi sendi',                'diklaim', 2, '2026-05-10 10:15:00'),
-- RM 28 (Common Cold - Rahmat)
(38, 28, 1,  'Paracetamol 500mg (Tablet)',             '500mg', '3x1 setelah makan',                   10,  'Untuk demam ringan',                  'diklaim', 1, '2026-05-14 08:15:00'),
(39, 28, 14, 'Vitamin C 50mg (Tablet)',                '50mg',  '1x1 setelah makan',                   10,  'Vitamin imun',                        'diklaim', 1, '2026-05-14 08:16:00'),
-- RM 30 (Bronkitis Eksaserbasi - Iqbal) - BELUM DIKLAIM
(40, 30, 15, 'Salbutamol Inhaler 100mcg (Inhaler)',   '2 puff', '3-4x sehari saat sesak',               1,  'Gunakan saat sesak',                  'aktif',   NULL, '2026-05-19 10:45:00'),
(41, 30, 2,  'Amoxicillin 500mg (Kapsul)',             '500mg', '3x1 selama 5 hari',                   15,  'Antibiotik',                          'aktif',   NULL, '2026-05-19 10:46:00'),
-- RM 31 (Vertigo - Fitri) - BELUM DIKLAIM
(42, 31, 1,  'Paracetamol 500mg (Tablet)',             '500mg', '3x1 jika nyeri kepala',               10,  'Pereda nyeri kepala',                 'aktif',   NULL, '2026-05-20 09:15:00'),
-- RM 33 (CHF Terkontrol - Agus) - BELUM DIKLAIM
(43, 33, 6,  'Amlodipine 5mg (Tablet)',                '5mg',   '1x1 pagi hari',                       30,  'Lanjut obat jantung',                 'aktif',   NULL, '2026-05-22 14:15:00'),
-- RM 34 (Influenza - Abdillah) - BELUM DIKLAIM
(44, 34, 1,  'Paracetamol 500mg (Tablet)',             '500mg', '3x1 setelah makan',                   10,  'Penurun demam',                       'aktif',   NULL, '2026-05-24 08:15:00'),
(45, 34, 8,  'Cetirizine 10mg (Tablet)',               '10mg',  '1x1 malam hari',                      10,  'Untuk gejala flu',                    'aktif',   NULL, '2026-05-24 08:16:00'),
(46, 34, 3,  'Ambroxol 30mg (Tablet)',                 '30mg',  '3x1 setelah makan',                   10,  'Untuk batuk',                         'aktif',   NULL, '2026-05-24 08:17:00');

-- ============================================================
-- Update AUTO_INCREMENT
-- ============================================================
ALTER TABLE `pasien`      AUTO_INCREMENT = 18;
ALTER TABLE `users`       AUTO_INCREMENT = 27;
ALTER TABLE `rekam_medis` AUTO_INCREMENT = 35;
ALTER TABLE `resep`       AUTO_INCREMENT = 47;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- RINGKASAN DATA DUMMY (sesuai kondisi DB aktual):
-- - Pasien Baru     : 10 pasien (id 8-17)
-- - Pasien_Detail   : 10 data baru (id_pasien 8-17)
-- - Users Baru      : 4 akun dokter + 10 akun pasien = 14 akun
-- - Rekam Medis     : 34 data (id 1-34)
-- - Resep           : 46 data (id 1-46)
--   (resep aktif/belum diklaim: id 40-46)
--
-- PASSWORD SEMUA AKUN: "password"
-- Akun dokter: dr.siti, dr.budi, dr.maya, dr.hendra
-- Akun pasien: budi.s, sari.d, hasan.b, nur.a, agus.s,
--              fitri.h, rahmat.h, yuliana.p, muhammad.i, rina.m
-- ============================================================
