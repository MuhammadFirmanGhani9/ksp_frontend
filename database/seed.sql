-- =====================================================================
-- Seed Data Awal (Master Referensi, Akun Pengguna, & Contoh Operasional)
-- Database: koperasi_db
-- Password default seluruh akun pengguna: password123
-- =====================================================================

SET NAMES utf8mb4;
START TRANSACTION;

-- 1. Master Peran
INSERT IGNORE INTO `peran` (`id_peran`, `nama_peran`, `created_at`, `updated_at`) VALUES
(1, 'Admin', NOW(), NOW()),
(2, 'Kasir', NOW(), NOW()),
(3, 'Analis', NOW(), NOW()),
(4, 'Manajer', NOW(), NOW()),
(5, 'Petugas Penggajian', NOW(), NOW()),
(6, 'Anggota', NOW(), NOW());

-- 2. Master Pengguna (password: password123)
INSERT IGNORE INTO `pengguna` (`id_pengguna`, `id_peran`, `nama_lengkap`, `username`, `password_hash`, `aktif`, `created_at`, `updated_at`) VALUES
(1, 1, 'Ahmad Fauzi', 'admin', '$2y$10$YLcxVnae8Fklx/4fnsvtXeAVmZWzDdyL7f2AAIqR.2UWUZvWxiGFG', 1, NOW(), NOW()),
(2, 2, 'Rina Marlina', 'kasir_rina', '$2y$10$YLcxVnae8Fklx/4fnsvtXeAVmZWzDdyL7f2AAIqR.2UWUZvWxiGFG', 1, NOW(), NOW()),
(3, 3, 'Dedi Kurniawan', 'analis_dedi', '$2y$10$YLcxVnae8Fklx/4fnsvtXeAVmZWzDdyL7f2AAIqR.2UWUZvWxiGFG', 1, NOW(), NOW()),
(4, 4, 'Hendra Wijaya', 'manajer_hendra', '$2y$10$YLcxVnae8Fklx/4fnsvtXeAVmZWzDdyL7f2AAIqR.2UWUZvWxiGFG', 1, NOW(), NOW()),
(5, 5, 'Sari Dewi', 'payroll_sari', '$2y$10$YLcxVnae8Fklx/4fnsvtXeAVmZWzDdyL7f2AAIqR.2UWUZvWxiGFG', 1, NOW(), NOW());

-- 3. Master Unit Kerja
INSERT IGNORE INTO `unit_kerja` (`id_unit_kerja`, `nama_unit`, `created_at`, `updated_at`) VALUES
(1, 'Divisi Operasional', NOW(), NOW()),
(2, 'Divisi Keuangan', NOW(), NOW()),
(3, 'Divisi Produksi', NOW(), NOW()),
(4, 'Divisi Pemasaran', NOW(), NOW()),
(5, 'IT & Sistem', NOW(), NOW());

-- 4. Master Pekerjaan
INSERT IGNORE INTO `pekerjaan` (`id_pekerjaan`, `nama_pekerjaan`, `created_at`, `updated_at`) VALUES
(1, 'Karyawan Tetap', NOW(), NOW()),
(2, 'Karyawan Kontrak', NOW(), NOW()),
(3, 'Staf Administrasi', NOW(), NOW()),
(4, 'Supervisor', NOW(), NOW());

-- 5. Master Status Perkawinan
INSERT IGNORE INTO `status_perkawinan` (`id_status_perkawinan`, `nama_status`, `created_at`, `updated_at`) VALUES
(1, 'Belum Kawin', NOW(), NOW()),
(2, 'Kawin', NOW(), NOW()),
(3, 'Cerai Hidup', NOW(), NOW()),
(4, 'Cerai Mati', NOW(), NOW());

-- 6. Master Status Keanggotaan
INSERT IGNORE INTO `status_keanggotaan` (`id_status_keanggotaan`, `nama_status`, `created_at`, `updated_at`) VALUES
(1, 'Aktif', NOW(), NOW()),
(2, 'Menunggu Verifikasi', NOW(), NOW()),
(3, 'Nonaktif', NOW(), NOW());

-- 7. Master Jenis Dokumen
INSERT IGNORE INTO `jenis_dokumen` (`id_jenis_dokumen`, `nama_dokumen`, `created_at`, `updated_at`) VALUES
(1, 'KTP', NOW(), NOW()),
(2, 'Kartu Keluarga (KK)', NOW(), NOW()),
(3, 'Slip Gaji Terakhir', NOW(), NOW()),
(4, 'ID Card Karyawan', NOW(), NOW());

-- 8. Master Bank
INSERT IGNORE INTO `bank` (`id_bank`, `nama_bank`, `created_at`, `updated_at`) VALUES
(1, 'Bank Nagari', NOW(), NOW()),
(2, 'BRI', NOW(), NOW()),
(3, 'BNI', NOW(), NOW()),
(4, 'Mandiri', NOW(), NOW()),
(5, 'BCA', NOW(), NOW());

-- 9. Master Jenis Simpanan
INSERT IGNORE INTO `jenis_simpanan` (`id_jenis_simpanan`, `nama_simpanan`, `created_at`, `updated_at`) VALUES
(1, 'Simpanan Pokok', NOW(), NOW()),
(2, 'Simpanan Wajib', NOW(), NOW()),
(3, 'Simpanan Sukarela', NOW(), NOW());

-- 10. Master Metode Pembayaran
INSERT IGNORE INTO `metode_pembayaran` (`id_metode_pembayaran`, `nama_metode`, `created_at`, `updated_at`) VALUES
(1, 'Tunai', NOW(), NOW()),
(2, 'Transfer Bank', NOW(), NOW()),
(3, 'Potong Gaji', NOW(), NOW());

-- 11. Master Kategori Kas
INSERT IGNORE INTO `kategori_kas` (`id_kategori_kas`, `nama_kategori`, `arus`, `created_at`, `updated_at`) VALUES
(1, 'Setoran Simpanan', 'Masuk', NOW(), NOW()),
(2, 'Pembayaran Angsuran', 'Masuk', NOW(), NOW()),
(3, 'Pencairan Pinjaman', 'Keluar', NOW(), NOW()),
(4, 'Penarikan Simpanan', 'Keluar', NOW(), NOW()),
(5, 'Biaya Operasional Kantor', 'Keluar', NOW(), NOW()),
(6, 'Realisasi Potongan Gaji', 'Masuk', NOW(), NOW());

-- 12. Master Status Pengajuan
INSERT IGNORE INTO `status_pengajuan` (`id_status_pengajuan`, `nama_status`, `created_at`, `updated_at`) VALUES
(1, 'Menunggu Analisis', NOW(), NOW()),
(2, 'Menunggu Keputusan', NOW(), NOW()),
(3, 'Disetujui', NOW(), NOW()),
(4, 'Ditolak', NOW(), NOW()),
(5, 'Ditunda', NOW(), NOW()),
(6, 'Selesai', NOW(), NOW());

-- 13. Master Status Pinjaman
INSERT IGNORE INTO `status_pinjaman` (`id_status_pinjaman`, `nama_status`, `created_at`, `updated_at`) VALUES
(1, 'Menunggu Pencairan', NOW(), NOW()),
(2, 'Berjalan', NOW(), NOW()),
(3, 'Lunas', NOW(), NOW()),
(4, 'Macet', NOW(), NOW());

-- 14. Master Jenis Laporan
INSERT IGNORE INTO `jenis_laporan` (`id_jenis_laporan`, `nama_laporan`, `created_at`, `updated_at`) VALUES
(1, 'Laporan Arus Kas & Simpan Pinjam Bulanan', NOW(), NOW()),
(2, 'Laporan Kolektibilitas Pinjaman', NOW(), NOW()),
(3, 'Laporan Realisasi Potongan Gaji', NOW(), NOW());

-- 15. Master Periode
INSERT IGNORE INTO `periode` (`id_periode`, `bulan`, `tahun`, `tanggal_mulai`, `tanggal_selesai`, `created_at`, `updated_at`) VALUES
(1, 10, 2026, '2026-10-01', '2026-10-31', NOW(), NOW()),
(2, 11, 2026, '2026-11-01', '2026-11-30', NOW(), NOW()),
(3, 12, 2026, '2026-12-01', '2026-12-31', NOW(), NOW());

-- =====================================================================
-- Data Contoh Operasional Awal
-- =====================================================================

-- Anggota
INSERT IGNORE INTO `anggota` (`id_anggota`, `no_anggota`, `nik`, `nama_lengkap`, `tempat_lahir`, `tanggal_lahir`, `jenis_kelamin`, `id_status_perkawinan`, `alamat`, `no_hp`, `email`, `id_pekerjaan`, `id_unit_kerja`, `nip_id_karyawan`, `penghasilan_per_bulan`, `id_status_keanggotaan`, `tanggal_aktif`, `created_at`, `updated_at`) VALUES
(1, 'ANG-2026-0001', '1371011205950002', 'Budi Santoso', 'Padang', '1995-05-12', 'L', 2, 'Jl. Khatib Sulaiman No. 45, Padang', '081267891122', 'budi.santoso@email.com', 3, 2, 'EMP-0891', 6500000.00, 1, '2026-01-15', NOW(), NOW()),
(2, 'ANG-2026-0002', '1376025408980001', 'Siti Aminah', 'Payakumbuh', '1998-08-14', 'P', 1, 'Jl. Sudirman No. 12, Padang', '085274129900', 'siti.aminah@email.com', 1, 1, 'EMP-0914', 5800000.00, 1, '2026-02-10', NOW(), NOW()),
(3, 'ANG-2026-0003', '1371042011900005', 'Rizky Pratama', 'Bukittinggi', '1990-11-20', 'L', 2, 'Jl. Veteran No. 88, Padang', '081363004455', 'rizky.pratama@email.com', 4, 3, 'EMP-0422', 9200000.00, 2, '2026-11-25', NOW(), NOW());

-- Pendaftaran Anggota
INSERT IGNORE INTO `pendaftaran_anggota` (`id_pendaftaran`, `no_formulir`, `no_bukti_pendaftaran`, `id_anggota`, `id_pengguna_penerima`, `tanggal_daftar`, `catatan`, `created_at`, `updated_at`) VALUES
(1, 'REG-202601-001', 'BKT-REG-001', 1, 1, '2026-01-15', 'Pendaftaran awal anggota', NOW(), NOW()),
(2, 'REG-202602-002', 'BKT-REG-002', 2, 1, '2026-02-10', 'Berkas lengkap', NOW(), NOW()),
(3, 'REG-202611-003', 'BKT-REG-003', 3, 1, '2026-11-25', 'Menunggu verifikasi slip gaji', NOW(), NOW());

-- Rekening Simpanan
INSERT IGNORE INTO `rekening_simpanan` (`id_rekening`, `no_rekening`, `id_anggota`, `id_jenis_simpanan`, `saldo`, `tanggal_buka`, `status`, `created_at`, `updated_at`) VALUES
(1, 'REK-01-0001-2601', 1, 1, 500000.00, '2026-01-15', 'Aktif', NOW(), NOW()),
(2, 'REK-02-0001-2601', 1, 2, 1650000.00, '2026-01-15', 'Aktif', NOW(), NOW()),
(3, 'REK-03-0001-2601', 1, 3, 3500000.00, '2026-01-15', 'Aktif', NOW(), NOW()),
(4, 'REK-01-0002-2602', 2, 1, 500000.00, '2026-02-10', 'Aktif', NOW(), NOW()),
(5, 'REK-02-0002-2602', 2, 2, 1500000.00, '2026-02-10', 'Aktif', NOW(), NOW()),
(6, 'REK-03-0002-2602', 2, 3, 4200000.00, '2026-02-10', 'Aktif', NOW(), NOW()),
(7, 'REK-01-0003-2611', 3, 1, 500000.00, '2026-11-25', 'Aktif', NOW(), NOW()),
(8, 'REK-02-0003-2611', 3, 2, 0.00, '2026-11-25', 'Aktif', NOW(), NOW()),
(9, 'REK-03-0003-2611', 3, 3, 1000000.00, '2026-11-25', 'Aktif', NOW(), NOW());

-- Transaksi Kas & Kuitansi Awal
INSERT IGNORE INTO `transaksi_kas` (`id_transaksi_kas`, `no_transaksi`, `tanggal_transaksi`, `arah`, `id_kategori_kas`, `id_metode_pembayaran`, `jumlah`, `keterangan`, `id_pengguna_bendahara`, `created_at`, `updated_at`) VALUES
(1, 'KAS-202611-0001', '2026-11-25', 'Masuk', 1, 3, 150000.00, 'Setoran Simpanan Wajib Siti Aminah (11/2026)', 2, NOW(), NOW()),
(2, 'KAS-202611-0002', '2026-11-27', 'Masuk', 1, 2, 500000.00, 'Setoran Simpanan Sukarela Budi Santoso', 2, NOW(), NOW());

INSERT IGNORE INTO `kuitansi` (`id_kuitansi`, `no_kuitansi`, `id_transaksi_kas`, `tanggal_cetak`, `id_pengguna_pencetak`, `created_at`, `updated_at`) VALUES
(1, 'KWT-202611-0001', 1, '2026-11-25', 2, NOW(), NOW()),
(2, 'KWT-202611-0002', 2, '2026-11-27', 2, NOW(), NOW());

INSERT IGNORE INTO `transfer_bank` (`id_transfer`, `id_transaksi_kas`, `id_bank`, `no_rekening_tujuan`, `nama_pemilik_rekening`, `no_referensi_transfer`, `tanggal_transfer`, `status`, `created_at`, `updated_at`) VALUES
(1, 2, 1, '2100.0210.12345-0', 'Budi Santoso', 'TRF-202611-0001', '2026-11-27', 'Berhasil', NOW(), NOW());

INSERT IGNORE INTO `transaksi_simpanan` (`id_transaksi_simpanan`, `no_transaksi_simpanan`, `id_rekening`, `jenis_mutasi`, `tanggal_transaksi`, `jumlah`, `saldo_sebelum`, `saldo_sesudah`, `id_transaksi_kas`, `id_pengguna_petugas`, `created_at`, `updated_at`) VALUES
(1, 'SMP-202611-0001', 5, 'Setoran', '2026-11-25', 150000.00, 1350000.00, 1500000.00, 1, 2, NOW(), NOW()),
(2, 'SMP-202611-0002', 3, 'Setoran', '2026-11-27', 500000.00, 3000000.00, 3500000.00, 2, 2, NOW(), NOW());

-- Kewajiban Simpanan Wajib (Nov 2026)
INSERT IGNORE INTO `kewajiban_simpanan_wajib` (`id_kewajiban`, `id_anggota`, `id_periode`, `jumlah_tagihan`, `tanggal_jatuh_tempo`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 150000.00, '2026-11-30', 'Lunas', NOW(), NOW()),
(2, 2, 2, 150000.00, '2026-11-30', 'Lunas', NOW(), NOW()),
(3, 3, 2, 150000.00, '2026-11-30', 'Belum Lunas', NOW(), NOW());

-- Permohonan Perubahan Data
INSERT IGNORE INTO `permohonan_perubahan_data` (`id_permohonan`, `no_formulir`, `id_anggota`, `tanggal_permohonan`, `id_pengguna_penerima`, `status`, `created_at`, `updated_at`) VALUES
(1, 'UBH-202611-001', 1, '2026-11-26', 1, 'Menunggu Konfirmasi', NOW(), NOW());

INSERT IGNORE INTO `detail_perubahan_data` (`id_detail`, `id_permohonan`, `nama_field`, `data_lama`, `data_baru`, `created_at`, `updated_at`) VALUES
(1, 1, 'no_hp', '081267891122', '081267899999', NOW(), NOW());

-- Permintaan Penarikan
INSERT IGNORE INTO `permintaan_penarikan` (`id_permintaan_penarikan`, `no_permintaan`, `id_rekening`, `tanggal_permintaan`, `jumlah_diminta`, `alasan`, `id_status_pengajuan`, `id_pengguna_petugas`, `created_at`, `updated_at`) VALUES
(1, 'TRK-202611-001', 6, '2026-11-26', 1500000.00, 'Keperluan biaya pendidikan | Transfer Bank Nagari (2100.0210.88912-1)', 2, 2, NOW(), NOW());

-- Pengajuan Pinjaman (1 menunggu analisis, 1 menunggu keputusan)
INSERT IGNORE INTO `pengajuan_pinjaman` (`id_pengajuan`, `no_pengajuan`, `id_anggota`, `tanggal_pengajuan`, `jumlah_diminta`, `tenor_bulan`, `tujuan_pinjaman`, `id_status_pengajuan`, `id_pengguna_penerima`, `created_at`, `updated_at`) VALUES
(1, 'PNJ-202611-001', 1, '2026-11-26', 15000000.00, 12, 'Renovasi rumah tinggal', 1, 2, NOW(), NOW()),
(2, 'PNJ-202611-002', 2, '2026-11-20', 8000000.00, 6, 'Biaya pendidikan keluarga', 2, 2, NOW(), NOW());

INSERT IGNORE INTO `analisis_pinjaman` (`id_analisis`, `id_pengajuan`, `tanggal_analisis`, `penghasilan_tercatat`, `estimasi_angsuran`, `rasio_angsuran`, `catatan_analisis`, `rekomendasi`, `id_pengguna_analis`, `created_at`, `updated_at`) VALUES
(1, 2, '2026-11-22', 5800000.00, 1453333.33, 25.06, 'Penghasilan stabil dan rasio cicilan sehat di bawah 35%.', 'Layak', 3, NOW(), NOW());

COMMIT;
