-- Data Awal (Seed) Asisten Pasar Sleman (Unit 2)
-- Password default untuk semua akun admin demo: password123

SET NAMES utf8mb4;
USE `pasar_sleman_db`;

-- Bersihkan data jika dijalankan ulang
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE `sinkronisasi_log`;
TRUNCATE TABLE `pengingat`;
TRUNCATE TABLE `pesan_log`;
TRUNCATE TABLE `dokumen_faq`;
TRUNCATE TABLE `bukti_bayar`;
TRUNCATE TABLE `tagihan`;
TRUNCATE TABLE `pedagang`;
TRUNCATE TABLE `admin`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Admin / Verifikator
INSERT INTO `admin` (`id`, `nama`, `email`, `password_hash`, `nomor_hp`, `peran`, `wilayah`) VALUES
(1, 'Pak Dedi', 'dedi@pasarsleman.id', '$2y$10$FTEtaGI4CgA9bI4x1jycgusWVgi587RDjireW7CcyOiqC5c77SUpC', '+6281227004511', 'pengurus', 'Paguyuban Pasar Sleman Unit 2'),
(2, 'Ibu Rina', 'rina@uptdsleman.go.id', '$2y$10$FTEtaGI4CgA9bI4x1jycgusWVgi587RDjireW7CcyOiqC5c77SUpC', '+6281126409900', 'UPTD', 'UPTD Pelayanan Pasar Wilayah II');

-- 2. Pedagang Pasar Sleman Unit 2
INSERT INTO `pedagang` (`id`, `nama`, `nomor_hp`, `telegram_chat_id`, `telegram_username`, `nomor_lapak`, `blok`, `komoditas`, `status_aktif`, `status_stop_pengingat`, `tanggal_consent`) VALUES
(1, 'Bu Sri', '+6281227004511', 'tg_1001', 'busri_sleman', 'A-14', 'Blok A', 'Sayur Mayur', 1, 0, '2026-11-01 08:01:00'),
(2, 'Pak Budi', '+6281392001122', 'tg_1002', 'budisembako', 'A-08', 'Blok A', 'Sembako', 1, 0, '2026-11-02 09:15:00'),
(3, 'Pak Budi', '+6281392001122', 'tg_1002', 'budisembako', 'B-03', 'Blok B', 'Beras & Gula', 1, 0, '2026-11-02 09:15:00'),
(4, 'Bu Tukiyem', '+6285643112201', 'tg_1003', 'tukiyem_bumbu', 'A-02', 'Blok A', 'Bumbu Dapur', 1, 0, '2026-11-03 07:45:00'),
(5, 'Pak Slamet', '+6281578003344', 'tg_1004', 'slamet_daging', 'B-11', 'Blok B', 'Daging & Ayam', 1, 0, '2026-11-03 10:20:00'),
(6, 'Mbak Sari', '+6287738005566', 'tg_1005', 'sari_jajanan', 'B-19', 'Blok B', 'Jajanan Pasar', 1, 0, '2026-11-04 06:50:00'),
(7, 'Pak Haryanto', '+6281804117788', 'tg_1006', 'haryanto_klg', 'C-05', 'Blok C', 'Kelontong', 1, 0, '2026-11-05 11:10:00'),
(8, 'Bu Warti', '+6282134556677', NULL, NULL, 'A-19', 'Blok A', 'Buah Segar', 1, 0, NULL),
(9, 'Pak Joko', '+6285290112233', 'tg_1007', 'joko_sandang', 'C-12', 'Blok C', 'Pakaian', 1, 0, '2026-11-06 13:05:00'),
(10, 'Bu Ngatini', '+6289611223344', 'tg_1008', 'ngatini_tahu', 'A-21', 'Blok A', 'Tahu & Tempe', 1, 0, '2026-11-07 07:30:00'),
(11, 'Pak Widodo', '+6281215667788', 'tg_1009', 'widodo_ikan', 'B-07', 'Blok B', 'Ikan Segar', 1, 1, '2026-11-07 08:40:00'),
(12, 'Bu Sumiati', '+6285729889900', 'tg_1010', 'sumiati_dapur', 'C-02', 'Blok C', 'Alat Dapur', 1, 0, '2026-11-08 09:50:00');

-- 3. Tagihan Iuran Bulanan (Periode Berjalan 2026-11 & Historis 2026-10)
INSERT INTO `tagihan` (`id`, `pedagang_id`, `periode`, `nominal`, `jatuh_tempo`, `status`, `metode_bayar`) VALUES
-- Periode Berjalan: 2026-11
(1, 1, '2026-11', 150000, '2026-12-03', 'belum_bayar', NULL),
(2, 2, '2026-11', 175000, '2026-12-03', 'belum_bayar', NULL),
(3, 3, '2026-11', 150000, '2026-12-03', 'belum_bayar', NULL),
(4, 4, '2026-11', 150000, '2026-12-03', 'menunggu_verifikasi', 'transfer'),
(5, 5, '2026-11', 200000, '2026-12-03', 'menunggu_verifikasi', 'transfer'),
(6, 6, '2026-11', 150000, '2026-12-03', 'menunggu_verifikasi', 'transfer'),
(7, 7, '2026-11', 125000, '2026-12-03', 'menunggu_verifikasi', 'transfer'),
(8, 8, '2026-11', 150000, '2026-12-03', 'belum_bayar', NULL),
(9, 9, '2026-11', 125000, '2026-12-03', 'lunas', 'transfer'),
(10, 10, '2026-11', 150000, '2026-12-03', 'menunggu_verifikasi', 'transfer'),
(11, 11, '2026-11', 175000, '2026-12-03', 'lunas', 'tunai'),
(12, 12, '2026-11', 125000, '2026-12-03', 'lunas', 'transfer'),
-- Periode Sebelumnya: 2026-10
(13, 1, '2026-10', 150000, '2026-11-03', 'lunas', 'transfer'),
(14, 2, '2026-10', 175000, '2026-11-03', 'lunas', 'transfer'),
(15, 3, '2026-10', 150000, '2026-11-03', 'lunas', 'transfer'),
(16, 4, '2026-10', 150000, '2026-11-03', 'lunas', 'tunai'),
(17, 5, '2026-10', 200000, '2026-11-03', 'lunas', 'transfer');

-- 4. Bukti Bayar (Antrean Verifikasi + Contoh Disetujui)
INSERT INTO `bukti_bayar` (`id`, `kode_referensi`, `tagihan_id`, `telegram_file_id`, `file_url`, `file_hash`, `nominal_terbaca`, `uploaded_at`, `status`, `verifikator_id`, `catatan`, `verified_at`) VALUES
(1, 'BB-041', 4, 'AgACAgUAAxkBAAIBB041', 'uploads/bukti/bb_041.svg', '9f412c94421fcd89c11d2ddff83729e9cacc02946342b9df0ecb7f830d0f91d4', 150000, '2026-11-30 07:45:00', 'menunggu', NULL, NULL, NULL),
(2, 'BB-042', 5, 'AgACAgUAAxkBAAIBB042', 'uploads/bukti/bb_042.svg', '5a39ed344ef316d648f24e2be83b13d825b97206f875668efdc86c91f48ee149', 180000, '2026-11-30 08:16:00', 'menunggu', NULL, NULL, NULL),
(3, 'BB-043', 6, 'AgACAgUAAxkBAAIBB043', 'uploads/bukti/bb_043.svg', '8c0a8fc64ac3b25acc279430aea5ff4da4617c99f0682fa65f0bab7b44970a0d', 150000, '2026-11-30 09:06:00', 'menunggu', NULL, NULL, NULL),
(4, 'BB-044', 7, 'AgACAgUAAxkBAAIBB044', 'uploads/bukti/bb_043.svg', '8c0a8fc64ac3b25acc279430aea5ff4da4617c99f0682fa65f0bab7b44970a0d', 150000, '2026-11-30 09:12:00', 'menunggu', NULL, NULL, NULL),
(5, 'BB-045', 10, 'AgACAgUAAxkBAAIBB045', 'uploads/bukti/bb_045.svg', '1e90976c85c763458c2e1d8d7e6d7787204cba6b65ab54b747f6ce3902111a4d', 150000, '2026-11-30 09:40:00', 'menunggu', NULL, NULL, NULL),
(6, 'BB-040', 9, 'AgACAgUAAxkBAAIBB040', 'uploads/bukti/bb_041.svg', 'a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4e5f6a1b2', 125000, '2026-11-28 10:15:00', 'disetujui', 1, 'Nominal sesuai dan struk jelas.', '2026-11-28 11:02:00');

-- 5. Dokumen FAQ Resmi (Hanya Publik & Pedagang)
INSERT INTO `dokumen_faq` (`id`, `judul`, `kategori`, `sumber`, `status_akses`, `versi`, `tanggal_berlaku`, `kata_kunci`, `isi_chunk`) VALUES
(1, 'Jam Buka Gerbang & Bongkar Muat Sayur', 'Jam Operasional', 'Surat Edaran Jam Pasar, Jan 2026', 'publik', 'v2.1', '2026-01-05', 'jam buka gerbang selatan bongkar muat sayur tutup malam pagi subuh', 'Gerbang selatan dibuka mulai pukul 02.30 WIB khusus untuk bongkar muat sayur dan bahan pangan. Kendaraan bongkar muat wajib keluar area pasar sebelum pukul 06.00 WIB. Operasional pasar utama buka sampai pukul 17.00 WIB.'),
(2, 'Tarif Parkir Resmi Motor & Mobil', 'Retribusi & Parkir', 'Perda Retribusi Parkir Sleman, 2025', 'publik', 'v1.4', '2025-07-01', 'tarif parkir motor mobil pickup karcis retribusi sepeda', 'Tarif parkir resmi sepeda motor di Pasar Sleman Unit 2 adalah Rp 2.000 per sekali masuk. Tarif mobil pribadi Rp 4.000 dan kendaraan pikap barang Rp 6.000. Pastikan selalu meminta karcis resmi dari petugas berseragam.'),
(3, 'Jadwal & Rekening Pembayaran Iuran Lapak', 'Iuran Lapak', 'Surat Edaran Paguyuban Unit 2, Feb 2026', 'pedagang', 'v2.0', '2026-02-01', 'bayar iuran rekening bank bpd bri transfer tunai tanggal jatuh tempo denda', 'Pembayaran iuran lapak jatuh tempo setiap tanggal 3 bulan berikutnya. Transfer ditujukan ke Rekening Bank BPD DIY a.n. Paguyuban Pasar Sleman 2 (No. Rek 004.221.008912) atau bayar tunai di Kantor Paguyuban Lantai 2 pukul 08.00–14.00 WIB. Keterlambatan di atas 7 hari dikenai teguran tertulis.'),
(4, 'Aturan Kebersihan & Pengelolaan Sampah Lapak', 'Kebersihan', 'SOP Kebersihan Pasar Sleman Unit 2, 2026', 'pedagang', 'v1.2', '2026-03-10', 'sampah kebersihan plastik pilah organik los lorong', 'Setiap pedagang wajib memisahkan sampah organik sisa sayur dan sampah plastik ke dalam kantong terpisah sebelum pukul 15.00 WIB. Dilarang membuang air cucian ikan atau limbah cair ke saluran lorong pejalan kaki.'),
(5, 'Prosedur Izin Perbaikan & Renovasi Kios', 'Perizinan Lapak', 'Peraturan UPTD Pasar Wilayah II, 2025', 'pedagang', 'v1.0', '2025-09-15', 'renovasi perbaikan kios cat atap listrik tambah daya izin uptd', 'Pedagang yang akan melakukan perbaikan fisik kios, pengecatan ulang, atau penambahan titik listrik wajib mengajukan surat pemberitahuan ke Kantor UPTD Wilayah II minimal 3 hari sebelumnya. Pemasangan sekat permanen yang menghalangi jalur evakuasi tidak diizinkan.'),
(6, 'Prosedur Keamanan & Nomor Posko Darurat', 'Keamanan & Darurat', 'Panduan Tanggap Darurat Pasar Sleman, 2026', 'publik', 'v1.1', '2026-01-15', 'darurat keamanan kebakaran satpam posko maling kehilangan listrik korsleting', 'Jika terjadi keadaan darurat (kebakaran, keributan, kehilangan, atau gangguan listrik), segera hubungi Posko Keamanan Pasar Sleman Unit 2 di 0274-868911 atau WA/Telp Posko 0811-2650-911 (siaga 24 jam).');

-- 6. Log Percakapan Awal (Simulasi Chat Bu Sri + Antrean Eskalasi Admin)
INSERT INTO `pesan_log` (`id`, `telegram_chat_id`, `pedagang_id`, `arah`, `jenis`, `isi_pesan`, `lampiran_url`, `sumber_faq`, `intent`, `status_jawaban`, `ditinjau_oleh`, `catatan_admin`, `timestamp`) VALUES
(1, 'tg_1001', 1, 'keluar', 'kontak', 'Halo <strong>Bu Sri</strong> (Lapak A-14, Blok A). Nomor HP Anda sudah terhubung dengan akun Telegram ini.', NULL, NULL, 'onboarding_verified', 'terjawab', NULL, NULL, '2026-11-30 08:01:00'),
(2, 'tg_1001', 1, 'keluar', 'notifikasi', 'Pengingat iuran lapak periode <strong>2026-11</strong> untuk Lapak <strong>A-14</strong> sebesar <strong>Rp 150.000</strong> jatuh tempo pada <strong>03 Des 2026</strong> (H-3).', NULL, NULL, 'pengingat_h3', 'terjawab', NULL, NULL, '2026-11-30 08:05:00'),
(3, 'tg_1001', 1, 'masuk', 'teks', 'jam buka gerbang selatan buat bongkar sayur jam brp ya?', NULL, NULL, 'tanya_aturan', 'terjawab', NULL, NULL, '2026-11-30 08:12:00'),
(4, 'tg_1001', 1, 'keluar', 'teks', 'Gerbang selatan dibuka mulai pukul 02.30 WIB khusus untuk bongkar muat sayur dan bahan pangan. Kendaraan bongkar muat wajib keluar area pasar sebelum pukul 06.00 WIB. Operasional pasar utama buka sampai pukul 17.00 WIB.', NULL, 'Surat Edaran Jam Pasar, Jan 2026', 'tanya_aturan', 'terjawab', NULL, NULL, '2026-11-30 08:12:05'),
-- Pertanyaan Eskalasi (Muncul di Tab Log Eskalasi Dashboard S4)
(5, 'tg_1003', 4, 'masuk', 'teks', 'Apakah boleh pasang tenda tambahan di depan lapak Blok A saat musim hujan?', NULL, NULL, 'eskalasi_faq', 'eskalasi', NULL, NULL, '2026-11-29 14:20:00'),
(6, 'tg_1005', 6, 'masuk', 'teks', 'Kalau mau balik nama penyewa lapak ke anak kandung syarat dokumennya apa saja ya?', NULL, NULL, 'eskalasi_faq', 'eskalasi', NULL, NULL, '2026-11-30 07:55:00'),
(7, 'tg_1007', 9, 'masuk', 'teks', 'Apakah ada pemotongan tarif iuran selama bulan renovasi atap Blok C?', NULL, NULL, 'eskalasi_faq', 'eskalasi', NULL, NULL, '2026-11-30 09:18:00');

-- 7. Pengingat H-3
INSERT INTO `pengingat` (`id`, `tagihan_id`, `jadwal_kirim`, `status_kirim`, `timestamp_kirim`) VALUES
(1, 1, '2026-11-30', 'terkirim', '2026-11-30 08:05:00'),
(2, 2, '2026-11-30', 'terjadwal', NULL),
(3, 3, '2026-11-30', 'terjadwal', NULL),
(4, 8, '2026-11-30', 'terjadwal', NULL);

-- 8. Log Sinkronisasi
INSERT INTO `sinkronisasi_log` (`id`, `admin_id`, `sumber_sync`, `periode`, `total_baris`, `berhasil`, `gagal`, `created_at`) VALUES
(1, 2, 'Google Sheets Sync (UPTD Wilayah II)', '2026-11', 12, 12, 0, '2026-11-25 09:00:00');
