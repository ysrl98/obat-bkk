-- =============================================================================
-- Skema Database: Sistem Informasi Pengeluaran Obat
-- Instansi      : Balai Kekarantinaan Kesehatan (BKK) Kelas I Banjarmasin
-- Catatan       : Fokus murni pada pencatatan pengeluaran obat (tanpa stok)
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `bkk_pengeluaran_obat`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `bkk_pengeluaran_obat`;

-- -----------------------------------------------------------------------------
-- Tabel: users (Admin, Petugas Apotek, dan User / Pemohon)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `tempat_lahir` VARCHAR(100) DEFAULT NULL,
  `tanggal_lahir` DATE DEFAULT NULL,
  `alamat` TEXT DEFAULT NULL,
  `role` ENUM('admin', 'petugas', 'user') NOT NULL DEFAULT 'user',
  `no_hp` VARCHAR(30) DEFAULT NULL,
  `kategori_pemohon` VARCHAR(50) NOT NULL DEFAULT 'Umum',
  `jenis_identitas` VARCHAR(50) NOT NULL DEFAULT 'KTP',
  `nomor_identitas` VARCHAR(100) DEFAULT NULL,
  `identitas_file` VARCHAR(255) DEFAULT NULL,
  `identitas_original_name` VARCHAR(255) DEFAULT NULL,
  `identitas_mime` VARCHAR(100) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  KEY `idx_users_nomor_identitas` (`nomor_identitas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Tabel: pengajuan_obat (Permintaan Obat Mandiri oleh Role User)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pengajuan_obat` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_pengajuan` VARCHAR(30) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `tanggal_pengajuan` DATE NOT NULL,
  `nama_peminta` VARCHAR(150) NOT NULL,
  `kategori_pemohon` VARCHAR(50) NOT NULL DEFAULT 'Umum',
  `lokasi_pelayanan` VARCHAR(100) NOT NULL DEFAULT 'Kantor Induk BKK Banjarmasin',
  `keluhan` TEXT NOT NULL,
  `catatan_obat_user` VARCHAR(255) DEFAULT NULL,
  `jenis_identitas` VARCHAR(50) NOT NULL DEFAULT 'KTP',
  `nomor_identitas` VARCHAR(100) DEFAULT NULL,
  `ktp_file` VARCHAR(255) DEFAULT NULL,
  `ktp_original_name` VARCHAR(255) DEFAULT NULL,
  `ktp_mime` VARCHAR(100) DEFAULT NULL,
  `status` ENUM('menunggu', 'disetujui', 'selesai', 'ditolak') NOT NULL DEFAULT 'menunggu',
  `obat_disetujui_json` TEXT DEFAULT NULL,
  `catatan_petugas` TEXT DEFAULT NULL,
  `diproses_oleh` INT UNSIGNED DEFAULT NULL,
  `nama_petugas` VARCHAR(150) DEFAULT NULL,
  `diproses_at` DATETIME DEFAULT NULL,
  `diserahkan_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kode_pengajuan` (`kode_pengajuan`),
  KEY `idx_pengajuan_user` (`user_id`),
  KEY `idx_pengajuan_status` (`status`),
  KEY `idx_pengajuan_tanggal` (`tanggal_pengajuan`),
  CONSTRAINT `fk_pengajuan_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `fk_pengajuan_petugas`
    FOREIGN KEY (`diproses_oleh`) REFERENCES `users` (`id`)
    ON DELETE SET NULL
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Tabel: pengeluaran_obat (Catatan Transaksi Pengeluaran Obat)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pengeluaran_obat` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_kunjungan` VARCHAR(30) DEFAULT NULL,
  `tanggal_pengeluaran` DATE NOT NULL,
  `nama_peminta` VARCHAR(150) NOT NULL,
  `kategori_pemohon` VARCHAR(50) NOT NULL DEFAULT 'Umum',
  `lokasi_pelayanan` VARCHAR(100) NOT NULL DEFAULT 'Kantor Induk BKK Banjarmasin',
  `keluhan` TEXT NOT NULL,
  `nama_obat` VARCHAR(150) NOT NULL,
  `jumlah_obat` INT UNSIGNED NOT NULL,
  `satuan_obat` VARCHAR(50) NOT NULL,
  `nama_pemberi` VARCHAR(150) NOT NULL,
  `jenis_identitas` VARCHAR(50) NOT NULL DEFAULT 'KTP',
  `nomor_identitas` VARCHAR(100) DEFAULT NULL,
  `ktp_file` VARCHAR(255) DEFAULT NULL,
  `ktp_original_name` VARCHAR(255) DEFAULT NULL,
  `ktp_mime` VARCHAR(100) DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `pengajuan_id` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_kode_kunjungan` (`kode_kunjungan`),
  KEY `idx_tanggal_pengeluaran` (`tanggal_pengeluaran`),
  KEY `idx_nama_peminta` (`nama_peminta`),
  KEY `idx_kategori_pemohon` (`kategori_pemohon`),
  KEY `idx_lokasi_pelayanan` (`lokasi_pelayanan`),
  KEY `idx_nama_obat` (`nama_obat`),
  KEY `idx_created_by` (`created_by`),
  KEY `idx_pengeluaran_user_id` (`user_id`),
  KEY `idx_pengeluaran_pengajuan_id` (`pengajuan_id`),
  CONSTRAINT `fk_pengeluaran_user`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL
    ON UPDATE CASCADE,
  CONSTRAINT `fk_pengeluaran_pemohon_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL
    ON UPDATE CASCADE,
  CONSTRAINT `fk_pengeluaran_pengajuan`
    FOREIGN KEY (`pengajuan_id`) REFERENCES `pengajuan_obat` (`id`)
    ON DELETE SET NULL
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Data Awal Akun (Password default: admin123, petugas123, user123)
-- -----------------------------------------------------------------------------
INSERT IGNORE INTO `users`
  (`username`, `password_hash`, `nama_lengkap`, `tempat_lahir`, `tanggal_lahir`, `alamat`, `role`, `no_hp`, `kategori_pemohon`, `jenis_identitas`, `nomor_identitas`)
VALUES
  ('admin', '$2y$10$Vbm/PJjWji.Yov3n2bcTZeVnpt3huo7lpWpJf/l0jEnpp1Of/ToKG', 'Administrator BKK Banjarmasin', NULL, NULL, NULL, 'admin', NULL, 'Pegawai', 'Kartu Pegawai / ID Card', NULL),
  ('petugas', '$2y$10$JNJxU2oDv/pXwdRpdd.WiO.9uwK9WKj2csIQ3DLjK0LK6483pQh3.', 'Apt. Rina Kartika, S.Farm', NULL, NULL, NULL, 'petugas', NULL, 'Pegawai', 'Kartu Pegawai / ID Card', NULL),
  ('user', '$2y$10$HeYdX9L4BILhF0PwDdF7yurWZTWm/SWdaU5qCT9BQkk/9y0R3FkB2', 'Budi Santoso', 'Banjarmasin', '1992-05-12', 'Jl. Lambung Mangkurat No. 12, Banjarmasin', 'user', '081250001234', 'Penumpang', 'KTP', '6371011205920001'),
  ('6371022008980002', '$2y$10$HeYdX9L4BILhF0PwDdF7yurWZTWm/SWdaU5qCT9BQkk/9y0R3FkB2', 'Siti Aisyah', 'Banjarbaru', '1998-08-20', 'Jl. Ahmad Yani Km. 34, Banjarbaru', 'user', '081348005678', 'Penumpang', 'KTP', '6371022008980002'),
  ('6371030511950003', '$2y$10$HeYdX9L4BILhF0PwDdF7yurWZTWm/SWdaU5qCT9BQkk/9y0R3FkB2', 'Ahmad Fauzi', 'Martapura', '1995-11-05', 'Jl. Sekumpul No. 45, Martapura', 'user', '085249009012', 'ABK / Pelaut', 'KTP', '6371030511950003');

-- -----------------------------------------------------------------------------
-- Contoh Data Transaksi Pengeluaran Obat (8 baris awal untuk demo dashboard)
-- -----------------------------------------------------------------------------
INSERT INTO `pengeluaran_obat`
  (`kode_kunjungan`, `tanggal_pengeluaran`, `nama_peminta`, `kategori_pemohon`, `lokasi_pelayanan`, `keluhan`, `nama_obat`, `jumlah_obat`, `satuan_obat`, `nama_pemberi`, `jenis_identitas`, `nomor_identitas`, `ktp_file`, `ktp_original_name`, `ktp_mime`, `created_by`, `user_id`)
SELECT * FROM (
  SELECT CONCAT('BKK-', DATE_FORMAT(CURDATE(), '%Y%m%d'), '-0001') AS kode, CURDATE() AS tgl, 'Ahmad Fauzi' AS peminta, 'Penumpang' AS kat, 'Bandara Syamsudin Noor' AS lok, 'Demam dan sakit kepala sejak kemarin malam' AS keluhan, 'Paracetamol 500 mg' AS obat, 10 AS jml, 'Tablet' AS sat, 'Apt. Rina Kartika, S.Farm' AS pemberi, 'KTP' AS jid, NULL AS nid, NULL AS ktp, NULL AS ktp_ori, NULL AS mime, 2 AS cby, NULL AS uid
  UNION ALL
  SELECT CONCAT('BKK-', DATE_FORMAT(CURDATE(), '%Y%m%d'), '-0002'), CURDATE(), 'Siti Rahmawati', 'Pegawai', 'Kantor Induk BKK Banjarmasin', 'Mual, nyeri ulu hati, dan perut kembung sebelum makan', 'Antasida Doen', 1, 'Strip', 'Apt. Rina Kartika, S.Farm', 'Kartu Pegawai / ID Card', NULL, NULL, NULL, NULL, 2, NULL
  UNION ALL
  SELECT CONCAT('BKK-', DATE_FORMAT(CURDATE(), '%Y%m%d'), '-0003'), CURDATE(), 'Budi Santoso', 'ABK / Pelaut', 'Pelabuhan Trisakti', 'Diare ringan setelah perjalanan laut', 'Oralit 200 ml', 6, 'Sachet', 'Administrator BKK Banjarmasin', 'Buku Pelaut (Seaman Book)', '6371011205920001', NULL, NULL, NULL, 1, 3
  UNION ALL
  SELECT CONCAT('BKK-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '%Y%m%d'), '-0004'), DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Hendra Wijaya', 'ABK / Pelaut', 'Pelabuhan Trisakti', 'Gatal-gatal alergi udara pada lengan', 'Cetirizine 10 mg', 10, 'Tablet', 'Apt. Rina Kartika, S.Farm', 'Paspor', NULL, NULL, NULL, NULL, 2, NULL
  UNION ALL
  SELECT CONCAT('BKK-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '%Y%m%d'), '-0005'), DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Nurul Hidayah', 'Penumpang', 'Pelabuhan Trisakti', 'Radang tenggorokan disertai nyeri menelan', 'Amoxicillin 500 mg', 15, 'Kapsul', 'Apt. Rina Kartika, S.Farm', 'KTP', NULL, NULL, NULL, NULL, 2, NULL
  UNION ALL
  SELECT CONCAT('BKK-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '%Y%m%d'), '-0006'), DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Muhammad Rizky', 'Pegawai', 'Pelabuhan Trisakti', 'Kelelahan fisik dan sariawan saat tugas pelabuhan', 'Vitamin C 500 mg', 10, 'Tablet', 'Administrator BKK Banjarmasin', 'Kartu Pegawai / ID Card', NULL, NULL, NULL, NULL, 1, NULL
  UNION ALL
  SELECT CONCAT('BKK-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '%Y%m%d'), '-0007'), DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'Dewi Lestari', 'Umum', 'Kantor Induk BKK Banjarmasin', 'Ruam kulit kemerahan dan gatal ringan', 'Salep Hidrokortison 2.5%', 1, 'Tube', 'Apt. Rina Kartika, S.Farm', 'SIM', NULL, NULL, NULL, NULL, 2, NULL
  UNION ALL
  SELECT CONCAT('BKK-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 7 DAY), '%Y%m%d'), '-0008'), DATE_SUB(CURDATE(), INTERVAL 7 DAY), 'Agus Setiawan', 'Penumpang', 'Bandara Syamsudin Noor', 'Nyeri otot bahu dan pegal-pegal pasca perjalanan', 'Ibuprofen 400 mg', 10, 'Tablet', 'Administrator BKK Banjarmasin', 'Paspor', NULL, NULL, NULL, NULL, 1, NULL
) AS seed_data
WHERE NOT EXISTS (SELECT 1 FROM `pengeluaran_obat` LIMIT 1);

-- -----------------------------------------------------------------------------
-- Contoh Pengajuan Obat Awal oleh Akun Demo User
-- -----------------------------------------------------------------------------
INSERT INTO `pengajuan_obat`
  (`kode_pengajuan`, `user_id`, `tanggal_pengajuan`, `nama_peminta`, `kategori_pemohon`, `lokasi_pelayanan`, `keluhan`, `catatan_obat_user`, `jenis_identitas`, `nomor_identitas`, `status`)
SELECT
  CONCAT('REQ-', DATE_FORMAT(CURDATE(), '%Y%m%d'), '-0001'),
  u.id,
  CURDATE(),
  u.nama_lengkap,
  u.kategori_pemohon,
  'Pelabuhan Trisakti',
  'Pusing ringan dan mual sebelum keberangkatan kapal',
  'Mohon obat anti mual atau pereda pusing bila tersedia',
  u.jenis_identitas,
  u.nomor_identitas,
  'menunggu'
FROM `users` u
WHERE u.username = 'user'
  AND NOT EXISTS (SELECT 1 FROM `pengajuan_obat` LIMIT 1);
