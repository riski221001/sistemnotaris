-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 22 Jun 2026 pada 03.29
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
-- Database: `notaris`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `documents`
--

CREATE TABLE `documents` (
  `id` int(11) NOT NULL,
  `no_berkas` varchar(100) NOT NULL,
  `source_type_id` int(11) NOT NULL,
  `nama_objek` varchar(255) NOT NULL,
  `nama_pemohon` varchar(255) DEFAULT NULL,
  `lokasi` varchar(255) DEFAULT NULL,
  `tanggal_masuk` date NOT NULL,
  `status_bayar` enum('-','DP','LUNAS') NOT NULL DEFAULT '-',
  `proses` varchar(255) NOT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `dp_amount` decimal(15,2) DEFAULT NULL,
  `cost_amount` decimal(15,2) DEFAULT NULL,
  `tujuan_proses` varchar(255) DEFAULT NULL,
  `keterangan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `documents`
--

INSERT INTO `documents` (`id`, `no_berkas`, `source_type_id`, `nama_objek`, `nama_pemohon`, `lokasi`, `tanggal_masuk`, `status_bayar`, `proses`, `created_by`, `created_at`, `updated_at`, `dp_amount`, `cost_amount`, `tujuan_proses`, `keterangan`) VALUES
(72, '1/2026', 8, 'Tanah', 'TES', 'Pakem', '2026-06-05', 'LUNAS', '', 19, '2026-06-05 09:08:53', '2026-06-05 09:30:01', 500000.00, 1000000.00, 'Balik', '');

-- --------------------------------------------------------

--
-- Struktur dari tabel `document_institutions`
--

CREATE TABLE `document_institutions` (
  `id` int(11) NOT NULL,
  `document_id` int(11) NOT NULL,
  `institution_id` int(11) NOT NULL,
  `assigned_by` int(11) NOT NULL,
  `assigned_at` datetime DEFAULT current_timestamp(),
  `status` enum('pending','in_progress','completed') DEFAULT 'pending',
  `realisasi_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `document_institutions`
--

INSERT INTO `document_institutions` (`id`, `document_id`, `institution_id`, `assigned_by`, `assigned_at`, `status`, `realisasi_date`) VALUES
(1, 72, 11, 19, '2026-06-05 09:08:53', 'pending', '2026-06-03'),
(2, 72, 12, 19, '2026-06-05 09:08:53', 'pending', '2026-07-02'),
(3, 72, 0, 19, '2026-06-05 09:09:23', 'pending', '2026-06-06');

-- --------------------------------------------------------

--
-- Struktur dari tabel `document_institution_stage_progress`
--

CREATE TABLE `document_institution_stage_progress` (
  `id` int(11) NOT NULL,
  `document_institution_id` int(11) NOT NULL,
  `stage_id` int(11) NOT NULL,
  `status` enum('pending','in_progress','completed') DEFAULT 'pending',
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp(),
  `notes` text DEFAULT NULL,
  `document_number` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `document_institution_stage_progress`
--

INSERT INTO `document_institution_stage_progress` (`id`, `document_institution_id`, `stage_id`, `status`, `updated_by`, `updated_at`, `notes`, `document_number`) VALUES
(1, 1, 41, 'completed', 19, '2026-06-05 09:09:59', 'TES', NULL),
(2, 1, 41, 'completed', 19, '2026-06-05 09:14:08', 'TES', NULL),
(3, 2, 42, 'completed', 19, '2026-06-05 09:14:41', '', NULL),
(4, 2, 43, 'completed', 19, '2026-06-05 09:31:23', '', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `document_verifications`
--

CREATE TABLE `document_verifications` (
  `id` int(11) NOT NULL,
  `document_id` int(11) DEFAULT NULL,
  `file_verification_id` int(11) DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reject_reason` text DEFAULT NULL,
  `verified_by` int(11) DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `document_verifications`
--

INSERT INTO `document_verifications` (`id`, `document_id`, `file_verification_id`, `status`, `created_at`, `reject_reason`, `verified_by`, `verified_at`) VALUES
(1, 72, 1, 'ACCEPT', '2026-06-05 02:28:11', NULL, 19, '2026-06-05 09:28:11');

-- --------------------------------------------------------

--
-- Struktur dari tabel `file_verifications`
--

CREATE TABLE `file_verifications` (
  `id` int(11) NOT NULL,
  `source_type_id` int(11) DEFAULT NULL,
  `document_name` varchar(255) DEFAULT NULL,
  `verified_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `file_verifications`
--

INSERT INTO `file_verifications` (`id`, `source_type_id`, `document_name`, `verified_by`, `created_at`) VALUES
(1, 8, 'Dokumen c', 19, '2026-06-05 02:20:47');

-- --------------------------------------------------------

--
-- Struktur dari tabel `institutions`
--

CREATE TABLE `institutions` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `institutions`
--

INSERT INTO `institutions` (`id`, `name`, `description`) VALUES
(1, 'BPN', NULL),
(2, 'Bapenda', NULL),
(3, 'KPP Pratama', NULL),
(4, 'Perijinan Cipta Karya', NULL),
(5, 'Bank BRI', NULL),
(6, 'Bank Mandiri', NULL),
(7, 'Bank BNI', NULL),
(8, 'Bank Jatim', NULL),
(9, 'Bank BTN', NULL),
(10, 'BPR', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `institution_stages`
--

CREATE TABLE `institution_stages` (
  `id` int(11) NOT NULL,
  `institution_id` int(11) NOT NULL,
  `stage_name` varchar(100) NOT NULL,
  `stage_order` int(11) DEFAULT 0,
  `description` text DEFAULT NULL,
  `require_document_number` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `institution_stages`
--

INSERT INTO `institution_stages` (`id`, `institution_id`, `stage_name`, `stage_order`, `description`, `require_document_number`) VALUES
(1, 1, 'Balik Nama', 1, NULL, 1),
(2, 1, 'Roya', 2, NULL, 1),
(3, 2, 'Pemetaan', 1, NULL, 0),
(4, 2, 'Mutasi', 2, NULL, 0),
(5, 2, 'Validasi', 3, NULL, 0),
(6, 4, 'Cek Berkas', 1, NULL, 0),
(7, 1, 'Peningkatan', 3, NULL, 0),
(8, 1, 'Merger', 4, NULL, 0),
(9, 1, 'Konversi', 5, NULL, 1),
(10, 5, 'Tanggal Realisasi', 1, NULL, 0),
(11, 3, 'Masuk', 1, NULL, 0),
(12, 3, 'Verifikasi Berkas', 2, NULL, 0),
(13, 3, 'Selesai', 3, NULL, 0),
(14, 1, 'Checking', 0, NULL, 0),
(15, 2, 'Checking', 0, NULL, 0),
(16, 3, 'Checking', 0, NULL, 0),
(17, 8, 'PK', 1, NULL, 0),
(18, 8, 'SKMHT', 2, NULL, 0),
(19, 8, 'HT', 3, NULL, 0),
(20, 8, 'Legalisasi', 4, NULL, 0),
(21, 8, 'Adendum', 5, NULL, 0),
(22, 9, 'PK', 1, NULL, 0),
(23, 9, 'SKMHT', 2, NULL, 0),
(24, 9, 'HT', 3, NULL, 0),
(26, 9, 'Legalisasi', 4, NULL, 0),
(27, 9, 'Adendum', 5, NULL, 0),
(28, 9, 'Pengakuan Hutang', 6, NULL, 0),
(29, 9, 'Kuasa', 7, NULL, 0),
(30, 7, 'PK', 1, NULL, 0),
(31, 7, 'SKMHT', 2, NULL, 0),
(32, 7, 'HT', 3, NULL, 0),
(33, 7, 'Legalisasi', 4, NULL, 0),
(34, 7, 'Adendum', 5, NULL, 0),
(35, 6, 'PK', 1, NULL, 0),
(36, 6, 'SKMHT', 2, NULL, 0),
(37, 6, 'HT', 3, NULL, 0),
(38, 6, 'Legalisasi', 4, NULL, 0),
(39, 6, 'Adendum', 5, NULL, 0),
(40, 0, 'Cek Berkas', 1, NULL, 1),
(41, 11, 'Cek Berkas', 1, NULL, 1),
(42, 12, 'Cek Berkas', 1, NULL, 1),
(43, 12, 'PK', 2, NULL, 1),
(44, 0, 'PK', 2, NULL, 1);

-- --------------------------------------------------------

--
-- Struktur dari tabel `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `document_id` int(11) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_type` enum('DP','PELUNASAN','LUNAS') NOT NULL,
  `payment_date` date NOT NULL,
  `created_by` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `payments`
--

INSERT INTO `payments` (`id`, `document_id`, `amount`, `payment_type`, `payment_date`, `created_by`) VALUES
(2, 72, 500000.00, 'DP', '2026-06-05', 19),
(3, 72, 500000.00, 'LUNAS', '2026-06-05', 19);

-- --------------------------------------------------------

--
-- Struktur dari tabel `receipts`
--

CREATE TABLE `receipts` (
  `id` int(11) NOT NULL,
  `payment_id` int(11) NOT NULL,
  `receipt_no` varchar(100) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `receipts`
--

INSERT INTO `receipts` (`id`, `payment_id`, `receipt_no`, `created_at`) VALUES
(2, 2, 'R-20260605-00002', '2026-06-05 09:29:47'),
(3, 3, 'R-20260605-00003', '2026-06-05 09:30:01');

-- --------------------------------------------------------

--
-- Struktur dari tabel `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `role_name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `roles`
--

INSERT INTO `roles` (`id`, `role_name`) VALUES
(1, 'admin'),
(2, 'karyawan');

-- --------------------------------------------------------

--
-- Struktur dari tabel `setting_nomor_berkas`
--

CREATE TABLE `setting_nomor_berkas` (
  `id` int(11) NOT NULL,
  `is_auto` tinyint(1) DEFAULT 0,
  `start_number` int(11) DEFAULT 1,
  `separator_char` varchar(10) DEFAULT '/',
  `suffix_year` varchar(10) DEFAULT NULL,
  `last_number` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `setting_nomor_berkas`
--

INSERT INTO `setting_nomor_berkas` (`id`, `is_auto`, `start_number`, `separator_char`, `suffix_year`, `last_number`) VALUES
(1, 1, 1, '/', '2026', 1);

-- --------------------------------------------------------

--
-- Struktur dari tabel `source_types`
--

CREATE TABLE `source_types` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `source_types`
--

INSERT INTO `source_types` (`id`, `name`, `description`) VALUES
(1, 'Umum', NULL),
(2, 'Bank BRI', NULL),
(3, 'Bank Mandiri', NULL),
(4, 'Bank BNI', NULL),
(5, 'Bank Jatim', NULL),
(6, 'Bank BTN', NULL),
(7, 'BPR / BMT', NULL),
(10, 'Dae Lovely', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `stage_date_fields`
--

CREATE TABLE `stage_date_fields` (
  `id` int(11) NOT NULL,
  `stage_id` int(11) NOT NULL,
  `label` varchar(100) NOT NULL,
  `is_required` tinyint(1) DEFAULT 0,
  `sort_order` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `stage_date_fields`
--

INSERT INTO `stage_date_fields` (`id`, `stage_id`, `label`, `is_required`, `sort_order`) VALUES
(1, 1, 'Tanggal Masuk', 1, 1),
(2, 1, 'Tanggal Daftar', 0, 2),
(3, 1, 'Tanggal SPS', 0, 3),
(4, 2, 'Tanggal Masuk', 1, 1),
(5, 2, 'Tanggal Daftar', 1, 2),
(6, 2, 'Tanggal SPS', 1, 3),
(7, 8, 'Tanggal Masuk', 1, 1),
(8, 8, 'Tanggal Daftar', 1, 2),
(9, 8, 'Tanggal SPS', 1, 0),
(10, 9, 'Tanggal Masuk', 1, 1),
(11, 9, 'Tanggal Daftar 1', 1, 2),
(12, 9, 'Tanggal SPS 1', 1, 3),
(13, 9, 'Tanggal Ukur', 1, 4),
(14, 9, 'Tanggal Daftar 2', 1, 5),
(15, 9, 'Tanggal SPS 2', 1, 6),
(16, 10, 'Tanggal Covernote', 1, 1),
(17, 0, 'Tanggal Daftar 1', 1, 1),
(18, 41, 'Tanggal Daftar', 1, 1),
(19, 41, 'Tanggal Daftar 2', 1, 2),
(20, 42, 'Tanggal SPS 1', 1, 1),
(21, 42, 'Tanggal SPS 2', 1, 2),
(22, 43, 'Tgl 1', 1, 2),
(23, 43, 'Tgl 2', 0, 1);

-- --------------------------------------------------------

--
-- Struktur dari tabel `stage_date_values`
--

CREATE TABLE `stage_date_values` (
  `id` int(11) NOT NULL,
  `document_institution_stage_id` int(11) NOT NULL,
  `field_id` int(11) NOT NULL,
  `date_value` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `document_number` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `stage_date_values`
--

INSERT INTO `stage_date_values` (`id`, `document_institution_stage_id`, `field_id`, `date_value`, `notes`, `document_number`) VALUES
(1, 0, 18, '2026-06-17', NULL, NULL),
(4, 2, 18, '2026-07-01', NULL, NULL),
(5, 2, 19, '2026-07-02', NULL, NULL),
(6, 3, 20, '2026-07-09', NULL, NULL),
(7, 3, 21, '2026-07-11', NULL, NULL),
(8, 4, 23, '2026-06-06', NULL, NULL),
(9, 4, 22, '2026-06-12', NULL, NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `stage_doc_fields`
--

CREATE TABLE `stage_doc_fields` (
  `id` int(11) NOT NULL,
  `stage_id` int(11) NOT NULL,
  `label` varchar(100) NOT NULL,
  `sort_order` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `stage_doc_fields`
--

INSERT INTO `stage_doc_fields` (`id`, `stage_id`, `label`, `sort_order`) VALUES
(1, 9, 'Nomor berkas', 1),
(2, 9, 'Nomor berkas panitia', 2),
(3, 1, 'Nomor Berkas', 0),
(4, 2, 'Nomor Berkas', 0),
(5, 0, 'Nomor berkas panitia', 1),
(6, 41, 'Tanggal SPS 1', 1),
(8, 41, 'Tanggal Daftar 2', 2),
(9, 42, 'Nomor berkas 1', 1),
(10, 42, 'Nomor berkas 2', 2),
(11, 43, 'Nomor', 1);

-- --------------------------------------------------------

--
-- Struktur dari tabel `stage_doc_values`
--

CREATE TABLE `stage_doc_values` (
  `id` int(11) NOT NULL,
  `document_institution_stage_id` int(11) NOT NULL,
  `field_id` int(11) NOT NULL,
  `value` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `stage_doc_values`
--

INSERT INTO `stage_doc_values` (`id`, `document_institution_stage_id`, `field_id`, `value`) VALUES
(3, 2, 6, '123/abcd'),
(4, 2, 8, 'ABC/2345'),
(5, 3, 9, 'rrr12/'),
(6, 3, 10, '21/22'),
(7, 4, 11, 'ABD12');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role_id` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `name`, `username`, `password_hash`, `role_id`, `created_at`) VALUES
(5, 'Risqi Pradana Aryanto', 'ghea1234', '$2y$10$movHUlBIHcWx09ZRmdShX.UUzjaskd1AAPNGZKouxcZQiGorA2.Tm', 1, '2025-11-30 10:49:29'),
(9, 'Retno', 'retno', '$2y$10$Tlb/dCApSOtgIYkGxVmhEuFfGZ100RhwHqVd8LASffbXnRlAe9t8O', 2, '2026-01-02 14:27:52'),
(10, 'Virly', 'virly', '$2y$10$v7qpYg2miuwhEgHyAQJWG.gN5Wa/znZDyE6FtLU/KEsCp9Ljdioi6', 2, '2026-01-02 14:36:48'),
(11, 'Angga', 'angga', '$2y$10$1YcS2v0lDJo3fhDQuUtT.uI1Tb4SzW48mAMfkVb29nBMGUMRViKtK', 2, '2026-01-02 15:22:03'),
(12, 'Hafid', 'hafid', '$2y$10$3yoW/UnFGE65x8D/W2UZ1erO06cMHsFPN4kyaNw9uDNcfc9AbZKfC', 2, '2026-01-02 15:22:20'),
(14, 'Nina', 'nina', '$2y$10$m9pmq.88MmxYMtJuG2jbx.DEdbWVuLjrHErvYvnP3hpTqwwTQYMFG', 2, '2026-01-02 15:23:59'),
(15, 'Rica', 'rica', '$2y$10$y/dsOdQhWuGY3Cf8Q5Ecfu.tmnFOykJcal4lgxBbh8QvOwdx3Vh22', 2, '2026-01-02 15:24:16'),
(16, 'Silvy', 'silvy', '$2y$10$xUftu46cbCUe8OCBPu5AC.s5hp60qmCZMdir8YGSiN7qwPCCe/ZnK', 2, '2026-01-02 15:24:46'),
(17, 'Yuli', 'yuli', '$2y$10$QyXIq8bahrkCIFA23rCAs.zUYPtMyZCvD8/7tWdxn69aLQl8OzOJy', 2, '2026-01-02 15:25:18'),
(18, 'riski user', 'riski', '$2y$10$7JUaHp1CKnh1cmC5qUTeX.Ls6HIn1reMAKct/bFC7RM/6v7jppOZW', 2, '2026-01-17 19:21:05'),
(19, 'YANTO', 'YANTO', '$2y$10$kG8asZ8eh7qObnqgytSy0u4HBIqMtSixy7cATr709EUjQonTg5pOu', 2, '2026-05-21 09:23:22'),
(20, 'mursid', 'mursid', '$2y$10$Y2vQXnhZQkFDTFEpfnYKyelQqtD9vlRt7po5IltgTCS/WBYiiQfDe', 1, '2026-06-05 09:17:27');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `documents`
--
ALTER TABLE `documents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `no_berkas` (`no_berkas`),
  ADD KEY `source_type_id` (`source_type_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indeks untuk tabel `document_institutions`
--
ALTER TABLE `document_institutions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `document_id` (`document_id`),
  ADD KEY `institution_id` (`institution_id`),
  ADD KEY `assigned_by` (`assigned_by`);

--
-- Indeks untuk tabel `document_institution_stage_progress`
--
ALTER TABLE `document_institution_stage_progress`
  ADD PRIMARY KEY (`id`),
  ADD KEY `document_institution_id` (`document_institution_id`),
  ADD KEY `stage_id` (`stage_id`),
  ADD KEY `updated_by` (`updated_by`);

--
-- Indeks untuk tabel `document_verifications`
--
ALTER TABLE `document_verifications`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `file_verifications`
--
ALTER TABLE `file_verifications`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `institutions`
--
ALTER TABLE `institutions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indeks untuk tabel `institution_stages`
--
ALTER TABLE `institution_stages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `institution_id` (`institution_id`);

--
-- Indeks untuk tabel `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `document_id` (`document_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indeks untuk tabel `receipts`
--
ALTER TABLE `receipts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `receipt_no` (`receipt_no`),
  ADD KEY `payment_id` (`payment_id`);

--
-- Indeks untuk tabel `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `role_name` (`role_name`);

--
-- Indeks untuk tabel `setting_nomor_berkas`
--
ALTER TABLE `setting_nomor_berkas`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `source_types`
--
ALTER TABLE `source_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indeks untuk tabel `stage_date_fields`
--
ALTER TABLE `stage_date_fields`
  ADD PRIMARY KEY (`id`),
  ADD KEY `stage_id` (`stage_id`);

--
-- Indeks untuk tabel `stage_date_values`
--
ALTER TABLE `stage_date_values`
  ADD PRIMARY KEY (`id`),
  ADD KEY `document_institution_stage_id` (`document_institution_stage_id`),
  ADD KEY `field_id` (`field_id`);

--
-- Indeks untuk tabel `stage_doc_fields`
--
ALTER TABLE `stage_doc_fields`
  ADD PRIMARY KEY (`id`),
  ADD KEY `stage_id` (`stage_id`);

--
-- Indeks untuk tabel `stage_doc_values`
--
ALTER TABLE `stage_doc_values`
  ADD PRIMARY KEY (`id`),
  ADD KEY `document_institution_stage_id` (`document_institution_stage_id`),
  ADD KEY `field_id` (`field_id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `role_id` (`role_id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `documents`
--
ALTER TABLE `documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=73;

--
-- AUTO_INCREMENT untuk tabel `document_institutions`
--
ALTER TABLE `document_institutions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `document_institution_stage_progress`
--
ALTER TABLE `document_institution_stage_progress`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `document_verifications`
--
ALTER TABLE `document_verifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `file_verifications`
--
ALTER TABLE `file_verifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `institutions`
--
ALTER TABLE `institutions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT untuk tabel `institution_stages`
--
ALTER TABLE `institution_stages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT untuk tabel `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `receipts`
--
ALTER TABLE `receipts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `setting_nomor_berkas`
--
ALTER TABLE `setting_nomor_berkas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `source_types`
--
ALTER TABLE `source_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `stage_date_fields`
--
ALTER TABLE `stage_date_fields`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT untuk tabel `stage_date_values`
--
ALTER TABLE `stage_date_values`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT untuk tabel `stage_doc_fields`
--
ALTER TABLE `stage_doc_fields`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT untuk tabel `stage_doc_values`
--
ALTER TABLE `stage_doc_values`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
