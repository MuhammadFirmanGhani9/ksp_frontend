-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 27 Nov 2026 pada 18.23
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `koperasi_db`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `analisis_pinjaman`
--

CREATE TABLE `analisis_pinjaman` (
  `id_analisis` int(10) UNSIGNED NOT NULL,
  `id_pengajuan` int(10) UNSIGNED NOT NULL,
  `tanggal_analisis` date NOT NULL,
  `penghasilan_tercatat` decimal(15,2) NOT NULL,
  `estimasi_angsuran` decimal(15,2) NOT NULL,
  `rasio_angsuran` decimal(5,2) NOT NULL,
  `catatan_analisis` text DEFAULT NULL,
  `rekomendasi` varchar(30) NOT NULL,
  `id_pengguna_analis` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `anggota`
--

CREATE TABLE `anggota` (
  `id_anggota` int(10) UNSIGNED NOT NULL,
  `no_anggota` varchar(30) NOT NULL,
  `nik` varchar(16) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `tempat_lahir` varchar(100) NOT NULL,
  `tanggal_lahir` date NOT NULL,
  `jenis_kelamin` char(1) NOT NULL,
  `id_status_perkawinan` int(10) UNSIGNED NOT NULL,
  `alamat` text NOT NULL,
  `no_hp` varchar(20) NOT NULL,
  `email` varchar(100) NOT NULL,
  `id_pekerjaan` int(10) UNSIGNED NOT NULL,
  `id_unit_kerja` int(10) UNSIGNED NOT NULL,
  `nip_id_karyawan` varchar(30) NOT NULL,
  `penghasilan_per_bulan` decimal(15,2) NOT NULL,
  `id_status_keanggotaan` int(10) UNSIGNED NOT NULL,
  `tanggal_aktif` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `bank`
--

CREATE TABLE `bank` (
  `id_bank` int(10) UNSIGNED NOT NULL,
  `nama_bank` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `bukti_potongan_gaji`
--

CREATE TABLE `bukti_potongan_gaji` (
  `id_bukti_potongan` int(10) UNSIGNED NOT NULL,
  `no_bukti` varchar(30) NOT NULL,
  `id_hasil_potongan` int(10) UNSIGNED NOT NULL,
  `tanggal_bukti` date NOT NULL,
  `path_file` varchar(255) DEFAULT NULL,
  `id_pengguna_petugas` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `daftar_potongan_gaji`
--

CREATE TABLE `daftar_potongan_gaji` (
  `id_daftar_potongan` int(10) UNSIGNED NOT NULL,
  `no_daftar` varchar(30) NOT NULL,
  `id_periode` int(10) UNSIGNED NOT NULL,
  `tanggal_buat` date NOT NULL,
  `id_pengguna_pembuat` int(10) UNSIGNED NOT NULL,
  `status` varchar(30) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `detail_perubahan_data`
--

CREATE TABLE `detail_perubahan_data` (
  `id_detail` int(10) UNSIGNED NOT NULL,
  `id_permohonan` int(10) UNSIGNED NOT NULL,
  `nama_field` varchar(100) NOT NULL,
  `data_lama` text DEFAULT NULL,
  `data_baru` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `detail_potongan_gaji`
--

CREATE TABLE `detail_potongan_gaji` (
  `id_detail_potongan` int(10) UNSIGNED NOT NULL,
  `id_daftar_potongan` int(10) UNSIGNED NOT NULL,
  `id_anggota` int(10) UNSIGNED NOT NULL,
  `jenis_tagihan` varchar(50) NOT NULL,
  `id_referensi_tagihan` int(10) UNSIGNED NOT NULL,
  `jumlah_tagihan` decimal(15,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `dokumen_anggota`
--

CREATE TABLE `dokumen_anggota` (
  `id_dokumen` int(10) UNSIGNED NOT NULL,
  `id_anggota` int(10) UNSIGNED NOT NULL,
  `id_jenis_dokumen` int(10) UNSIGNED NOT NULL,
  `path_file` varchar(255) NOT NULL,
  `tanggal_upload` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `dokumen_perubahan_data`
--

CREATE TABLE `dokumen_perubahan_data` (
  `id_dokumen_perubahan` int(10) UNSIGNED NOT NULL,
  `id_permohonan` int(10) UNSIGNED NOT NULL,
  `id_jenis_dokumen` int(10) UNSIGNED NOT NULL,
  `path_file` varchar(255) NOT NULL,
  `tanggal_upload` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hasil_potongan_gaji`
--

CREATE TABLE `hasil_potongan_gaji` (
  `id_hasil_potongan` int(10) UNSIGNED NOT NULL,
  `id_detail_potongan` int(10) UNSIGNED NOT NULL,
  `tanggal_terima` date NOT NULL,
  `jumlah_terpotong` decimal(15,2) NOT NULL,
  `status` varchar(30) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `jadwal_angsuran`
--

CREATE TABLE `jadwal_angsuran` (
  `id_jadwal` int(10) UNSIGNED NOT NULL,
  `id_pinjaman` int(10) UNSIGNED NOT NULL,
  `angsuran_ke` int(11) NOT NULL,
  `tanggal_jatuh_tempo` date NOT NULL,
  `pokok_tagihan` decimal(15,2) NOT NULL,
  `bunga_tagihan` decimal(15,2) NOT NULL,
  `total_tagihan` decimal(15,2) NOT NULL,
  `status` varchar(30) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `jenis_dokumen`
--

CREATE TABLE `jenis_dokumen` (
  `id_jenis_dokumen` int(10) UNSIGNED NOT NULL,
  `nama_dokumen` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `jenis_laporan`
--

CREATE TABLE `jenis_laporan` (
  `id_jenis_laporan` int(10) UNSIGNED NOT NULL,
  `nama_laporan` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `jenis_simpanan`
--

CREATE TABLE `jenis_simpanan` (
  `id_jenis_simpanan` int(10) UNSIGNED NOT NULL,
  `nama_simpanan` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `kategori_kas`
--

CREATE TABLE `kategori_kas` (
  `id_kategori_kas` int(10) UNSIGNED NOT NULL,
  `nama_kategori` varchar(100) NOT NULL,
  `arus` varchar(20) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `keputusan_pinjaman`
--

CREATE TABLE `keputusan_pinjaman` (
  `id_keputusan` int(10) UNSIGNED NOT NULL,
  `id_pengajuan` int(10) UNSIGNED NOT NULL,
  `tanggal_keputusan` date NOT NULL,
  `hasil` varchar(30) NOT NULL,
  `jumlah_disetujui` decimal(15,2) NOT NULL DEFAULT 0.00,
  `tenor_disetujui` int(11) NOT NULL DEFAULT 0,
  `bunga_persen` decimal(5,2) NOT NULL DEFAULT 0.00,
  `catatan` text DEFAULT NULL,
  `id_pengguna_pemutus` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `kewajiban_simpanan_wajib`
--

CREATE TABLE `kewajiban_simpanan_wajib` (
  `id_kewajiban` int(10) UNSIGNED NOT NULL,
  `id_anggota` int(10) UNSIGNED NOT NULL,
  `id_periode` int(10) UNSIGNED NOT NULL,
  `jumlah_tagihan` decimal(15,2) NOT NULL,
  `tanggal_jatuh_tempo` date NOT NULL,
  `status` varchar(30) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `konfirmasi_perubahan_data`
--

CREATE TABLE `konfirmasi_perubahan_data` (
  `id_konfirmasi` int(10) UNSIGNED NOT NULL,
  `no_konfirmasi` varchar(30) NOT NULL,
  `id_permohonan` int(10) UNSIGNED NOT NULL,
  `tanggal_konfirmasi` date NOT NULL,
  `id_pengguna_petugas` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `kuitansi`
--

CREATE TABLE `kuitansi` (
  `id_kuitansi` int(10) UNSIGNED NOT NULL,
  `no_kuitansi` varchar(30) NOT NULL,
  `id_transaksi_kas` int(10) UNSIGNED NOT NULL,
  `tanggal_cetak` date NOT NULL,
  `id_pengguna_pencetak` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `laporan_operasional`
--

CREATE TABLE `laporan_operasional` (
  `id_laporan` int(10) UNSIGNED NOT NULL,
  `no_laporan` varchar(30) NOT NULL,
  `id_permintaan_laporan` int(10) UNSIGNED NOT NULL,
  `tanggal_buat` date NOT NULL,
  `ringkasan_isi` text DEFAULT NULL,
  `path_file` varchar(255) NOT NULL,
  `id_pengguna_pembuat` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `metode_pembayaran`
--

CREATE TABLE `metode_pembayaran` (
  `id_metode_pembayaran` int(10) UNSIGNED NOT NULL,
  `nama_metode` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(5, '2026_11_27_143826_create_pekerjaan_table', 3),
(6, '2026_11_27_144035_create_unit_kerja_table', 4),
(7, '2026_11_27_144348_create_status_keanggotaan_table', 5),
(8, '2026_11_27_144531_create_peran_table', 6),
(9, '2026_11_27_153752_create_jenis_simpanan_table', 7),
(10, '2026_11_27_154048_create_status_pengajuan_table', 8),
(12, '2026_11_27_154343_create_kategori_kas_table', 10),
(13, '2026_11_27_154501_create_bank_table', 11),
(14, '2026_11_27_154849_create_jenis_dokumen_table', 12),
(15, '2026_11_27_155046_create_jenis_laporan_table', 13),
(16, '2026_11_27_155249_create_status_pinjaman_table', 14),
(17, '2026_11_27_155359_create_periode_table', 15),
(18, '2026_11_27_155532_create_pengguna_table', 16),
(21, '2026_11_27_162027_create_status_perkawinan_table', 17),
(22, '2026_11_27_162252_create_anggota_table', 18),
(23, '2026_11_27_162451_create_pendaftaran_anggota_table', 19),
(24, '2026_11_27_162626_create_dokumen_anggota_table', 20),
(25, '2026_11_27_162956_create_permohonan_perubahan_data_table', 21),
(26, '2026_11_27_163122_create_detail_perubahan_data_table', 22),
(27, '2026_11_27_163243_create_konfirmasi_perubahan_data_table', 23),
(28, '2026_11_27_163452_create_dokumen_perubahan_data_table', 24),
(30, '2026_11_27_154223_create_metode_pembayaran_table', 25),
(31, '2026_11_27_163452_create_transaksi_kas_table', 25),
(32, '2026_11_27_163453_create_kuitansi_table', 25),
(33, '2026_11_27_163453_create_transfer_bank_table', 25),
(34, '2026_11_27_163454_create_rekening_simpanan_table', 25),
(35, '2026_11_27_164954_create_kewajiban_simpanan_wajib_table', 26),
(36, '2026_11_27_164954_create_permintaan_penarikan_table', 26),
(37, '2026_11_27_164955_create_pemberitahuan_penarikan_table', 26),
(38, '2026_11_27_164955_create_transaksi_simpanan_table', 26),
(39, '2026_11_27_164956_create_pengajuan_pinjaman_table', 26),
(40, '2026_11_27_165244_create_analisis_pinjaman_table', 27),
(41, '2026_11_27_165245_create_keputusan_pinjaman_table', 27),
(42, '2026_11_27_165245_create_surat_pinjaman_table', 27),
(43, '2026_11_27_165246_create_pinjaman_table', 28),
(44, '2026_11_27_170255_create_pencairan_pinjaman_table', 29),
(45, '2026_11_27_170642_create_jadwal_angsuran_table', 30),
(46, '2026_11_27_170643_create_daftar_potongan_gaji_table', 30),
(47, '2026_11_27_170643_create_pembayaran_angsuran_table', 30),
(48, '2026_11_27_170644_create_detail_potongan_gaji_table', 30),
(49, '2026_11_27_170644_create_hasil_potongan_gaji_table', 30),
(50, '2026_11_27_170902_create_bukti_potongan_gaji_table', 31),
(51, '2026_11_27_170903_create_permintaan_laporan_table', 32),
(52, '2026_11_27_171718_create_laporan_operasional_table', 33),
(53, '2026_11_27_171947_create_pengesahan_laporan_table', 34);

-- --------------------------------------------------------

--
-- Struktur dari tabel `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pekerjaan`
--

CREATE TABLE `pekerjaan` (
  `id_pekerjaan` int(10) UNSIGNED NOT NULL,
  `nama_pekerjaan` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pembayaran_angsuran`
--

CREATE TABLE `pembayaran_angsuran` (
  `id_pembayaran` int(10) UNSIGNED NOT NULL,
  `no_pembayaran` varchar(30) NOT NULL,
  `id_jadwal` int(10) UNSIGNED NOT NULL,
  `tanggal_bayar` date NOT NULL,
  `jumlah_bayar` decimal(15,2) NOT NULL,
  `id_metode_pembayaran` int(10) UNSIGNED NOT NULL,
  `id_transaksi_kas` int(10) UNSIGNED NOT NULL,
  `id_pengguna_petugas` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pemberitahuan_penarikan`
--

CREATE TABLE `pemberitahuan_penarikan` (
  `id_pemberitahuan` int(10) UNSIGNED NOT NULL,
  `no_pemberitahuan` varchar(30) NOT NULL,
  `id_permintaan_penarikan` int(10) UNSIGNED NOT NULL,
  `tanggal_pemberitahuan` date NOT NULL,
  `pesan` text NOT NULL,
  `id_pengguna_pengirim` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pencairan_pinjaman`
--

CREATE TABLE `pencairan_pinjaman` (
  `id_pencairan` int(10) UNSIGNED NOT NULL,
  `no_pencairan` varchar(30) NOT NULL,
  `id_pinjaman` int(10) UNSIGNED NOT NULL,
  `tanggal_pencairan` date NOT NULL,
  `jumlah_cair` decimal(15,2) NOT NULL,
  `id_metode_pembayaran` int(10) UNSIGNED NOT NULL,
  `id_transaksi_kas` int(10) UNSIGNED NOT NULL,
  `id_pengguna_petugas` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pendaftaran_anggota`
--

CREATE TABLE `pendaftaran_anggota` (
  `id_pendaftaran` int(10) UNSIGNED NOT NULL,
  `no_formulir` varchar(30) NOT NULL,
  `no_bukti_pendaftaran` varchar(30) NOT NULL,
  `id_anggota` int(10) UNSIGNED NOT NULL,
  `id_pengguna_penerima` int(10) UNSIGNED NOT NULL,
  `tanggal_daftar` date NOT NULL,
  `catatan` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengajuan_pinjaman`
--

CREATE TABLE `pengajuan_pinjaman` (
  `id_pengajuan` int(10) UNSIGNED NOT NULL,
  `no_pengajuan` varchar(30) NOT NULL,
  `id_anggota` int(10) UNSIGNED NOT NULL,
  `tanggal_pengajuan` date NOT NULL,
  `jumlah_diminta` decimal(15,2) NOT NULL,
  `tenor_bulan` int(11) NOT NULL,
  `tujuan_pinjaman` text NOT NULL,
  `id_status_pengajuan` int(10) UNSIGNED NOT NULL,
  `id_pengguna_penerima` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengesahan_laporan`
--

CREATE TABLE `pengesahan_laporan` (
  `id_pengesahan` int(10) UNSIGNED NOT NULL,
  `no_pengesahan` varchar(30) NOT NULL,
  `id_laporan` int(10) UNSIGNED NOT NULL,
  `tanggal_pengesahan` date NOT NULL,
  `status` varchar(30) NOT NULL,
  `catatan` text DEFAULT NULL,
  `id_pengguna_pengesah` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengguna`
--

CREATE TABLE `pengguna` (
  `id_pengguna` int(10) UNSIGNED NOT NULL,
  `id_peran` int(10) UNSIGNED NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `peran`
--

CREATE TABLE `peran` (
  `id_peran` int(10) UNSIGNED NOT NULL,
  `nama_peran` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `periode`
--

CREATE TABLE `periode` (
  `id_periode` int(10) UNSIGNED NOT NULL,
  `bulan` int(11) NOT NULL,
  `tahun` int(11) NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `permintaan_laporan`
--

CREATE TABLE `permintaan_laporan` (
  `id_permintaan_laporan` int(10) UNSIGNED NOT NULL,
  `no_permintaan` varchar(30) NOT NULL,
  `id_jenis_laporan` int(10) UNSIGNED NOT NULL,
  `id_periode` int(10) UNSIGNED NOT NULL,
  `tanggal_permintaan` date NOT NULL,
  `id_pengguna_peminta` int(10) UNSIGNED NOT NULL,
  `status` varchar(30) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `permintaan_penarikan`
--

CREATE TABLE `permintaan_penarikan` (
  `id_permintaan_penarikan` int(10) UNSIGNED NOT NULL,
  `no_permintaan` varchar(30) NOT NULL,
  `id_rekening` int(10) UNSIGNED NOT NULL,
  `tanggal_permintaan` date NOT NULL,
  `jumlah_diminta` decimal(15,2) NOT NULL,
  `alasan` text DEFAULT NULL,
  `id_status_pengajuan` int(10) UNSIGNED NOT NULL,
  `id_pengguna_petugas` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `permohonan_perubahan_data`
--

CREATE TABLE `permohonan_perubahan_data` (
  `id_permohonan` int(10) UNSIGNED NOT NULL,
  `no_formulir` varchar(30) NOT NULL,
  `id_anggota` int(10) UNSIGNED NOT NULL,
  `tanggal_permohonan` date NOT NULL,
  `id_pengguna_penerima` int(10) UNSIGNED NOT NULL,
  `status` varchar(30) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pinjaman`
--

CREATE TABLE `pinjaman` (
  `id_pinjaman` int(10) UNSIGNED NOT NULL,
  `no_pinjaman` varchar(30) NOT NULL,
  `id_keputusan` int(10) UNSIGNED NOT NULL,
  `id_anggota` int(10) UNSIGNED NOT NULL,
  `pokok_pinjaman` decimal(15,2) NOT NULL,
  `bunga_persen` decimal(5,2) NOT NULL,
  `tenor_bulan` int(11) NOT NULL,
  `angsuran_per_bulan` decimal(15,2) NOT NULL,
  `sisa_pokok` decimal(15,2) NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `id_status_pinjaman` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `rekening_simpanan`
--

CREATE TABLE `rekening_simpanan` (
  `id_rekening` int(10) UNSIGNED NOT NULL,
  `no_rekening` varchar(30) NOT NULL,
  `id_anggota` int(10) UNSIGNED NOT NULL,
  `id_jenis_simpanan` int(10) UNSIGNED NOT NULL,
  `saldo` decimal(15,2) NOT NULL DEFAULT 0.00,
  `tanggal_buka` date NOT NULL,
  `status` varchar(30) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `status_keanggotaan`
--

CREATE TABLE `status_keanggotaan` (
  `id_status_keanggotaan` int(10) UNSIGNED NOT NULL,
  `nama_status` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `status_pengajuan`
--

CREATE TABLE `status_pengajuan` (
  `id_status_pengajuan` int(10) UNSIGNED NOT NULL,
  `nama_status` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `status_perkawinan`
--

CREATE TABLE `status_perkawinan` (
  `id_status_perkawinan` int(10) UNSIGNED NOT NULL,
  `nama_status` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `status_pinjaman`
--

CREATE TABLE `status_pinjaman` (
  `id_status_pinjaman` int(10) UNSIGNED NOT NULL,
  `nama_status` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `surat_pinjaman`
--

CREATE TABLE `surat_pinjaman` (
  `id_surat` int(10) UNSIGNED NOT NULL,
  `no_surat` varchar(30) NOT NULL,
  `id_keputusan` int(10) UNSIGNED NOT NULL,
  `jenis_surat` varchar(30) NOT NULL,
  `tanggal_surat` date NOT NULL,
  `id_pengguna_pembuat` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `transaksi_kas`
--

CREATE TABLE `transaksi_kas` (
  `id_transaksi_kas` int(10) UNSIGNED NOT NULL,
  `no_transaksi` varchar(30) NOT NULL,
  `tanggal_transaksi` date NOT NULL,
  `arah` varchar(10) NOT NULL,
  `id_kategori_kas` int(10) UNSIGNED NOT NULL,
  `id_metode_pembayaran` int(10) UNSIGNED NOT NULL,
  `jumlah` decimal(15,2) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `id_pengguna_bendahara` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `transaksi_simpanan`
--

CREATE TABLE `transaksi_simpanan` (
  `id_transaksi_simpanan` int(10) UNSIGNED NOT NULL,
  `no_transaksi_simpanan` varchar(30) NOT NULL,
  `id_rekening` int(10) UNSIGNED NOT NULL,
  `jenis_mutasi` varchar(20) NOT NULL,
  `tanggal_transaksi` date NOT NULL,
  `jumlah` decimal(15,2) NOT NULL,
  `saldo_sebelum` decimal(15,2) NOT NULL,
  `saldo_sesudah` decimal(15,2) NOT NULL,
  `id_transaksi_kas` int(10) UNSIGNED NOT NULL,
  `id_pengguna_petugas` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `transfer_bank`
--

CREATE TABLE `transfer_bank` (
  `id_transfer` int(10) UNSIGNED NOT NULL,
  `id_transaksi_kas` int(10) UNSIGNED NOT NULL,
  `id_bank` int(10) UNSIGNED NOT NULL,
  `no_rekening_tujuan` varchar(50) NOT NULL,
  `nama_pemilik_rekening` varchar(100) NOT NULL,
  `no_referensi_transfer` varchar(50) NOT NULL,
  `tanggal_transfer` date NOT NULL,
  `status` varchar(30) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `unit_kerja`
--

CREATE TABLE `unit_kerja` (
  `id_unit_kerja` int(10) UNSIGNED NOT NULL,
  `nama_unit` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `analisis_pinjaman`
--
ALTER TABLE `analisis_pinjaman`
  ADD PRIMARY KEY (`id_analisis`),
  ADD KEY `analisis_pinjaman_id_pengajuan_foreign` (`id_pengajuan`),
  ADD KEY `analisis_pinjaman_id_pengguna_analis_foreign` (`id_pengguna_analis`);

--
-- Indeks untuk tabel `anggota`
--
ALTER TABLE `anggota`
  ADD PRIMARY KEY (`id_anggota`),
  ADD UNIQUE KEY `anggota_no_anggota_unique` (`no_anggota`),
  ADD UNIQUE KEY `anggota_nik_unique` (`nik`),
  ADD UNIQUE KEY `anggota_nip_id_karyawan_unique` (`nip_id_karyawan`),
  ADD KEY `anggota_id_status_perkawinan_foreign` (`id_status_perkawinan`),
  ADD KEY `anggota_id_pekerjaan_foreign` (`id_pekerjaan`),
  ADD KEY `anggota_id_unit_kerja_foreign` (`id_unit_kerja`),
  ADD KEY `anggota_id_status_keanggotaan_foreign` (`id_status_keanggotaan`);

--
-- Indeks untuk tabel `bank`
--
ALTER TABLE `bank`
  ADD PRIMARY KEY (`id_bank`),
  ADD UNIQUE KEY `bank_nama_bank_unique` (`nama_bank`);

--
-- Indeks untuk tabel `bukti_potongan_gaji`
--
ALTER TABLE `bukti_potongan_gaji`
  ADD PRIMARY KEY (`id_bukti_potongan`),
  ADD UNIQUE KEY `bukti_potongan_gaji_no_bukti_unique` (`no_bukti`),
  ADD KEY `bukti_potongan_gaji_id_hasil_potongan_foreign` (`id_hasil_potongan`),
  ADD KEY `bukti_potongan_gaji_id_pengguna_petugas_foreign` (`id_pengguna_petugas`);

--
-- Indeks untuk tabel `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`);

--
-- Indeks untuk tabel `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`);

--
-- Indeks untuk tabel `daftar_potongan_gaji`
--
ALTER TABLE `daftar_potongan_gaji`
  ADD PRIMARY KEY (`id_daftar_potongan`),
  ADD UNIQUE KEY `daftar_potongan_gaji_no_daftar_unique` (`no_daftar`),
  ADD KEY `daftar_potongan_gaji_id_periode_foreign` (`id_periode`),
  ADD KEY `daftar_potongan_gaji_id_pengguna_pembuat_foreign` (`id_pengguna_pembuat`);

--
-- Indeks untuk tabel `detail_perubahan_data`
--
ALTER TABLE `detail_perubahan_data`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `detail_perubahan_data_id_permohonan_foreign` (`id_permohonan`);

--
-- Indeks untuk tabel `detail_potongan_gaji`
--
ALTER TABLE `detail_potongan_gaji`
  ADD PRIMARY KEY (`id_detail_potongan`),
  ADD KEY `detail_potongan_gaji_id_daftar_potongan_foreign` (`id_daftar_potongan`),
  ADD KEY `detail_potongan_gaji_id_anggota_foreign` (`id_anggota`);

--
-- Indeks untuk tabel `dokumen_anggota`
--
ALTER TABLE `dokumen_anggota`
  ADD PRIMARY KEY (`id_dokumen`),
  ADD KEY `dokumen_anggota_id_anggota_foreign` (`id_anggota`),
  ADD KEY `dokumen_anggota_id_jenis_dokumen_foreign` (`id_jenis_dokumen`);

--
-- Indeks untuk tabel `dokumen_perubahan_data`
--
ALTER TABLE `dokumen_perubahan_data`
  ADD PRIMARY KEY (`id_dokumen_perubahan`),
  ADD KEY `dokumen_perubahan_data_id_permohonan_foreign` (`id_permohonan`),
  ADD KEY `dokumen_perubahan_data_id_jenis_dokumen_foreign` (`id_jenis_dokumen`);

--
-- Indeks untuk tabel `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indeks untuk tabel `hasil_potongan_gaji`
--
ALTER TABLE `hasil_potongan_gaji`
  ADD PRIMARY KEY (`id_hasil_potongan`),
  ADD KEY `hasil_potongan_gaji_id_detail_potongan_foreign` (`id_detail_potongan`);

--
-- Indeks untuk tabel `jadwal_angsuran`
--
ALTER TABLE `jadwal_angsuran`
  ADD PRIMARY KEY (`id_jadwal`),
  ADD KEY `jadwal_angsuran_id_pinjaman_foreign` (`id_pinjaman`);

--
-- Indeks untuk tabel `jenis_dokumen`
--
ALTER TABLE `jenis_dokumen`
  ADD PRIMARY KEY (`id_jenis_dokumen`),
  ADD UNIQUE KEY `jenis_dokumen_nama_dokumen_unique` (`nama_dokumen`);

--
-- Indeks untuk tabel `jenis_laporan`
--
ALTER TABLE `jenis_laporan`
  ADD PRIMARY KEY (`id_jenis_laporan`),
  ADD UNIQUE KEY `jenis_laporan_nama_laporan_unique` (`nama_laporan`);

--
-- Indeks untuk tabel `jenis_simpanan`
--
ALTER TABLE `jenis_simpanan`
  ADD PRIMARY KEY (`id_jenis_simpanan`),
  ADD UNIQUE KEY `jenis_simpanan_nama_simpanan_unique` (`nama_simpanan`);

--
-- Indeks untuk tabel `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indeks untuk tabel `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `kategori_kas`
--
ALTER TABLE `kategori_kas`
  ADD PRIMARY KEY (`id_kategori_kas`),
  ADD UNIQUE KEY `kategori_kas_nama_kategori_unique` (`nama_kategori`);

--
-- Indeks untuk tabel `keputusan_pinjaman`
--
ALTER TABLE `keputusan_pinjaman`
  ADD PRIMARY KEY (`id_keputusan`),
  ADD KEY `keputusan_pinjaman_id_pengajuan_foreign` (`id_pengajuan`),
  ADD KEY `keputusan_pinjaman_id_pengguna_pemutus_foreign` (`id_pengguna_pemutus`);

--
-- Indeks untuk tabel `kewajiban_simpanan_wajib`
--
ALTER TABLE `kewajiban_simpanan_wajib`
  ADD PRIMARY KEY (`id_kewajiban`),
  ADD KEY `kewajiban_simpanan_wajib_id_anggota_foreign` (`id_anggota`),
  ADD KEY `kewajiban_simpanan_wajib_id_periode_foreign` (`id_periode`);

--
-- Indeks untuk tabel `konfirmasi_perubahan_data`
--
ALTER TABLE `konfirmasi_perubahan_data`
  ADD PRIMARY KEY (`id_konfirmasi`),
  ADD UNIQUE KEY `konfirmasi_perubahan_data_no_konfirmasi_unique` (`no_konfirmasi`),
  ADD KEY `konfirmasi_perubahan_data_id_permohonan_foreign` (`id_permohonan`),
  ADD KEY `konfirmasi_perubahan_data_id_pengguna_petugas_foreign` (`id_pengguna_petugas`);

--
-- Indeks untuk tabel `kuitansi`
--
ALTER TABLE `kuitansi`
  ADD PRIMARY KEY (`id_kuitansi`),
  ADD UNIQUE KEY `kuitansi_no_kuitansi_unique` (`no_kuitansi`),
  ADD KEY `kuitansi_id_transaksi_kas_foreign` (`id_transaksi_kas`),
  ADD KEY `kuitansi_id_pengguna_pencetak_foreign` (`id_pengguna_pencetak`);

--
-- Indeks untuk tabel `laporan_operasional`
--
ALTER TABLE `laporan_operasional`
  ADD PRIMARY KEY (`id_laporan`),
  ADD UNIQUE KEY `laporan_operasional_no_laporan_unique` (`no_laporan`),
  ADD KEY `laporan_operasional_id_permintaan_laporan_foreign` (`id_permintaan_laporan`),
  ADD KEY `laporan_operasional_id_pengguna_pembuat_foreign` (`id_pengguna_pembuat`);

--
-- Indeks untuk tabel `metode_pembayaran`
--
ALTER TABLE `metode_pembayaran`
  ADD PRIMARY KEY (`id_metode_pembayaran`),
  ADD UNIQUE KEY `metode_pembayaran_nama_metode_unique` (`nama_metode`);

--
-- Indeks untuk tabel `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indeks untuk tabel `pekerjaan`
--
ALTER TABLE `pekerjaan`
  ADD PRIMARY KEY (`id_pekerjaan`),
  ADD UNIQUE KEY `pekerjaan_nama_pekerjaan_unique` (`nama_pekerjaan`);

--
-- Indeks untuk tabel `pembayaran_angsuran`
--
ALTER TABLE `pembayaran_angsuran`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD UNIQUE KEY `pembayaran_angsuran_no_pembayaran_unique` (`no_pembayaran`),
  ADD KEY `pembayaran_angsuran_id_jadwal_foreign` (`id_jadwal`),
  ADD KEY `pembayaran_angsuran_id_metode_pembayaran_foreign` (`id_metode_pembayaran`),
  ADD KEY `pembayaran_angsuran_id_transaksi_kas_foreign` (`id_transaksi_kas`),
  ADD KEY `pembayaran_angsuran_id_pengguna_petugas_foreign` (`id_pengguna_petugas`);

--
-- Indeks untuk tabel `pemberitahuan_penarikan`
--
ALTER TABLE `pemberitahuan_penarikan`
  ADD PRIMARY KEY (`id_pemberitahuan`),
  ADD UNIQUE KEY `pemberitahuan_penarikan_no_pemberitahuan_unique` (`no_pemberitahuan`),
  ADD KEY `pemberitahuan_penarikan_id_permintaan_penarikan_foreign` (`id_permintaan_penarikan`),
  ADD KEY `pemberitahuan_penarikan_id_pengguna_pengirim_foreign` (`id_pengguna_pengirim`);

--
-- Indeks untuk tabel `pencairan_pinjaman`
--
ALTER TABLE `pencairan_pinjaman`
  ADD PRIMARY KEY (`id_pencairan`),
  ADD UNIQUE KEY `pencairan_pinjaman_no_pencairan_unique` (`no_pencairan`),
  ADD KEY `pencairan_pinjaman_id_pinjaman_foreign` (`id_pinjaman`),
  ADD KEY `pencairan_pinjaman_id_metode_pembayaran_foreign` (`id_metode_pembayaran`),
  ADD KEY `pencairan_pinjaman_id_transaksi_kas_foreign` (`id_transaksi_kas`),
  ADD KEY `pencairan_pinjaman_id_pengguna_petugas_foreign` (`id_pengguna_petugas`);

--
-- Indeks untuk tabel `pendaftaran_anggota`
--
ALTER TABLE `pendaftaran_anggota`
  ADD PRIMARY KEY (`id_pendaftaran`),
  ADD UNIQUE KEY `pendaftaran_anggota_no_formulir_unique` (`no_formulir`),
  ADD UNIQUE KEY `pendaftaran_anggota_no_bukti_pendaftaran_unique` (`no_bukti_pendaftaran`),
  ADD KEY `pendaftaran_anggota_id_anggota_foreign` (`id_anggota`),
  ADD KEY `pendaftaran_anggota_id_pengguna_penerima_foreign` (`id_pengguna_penerima`);

--
-- Indeks untuk tabel `pengajuan_pinjaman`
--
ALTER TABLE `pengajuan_pinjaman`
  ADD PRIMARY KEY (`id_pengajuan`),
  ADD UNIQUE KEY `pengajuan_pinjaman_no_pengajuan_unique` (`no_pengajuan`),
  ADD KEY `pengajuan_pinjaman_id_anggota_foreign` (`id_anggota`),
  ADD KEY `pengajuan_pinjaman_id_status_pengajuan_foreign` (`id_status_pengajuan`),
  ADD KEY `pengajuan_pinjaman_id_pengguna_penerima_foreign` (`id_pengguna_penerima`);

--
-- Indeks untuk tabel `pengesahan_laporan`
--
ALTER TABLE `pengesahan_laporan`
  ADD PRIMARY KEY (`id_pengesahan`),
  ADD UNIQUE KEY `pengesahan_laporan_no_pengesahan_unique` (`no_pengesahan`),
  ADD KEY `pengesahan_laporan_id_laporan_foreign` (`id_laporan`),
  ADD KEY `pengesahan_laporan_id_pengguna_pengesah_foreign` (`id_pengguna_pengesah`);

--
-- Indeks untuk tabel `pengguna`
--
ALTER TABLE `pengguna`
  ADD PRIMARY KEY (`id_pengguna`),
  ADD UNIQUE KEY `pengguna_username_unique` (`username`),
  ADD KEY `pengguna_id_peran_foreign` (`id_peran`);

--
-- Indeks untuk tabel `peran`
--
ALTER TABLE `peran`
  ADD PRIMARY KEY (`id_peran`),
  ADD UNIQUE KEY `peran_nama_peran_unique` (`nama_peran`);

--
-- Indeks untuk tabel `periode`
--
ALTER TABLE `periode`
  ADD PRIMARY KEY (`id_periode`);

--
-- Indeks untuk tabel `permintaan_laporan`
--
ALTER TABLE `permintaan_laporan`
  ADD PRIMARY KEY (`id_permintaan_laporan`),
  ADD UNIQUE KEY `permintaan_laporan_no_permintaan_unique` (`no_permintaan`),
  ADD KEY `permintaan_laporan_id_jenis_laporan_foreign` (`id_jenis_laporan`),
  ADD KEY `permintaan_laporan_id_periode_foreign` (`id_periode`),
  ADD KEY `permintaan_laporan_id_pengguna_peminta_foreign` (`id_pengguna_peminta`);

--
-- Indeks untuk tabel `permintaan_penarikan`
--
ALTER TABLE `permintaan_penarikan`
  ADD PRIMARY KEY (`id_permintaan_penarikan`),
  ADD UNIQUE KEY `permintaan_penarikan_no_permintaan_unique` (`no_permintaan`),
  ADD KEY `permintaan_penarikan_id_rekening_foreign` (`id_rekening`),
  ADD KEY `permintaan_penarikan_id_status_pengajuan_foreign` (`id_status_pengajuan`),
  ADD KEY `permintaan_penarikan_id_pengguna_petugas_foreign` (`id_pengguna_petugas`);

--
-- Indeks untuk tabel `permohonan_perubahan_data`
--
ALTER TABLE `permohonan_perubahan_data`
  ADD PRIMARY KEY (`id_permohonan`),
  ADD UNIQUE KEY `permohonan_perubahan_data_no_formulir_unique` (`no_formulir`),
  ADD KEY `permohonan_perubahan_data_id_anggota_foreign` (`id_anggota`),
  ADD KEY `permohonan_perubahan_data_id_pengguna_penerima_foreign` (`id_pengguna_penerima`);

--
-- Indeks untuk tabel `pinjaman`
--
ALTER TABLE `pinjaman`
  ADD PRIMARY KEY (`id_pinjaman`),
  ADD UNIQUE KEY `pinjaman_no_pinjaman_unique` (`no_pinjaman`),
  ADD KEY `pinjaman_id_keputusan_foreign` (`id_keputusan`),
  ADD KEY `pinjaman_id_anggota_foreign` (`id_anggota`),
  ADD KEY `pinjaman_id_status_pinjaman_foreign` (`id_status_pinjaman`);

--
-- Indeks untuk tabel `rekening_simpanan`
--
ALTER TABLE `rekening_simpanan`
  ADD PRIMARY KEY (`id_rekening`),
  ADD UNIQUE KEY `rekening_simpanan_no_rekening_unique` (`no_rekening`),
  ADD KEY `rekening_simpanan_id_anggota_foreign` (`id_anggota`),
  ADD KEY `rekening_simpanan_id_jenis_simpanan_foreign` (`id_jenis_simpanan`);

--
-- Indeks untuk tabel `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indeks untuk tabel `status_keanggotaan`
--
ALTER TABLE `status_keanggotaan`
  ADD PRIMARY KEY (`id_status_keanggotaan`),
  ADD UNIQUE KEY `status_keanggotaan_nama_status_unique` (`nama_status`);

--
-- Indeks untuk tabel `status_pengajuan`
--
ALTER TABLE `status_pengajuan`
  ADD PRIMARY KEY (`id_status_pengajuan`),
  ADD UNIQUE KEY `status_pengajuan_nama_status_unique` (`nama_status`);

--
-- Indeks untuk tabel `status_perkawinan`
--
ALTER TABLE `status_perkawinan`
  ADD PRIMARY KEY (`id_status_perkawinan`),
  ADD UNIQUE KEY `status_perkawinan_nama_status_unique` (`nama_status`);

--
-- Indeks untuk tabel `status_pinjaman`
--
ALTER TABLE `status_pinjaman`
  ADD PRIMARY KEY (`id_status_pinjaman`),
  ADD UNIQUE KEY `status_pinjaman_nama_status_unique` (`nama_status`);

--
-- Indeks untuk tabel `surat_pinjaman`
--
ALTER TABLE `surat_pinjaman`
  ADD PRIMARY KEY (`id_surat`),
  ADD UNIQUE KEY `surat_pinjaman_no_surat_unique` (`no_surat`),
  ADD KEY `surat_pinjaman_id_keputusan_foreign` (`id_keputusan`),
  ADD KEY `surat_pinjaman_id_pengguna_pembuat_foreign` (`id_pengguna_pembuat`);

--
-- Indeks untuk tabel `transaksi_kas`
--
ALTER TABLE `transaksi_kas`
  ADD PRIMARY KEY (`id_transaksi_kas`),
  ADD UNIQUE KEY `transaksi_kas_no_transaksi_unique` (`no_transaksi`),
  ADD KEY `transaksi_kas_id_kategori_kas_foreign` (`id_kategori_kas`),
  ADD KEY `transaksi_kas_id_metode_pembayaran_foreign` (`id_metode_pembayaran`),
  ADD KEY `transaksi_kas_id_pengguna_bendahara_foreign` (`id_pengguna_bendahara`);

--
-- Indeks untuk tabel `transaksi_simpanan`
--
ALTER TABLE `transaksi_simpanan`
  ADD PRIMARY KEY (`id_transaksi_simpanan`),
  ADD UNIQUE KEY `transaksi_simpanan_no_transaksi_simpanan_unique` (`no_transaksi_simpanan`),
  ADD KEY `transaksi_simpanan_id_rekening_foreign` (`id_rekening`),
  ADD KEY `transaksi_simpanan_id_transaksi_kas_foreign` (`id_transaksi_kas`),
  ADD KEY `transaksi_simpanan_id_pengguna_petugas_foreign` (`id_pengguna_petugas`);

--
-- Indeks untuk tabel `transfer_bank`
--
ALTER TABLE `transfer_bank`
  ADD PRIMARY KEY (`id_transfer`),
  ADD UNIQUE KEY `transfer_bank_no_referensi_transfer_unique` (`no_referensi_transfer`),
  ADD KEY `transfer_bank_id_transaksi_kas_foreign` (`id_transaksi_kas`),
  ADD KEY `transfer_bank_id_bank_foreign` (`id_bank`);

--
-- Indeks untuk tabel `unit_kerja`
--
ALTER TABLE `unit_kerja`
  ADD PRIMARY KEY (`id_unit_kerja`),
  ADD UNIQUE KEY `unit_kerja_nama_unit_unique` (`nama_unit`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `analisis_pinjaman`
--
ALTER TABLE `analisis_pinjaman`
  MODIFY `id_analisis` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `anggota`
--
ALTER TABLE `anggota`
  MODIFY `id_anggota` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `bank`
--
ALTER TABLE `bank`
  MODIFY `id_bank` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `bukti_potongan_gaji`
--
ALTER TABLE `bukti_potongan_gaji`
  MODIFY `id_bukti_potongan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `daftar_potongan_gaji`
--
ALTER TABLE `daftar_potongan_gaji`
  MODIFY `id_daftar_potongan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `detail_perubahan_data`
--
ALTER TABLE `detail_perubahan_data`
  MODIFY `id_detail` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `detail_potongan_gaji`
--
ALTER TABLE `detail_potongan_gaji`
  MODIFY `id_detail_potongan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `dokumen_anggota`
--
ALTER TABLE `dokumen_anggota`
  MODIFY `id_dokumen` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `dokumen_perubahan_data`
--
ALTER TABLE `dokumen_perubahan_data`
  MODIFY `id_dokumen_perubahan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hasil_potongan_gaji`
--
ALTER TABLE `hasil_potongan_gaji`
  MODIFY `id_hasil_potongan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `jadwal_angsuran`
--
ALTER TABLE `jadwal_angsuran`
  MODIFY `id_jadwal` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `jenis_dokumen`
--
ALTER TABLE `jenis_dokumen`
  MODIFY `id_jenis_dokumen` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `jenis_laporan`
--
ALTER TABLE `jenis_laporan`
  MODIFY `id_jenis_laporan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `jenis_simpanan`
--
ALTER TABLE `jenis_simpanan`
  MODIFY `id_jenis_simpanan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `kategori_kas`
--
ALTER TABLE `kategori_kas`
  MODIFY `id_kategori_kas` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `keputusan_pinjaman`
--
ALTER TABLE `keputusan_pinjaman`
  MODIFY `id_keputusan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `kewajiban_simpanan_wajib`
--
ALTER TABLE `kewajiban_simpanan_wajib`
  MODIFY `id_kewajiban` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `konfirmasi_perubahan_data`
--
ALTER TABLE `konfirmasi_perubahan_data`
  MODIFY `id_konfirmasi` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `kuitansi`
--
ALTER TABLE `kuitansi`
  MODIFY `id_kuitansi` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `laporan_operasional`
--
ALTER TABLE `laporan_operasional`
  MODIFY `id_laporan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `metode_pembayaran`
--
ALTER TABLE `metode_pembayaran`
  MODIFY `id_metode_pembayaran` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=54;

--
-- AUTO_INCREMENT untuk tabel `pekerjaan`
--
ALTER TABLE `pekerjaan`
  MODIFY `id_pekerjaan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pembayaran_angsuran`
--
ALTER TABLE `pembayaran_angsuran`
  MODIFY `id_pembayaran` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pemberitahuan_penarikan`
--
ALTER TABLE `pemberitahuan_penarikan`
  MODIFY `id_pemberitahuan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pencairan_pinjaman`
--
ALTER TABLE `pencairan_pinjaman`
  MODIFY `id_pencairan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pendaftaran_anggota`
--
ALTER TABLE `pendaftaran_anggota`
  MODIFY `id_pendaftaran` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pengajuan_pinjaman`
--
ALTER TABLE `pengajuan_pinjaman`
  MODIFY `id_pengajuan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pengesahan_laporan`
--
ALTER TABLE `pengesahan_laporan`
  MODIFY `id_pengesahan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pengguna`
--
ALTER TABLE `pengguna`
  MODIFY `id_pengguna` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `peran`
--
ALTER TABLE `peran`
  MODIFY `id_peran` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `periode`
--
ALTER TABLE `periode`
  MODIFY `id_periode` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `permintaan_laporan`
--
ALTER TABLE `permintaan_laporan`
  MODIFY `id_permintaan_laporan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `permintaan_penarikan`
--
ALTER TABLE `permintaan_penarikan`
  MODIFY `id_permintaan_penarikan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `permohonan_perubahan_data`
--
ALTER TABLE `permohonan_perubahan_data`
  MODIFY `id_permohonan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pinjaman`
--
ALTER TABLE `pinjaman`
  MODIFY `id_pinjaman` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `rekening_simpanan`
--
ALTER TABLE `rekening_simpanan`
  MODIFY `id_rekening` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `status_keanggotaan`
--
ALTER TABLE `status_keanggotaan`
  MODIFY `id_status_keanggotaan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `status_pengajuan`
--
ALTER TABLE `status_pengajuan`
  MODIFY `id_status_pengajuan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `status_perkawinan`
--
ALTER TABLE `status_perkawinan`
  MODIFY `id_status_perkawinan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `status_pinjaman`
--
ALTER TABLE `status_pinjaman`
  MODIFY `id_status_pinjaman` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `surat_pinjaman`
--
ALTER TABLE `surat_pinjaman`
  MODIFY `id_surat` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `transaksi_kas`
--
ALTER TABLE `transaksi_kas`
  MODIFY `id_transaksi_kas` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `transaksi_simpanan`
--
ALTER TABLE `transaksi_simpanan`
  MODIFY `id_transaksi_simpanan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `transfer_bank`
--
ALTER TABLE `transfer_bank`
  MODIFY `id_transfer` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `unit_kerja`
--
ALTER TABLE `unit_kerja`
  MODIFY `id_unit_kerja` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `analisis_pinjaman`
--
ALTER TABLE `analisis_pinjaman`
  ADD CONSTRAINT `analisis_pinjaman_id_pengajuan_foreign` FOREIGN KEY (`id_pengajuan`) REFERENCES `pengajuan_pinjaman` (`id_pengajuan`) ON UPDATE CASCADE,
  ADD CONSTRAINT `analisis_pinjaman_id_pengguna_analis_foreign` FOREIGN KEY (`id_pengguna_analis`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `anggota`
--
ALTER TABLE `anggota`
  ADD CONSTRAINT `anggota_id_pekerjaan_foreign` FOREIGN KEY (`id_pekerjaan`) REFERENCES `pekerjaan` (`id_pekerjaan`) ON UPDATE CASCADE,
  ADD CONSTRAINT `anggota_id_status_keanggotaan_foreign` FOREIGN KEY (`id_status_keanggotaan`) REFERENCES `status_keanggotaan` (`id_status_keanggotaan`) ON UPDATE CASCADE,
  ADD CONSTRAINT `anggota_id_status_perkawinan_foreign` FOREIGN KEY (`id_status_perkawinan`) REFERENCES `status_perkawinan` (`id_status_perkawinan`) ON UPDATE CASCADE,
  ADD CONSTRAINT `anggota_id_unit_kerja_foreign` FOREIGN KEY (`id_unit_kerja`) REFERENCES `unit_kerja` (`id_unit_kerja`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `bukti_potongan_gaji`
--
ALTER TABLE `bukti_potongan_gaji`
  ADD CONSTRAINT `bukti_potongan_gaji_id_hasil_potongan_foreign` FOREIGN KEY (`id_hasil_potongan`) REFERENCES `hasil_potongan_gaji` (`id_hasil_potongan`) ON UPDATE CASCADE,
  ADD CONSTRAINT `bukti_potongan_gaji_id_pengguna_petugas_foreign` FOREIGN KEY (`id_pengguna_petugas`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `daftar_potongan_gaji`
--
ALTER TABLE `daftar_potongan_gaji`
  ADD CONSTRAINT `daftar_potongan_gaji_id_pengguna_pembuat_foreign` FOREIGN KEY (`id_pengguna_pembuat`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE,
  ADD CONSTRAINT `daftar_potongan_gaji_id_periode_foreign` FOREIGN KEY (`id_periode`) REFERENCES `periode` (`id_periode`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `detail_perubahan_data`
--
ALTER TABLE `detail_perubahan_data`
  ADD CONSTRAINT `detail_perubahan_data_id_permohonan_foreign` FOREIGN KEY (`id_permohonan`) REFERENCES `permohonan_perubahan_data` (`id_permohonan`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `detail_potongan_gaji`
--
ALTER TABLE `detail_potongan_gaji`
  ADD CONSTRAINT `detail_potongan_gaji_id_anggota_foreign` FOREIGN KEY (`id_anggota`) REFERENCES `anggota` (`id_anggota`) ON UPDATE CASCADE,
  ADD CONSTRAINT `detail_potongan_gaji_id_daftar_potongan_foreign` FOREIGN KEY (`id_daftar_potongan`) REFERENCES `daftar_potongan_gaji` (`id_daftar_potongan`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `dokumen_anggota`
--
ALTER TABLE `dokumen_anggota`
  ADD CONSTRAINT `dokumen_anggota_id_anggota_foreign` FOREIGN KEY (`id_anggota`) REFERENCES `anggota` (`id_anggota`) ON UPDATE CASCADE,
  ADD CONSTRAINT `dokumen_anggota_id_jenis_dokumen_foreign` FOREIGN KEY (`id_jenis_dokumen`) REFERENCES `jenis_dokumen` (`id_jenis_dokumen`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `dokumen_perubahan_data`
--
ALTER TABLE `dokumen_perubahan_data`
  ADD CONSTRAINT `dokumen_perubahan_data_id_jenis_dokumen_foreign` FOREIGN KEY (`id_jenis_dokumen`) REFERENCES `jenis_dokumen` (`id_jenis_dokumen`) ON UPDATE CASCADE,
  ADD CONSTRAINT `dokumen_perubahan_data_id_permohonan_foreign` FOREIGN KEY (`id_permohonan`) REFERENCES `permohonan_perubahan_data` (`id_permohonan`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `hasil_potongan_gaji`
--
ALTER TABLE `hasil_potongan_gaji`
  ADD CONSTRAINT `hasil_potongan_gaji_id_detail_potongan_foreign` FOREIGN KEY (`id_detail_potongan`) REFERENCES `detail_potongan_gaji` (`id_detail_potongan`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `jadwal_angsuran`
--
ALTER TABLE `jadwal_angsuran`
  ADD CONSTRAINT `jadwal_angsuran_id_pinjaman_foreign` FOREIGN KEY (`id_pinjaman`) REFERENCES `pinjaman` (`id_pinjaman`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `keputusan_pinjaman`
--
ALTER TABLE `keputusan_pinjaman`
  ADD CONSTRAINT `keputusan_pinjaman_id_pengajuan_foreign` FOREIGN KEY (`id_pengajuan`) REFERENCES `pengajuan_pinjaman` (`id_pengajuan`) ON UPDATE CASCADE,
  ADD CONSTRAINT `keputusan_pinjaman_id_pengguna_pemutus_foreign` FOREIGN KEY (`id_pengguna_pemutus`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `kewajiban_simpanan_wajib`
--
ALTER TABLE `kewajiban_simpanan_wajib`
  ADD CONSTRAINT `kewajiban_simpanan_wajib_id_anggota_foreign` FOREIGN KEY (`id_anggota`) REFERENCES `anggota` (`id_anggota`) ON UPDATE CASCADE,
  ADD CONSTRAINT `kewajiban_simpanan_wajib_id_periode_foreign` FOREIGN KEY (`id_periode`) REFERENCES `periode` (`id_periode`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `konfirmasi_perubahan_data`
--
ALTER TABLE `konfirmasi_perubahan_data`
  ADD CONSTRAINT `konfirmasi_perubahan_data_id_pengguna_petugas_foreign` FOREIGN KEY (`id_pengguna_petugas`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE,
  ADD CONSTRAINT `konfirmasi_perubahan_data_id_permohonan_foreign` FOREIGN KEY (`id_permohonan`) REFERENCES `permohonan_perubahan_data` (`id_permohonan`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `kuitansi`
--
ALTER TABLE `kuitansi`
  ADD CONSTRAINT `kuitansi_id_pengguna_pencetak_foreign` FOREIGN KEY (`id_pengguna_pencetak`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE,
  ADD CONSTRAINT `kuitansi_id_transaksi_kas_foreign` FOREIGN KEY (`id_transaksi_kas`) REFERENCES `transaksi_kas` (`id_transaksi_kas`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `laporan_operasional`
--
ALTER TABLE `laporan_operasional`
  ADD CONSTRAINT `laporan_operasional_id_pengguna_pembuat_foreign` FOREIGN KEY (`id_pengguna_pembuat`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE,
  ADD CONSTRAINT `laporan_operasional_id_permintaan_laporan_foreign` FOREIGN KEY (`id_permintaan_laporan`) REFERENCES `permintaan_laporan` (`id_permintaan_laporan`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pembayaran_angsuran`
--
ALTER TABLE `pembayaran_angsuran`
  ADD CONSTRAINT `pembayaran_angsuran_id_jadwal_foreign` FOREIGN KEY (`id_jadwal`) REFERENCES `jadwal_angsuran` (`id_jadwal`) ON UPDATE CASCADE,
  ADD CONSTRAINT `pembayaran_angsuran_id_metode_pembayaran_foreign` FOREIGN KEY (`id_metode_pembayaran`) REFERENCES `metode_pembayaran` (`id_metode_pembayaran`) ON UPDATE CASCADE,
  ADD CONSTRAINT `pembayaran_angsuran_id_pengguna_petugas_foreign` FOREIGN KEY (`id_pengguna_petugas`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE,
  ADD CONSTRAINT `pembayaran_angsuran_id_transaksi_kas_foreign` FOREIGN KEY (`id_transaksi_kas`) REFERENCES `transaksi_kas` (`id_transaksi_kas`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pemberitahuan_penarikan`
--
ALTER TABLE `pemberitahuan_penarikan`
  ADD CONSTRAINT `pemberitahuan_penarikan_id_pengguna_pengirim_foreign` FOREIGN KEY (`id_pengguna_pengirim`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE,
  ADD CONSTRAINT `pemberitahuan_penarikan_id_permintaan_penarikan_foreign` FOREIGN KEY (`id_permintaan_penarikan`) REFERENCES `permintaan_penarikan` (`id_permintaan_penarikan`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pencairan_pinjaman`
--
ALTER TABLE `pencairan_pinjaman`
  ADD CONSTRAINT `pencairan_pinjaman_id_metode_pembayaran_foreign` FOREIGN KEY (`id_metode_pembayaran`) REFERENCES `metode_pembayaran` (`id_metode_pembayaran`) ON UPDATE CASCADE,
  ADD CONSTRAINT `pencairan_pinjaman_id_pengguna_petugas_foreign` FOREIGN KEY (`id_pengguna_petugas`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE,
  ADD CONSTRAINT `pencairan_pinjaman_id_pinjaman_foreign` FOREIGN KEY (`id_pinjaman`) REFERENCES `pinjaman` (`id_pinjaman`) ON UPDATE CASCADE,
  ADD CONSTRAINT `pencairan_pinjaman_id_transaksi_kas_foreign` FOREIGN KEY (`id_transaksi_kas`) REFERENCES `transaksi_kas` (`id_transaksi_kas`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pendaftaran_anggota`
--
ALTER TABLE `pendaftaran_anggota`
  ADD CONSTRAINT `pendaftaran_anggota_id_anggota_foreign` FOREIGN KEY (`id_anggota`) REFERENCES `anggota` (`id_anggota`) ON UPDATE CASCADE,
  ADD CONSTRAINT `pendaftaran_anggota_id_pengguna_penerima_foreign` FOREIGN KEY (`id_pengguna_penerima`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pengajuan_pinjaman`
--
ALTER TABLE `pengajuan_pinjaman`
  ADD CONSTRAINT `pengajuan_pinjaman_id_anggota_foreign` FOREIGN KEY (`id_anggota`) REFERENCES `anggota` (`id_anggota`) ON UPDATE CASCADE,
  ADD CONSTRAINT `pengajuan_pinjaman_id_pengguna_penerima_foreign` FOREIGN KEY (`id_pengguna_penerima`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE,
  ADD CONSTRAINT `pengajuan_pinjaman_id_status_pengajuan_foreign` FOREIGN KEY (`id_status_pengajuan`) REFERENCES `status_pengajuan` (`id_status_pengajuan`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pengesahan_laporan`
--
ALTER TABLE `pengesahan_laporan`
  ADD CONSTRAINT `pengesahan_laporan_id_laporan_foreign` FOREIGN KEY (`id_laporan`) REFERENCES `laporan_operasional` (`id_laporan`) ON UPDATE CASCADE,
  ADD CONSTRAINT `pengesahan_laporan_id_pengguna_pengesah_foreign` FOREIGN KEY (`id_pengguna_pengesah`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pengguna`
--
ALTER TABLE `pengguna`
  ADD CONSTRAINT `pengguna_id_peran_foreign` FOREIGN KEY (`id_peran`) REFERENCES `peran` (`id_peran`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `permintaan_laporan`
--
ALTER TABLE `permintaan_laporan`
  ADD CONSTRAINT `permintaan_laporan_id_jenis_laporan_foreign` FOREIGN KEY (`id_jenis_laporan`) REFERENCES `jenis_laporan` (`id_jenis_laporan`) ON UPDATE CASCADE,
  ADD CONSTRAINT `permintaan_laporan_id_pengguna_peminta_foreign` FOREIGN KEY (`id_pengguna_peminta`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE,
  ADD CONSTRAINT `permintaan_laporan_id_periode_foreign` FOREIGN KEY (`id_periode`) REFERENCES `periode` (`id_periode`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `permintaan_penarikan`
--
ALTER TABLE `permintaan_penarikan`
  ADD CONSTRAINT `permintaan_penarikan_id_pengguna_petugas_foreign` FOREIGN KEY (`id_pengguna_petugas`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE,
  ADD CONSTRAINT `permintaan_penarikan_id_rekening_foreign` FOREIGN KEY (`id_rekening`) REFERENCES `rekening_simpanan` (`id_rekening`) ON UPDATE CASCADE,
  ADD CONSTRAINT `permintaan_penarikan_id_status_pengajuan_foreign` FOREIGN KEY (`id_status_pengajuan`) REFERENCES `status_pengajuan` (`id_status_pengajuan`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `permohonan_perubahan_data`
--
ALTER TABLE `permohonan_perubahan_data`
  ADD CONSTRAINT `permohonan_perubahan_data_id_anggota_foreign` FOREIGN KEY (`id_anggota`) REFERENCES `anggota` (`id_anggota`) ON UPDATE CASCADE,
  ADD CONSTRAINT `permohonan_perubahan_data_id_pengguna_penerima_foreign` FOREIGN KEY (`id_pengguna_penerima`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pinjaman`
--
ALTER TABLE `pinjaman`
  ADD CONSTRAINT `pinjaman_id_anggota_foreign` FOREIGN KEY (`id_anggota`) REFERENCES `anggota` (`id_anggota`) ON UPDATE CASCADE,
  ADD CONSTRAINT `pinjaman_id_keputusan_foreign` FOREIGN KEY (`id_keputusan`) REFERENCES `keputusan_pinjaman` (`id_keputusan`) ON UPDATE CASCADE,
  ADD CONSTRAINT `pinjaman_id_status_pinjaman_foreign` FOREIGN KEY (`id_status_pinjaman`) REFERENCES `status_pinjaman` (`id_status_pinjaman`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `rekening_simpanan`
--
ALTER TABLE `rekening_simpanan`
  ADD CONSTRAINT `rekening_simpanan_id_anggota_foreign` FOREIGN KEY (`id_anggota`) REFERENCES `anggota` (`id_anggota`) ON UPDATE CASCADE,
  ADD CONSTRAINT `rekening_simpanan_id_jenis_simpanan_foreign` FOREIGN KEY (`id_jenis_simpanan`) REFERENCES `jenis_simpanan` (`id_jenis_simpanan`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `surat_pinjaman`
--
ALTER TABLE `surat_pinjaman`
  ADD CONSTRAINT `surat_pinjaman_id_keputusan_foreign` FOREIGN KEY (`id_keputusan`) REFERENCES `keputusan_pinjaman` (`id_keputusan`) ON UPDATE CASCADE,
  ADD CONSTRAINT `surat_pinjaman_id_pengguna_pembuat_foreign` FOREIGN KEY (`id_pengguna_pembuat`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `transaksi_kas`
--
ALTER TABLE `transaksi_kas`
  ADD CONSTRAINT `transaksi_kas_id_kategori_kas_foreign` FOREIGN KEY (`id_kategori_kas`) REFERENCES `kategori_kas` (`id_kategori_kas`) ON UPDATE CASCADE,
  ADD CONSTRAINT `transaksi_kas_id_metode_pembayaran_foreign` FOREIGN KEY (`id_metode_pembayaran`) REFERENCES `metode_pembayaran` (`id_metode_pembayaran`) ON UPDATE CASCADE,
  ADD CONSTRAINT `transaksi_kas_id_pengguna_bendahara_foreign` FOREIGN KEY (`id_pengguna_bendahara`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `transaksi_simpanan`
--
ALTER TABLE `transaksi_simpanan`
  ADD CONSTRAINT `transaksi_simpanan_id_pengguna_petugas_foreign` FOREIGN KEY (`id_pengguna_petugas`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE,
  ADD CONSTRAINT `transaksi_simpanan_id_rekening_foreign` FOREIGN KEY (`id_rekening`) REFERENCES `rekening_simpanan` (`id_rekening`) ON UPDATE CASCADE,
  ADD CONSTRAINT `transaksi_simpanan_id_transaksi_kas_foreign` FOREIGN KEY (`id_transaksi_kas`) REFERENCES `transaksi_kas` (`id_transaksi_kas`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `transfer_bank`
--
ALTER TABLE `transfer_bank`
  ADD CONSTRAINT `transfer_bank_id_bank_foreign` FOREIGN KEY (`id_bank`) REFERENCES `bank` (`id_bank`) ON UPDATE CASCADE,
  ADD CONSTRAINT `transfer_bank_id_transaksi_kas_foreign` FOREIGN KEY (`id_transaksi_kas`) REFERENCES `transaksi_kas` (`id_transaksi_kas`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
