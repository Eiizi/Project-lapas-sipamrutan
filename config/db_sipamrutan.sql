-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: May 05, 2026 at 08:51 AM
-- Server version: 8.0.30
-- PHP Version: 8.5.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_sipamrutan`
--

-- --------------------------------------------------------

--
-- Table structure for table `anggota_bantuan`
--

CREATE TABLE `anggota_bantuan` (
  `id` int NOT NULL,
  `hari` varchar(20) DEFAULT NULL,
  `tanggal` date DEFAULT NULL,
  `regu_dari` varchar(50) DEFAULT NULL,
  `regu_ke` varchar(50) DEFAULT NULL,
  `satgas_p2u` varchar(100) DEFAULT NULL,
  `petugas_kesehatan` varchar(100) DEFAULT NULL,
  `dalam_napi` int DEFAULT '0',
  `dalam_tahanan` int DEFAULT '0',
  `dalam_titipan` int DEFAULT '0',
  `luar_napi` int DEFAULT '0',
  `luar_tahanan` int DEFAULT '0',
  `luar_titipan` int DEFAULT '0',
  `petugas_entry` varchar(100) DEFAULT NULL,
  `status_koma` varchar(20) DEFAULT 'Belum',
  `nama_pengesah_koma` varchar(100) DEFAULT NULL,
  `status_kpr` varchar(20) DEFAULT 'Belum',
  `nama_pengesah_kpr` varchar(100) DEFAULT NULL,
  `status_sah` varchar(20) DEFAULT 'Proses',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `anggota_bantuan_personel`
--

CREATE TABLE `anggota_bantuan_personel` (
  `id` int NOT NULL,
  `bantuan_id` int DEFAULT NULL,
  `nama` varchar(100) DEFAULT NULL,
  `nip` varchar(50) DEFAULT NULL,
  `pangkat_golongan` varchar(50) DEFAULT NULL,
  `kehadiran` varchar(20) DEFAULT 'Hadir',
  `keterangan` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `anggota_bantuan_uraian`
--

CREATE TABLE `anggota_bantuan_uraian` (
  `id` int NOT NULL,
  `bantuan_id` int DEFAULT NULL,
  `jam_masuk` time DEFAULT NULL,
  `jam_keluar` time DEFAULT NULL,
  `uraian` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `barang_sitaan`
--

CREATE TABLE `barang_sitaan` (
  `id` int NOT NULL,
  `penggeledahan_id` int DEFAULT NULL,
  `nama_barang` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `jumlah` int DEFAULT NULL,
  `keterangan_barang` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `foto_barang` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `buku_mutasi`
--

CREATE TABLE `buku_mutasi` (
  `id` int NOT NULL,
  `tanggal` date DEFAULT NULL,
  `hari` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `jam_mulai` time DEFAULT NULL,
  `jam_akhir` time DEFAULT NULL,
  `petugas_nama` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `regu_asal` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `regu` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `keterangan_petugas` varchar(50) COLLATE utf8mb4_general_ci DEFAULT 'HADIR',
  `passphrase_verif` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status_pengesahan` enum('Draft','Sah') COLLATE utf8mb4_general_ci DEFAULT 'Draft',
  `status_sah` enum('Belum','Sah') COLLATE utf8mb4_general_ci DEFAULT 'Belum',
  `status_koma` enum('Belum','Terverifikasi') COLLATE utf8mb4_general_ci DEFAULT 'Belum',
  `nama_pengesah_koma` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `tgl_sah` datetime DEFAULT NULL,
  `status_kpr` enum('Belum','Terverifikasi') COLLATE utf8mb4_general_ci DEFAULT 'Belum',
  `nama_pengesah_kpr` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status_karutan` enum('Belum','Terverifikasi') COLLATE utf8mb4_general_ci DEFAULT 'Belum',
  `nama_pengesah_karutan` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `catatan_tolak` text COLLATE utf8mb4_general_ci,
  `disahkan_oleh` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `luar_napi` int DEFAULT '0',
  `luar_tahanan` int DEFAULT '0',
  `luar_titipan` int DEFAULT '0',
  `dalam_napi` int DEFAULT '0',
  `dalam_tahanan` int DEFAULT '0',
  `dalam_titipan` int DEFAULT '0',
  `informasi_penting` text COLLATE utf8mb4_general_ci,
  `instruksi_pimpinan` text COLLATE utf8mb4_general_ci,
  `instruksi_lainnya` text COLLATE utf8mb4_general_ci,
  `data_personel` text COLLATE utf8mb4_general_ci,
  `data_inventaris` text COLLATE utf8mb4_general_ci,
  `data_kegiatan` text COLLATE utf8mb4_general_ci,
  `digital_seal` text COLLATE utf8mb4_general_ci,
  `cert_serial` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dashboard_stats`
--

CREATE TABLE `dashboard_stats` (
  `id` int NOT NULL,
  `regu_aktif` int DEFAULT '0',
  `personel_jaga` int DEFAULT '0',
  `kejadian_hari_ini` int DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `draft_laporan`
--

CREATE TABLE `draft_laporan` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `jenis_laporan` varchar(50) NOT NULL,
  `data_json` longtext NOT NULL,
  `last_updated` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `draft_laporan`
--

INSERT INTO `draft_laporan` (`id`, `user_id`, `jenis_laporan`, `data_json`, `last_updated`) VALUES
(59, 28, 'mutasi_p2u', '{\"hari\":\"Jumat\",\"tanggal\":\"2026-05-01\",\"jam_mulai\":\"08:00\",\"jam_akhir\":\"20:00\",\"personel_jam_masuk\":[\"08:00\"],\"personel_jam_pulang\":[\"20:00\"],\"personel_keterangan\":[\"Hadir\"],\"dalam_napi\":\"123\",\"dalam_tahanan\":\"0\",\"dalam_titipan\":\"0\",\"luar_napi\":\"123\",\"luar_tahanan\":\"0\",\"luar_titipan\":\"0\",\"status_barang\":{\"1\":\"Baik\",\"2\":\"Baik\",\"3\":\"Baik\",\"4\":\"Baik\",\"5\":\"Baik\",\"6\":\"Baik\",\"7\":\"Baik\",\"8\":\"Baik\",\"9\":\"Baik\",\"10\":\"Baik\",\"11\":\"Baik\",\"12\":\"Baik\"},\"ket_barang\":{\"1\":\"\",\"2\":\"\",\"3\":\"\",\"4\":\"\",\"5\":\"\",\"6\":\"\",\"7\":\"\",\"8\":\"\",\"9\":\"\",\"10\":\"\",\"11\":\"\",\"12\":\"\"},\"jam_mulai_kegiatan\":[\"07:45\"],\"jam_akhir_kegiatan\":[\"\"],\"uraian_kegiatan\":[\"Pelaksanaan Apel Pagi Dilanjutkan Dengan Serah Terima Tugas P2U...\"],\"informasi_penting\":\"\",\"instruksi_pimpinan\":\"\",\"instruksi_lainnya\":\"\",\"passphrase\":\"\",\"personel_id\":[\"29\"],\"personel_nama\":[\"Dinda amandasari\"],\"personel_role\":[\"Petugas\"]}', '2026-04-30 15:39:18'),
(62, 29, 'mutasi_p2u', '{\"hari\":\"Jumat\",\"tanggal\":\"2026-05-01\",\"jam_mulai\":\"08:00\",\"jam_akhir\":\"20:00\",\"personel_jam_masuk\":[\"08:00\"],\"personel_jam_pulang\":[\"20:00\"],\"personel_keterangan\":[\"Hadir\"],\"dalam_napi\":\"126\",\"dalam_tahanan\":\"0\",\"dalam_titipan\":\"0\",\"luar_napi\":\"123\",\"luar_tahanan\":\"0\",\"luar_titipan\":\"0\",\"status_barang\":{\"1\":\"Baik\",\"2\":\"Baik\",\"3\":\"Baik\",\"4\":\"Baik\",\"5\":\"Baik\",\"6\":\"Baik\",\"7\":\"Baik\",\"8\":\"Baik\",\"9\":\"Baik\",\"10\":\"Baik\",\"11\":\"Baik\",\"12\":\"Baik\"},\"ket_barang\":{\"1\":\"\",\"2\":\"\",\"3\":\"\",\"4\":\"\",\"5\":\"\",\"6\":\"\",\"7\":\"\",\"8\":\"\",\"9\":\"\",\"10\":\"\",\"11\":\"\",\"12\":\"\"},\"jam_mulai_kegiatan\":[\"07:45\"],\"jam_akhir_kegiatan\":[\"\"],\"uraian_kegiatan\":[\"Pelaksanaan Apel Pagi Dilanjutkan Dengan Serah Terima Tugas P2U...\"],\"informasi_penting\":\"\",\"instruksi_pimpinan\":\"\",\"instruksi_lainnya\":\"\",\"passphrase\":\"\",\"personel_id\":[\"29\"],\"personel_nama\":[\"Dinda amandasari\"],\"personel_role\":[\"Petugas\"]}', '2026-05-01 03:56:07');

-- --------------------------------------------------------

--
-- Table structure for table `draft_mutasi`
--

CREATE TABLE `draft_mutasi` (
  `regu` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `data_json` longtext COLLATE utf8mb4_general_ci,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `last_user` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `lock_until` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `draft_mutasi`
--

INSERT INTO `draft_mutasi` (`regu`, `data_json`, `updated_at`, `last_user`, `lock_until`) VALUES
('admin', NULL, '2026-05-01 04:05:57', 'admin khusus', '2026-05-01 13:15:57'),
('ANGGOTA_BANTUAN_GLOBAL', '{\"hari\":\"Senin\",\"tanggal\":\"2026-05-01\",\"regu_dari\":\"\",\"regu_ke\":\"\",\"satgas_p2u\":\"gueh tu bank\",\"petugas_kesehatan\":\"\",\"p_nama\":[\"PETUGAS 1\"],\"p_nip\":[\"1234124\"],\"p_pangkat\":[\"\"],\"p_hadir\":[\"Hadir\"],\"p_ket\":[\"HADIR\"],\"dalam_napi\":\"123\",\"dalam_tahanan\":\"123\",\"dalam_titipan\":\"\",\"luar_napi\":\"123\",\"luar_tahanan\":\"123\",\"luar_titipan\":\"\",\"u_masuk\":[\"\"],\"u_keluar\":[\"\"],\"u_kegiatan\":[\"\"],\"passphrase\":\"\"}', '2026-05-05 08:08:01', 'test', '2026-05-05 17:18:01'),
('BUKU_MUTASI_GLOBAL', NULL, '2026-05-05 08:16:43', 'test', '2026-05-05 17:26:43'),
('KARUPAM_GLOBAL', NULL, '2026-05-05 08:16:30', 'test', '2026-05-05 17:26:30'),
('KUNCI_GLOBAL', '{\"hari\":\"Friday\",\"tanggal\":\"2026-05-01\",\"waktu\":\"08:00-15:00\",\"kondisi_kunci\":{\"Kunci Blok A\":\"Baik\",\"Kunci Blok B\":\"Baik\",\"Kunci Blok C\":\"Baik\",\"Kunci Blok D\":\"Baik\",\"Kunci Blok E\":\"Baik\",\"Kunci Cell Strip\":\"Baik\",\"Kunci Pos 1\":\"Baik\",\"Kunci Pos 3\":\"Baik\",\"Kunci Branggang 1\":\"Baik\",\"Kunci Branggang 4\":\"Baik\",\"Kunci Branggang Dapur\":\"Baik\",\"Kunci Mesjid\":\"Baik\",\"Kunci Gereja\":\"Baik\",\"Kunci Kantin\":\"Baik\",\"Kunci Wartel\":\"Baik\",\"Kunci Ruang Tamu\":\"Baik\",\"Kunci Transpas\":\"Baik\",\"Kunci Bengkel\":\"Baik\",\"Kunci Pintu 3\":\"Baik\",\"Kunci Branggang Dapur (2)\":\"Baik\",\"Kunci Graha Patimura\":\"Baik\",\"Kunci Dapur\":\"Baik\",\"Kunci Genset\":\"Baik\",\"Kunci Pos Karupam\":\"Baik\",\"Kunci Klinik\":\"Baik\",\"Kunci Registrasi\":\"Baik\"},\"ket_kunci\":{\"Kunci Blok A\":\"\",\"Kunci Blok B\":\"\",\"Kunci Blok C\":\"\",\"Kunci Blok D\":\"\",\"Kunci Blok E\":\"NONE\",\"Kunci Cell Strip\":\"NONE\",\"Kunci Pos 1\":\"\",\"Kunci Pos 3\":\"\",\"Kunci Branggang 1\":\"\",\"Kunci Branggang 4\":\"\",\"Kunci Branggang Dapur\":\"\",\"Kunci Mesjid\":\"\",\"Kunci Gereja\":\"\",\"Kunci Kantin\":\"\",\"Kunci Wartel\":\"\",\"Kunci Ruang Tamu\":\"\",\"Kunci Transpas\":\"\",\"Kunci Bengkel\":\"\",\"Kunci Pintu 3\":\"\",\"Kunci Branggang Dapur (2)\":\"\",\"Kunci Graha Patimura\":\"\",\"Kunci Dapur\":\"\",\"Kunci Genset\":\"\",\"Kunci Pos Karupam\":\"\",\"Kunci Klinik\":\"\",\"Kunci Registrasi\":\"\"},\"informasi_penting\":\"\"}', '2026-05-05 08:16:36', 'test', '2026-05-05 17:26:36'),
('PENGHUNI_GLOBAL', '{\"hari\":\"Senin\",\"tanggal\":\"2026-05-01\",\"waktu\":\"\",\"petugas_2\":\"\",\"kamar_data\":{\"ANGGREK\":{\"I\":{\"dalam\":\"123\",\"luar\":\"0\"},\"II\":{\"dalam\":\"0\",\"luar\":\"0\"},\"III\":{\"dalam\":\"0\",\"luar\":\"0\"},\"IV\":{\"dalam\":\"0\",\"luar\":\"0\"},\"V\":{\"dalam\":\"0\",\"luar\":\"0\"}},\"BOUGENVILE\":{\"I\":{\"dalam\":\"119\",\"luar\":\"0\"},\"II\":{\"dalam\":\"0\",\"luar\":\"0\"},\"III\":{\"dalam\":\"0\",\"luar\":\"0\"},\"IV\":{\"dalam\":\"0\",\"luar\":\"0\"},\"V\":{\"dalam\":\"0\",\"luar\":\"0\"},\"VI\":{\"dalam\":\"0\",\"luar\":\"0\"},\"VII\":{\"dalam\":\"0\",\"luar\":\"0\"},\"VIII\":{\"dalam\":\"0\",\"luar\":\"0\"},\"IX\":{\"dalam\":\"0\",\"luar\":\"0\"}},\"CEMPAKA\":{\"I\":{\"dalam\":\"123\",\"luar\":\"0\"},\"II\":{\"dalam\":\"0\",\"luar\":\"0\"},\"III\":{\"dalam\":\"0\",\"luar\":\"0\"},\"IV\":{\"dalam\":\"0\",\"luar\":\"0\"},\"V\":{\"dalam\":\"0\",\"luar\":\"0\"},\"VI\":{\"dalam\":\"0\",\"luar\":\"0\"},\"VII\":{\"dalam\":\"0\",\"luar\":\"0\"},\"VIII\":{\"dalam\":\"0\",\"luar\":\"0\"},\"IX\":{\"dalam\":\"0\",\"luar\":\"0\"}},\"DAHLIA\":{\"I\":{\"dalam\":\"123\",\"luar\":\"0\"},\"II\":{\"dalam\":\"0\",\"luar\":\"0\"},\"III\":{\"dalam\":\"0\",\"luar\":\"0\"},\"IV\":{\"dalam\":\"0\",\"luar\":\"0\"},\"V\":{\"dalam\":\"0\",\"luar\":\"0\"},\"VI\":{\"dalam\":\"0\",\"luar\":\"0\"},\"VII\":{\"dalam\":\"0\",\"luar\":\"0\"},\"VIII\":{\"dalam\":\"0\",\"luar\":\"0\"},\"IX\":{\"dalam\":\"0\",\"luar\":\"0\"}},\"EDELWEIS\":{\"I\":{\"dalam\":\"123\",\"luar\":\"0\"},\"II\":{\"dalam\":\"0\",\"luar\":\"0\"},\"III\":{\"dalam\":\"0\",\"luar\":\"0\"},\"SEL\":{\"dalam\":\"0\",\"luar\":\"0\"}}},\"mapenaling_nama\":[\"\"],\"mapenaling_dalam\":[\"0\"],\"mapenaling_luar\":[\"0\"],\"cellstrip_nama\":[\"\"],\"cellstrip_dalam\":[\"0\"],\"cellstrip_luar\":[\"0\"],\"dapur_nama\":[\"RUANG DAPUR\"],\"dapur_dalam\":[\"123\"],\"dapur_luar\":[\"0\"],\"klinik_nama\":[\"\"],\"klinik_dalam\":[\"0\"],\"final_napi\":\"734\",\"final_tahanan\":\"734\",\"keterangan\":\"\",\"final_dalam\":\"734\",\"final_luar\":\"0\",\"final_total\":\"734\"}', '2026-05-05 08:16:49', 'test', '2026-05-05 17:26:49'),
('PIKET_KONTROL_GLOBAL', NULL, '2026-05-05 08:16:45', 'test', '2026-05-05 17:26:45'),
('PIKET_KPR_GLOBAL', '{\"hari\":\"Senin\",\"tanggal\":\"2026-05-01\",\"regu_dari\":\"REGU A\",\"regu_ke\":\"\",\"p_nama\":[\"TESTINGSZ\"],\"p_nip\":[\"1232141\"],\"p_pangkat\":[\"124215451\"],\"p_ket\":[\"HADIR\"],\"dalam_napi\":\"123\",\"dalam_tahanan\":\"123\",\"dalam_titipan\":\"\",\"luar_napi\":\"123\",\"luar_tahanan\":\"123\",\"luar_titipan\":\"\",\"u_masuk\":[\"\"],\"u_keluar\":[\"\"],\"u_kegiatan\":[\"\"],\"passphrase\":\"\"}', '2026-05-05 08:16:47', 'test', '2026-05-05 17:26:47'),
('Pimpinan', NULL, '2026-04-30 15:39:24', 'Muhammad Rozy Alamsyah Putra Kurniawan', '2026-05-01 00:49:24'),
('POS_ATAS_GLOBAL', '{\"pos_kosong\":\"on\",\"hari\":\"Senin\",\"tanggal\":\"2026-05-01\",\"nama_pos\":\"Pos Atas 1\",\"jam_mulai\":\"08:00\",\"p_nama\":[\"TESTINKKS\"],\"p_jam_m\":[\"20:00\"],\"p_jam_s\":[\"08:00\"],\"inv_nama\":[\"Senjata\\/Amunisi\",\"Senter\",\"Kursi\",\"Kotak Senjata\"],\"inv_jml\":[\"1\\/5 Buah\",\"1 Buah\",\"1 Buah\",\"1 Buah\"],\"inv_kondisi\":[\"Baik\",\"Baik\",\"Baik\",\"Baik\"],\"inv_ket\":[\"\",\"\",\"\",\"\"],\"u_masuk\":[\"\"],\"u_keluar\":[\"\"],\"u_kegiatan\":[\"\"],\"info_penting\":\"NIHIL\",\"instruksi_pimpinan\":\"NIHIL\",\"instruksi_lainnya\":\"NIHIL\",\"petugas_penerima\":\"\",\"passphrase\":\"\"}', '2026-05-05 08:16:48', 'test', '2026-05-05 17:26:48'),
('POS_DALAM_GLOBAL', '{\"hari\":\"Friday\",\"tanggal\":\"2026-05-01\",\"jam_mulai\":\"08:00\",\"p_nama\":[\"\"],\"p_pos\":[\"DALAM\"],\"p_mulai\":[\"\"],\"p_selesai\":[\"\"],\"u_masuk\":[\"\"],\"u_keluar\":[\"\"],\"u_uraian\":[\"\"],\"info_penting\":\"\",\"instruksi_pimpinan\":\"\",\"instruksi_lainnya\":\"\"}', '2026-05-02 06:20:21', 'BADRUL IRMANSYA', '2026-05-02 15:30:21'),
('POS_WASRIK_GLOBAL', NULL, '2026-05-05 08:16:33', 'test', '2026-05-05 17:26:33'),
('Regu A', '{\"hari\":\"Jumat\",\"tanggal\":\"2026-05-01\",\"jam_mulai\":\"08:00\",\"jam_akhir\":\"20:00\",\"personel_jam_masuk\":[\"08:00\",\"08:00\"],\"personel_jam_pulang\":[\"20:00\",\"20:00\"],\"personel_keterangan\":[\"Hadir\",\"Hadir\"],\"dalam_napi\":\"123\",\"dalam_tahanan\":\"0\",\"dalam_titipan\":\"0\",\"luar_napi\":\"123\",\"luar_tahanan\":\"0\",\"luar_titipan\":\"0\",\"status_barang\":{\"1\":\"Baik\",\"2\":\"Baik\",\"3\":\"Baik\",\"4\":\"Baik\",\"5\":\"Baik\",\"6\":\"Baik\",\"7\":\"Baik\",\"8\":\"Baik\",\"9\":\"Baik\",\"10\":\"Baik\",\"11\":\"Baik\",\"12\":\"Baik\"},\"ket_barang\":{\"1\":\"\",\"2\":\"\",\"3\":\"\",\"4\":\"\",\"5\":\"\",\"6\":\"\",\"7\":\"\",\"8\":\"\",\"9\":\"\",\"10\":\"\",\"11\":\"\",\"12\":\"\"},\"jam_mulai_kegiatan\":[\"07:45\"],\"jam_akhir_kegiatan\":[\"\"],\"uraian_kegiatan\":[\"Pelaksanaan Apel Pagi Dilanjutkan Dengan Serah Terima Tugas P2U...\"],\"informasi_penting\":\"\",\"instruksi_pimpinan\":\"\",\"instruksi_lainnya\":\"\",\"passphrase\":\"\",\"personel_id\":[\"29\",\"33\"],\"personel_nama\":[\"Dinda amandasari\",\"Tukul Martukul\"],\"personel_role\":[\"Petugas\",\"Petugas\"]}', '2026-05-01 05:14:08', 'Dinda amandasari', '2026-05-01 14:24:08'),
('Regu A_bantuan', NULL, '2026-05-01 04:38:46', 'Dinda amandasari', '2026-05-01 13:48:46'),
('Regu A_piket', '{\"hari\":\"Senin\",\"tanggal\":\"2026-05-01\",\"jam_mulai\":\"20:00\",\"jam_akhir\":\"00:00\",\"personel_nama\":[\"TESTTING\"],\"personel_nip\":[\"12341234124\"],\"personel_pangkat\":[\"PIKET  A\"],\"personel_ket\":[\"Hadir\"],\"dalam_napi\":\"123\",\"dalam_tahanan\":\"21233\",\"dalam_titipan\":\"\",\"luar_napi\":\"123\",\"luar_tahanan\":\"\",\"luar_titipan\":\"\",\"jam_masuk_kegiatan\":[\"20:00\",\"\"],\"jam_keluar_kegiatan\":[\"\",\"14:00\"],\"uraian_kegiatan\":[\"TEST\",\"........\"],\"instruksi_pimpinan\":\"\",\"instruksi_lainnya\":\"\",\"passphrase\":\"\"}', '2026-05-01 05:13:11', 'Dinda amandasari', '2026-05-01 14:23:11'),
('Regu B', '{\"hari\":\"Jumat\",\"tanggal\":\"2026-05-01\",\"jam_mulai\":\"08:00\",\"jam_akhir\":\"20:00\",\"dalam_napi\":\"123\",\"dalam_tahanan\":\"0\",\"dalam_titipan\":\"0\",\"luar_napi\":\"0\",\"luar_tahanan\":\"0\",\"luar_titipan\":\"0\",\"status_barang\":{\"1\":\"Baik\",\"2\":\"Baik\",\"3\":\"Baik\",\"4\":\"Baik\",\"5\":\"Baik\",\"6\":\"Baik\",\"7\":\"Baik\",\"8\":\"Baik\",\"9\":\"Baik\",\"10\":\"Baik\",\"11\":\"Baik\",\"12\":\"Baik\"},\"ket_barang\":{\"1\":\"\",\"2\":\"\",\"3\":\"\",\"4\":\"\",\"5\":\"\",\"6\":\"\",\"7\":\"\",\"8\":\"\",\"9\":\"\",\"10\":\"\",\"11\":\"\",\"12\":\"\"},\"jam_mulai_kegiatan\":[\"07:45\"],\"jam_akhir_kegiatan\":[\"\"],\"uraian_kegiatan\":[\"Pelaksanaan Apel Pagi Dilanjutkan Dengan Serah Terima Tugas P2U...\"],\"informasi_penting\":\"\",\"instruksi_pimpinan\":\"\",\"instruksi_lainnya\":\"\",\"passphrase\":\"\"}', '2026-05-01 05:17:31', 'Tukul Martukul', '2026-05-01 14:27:07'),
('Regu B_piket', NULL, '2026-05-01 05:13:45', 'Tukul Martukul', '2026-05-01 14:23:45'),
('Regu C', NULL, '2026-05-01 05:17:52', 'JAGA C', '2026-05-01 14:27:52'),
('Regu C_piket', NULL, '2026-05-01 05:24:29', 'JAGA C', '2026-05-01 14:34:29');

-- --------------------------------------------------------

--
-- Table structure for table `karupam_inventaris`
--

CREATE TABLE `karupam_inventaris` (
  `id` int NOT NULL,
  `laporan_id` int DEFAULT NULL,
  `nama_barang` varchar(150) DEFAULT NULL,
  `awal` varchar(50) DEFAULT NULL,
  `kondisi_baik` varchar(50) DEFAULT NULL,
  `kondisi_rusak` varchar(50) DEFAULT NULL,
  `tambah_kurang` varchar(50) DEFAULT NULL,
  `ket` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `karupam_personel`
--

CREATE TABLE `karupam_personel` (
  `id` int NOT NULL,
  `laporan_id` int DEFAULT NULL,
  `nama_petugas` varchar(100) DEFAULT NULL,
  `jam_masuk` time DEFAULT NULL,
  `jam_pulang` time DEFAULT NULL,
  `tempat_tugas` varchar(100) DEFAULT NULL,
  `ket` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `karupam_uraian`
--

CREATE TABLE `karupam_uraian` (
  `id` int NOT NULL,
  `laporan_id` int DEFAULT NULL,
  `jam_masuk` time DEFAULT NULL,
  `jam_keluar` time DEFAULT NULL,
  `uraian` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `laporan_karupam`
--

CREATE TABLE `laporan_karupam` (
  `id` int NOT NULL,
  `hari` varchar(20) DEFAULT NULL,
  `tanggal` date DEFAULT NULL,
  `regu_jaga` varchar(50) DEFAULT NULL,
  `jam_mulai` time DEFAULT NULL,
  `nama_karupam` varchar(100) DEFAULT NULL,
  `awal_dalam_napi` int DEFAULT '0',
  `awal_dalam_tahan` int DEFAULT '0',
  `awal_dalam_titip` int DEFAULT '0',
  `awal_luar_napi` int DEFAULT '0',
  `awal_luar_tahan_pn` int DEFAULT '0',
  `awal_luar_tahan_pengalihan` int DEFAULT '0',
  `awal_luar_tahan_rekon` int DEFAULT '0',
  `awal_luar_tahan_rsu` int DEFAULT '0',
  `awal_luar_tahan_dls` int DEFAULT '0',
  `akhir_hari` varchar(20) DEFAULT NULL,
  `akhir_tanggal` date DEFAULT NULL,
  `akhir_jam` time DEFAULT NULL,
  `akhir_regu_penerima` varchar(100) DEFAULT NULL,
  `akhir_keadaan` varchar(255) DEFAULT NULL,
  `akhir_dalam_napi` int DEFAULT '0',
  `akhir_dalam_tahan` int DEFAULT '0',
  `akhir_dalam_titip` int DEFAULT '0',
  `akhir_luar_napi` int DEFAULT '0',
  `akhir_luar_tahan_rs` int DEFAULT '0',
  `akhir_luar_tahan_polda` int DEFAULT '0',
  `akhir_luar_tahan_polres` int DEFAULT '0',
  `akhir_luar_tahan_bnn` int DEFAULT '0',
  `akhir_luar_tahan_polsek` int DEFAULT '0',
  `akhir_luar_tahan_ditnar` int DEFAULT '0',
  `akhir_luar_tahan_sidang` int DEFAULT '0',
  `instruksi_karutan` text,
  `instruksi_kpr` text,
  `info_penting` text,
  `status_penerima` varchar(20) DEFAULT 'Belum',
  `nama_pengesah_penerima` varchar(100) DEFAULT NULL,
  `status_kpr` varchar(20) DEFAULT 'Belum',
  `nama_pengesah_kpr` varchar(100) DEFAULT NULL,
  `status_karutan` varchar(20) DEFAULT 'Belum',
  `nama_pengesah_karutan` varchar(100) DEFAULT NULL,
  `status_sah` varchar(20) DEFAULT 'Proses',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `laporan_kejadian`
--

CREATE TABLE `laporan_kejadian` (
  `id` int NOT NULL,
  `tanggal` datetime DEFAULT CURRENT_TIMESTAMP,
  `judul_kejadian` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `kronologi` text COLLATE utf8mb4_general_ci,
  `kategori` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status_koma` enum('Belum','Terverifikasi') COLLATE utf8mb4_general_ci DEFAULT 'Belum',
  `status_kpr` enum('Belum','Terverifikasi') COLLATE utf8mb4_general_ci DEFAULT 'Belum',
  `status_karutan` enum('Belum','Sah') COLLATE utf8mb4_general_ci DEFAULT 'Belum',
  `petugas_pelapor` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status_sah` enum('Belum','Sah') COLLATE utf8mb4_general_ci DEFAULT 'Belum',
  `nama_pengesah` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `passphrase_verif` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `disahkan_oleh` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `tgl_sah` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `laporan_kunci`
--

CREATE TABLE `laporan_kunci` (
  `id` int NOT NULL,
  `hari` varchar(20) DEFAULT NULL,
  `tanggal` date DEFAULT NULL,
  `waktu` varchar(50) DEFAULT NULL,
  `regu` varchar(50) DEFAULT NULL,
  `informasi_penting` text,
  `nama_penyerah` varchar(100) DEFAULT NULL,
  `status_kpr` varchar(20) DEFAULT 'Belum',
  `nama_pengesah_kpr` varchar(100) DEFAULT NULL,
  `status_karutan` varchar(20) DEFAULT 'Belum',
  `nama_pengesah_karutan` varchar(100) DEFAULT NULL,
  `status_sah` varchar(20) DEFAULT 'Proses',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `laporan_kunci_detail`
--

CREATE TABLE `laporan_kunci_detail` (
  `id` int NOT NULL,
  `laporan_id` int DEFAULT NULL,
  `nama_kunci` varchar(100) DEFAULT NULL,
  `kondisi` enum('Baik','Rusak') DEFAULT 'Baik',
  `keterangan` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `log_aktivitas`
--

CREATE TABLE `log_aktivitas` (
  `id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `nama_user` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `aktivitas` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `waktu` datetime DEFAULT CURRENT_TIMESTAMP,
  `ip_address` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `device` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `log_aktivitas`
--

INSERT INTO `log_aktivitas` (`id`, `user_id`, `nama_user`, `aktivitas`, `waktu`, `ip_address`, `device`) VALUES
(17, 1, NULL, 'Berhasil memperbarui sandi', '2026-04-20 10:28:57', '::1', NULL),
(18, 1, 'admin khusus', 'Logout dari Sistem', '2026-04-20 10:29:02', '::1', NULL),
(19, 1, 'admin khusus', 'Login ke Sistem', '2026-04-20 10:29:39', '::1', NULL),
(20, 1, 'admin khusus', 'Logout dari Sistem', '2026-04-20 10:36:27', '::1', NULL),
(21, 1, 'admin khusus', 'Login ke Sistem', '2026-04-20 10:36:33', '::1', NULL),
(22, NULL, 'admin khusus', 'Update Data Petugas: Muhammad Rozy Alamsyah Putra Kurniawan', '2026-04-20 10:58:49', '::1', 'Windows (Chrome)'),
(23, NULL, 'admin khusus', 'Update Data Petugas: Muhammad Rozy Alamsyah Putra Kurniawan', '2026-04-20 10:59:32', '::1', 'Windows (Chrome)'),
(24, 1, 'admin khusus', 'Logout dari Sistem', '2026-04-20 11:01:16', '::1', NULL),
(25, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Login ke Sistem', '2026-04-20 11:01:25', '::1', NULL),
(26, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Pendaftaran Passphrase Berhasil via OTP', '2026-04-20 11:04:02', '::1', NULL),
(27, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Logout dari Sistem', '2026-04-20 11:28:03', '::1', NULL),
(28, 1, 'admin khusus', 'Login ke Sistem', '2026-04-20 11:28:09', '::1', NULL),
(29, 1, 'admin khusus', 'Logout dari Sistem', '2026-04-20 11:55:47', '::1', NULL),
(30, 1, 'admin khusus', 'Login ke Sistem', '2026-04-20 11:55:54', '::1', NULL),
(31, 1, 'admin khusus', 'Melaporkan Kejadian: Penemuan Sabu 1 Ton', '2026-04-20 14:20:42', NULL, NULL),
(32, 1, 'admin khusus', 'Logout dari Sistem', '2026-04-20 14:38:53', '::1', NULL),
(33, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Login ke Sistem', '2026-04-20 14:39:11', '::1', NULL),
(34, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Logout dari Sistem', '2026-04-20 14:39:30', '::1', NULL),
(35, 1, 'admin khusus', 'Login ke Sistem', '2026-04-21 18:02:48', '::1', NULL),
(36, 1, 'admin khusus', 'Melaporkan Kejadian: Penemuan dollar slundupan', '2026-04-21 18:34:22', NULL, NULL),
(37, 1, 'admin khusus', 'Logout dari Sistem', '2026-04-21 19:34:48', '::1', NULL),
(38, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Login ke Sistem', '2026-04-21 19:35:00', '::1', NULL),
(39, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Logout dari Sistem', '2026-04-21 19:41:25', '::1', NULL),
(40, 1, 'admin khusus', 'Login ke Sistem', '2026-04-23 12:06:45', '::1', NULL),
(41, 1, 'admin khusus', 'Logout dari Sistem', '2026-04-25 12:02:54', '::1', NULL),
(42, NULL, 'Karutantester', 'Login ke Sistem', '2026-04-25 12:03:24', '::1', NULL),
(43, NULL, 'Karutantester', 'Logout dari Sistem', '2026-04-25 12:03:52', '::1', NULL),
(44, NULL, 'Twesternyell', 'Login ke Sistem', '2026-04-25 12:04:01', '::1', NULL),
(45, NULL, 'Twesternyell', 'Logout dari Sistem', '2026-04-25 12:04:11', '::1', NULL),
(46, NULL, 'Komandan Jaga', 'Login ke Sistem', '2026-04-25 12:04:18', '::1', NULL),
(47, NULL, 'Komandan Jaga', 'Logout dari Sistem', '2026-04-25 12:04:36', '::1', NULL),
(48, NULL, 'KPRINI', 'Login ke Sistem', '2026-04-25 12:04:51', '::1', NULL),
(49, NULL, 'KPRINI', 'Logout dari Sistem', '2026-04-25 12:06:03', '::1', NULL),
(50, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Login ke Sistem', '2026-04-25 12:06:14', '::1', NULL),
(51, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Logout dari Sistem', '2026-04-25 12:08:17', '::1', NULL),
(52, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Login ke Sistem', '2026-04-26 11:48:53', '::1', NULL),
(53, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Logout dari Sistem', '2026-04-26 12:37:09', '::1', NULL),
(54, NULL, 'KPRINI', 'Login ke Sistem', '2026-04-26 12:39:00', '::1', NULL),
(55, NULL, 'KPRINI', 'Pendaftaran Passphrase Berhasil via OTP', '2026-04-26 12:40:32', '::1', NULL),
(56, NULL, 'KPRINI', 'Logout dari Sistem', '2026-04-26 12:58:14', '::1', NULL),
(57, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Login ke Sistem', '2026-04-26 12:58:26', '::1', NULL),
(58, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Logout dari Sistem', '2026-04-26 14:13:29', '::1', NULL),
(59, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Login ke Sistem', '2026-04-27 10:11:04', '::1', NULL),
(60, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Logout dari Sistem', '2026-04-27 13:14:35', '::1', NULL),
(61, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Login ke Sistem', '2026-04-27 13:37:24', '::1', NULL),
(62, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Logout dari Sistem', '2026-04-27 13:43:13', '::1', NULL),
(63, NULL, 'Twesternyell', 'Login ke Sistem', '2026-04-27 13:43:28', '::1', NULL),
(64, NULL, 'Twesternyell', 'Pendaftaran Passphrase Berhasil via OTP', '2026-04-27 13:45:05', '::1', NULL),
(65, NULL, 'Twesternyell', 'Logout dari Sistem', '2026-04-27 13:45:29', '::1', NULL),
(66, NULL, 'Komandan Jaga', 'Login ke Sistem', '2026-04-27 13:45:39', '::1', NULL),
(67, NULL, 'Komandan Jaga', 'Pendaftaran Passphrase Berhasil via OTP', '2026-04-27 13:46:30', '::1', NULL),
(68, NULL, 'BADRUL IRMANSYA', 'Logout dari Sistem', '2026-04-27 13:52:39', '::1', NULL),
(69, NULL, 'KPRINI', 'Login ke Sistem', '2026-04-27 13:52:50', '::1', NULL),
(70, NULL, 'KPRINI', 'Logout dari Sistem', '2026-04-27 14:02:42', '::1', NULL),
(71, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Login ke Sistem', '2026-04-27 14:02:59', '::1', NULL),
(72, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Logout dari Sistem', '2026-04-27 14:03:52', '::1', NULL),
(73, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Login ke Sistem', '2026-04-27 14:04:25', '::1', NULL),
(74, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Logout dari Sistem', '2026-04-27 14:04:39', '::1', NULL),
(75, NULL, 'BADRUL IRMANSYA', 'Login ke Sistem', '2026-04-27 14:05:12', '::1', NULL),
(76, NULL, 'BADRUL IRMANSYA', 'Logout dari Sistem', '2026-04-27 14:08:09', '::1', NULL),
(77, NULL, 'Twesternyell', 'Login ke Sistem', '2026-04-27 14:08:29', '::1', NULL),
(78, NULL, 'Twesternyell', 'Logout dari Sistem', '2026-04-27 14:08:39', '::1', NULL),
(79, NULL, 'BADRUL IRMANSYA', 'Login ke Sistem', '2026-04-27 14:08:53', '::1', NULL),
(80, NULL, 'BADRUL IRMANSYA', 'Logout dari Sistem', '2026-04-27 14:09:43', '::1', NULL),
(81, NULL, 'KPRINI', 'Login ke Sistem', '2026-04-27 14:09:57', '::1', NULL),
(82, NULL, 'AHMAD BRIMSTONE', 'Logout dari Sistem', '2026-04-27 14:11:13', '::1', NULL),
(83, NULL, 'Karutantester', 'Login ke Sistem', '2026-04-27 14:11:22', '::1', NULL),
(84, NULL, 'Karutantester', 'Pendaftaran Passphrase Berhasil via OTP', '2026-04-27 14:12:40', '::1', NULL),
(85, NULL, 'ABDUL JULIAN', 'Logout dari Sistem', '2026-04-27 14:15:28', '::1', NULL),
(86, NULL, 'BADRUL IRMANSYA', 'Login ke Sistem', '2026-04-27 14:15:48', '::1', NULL),
(87, NULL, 'BADRUL IRMANSYA', 'Logout dari Sistem', '2026-04-27 14:56:38', '::1', NULL),
(88, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Login ke Sistem', '2026-04-27 14:56:53', '::1', NULL),
(89, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Logout dari Sistem', '2026-04-27 15:00:07', '::1', NULL),
(90, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Login ke Sistem', '2026-04-28 11:22:41', '::1', NULL),
(91, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Logout dari Sistem', '2026-04-28 12:44:45', '::1', NULL),
(92, NULL, 'Twesternyell', 'Login ke Sistem', '2026-04-28 12:45:04', '::1', NULL),
(93, NULL, 'Twesternyell', 'Logout dari Sistem', '2026-04-28 12:45:40', '::1', NULL),
(94, NULL, 'BADRUL IRMANSYA', 'Login ke Sistem', '2026-04-28 12:45:51', '::1', NULL),
(95, NULL, 'BADRUL IRMANSYA', 'Logout dari Sistem', '2026-04-28 13:02:48', '::1', NULL),
(96, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Login ke Sistem', '2026-04-28 13:03:15', '::1', NULL),
(97, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Logout dari Sistem', '2026-04-28 14:10:48', '::1', NULL),
(98, NULL, 'Twesternyell', 'Login ke Sistem', '2026-04-28 14:11:04', '::1', NULL),
(99, NULL, 'Dinda amandasari', 'Logout dari Sistem', '2026-04-28 14:21:48', '::1', NULL),
(100, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Login ke Sistem', '2026-04-28 14:22:00', '::1', NULL),
(101, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Logout dari Sistem', '2026-04-28 14:32:56', '::1', NULL),
(102, NULL, 'Dinda amandasari', 'Login ke Sistem', '2026-04-28 14:33:13', '::1', NULL),
(103, NULL, 'Dinda amandasari', 'Logout dari Sistem', '2026-04-28 14:41:05', '::1', NULL),
(104, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Login ke Sistem', '2026-04-28 14:41:21', '::1', NULL),
(105, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Logout dari Sistem', '2026-04-28 15:01:39', '::1', NULL),
(106, NULL, 'ABDUL JULIAN', 'Login ke Sistem', '2026-04-28 15:01:54', '::1', NULL),
(107, NULL, 'ABDUL JULIAN', 'Logout dari Sistem', '2026-04-28 15:35:18', '::1', NULL),
(108, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Login ke Sistem', '2026-04-29 10:52:17', '::1', NULL),
(109, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Logout dari Sistem', '2026-04-29 11:26:50', '::1', NULL),
(110, NULL, 'Dinda amandasari', 'Login ke Sistem', '2026-04-29 11:27:10', '::1', NULL),
(111, NULL, 'Dinda amandasari', 'Logout dari Sistem', '2026-04-29 11:38:21', '::1', NULL),
(112, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Login ke Sistem', '2026-04-29 11:38:34', '::1', NULL),
(113, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Logout dari Sistem', '2026-04-29 13:14:02', '::1', NULL),
(114, NULL, 'BADRUL IRMANSYA', 'Login ke Sistem', '2026-04-29 13:14:17', '::1', NULL),
(115, NULL, 'BADRUL IRMANSYA', 'Logout dari Sistem', '2026-04-29 13:17:13', '::1', NULL),
(116, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Login ke Sistem', '2026-04-29 13:17:24', '::1', NULL),
(117, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Logout dari Sistem', '2026-04-29 13:24:37', '::1', NULL),
(118, NULL, 'ABDUL JULIAN', 'Login ke Sistem', '2026-04-29 13:24:49', '::1', NULL),
(119, NULL, 'ABDUL JULIAN', 'Logout dari Sistem', '2026-04-29 14:00:54', '::1', NULL),
(120, NULL, 'AHMAD BRIMSTONE', 'Login ke Sistem', '2026-04-29 14:01:05', '::1', NULL),
(121, NULL, 'AHMAD BRIMSTONE', 'Logout dari Sistem', '2026-04-29 14:07:30', '::1', NULL),
(122, NULL, 'BADRUL IRMANSYA', 'Login ke Sistem', '2026-04-29 14:07:47', '::1', NULL),
(123, NULL, 'BADRUL IRMANSYA', 'Logout dari Sistem', '2026-04-29 14:08:26', '::1', NULL),
(124, NULL, 'Dinda amandasari', 'Login ke Sistem', '2026-04-29 14:08:36', '::1', NULL),
(125, NULL, 'Dinda amandasari', 'Logout dari Sistem', '2026-04-29 14:08:45', '::1', NULL),
(126, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Login ke Sistem', '2026-04-29 14:08:57', '::1', NULL),
(127, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Logout dari Sistem', '2026-04-29 14:12:30', '::1', NULL),
(128, NULL, 'Dinda amandasari', 'Login ke Sistem', '2026-04-29 19:14:20', '::1', NULL),
(129, NULL, 'Dinda amandasari', 'Logout dari Sistem', '2026-04-29 19:30:30', '::1', NULL),
(130, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Login ke Sistem', '2026-04-29 19:30:40', '::1', NULL),
(131, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Logout dari Sistem', '2026-04-29 19:47:28', '::1', NULL),
(132, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Login ke Sistem', '2026-04-30 12:20:33', '::1', NULL),
(133, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Logout dari Sistem', '2026-04-30 12:41:27', '::1', NULL),
(134, NULL, 'Dinda amandasari', 'Login ke Sistem', '2026-04-30 12:41:52', '::1', NULL),
(135, NULL, 'Dinda amandasari', 'Logout dari Sistem', '2026-04-30 12:41:59', '::1', NULL),
(136, NULL, 'BADRUL IRMANSYA', 'Login ke Sistem', '2026-04-30 12:42:09', '::1', NULL),
(137, NULL, 'BADRUL IRMANSYA', 'Logout dari Sistem', '2026-04-30 12:48:01', '::1', NULL),
(138, NULL, 'AHMAD BRIMSTONE', 'Login ke Sistem', '2026-04-30 12:48:12', '::1', NULL),
(139, NULL, 'AHMAD BRIMSTONE', 'Logout dari Sistem', '2026-04-30 13:03:45', '::1', NULL),
(140, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Login ke Sistem', '2026-04-30 21:17:24', '::1', NULL),
(141, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Logout dari Sistem', '2026-04-30 21:29:16', '::1', NULL),
(142, 1, 'admin khusus', 'Login ke Sistem', '2026-04-30 21:29:29', '::1', NULL),
(143, 1, 'admin khusus', 'Logout dari Sistem', '2026-04-30 21:32:02', '::1', NULL),
(144, NULL, 'Dinda amandasari', 'Login ke Sistem', '2026-04-30 21:32:15', '::1', NULL),
(145, NULL, 'Dinda amandasari', 'Logout dari Sistem', '2026-04-30 22:35:35', '::1', NULL),
(146, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Login ke Sistem', '2026-04-30 22:35:47', '::1', NULL),
(147, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Logout dari Sistem', '2026-04-30 22:39:44', '::1', NULL),
(148, NULL, 'Dinda amandasari', 'Login ke Sistem', '2026-04-30 22:39:59', '::1', NULL),
(149, NULL, 'Dinda amandasari', 'Logout dari Sistem', '2026-04-30 22:40:31', '::1', NULL),
(150, NULL, 'Dinda amandasari', 'Login ke Sistem', '2026-05-01 10:28:24', '::1', NULL),
(151, NULL, 'Dinda amandasari', 'Logout dari Sistem', '2026-05-01 10:30:30', '::1', NULL),
(152, NULL, 'BADRUL IRMANSYA', 'Login ke Sistem', '2026-05-01 10:40:37', '::1', NULL),
(153, NULL, 'BADRUL IRMANSYA', 'Logout dari Sistem', '2026-05-01 10:40:47', '::1', NULL),
(154, NULL, 'Dinda amandasari', 'Login ke Sistem', '2026-05-01 10:41:02', '::1', NULL),
(155, NULL, 'Dinda amandasari', 'Logout dari Sistem', '2026-05-01 10:41:48', '::1', NULL),
(156, NULL, 'BADRUL IRMANSYA', 'Login ke Sistem', '2026-05-01 10:41:59', '::1', NULL),
(157, NULL, 'BADRUL IRMANSYA', 'Logout dari Sistem', '2026-05-01 10:42:13', '::1', NULL),
(158, NULL, 'Dinda amandasari', 'Login ke Sistem', '2026-05-01 10:42:28', '::1', NULL),
(159, NULL, 'Dinda amandasari', 'Logout dari Sistem', '2026-05-01 11:05:36', '::1', NULL),
(160, 1, 'admin khusus', 'Login ke Sistem', '2026-05-01 11:05:52', '::1', NULL),
(161, 1, 'admin khusus', 'Logout dari Sistem', '2026-05-01 11:08:08', '::1', NULL),
(162, NULL, 'Tukul Martukul', 'Login ke Sistem', '2026-05-01 11:08:36', '::1', NULL),
(163, NULL, 'Tukul Martukul', 'Logout dari Sistem', '2026-05-01 11:10:18', '::1', NULL),
(164, NULL, 'Dinda amandasari', 'Login ke Sistem', '2026-05-01 11:10:48', '::1', NULL),
(165, NULL, 'Dinda amandasari', 'Logout dari Sistem', '2026-05-01 11:12:59', '::1', NULL),
(166, NULL, 'Tukul Martukul', 'Login ke Sistem', '2026-05-01 11:13:12', '::1', NULL),
(167, NULL, 'Tukul Martukul', 'Logout dari Sistem', '2026-05-01 11:13:19', '::1', NULL),
(168, NULL, 'BADRUL IRMANSYA', 'Login ke Sistem', '2026-05-01 11:13:32', '::1', NULL),
(169, NULL, 'BADRUL IRMANSYA', 'Logout dari Sistem', '2026-05-01 11:13:43', '::1', NULL),
(170, NULL, 'Dinda amandasari', 'Login ke Sistem', '2026-05-01 11:13:54', '::1', NULL),
(171, NULL, 'Dinda amandasari', 'Logout dari Sistem', '2026-05-01 11:21:03', '::1', NULL),
(172, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Login ke Sistem', '2026-05-01 11:21:19', '::1', NULL),
(173, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Logout dari Sistem', '2026-05-01 11:25:19', '::1', NULL),
(174, NULL, 'JAGA C', 'Login ke Sistem', '2026-05-01 11:25:34', '::1', NULL),
(175, NULL, 'JAGA C', 'Pendaftaran Passphrase Berhasil via OTP', '2026-05-01 11:30:20', '::1', NULL),
(176, NULL, 'JAGA C', 'Logout dari Sistem', '2026-05-01 11:31:27', '::1', NULL),
(177, NULL, 'Dinda amandasari', 'Login ke Sistem', '2026-05-01 11:31:36', '::1', NULL),
(178, NULL, 'Dinda amandasari', 'Logout dari Sistem', '2026-05-01 11:31:58', '::1', NULL),
(179, NULL, 'Tukul Martukul', 'Login ke Sistem', '2026-05-01 11:32:23', '::1', NULL),
(180, NULL, 'Tukul Martukul', 'Logout dari Sistem', '2026-05-01 11:33:09', '::1', NULL),
(181, NULL, 'Dinda amandasari', 'Login ke Sistem', '2026-05-01 11:33:20', '::1', NULL),
(182, NULL, 'Dinda amandasari', 'Logout dari Sistem', '2026-05-01 11:35:47', '::1', NULL),
(183, NULL, 'Tukul Martukul', 'Login ke Sistem', '2026-05-01 11:35:57', '::1', NULL),
(184, NULL, 'Tukul Martukul', 'Logout dari Sistem', '2026-05-01 11:36:20', '::1', NULL),
(185, NULL, 'Dinda amandasari', 'Login ke Sistem', '2026-05-01 11:38:35', '::1', NULL),
(186, NULL, 'Dinda amandasari', 'Logout dari Sistem', '2026-05-01 12:13:18', '::1', NULL),
(187, NULL, 'Tukul Martukul', 'Login ke Sistem', '2026-05-01 12:13:33', '::1', NULL),
(188, NULL, 'Tukul Martukul', 'Logout dari Sistem', '2026-05-01 12:13:53', '::1', NULL),
(189, NULL, 'Dinda amandasari', 'Login ke Sistem', '2026-05-01 12:14:05', '::1', NULL),
(190, NULL, 'Dinda amandasari', 'Logout dari Sistem', '2026-05-01 12:16:53', '::1', NULL),
(191, NULL, 'Tukul Martukul', 'Login ke Sistem', '2026-05-01 12:17:04', '::1', NULL),
(192, NULL, 'Tukul Martukul', 'Logout dari Sistem', '2026-05-01 12:17:39', '::1', NULL),
(193, NULL, 'JAGA C', 'Login ke Sistem', '2026-05-01 12:17:49', '::1', NULL),
(194, NULL, 'JAGA C', 'Logout dari Sistem', '2026-05-01 12:21:54', '::1', NULL),
(195, NULL, 'Dinda amandasari', 'Login ke Sistem', '2026-05-01 12:22:07', '::1', NULL),
(196, NULL, 'Dinda amandasari', 'Logout dari Sistem', '2026-05-01 12:22:58', '::1', NULL),
(197, NULL, 'Tukul Martukul', 'Login ke Sistem', '2026-05-01 12:23:10', '::1', NULL),
(198, NULL, 'Tukul Martukul', 'Logout dari Sistem', '2026-05-01 12:23:25', '::1', NULL),
(199, NULL, 'JAGA C', 'Login ke Sistem', '2026-05-01 12:23:36', '::1', NULL),
(200, NULL, 'JAGA C', 'Logout dari Sistem', '2026-05-01 12:25:30', '::1', NULL),
(201, NULL, 'Dinda amandasari', 'Login ke Sistem', '2026-05-01 12:25:44', '::1', NULL),
(202, NULL, 'Dinda amandasari', 'Logout dari Sistem', '2026-05-01 12:29:23', '::1', NULL),
(203, NULL, 'Tukul Martukul', 'Login ke Sistem', '2026-05-01 12:29:34', '::1', NULL),
(204, NULL, 'Tukul Martukul', 'Logout dari Sistem', '2026-05-01 12:30:45', '::1', NULL),
(205, NULL, 'JAGA C', 'Login ke Sistem', '2026-05-01 12:30:56', '::1', NULL),
(206, NULL, 'JAGA C', 'Logout dari Sistem', '2026-05-01 12:40:51', '::1', NULL),
(207, NULL, 'Dinda amandasari', 'Login ke Sistem', '2026-05-01 12:41:12', '::1', NULL),
(208, NULL, 'Dinda amandasari', 'Logout dari Sistem', '2026-05-01 12:54:46', '::1', NULL),
(209, NULL, 'Tukul Martukul', 'Login ke Sistem', '2026-05-01 12:55:01', '::1', NULL),
(210, NULL, 'Tukul Martukul', 'Logout dari Sistem', '2026-05-01 12:56:13', '::1', NULL),
(211, NULL, 'JAGA C', 'Login ke Sistem', '2026-05-01 12:56:23', '::1', NULL),
(212, NULL, 'JAGA C', 'Logout dari Sistem', '2026-05-01 13:18:46', '::1', NULL),
(213, NULL, 'Tukul Martukul', 'Login ke Sistem', '2026-05-01 13:18:58', '::1', NULL),
(214, NULL, 'Tukul Martukul', 'Logout dari Sistem', '2026-05-01 13:26:32', '::1', NULL),
(215, NULL, 'JAGA C', 'Login ke Sistem', '2026-05-01 13:26:47', '::1', NULL),
(216, NULL, 'JAGA C', 'Logout dari Sistem', '2026-05-01 14:02:09', '::1', NULL),
(217, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Login ke Sistem', '2026-05-01 14:02:30', '::1', NULL),
(218, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Logout dari Sistem', '2026-05-01 14:02:58', '::1', NULL),
(219, NULL, 'Tukul Martukul', 'Login ke Sistem', '2026-05-01 14:03:08', '::1', NULL),
(220, NULL, 'Tukul Martukul', 'Logout dari Sistem', '2026-05-01 14:03:19', '::1', NULL),
(221, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Login ke Sistem', '2026-05-01 14:03:30', '::1', NULL),
(222, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Logout dari Sistem', '2026-05-01 14:37:12', '::1', NULL),
(223, NULL, 'Tukul Martukul', 'Login ke Sistem', '2026-05-01 14:37:26', '::1', NULL),
(224, NULL, 'Tukul Martukul', 'Logout dari Sistem', '2026-05-01 14:39:29', '::1', NULL),
(225, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Login ke Sistem', '2026-05-01 14:39:43', '::1', NULL),
(226, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Logout dari Sistem', '2026-05-01 14:50:28', '::1', NULL),
(227, NULL, 'Tukul Martukul', 'Login ke Sistem', '2026-05-01 14:50:44', '::1', NULL),
(228, NULL, 'Tukul Martukul', 'Logout dari Sistem', '2026-05-01 15:28:46', '::1', NULL),
(229, NULL, 'AHMAD BRIMSTONE', 'Login ke Sistem', '2026-05-01 15:29:05', '::1', NULL),
(230, NULL, 'AHMAD BRIMSTONE', 'Logout dari Sistem', '2026-05-01 15:29:26', '::1', NULL),
(231, NULL, 'Dinda amandasari', 'Login ke Sistem', '2026-05-02 12:55:07', '::1', NULL),
(232, NULL, 'Dinda amandasari', 'Logout dari Sistem', '2026-05-02 12:59:29', '::1', NULL),
(233, NULL, 'Tukul Martukul', 'Login ke Sistem', '2026-05-02 12:59:43', '::1', NULL),
(234, NULL, 'Tukul Martukul', 'Logout dari Sistem', '2026-05-02 13:03:05', '::1', NULL),
(235, NULL, 'JAGA C', 'Login ke Sistem', '2026-05-02 13:03:17', '::1', NULL),
(236, NULL, 'JAGA C', 'Logout dari Sistem', '2026-05-02 13:05:15', '::1', NULL),
(237, 1, 'admin khusus', 'Login ke Sistem', '2026-05-02 13:05:30', '::1', NULL),
(238, 1, 'admin khusus', 'Logout dari Sistem', '2026-05-02 13:15:48', '::1', NULL),
(239, NULL, 'BADRUL IRMANSYA', 'Login ke Sistem', '2026-05-02 13:16:00', '::1', NULL),
(240, NULL, 'BADRUL IRMANSYA', 'Logout dari Sistem', '2026-05-02 13:55:22', '::1', NULL),
(241, NULL, 'AHMAD BRIMSTONE', 'Login ke Sistem', '2026-05-02 13:55:32', '::1', NULL),
(242, NULL, 'AHMAD BRIMSTONE', 'Melaporkan Kejadian: NGANU', '2026-05-02 14:01:01', NULL, NULL),
(243, NULL, 'AHMAD BRIMSTONE', 'Logout dari Sistem', '2026-05-02 14:07:11', '::1', NULL),
(244, NULL, 'ABDUL JULIAN', 'Login ke Sistem', '2026-05-02 14:07:23', '::1', NULL),
(245, NULL, 'ABDUL JULIAN', 'Logout dari Sistem', '2026-05-02 14:08:03', '::1', NULL),
(246, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Login ke Sistem', '2026-05-02 14:08:15', '::1', NULL),
(247, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Logout dari Sistem', '2026-05-02 14:08:29', '::1', NULL),
(248, NULL, 'ABDUL JULIAN', 'Login ke Sistem', '2026-05-02 14:08:38', '::1', NULL),
(249, NULL, 'ABDUL JULIAN', 'Logout dari Sistem', '2026-05-02 14:18:52', '::1', NULL),
(250, NULL, 'BADRUL IRMANSYA', 'Login ke Sistem', '2026-05-02 14:19:12', '::1', NULL),
(251, NULL, 'BADRUL IRMANSYA', 'Logout dari Sistem', '2026-05-02 14:28:36', '::1', NULL),
(252, 1, 'admin khusus', 'Login ke Sistem', '2026-05-03 10:59:16', '::1', NULL),
(253, 1, 'admin khusus', 'Logout dari Sistem', '2026-05-03 11:00:04', '::1', NULL),
(254, NULL, 'BADRUL IRMANSYA', 'Login ke Sistem', '2026-05-03 11:00:20', '::1', NULL),
(255, NULL, 'BADRUL IRMANSYA', 'Logout dari Sistem', '2026-05-03 11:01:49', '::1', NULL),
(256, 1, 'admin khusus', 'Login ke Sistem', '2026-05-03 11:02:02', '::1', NULL),
(257, 1, 'admin khusus', 'Logout dari Sistem', '2026-05-03 12:07:54', '::1', NULL),
(258, 1, 'admin khusus', 'Login ke Sistem', '2026-05-03 12:08:52', '::1', NULL),
(259, 1, 'admin khusus', 'Logout dari Sistem', '2026-05-03 13:14:11', '::1', NULL),
(260, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Login ke Sistem', '2026-05-03 13:14:21', '::1', NULL),
(261, 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'Logout dari Sistem', '2026-05-03 13:14:58', '::1', NULL),
(262, 1, 'admin khusus', 'Login ke Sistem', '2026-05-03 13:46:03', '::1', NULL),
(263, 1, 'admin khusus', 'Login ke Sistem', '2026-05-04 19:06:44', '::1', NULL),
(264, 1, 'admin khusus', 'Logout dari Sistem', '2026-05-04 19:09:22', '::1', NULL),
(265, 1, 'admin khusus', 'Login ke Sistem', '2026-05-05 14:23:15', '::1', NULL),
(266, 1, 'admin khusus', 'Logout dari Sistem', '2026-05-05 14:26:54', '::1', NULL),
(267, 1, 'admin khusus', 'Login ke Sistem', '2026-05-05 14:27:14', '::1', NULL),
(268, NULL, 'admin khusus', 'Menghapus Petugas: testerrrakun', '2026-05-05 14:27:37', '::1', 'Windows (Chrome)'),
(269, 1, 'admin khusus', 'Logout dari Sistem', '2026-05-05 14:28:09', '::1', NULL),
(270, NULL, 'test', 'Login ke Sistem', '2026-05-05 14:28:18', '::1', NULL),
(271, NULL, 'test', 'Pendaftaran Passphrase Berhasil via OTP', '2026-05-05 15:07:11', '::1', NULL),
(272, NULL, 'test', 'Logout dari Sistem', '2026-05-05 15:21:45', '::1', NULL),
(273, 1, 'admin khusus', 'Login ke Sistem', '2026-05-05 15:21:50', '::1', NULL),
(274, 1, 'admin khusus', 'Melaporkan Kejadian: TEST', '2026-05-05 15:38:43', NULL, NULL),
(275, NULL, 'admin khusus', 'Menghapus Petugas: ABDUL JULIAN', '2026-05-05 15:50:00', '::1', 'Windows (Chrome)'),
(276, NULL, 'admin khusus', 'Menghapus Petugas: AHMAD BRIMSTONE', '2026-05-05 15:50:03', '::1', 'Windows (Chrome)'),
(277, NULL, 'admin khusus', 'Menghapus Petugas: BADRUL IRMANSYA', '2026-05-05 15:50:06', '::1', 'Windows (Chrome)'),
(278, NULL, 'admin khusus', 'Menghapus Petugas: Dinda amandasari', '2026-05-05 15:50:08', '::1', 'Windows (Chrome)'),
(279, NULL, 'admin khusus', 'Menghapus Petugas: JAGA C', '2026-05-05 15:50:11', '::1', 'Windows (Chrome)'),
(280, NULL, 'admin khusus', 'Menghapus Petugas: test', '2026-05-05 15:50:21', '::1', 'Windows (Chrome)'),
(281, NULL, 'admin khusus', 'Menghapus Petugas: Tukul Martukul', '2026-05-05 15:50:24', '::1', 'Windows (Chrome)');

-- --------------------------------------------------------

--
-- Table structure for table `log_inventaris`
--

CREATE TABLE `log_inventaris` (
  `id` int NOT NULL,
  `nama_barang` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `kondisi` enum('Baik','Rusak') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `catatan` text COLLATE utf8mb4_general_ci,
  `tanggal` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `log_kegiatan`
--

CREATE TABLE `log_kegiatan` (
  `id` int NOT NULL,
  `nama_barang` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `kondisi` enum('Baik','Rusak') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `catatan` text COLLATE utf8mb4_general_ci,
  `tanggal` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `master_inventaris`
--

CREATE TABLE `master_inventaris` (
  `id` int NOT NULL,
  `nama_barang` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `jumlah_default` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `master_inventaris`
--

INSERT INTO `master_inventaris` (`id`, `nama_barang`, `jumlah_default`) VALUES
(1, 'Metal Detector', '1 Buah'),
(2, 'Loker / Kunci', '2 / 69 Buah'),
(3, 'Kunci / Kotak Sidik Jari', '1 Buah'),
(4, 'Thermogun', '1 Buah'),
(5, 'Telefon', '1 Buah'),
(6, 'Bendera Merah Putih', '1 Buah'),
(7, 'Gas Air Mata', '1/2 Buah'),
(8, 'Pistol / amunisi / magazen', '1 / 6 / 2 Buah'),
(9, 'Kipas Angin', '1 Buah'),
(10, 'Jam Dinding', '1 Buah'),
(11, 'HT / Cas HT', '1 Buah / 1 Buah'),
(12, 'Lampu ultraviolet', '1 Buah');

-- --------------------------------------------------------

--
-- Table structure for table `mutasi_inventaris`
--

CREATE TABLE `mutasi_inventaris` (
  `id` int NOT NULL,
  `mutasi_id` int DEFAULT NULL,
  `barang_id` int DEFAULT NULL,
  `status` enum('Baik','Rusak','Tidak Ada') COLLATE utf8mb4_general_ci DEFAULT 'Baik',
  `keterangan` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mutasi_kegiatan`
--

CREATE TABLE `mutasi_kegiatan` (
  `id` int NOT NULL,
  `mutasi_id` int DEFAULT NULL,
  `jam_mulai` time DEFAULT NULL,
  `jam_akhir` time DEFAULT NULL,
  `uraian_kegiatan` text COLLATE utf8mb4_general_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mutasi_personel`
--

CREATE TABLE `mutasi_personel` (
  `id` int NOT NULL,
  `mutasi_id` int DEFAULT NULL,
  `user_id` int DEFAULT NULL,
  `nama_personel` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `jabatan` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `jam_masuk` time DEFAULT NULL,
  `jam_pulang` time DEFAULT NULL,
  `keterangan` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mutasi_uraian`
--

CREATE TABLE `mutasi_uraian` (
  `id` int NOT NULL,
  `id_mutasi` int NOT NULL,
  `jam` time NOT NULL,
  `uraian` text COLLATE utf8mb4_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `penggeledahan`
--

CREATE TABLE `penggeledahan` (
  `id` int NOT NULL,
  `tanggal` date DEFAULT NULL,
  `waktu` time DEFAULT NULL,
  `lokasi_geledah` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `jenis_geledah` enum('Rutin','Insidentil') COLLATE utf8mb4_general_ci DEFAULT 'Rutin',
  `petugas_id` int DEFAULT NULL,
  `nama_petugas` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `keterangan` text COLLATE utf8mb4_general_ci,
  `status_koma` enum('Belum','Terverifikasi') COLLATE utf8mb4_general_ci DEFAULT 'Belum',
  `status_kpr` enum('Belum','Terverifikasi') COLLATE utf8mb4_general_ci DEFAULT 'Belum',
  `status_karutan` enum('Belum','Sah') COLLATE utf8mb4_general_ci DEFAULT 'Belum',
  `nama_wbp` varchar(100) COLLATE utf8mb4_general_ci DEFAULT '-',
  `status_sah` enum('Belum','Sah') COLLATE utf8mb4_general_ci DEFAULT 'Belum',
  `nama_pengesah` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `passphrase_verif` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `disahkan_oleh` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `tgl_sah` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `penggeledahan`
--

INSERT INTO `penggeledahan` (`id`, `tanggal`, `waktu`, `lokasi_geledah`, `jenis_geledah`, `petugas_id`, `nama_petugas`, `keterangan`, `status_koma`, `status_kpr`, `status_karutan`, `nama_wbp`, `status_sah`, `nama_pengesah`, `passphrase_verif`, `disahkan_oleh`, `tgl_sah`) VALUES
(1, '2026-04-20', '15:42:00', 'Di ruangan r302 Kampus UNTAG SURABAYA', 'Insidentil', 1, 'admin khusus', 'Maling pangsit', 'Terverifikasi', 'Terverifikasi', 'Sah', 'Yudha Putra Aprlianto', 'Sah', NULL, '12345678', 'admin khusus', '2026-04-21 18:23:41'),
(2, '2026-04-29', '15:21:00', 'TESTINGGGG', 'Rutin', 28, 'Muhammad Rozy Alamsyah Putra Kurniawan', 'none', 'Terverifikasi', 'Belum', 'Belum', 'TESTTT', 'Belum', NULL, 'baka1234', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `penghuni_detail`
--

CREATE TABLE `penghuni_detail` (
  `id` int NOT NULL,
  `laporan_id` int DEFAULT NULL,
  `blok` varchar(50) DEFAULT NULL,
  `kamar` varchar(20) DEFAULT NULL,
  `jumlah_dalam` int DEFAULT '0',
  `jumlah_luar` int DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `penghuni_laporan`
--

CREATE TABLE `penghuni_laporan` (
  `id` int NOT NULL,
  `hari` varchar(20) DEFAULT NULL,
  `tanggal` date DEFAULT NULL,
  `waktu_periksa` varchar(50) DEFAULT NULL,
  `petugas_1` varchar(100) DEFAULT NULL,
  `petugas_2` varchar(100) DEFAULT NULL,
  `total_dalam` int DEFAULT '0',
  `total_luar` int DEFAULT '0',
  `total_napi` int DEFAULT '0',
  `total_tahanan` int DEFAULT '0',
  `total_semua` int DEFAULT '0',
  `keterangan_situasi` text,
  `status_kpr` varchar(20) DEFAULT 'Belum',
  `nama_pengesah_kpr` varchar(100) DEFAULT NULL,
  `status_sah` varchar(20) DEFAULT 'Proses',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `piket_kontrol`
--

CREATE TABLE `piket_kontrol` (
  `id` int NOT NULL,
  `hari` varchar(20) DEFAULT NULL,
  `tanggal` date DEFAULT NULL,
  `jam_mulai` time DEFAULT NULL,
  `jam_akhir` time DEFAULT NULL,
  `dalam_napi` int DEFAULT '0',
  `dalam_tahanan` int DEFAULT '0',
  `dalam_titipan` int DEFAULT '0',
  `luar_napi` int DEFAULT '0',
  `luar_tahanan` int DEFAULT '0',
  `luar_titipan` int DEFAULT '0',
  `instruksi_pimpinan` text,
  `instruksi_lainnya` text,
  `petugas_entry` varchar(100) DEFAULT NULL,
  `status_kpr` varchar(20) DEFAULT 'Belum',
  `status_karutan` varchar(20) DEFAULT 'Belum',
  `status_sah` varchar(20) DEFAULT 'Proses',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `piket_kontrol_personel`
--

CREATE TABLE `piket_kontrol_personel` (
  `id` int NOT NULL,
  `piket_id` int DEFAULT NULL,
  `nama` varchar(100) DEFAULT NULL,
  `nip` varchar(50) DEFAULT NULL,
  `pangkat_golongan` varchar(50) DEFAULT NULL,
  `keterangan` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `piket_kontrol_uraian`
--

CREATE TABLE `piket_kontrol_uraian` (
  `id` int NOT NULL,
  `piket_id` int DEFAULT NULL,
  `jam_masuk` time DEFAULT NULL,
  `jam_keluar` time DEFAULT NULL,
  `uraian` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `piket_kpr`
--

CREATE TABLE `piket_kpr` (
  `id` int NOT NULL,
  `hari` varchar(20) DEFAULT NULL,
  `tanggal` date DEFAULT NULL,
  `regu_dari` varchar(50) DEFAULT NULL,
  `regu_ke` varchar(50) DEFAULT NULL,
  `dalam_napi` int DEFAULT '0',
  `dalam_tahanan` int DEFAULT '0',
  `dalam_titipan` int DEFAULT '0',
  `luar_napi` int DEFAULT '0',
  `luar_tahanan` int DEFAULT '0',
  `luar_titipan` int DEFAULT '0',
  `petugas_entry` varchar(100) DEFAULT NULL,
  `status_kpr` varchar(20) DEFAULT 'Belum',
  `nama_pengesah_kpr` varchar(100) DEFAULT NULL,
  `status_sah` varchar(20) DEFAULT 'Proses',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `piket_kpr_personel`
--

CREATE TABLE `piket_kpr_personel` (
  `id` int NOT NULL,
  `kpr_id` int DEFAULT NULL,
  `nama` varchar(100) DEFAULT NULL,
  `nip` varchar(50) DEFAULT NULL,
  `pangkat_golongan` varchar(50) DEFAULT NULL,
  `keterangan` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `piket_kpr_uraian`
--

CREATE TABLE `piket_kpr_uraian` (
  `id` int NOT NULL,
  `kpr_id` int DEFAULT NULL,
  `jam_masuk` time DEFAULT NULL,
  `jam_keluar` time DEFAULT NULL,
  `uraian` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pos_atas`
--

CREATE TABLE `pos_atas` (
  `id` int NOT NULL,
  `hari` varchar(20) DEFAULT NULL,
  `tanggal` date DEFAULT NULL,
  `jam_mulai` time DEFAULT NULL,
  `nama_pos` varchar(50) DEFAULT NULL,
  `petugas_penyerah` varchar(100) DEFAULT NULL,
  `petugas_penerima` varchar(100) DEFAULT NULL,
  `status_pos` varchar(20) DEFAULT 'Terisi',
  `info_penting` text,
  `instruksi_pimpinan` text,
  `instruksi_lainnya` text,
  `status_penerima` varchar(20) DEFAULT 'Belum',
  `nama_pengesah_penerima` varchar(100) DEFAULT NULL,
  `status_koma` varchar(20) DEFAULT 'Belum',
  `nama_pengesah_koma` varchar(100) DEFAULT NULL,
  `status_kpr` varchar(20) DEFAULT 'Belum',
  `nama_pengesah_kpr` varchar(100) DEFAULT NULL,
  `status_sah` varchar(20) DEFAULT 'Proses',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pos_atas_inventaris`
--

CREATE TABLE `pos_atas_inventaris` (
  `id` int NOT NULL,
  `pos_id` int DEFAULT NULL,
  `nama_barang` varchar(100) DEFAULT NULL,
  `jumlah` varchar(50) DEFAULT NULL,
  `kondisi` varchar(20) DEFAULT NULL,
  `keterangan` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pos_atas_personel`
--

CREATE TABLE `pos_atas_personel` (
  `id` int NOT NULL,
  `pos_id` int DEFAULT NULL,
  `nama_petugas` varchar(100) DEFAULT NULL,
  `jam_mulai` time DEFAULT NULL,
  `jam_selesai` time DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pos_atas_uraian`
--

CREATE TABLE `pos_atas_uraian` (
  `id` int NOT NULL,
  `pos_id` int DEFAULT NULL,
  `jam_masuk` time DEFAULT NULL,
  `jam_keluar` time DEFAULT NULL,
  `uraian` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pos_dalam`
--

CREATE TABLE `pos_dalam` (
  `id` int NOT NULL,
  `hari` varchar(20) DEFAULT NULL,
  `tanggal` date DEFAULT NULL,
  `jam_mulai` time DEFAULT NULL,
  `petugas_penyerah` varchar(100) DEFAULT NULL,
  `petugas_penerima` varchar(100) DEFAULT NULL,
  `info_penting` text,
  `instruksi_pimpinan` text,
  `instruksi_lainnya` text,
  `status_penerima` varchar(20) DEFAULT 'Belum',
  `nama_pengesah_penerima` varchar(100) DEFAULT NULL,
  `status_koma` varchar(20) DEFAULT 'Belum',
  `nama_pengesah_koma` varchar(100) DEFAULT NULL,
  `status_kpr` varchar(20) DEFAULT 'Belum',
  `nama_pengesah_kpr` varchar(100) DEFAULT NULL,
  `status_sah` varchar(20) DEFAULT 'Proses',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pos_dalam_personel`
--

CREATE TABLE `pos_dalam_personel` (
  `id` int NOT NULL,
  `pos_id` int DEFAULT NULL,
  `nama_petugas` varchar(100) DEFAULT NULL,
  `penempatan_pos` varchar(50) DEFAULT NULL,
  `jam_mulai` time DEFAULT NULL,
  `jam_selesai` time DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pos_dalam_uraian`
--

CREATE TABLE `pos_dalam_uraian` (
  `id` int NOT NULL,
  `pos_id` int DEFAULT NULL,
  `jam_masuk` time DEFAULT NULL,
  `jam_keluar` time DEFAULT NULL,
  `uraian` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pos_wasrik`
--

CREATE TABLE `pos_wasrik` (
  `id` int NOT NULL,
  `hari` varchar(20) DEFAULT NULL,
  `tanggal` date DEFAULT NULL,
  `jam_mulai` time DEFAULT NULL,
  `petugas_penyerah` varchar(100) DEFAULT NULL,
  `petugas_penerima` varchar(100) DEFAULT NULL,
  `info_penting` text,
  `instruksi_pimpinan` text,
  `instruksi_lainnya` text,
  `status_penerima` varchar(20) DEFAULT 'Belum',
  `nama_pengesah_penerima` varchar(100) DEFAULT NULL,
  `status_koma` varchar(20) DEFAULT 'Belum',
  `nama_pengesah_koma` varchar(100) DEFAULT NULL,
  `status_kpr` varchar(20) DEFAULT 'Belum',
  `nama_pengesah_kpr` varchar(100) DEFAULT NULL,
  `status_sah` varchar(20) DEFAULT 'Proses',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pos_wasrik_inventaris`
--

CREATE TABLE `pos_wasrik_inventaris` (
  `id` int NOT NULL,
  `pos_id` int DEFAULT NULL,
  `nama_barang` varchar(100) DEFAULT NULL,
  `jumlah` varchar(50) DEFAULT NULL,
  `kondisi` varchar(50) DEFAULT NULL,
  `keterangan` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pos_wasrik_personel`
--

CREATE TABLE `pos_wasrik_personel` (
  `id` int NOT NULL,
  `pos_id` int DEFAULT NULL,
  `nama_petugas` varchar(100) DEFAULT NULL,
  `penempatan_pos` varchar(50) DEFAULT 'WASRIK',
  `jam_mulai` time DEFAULT NULL,
  `jam_selesai` time DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pos_wasrik_uraian`
--

CREATE TABLE `pos_wasrik_uraian` (
  `id` int NOT NULL,
  `pos_id` int DEFAULT NULL,
  `jam_masuk` time DEFAULT NULL,
  `jam_keluar` time DEFAULT NULL,
  `uraian` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `is_first_login` tinyint(1) DEFAULT '1',
  `nama_lengkap` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `nip` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `regu` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `role` enum('Petugas','Komandan Jaga','KPR','Karutan','Admin') COLLATE utf8mb4_general_ci DEFAULT 'Petugas',
  `status_akun` enum('Aktif','Nonaktif','Pending') COLLATE utf8mb4_general_ci DEFAULT 'Pending',
  `email` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `no_wa` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `passphrase_verif` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `foto` varchar(255) COLLATE utf8mb4_general_ci DEFAULT 'default.png',
  `last_session_id` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `otp_fail_count` int DEFAULT '0',
  `otp_blocked_until` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `is_first_login`, `nama_lengkap`, `nip`, `regu`, `role`, `status_akun`, `email`, `no_wa`, `passphrase_verif`, `foto`, `last_session_id`, `otp_fail_count`, `otp_blocked_until`) VALUES
(1, 'admin', '$2y$12$4KhO90y.t5Yr3wwmwTuPleZq0OfYgPkwoIHJQTxgh2BVnhZsqQpvm', 0, 'admin khusus', NULL, 'admin', 'Admin', 'Pending', 'muhamadnasirasbi@gmail.com', '082195352188', '$2y$12$bfRvAonMOTH1Cl3/cQYXNuXyL4NEH8YE5xqiSV0W3/EFGRwHUqnWC', 'IMG_1772871207.jpeg', 'f1ac349d83beba18da1a46a8fb1b4488', 1, NULL),
(28, 'testeradmin', '$2y$12$blYIoGXzbucXQ68Ax1vpgOGYW8jv60DK5IkXNhClbQlj0H5WiiqR6', 0, 'Muhammad Rozy Alamsyah Putra Kurniawan', NULL, 'Pimpinan', 'Admin', 'Aktif', 'ozikurniawan12@gmail.com', '0895801219766', '$2y$12$e07m37xzoGVml4o.ngxiuuhW.UYfzZ4owx7sPm8/Mu1wmQBTm03bi', 'IMG_1776657509.png', 'c676cd0a00e0883877b5befe8a789e1d', 0, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `anggota_bantuan`
--
ALTER TABLE `anggota_bantuan`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `anggota_bantuan_personel`
--
ALTER TABLE `anggota_bantuan_personel`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bantuan_id` (`bantuan_id`);

--
-- Indexes for table `anggota_bantuan_uraian`
--
ALTER TABLE `anggota_bantuan_uraian`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bantuan_id` (`bantuan_id`);

--
-- Indexes for table `barang_sitaan`
--
ALTER TABLE `barang_sitaan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `penggeledahan_id` (`penggeledahan_id`);

--
-- Indexes for table `buku_mutasi`
--
ALTER TABLE `buku_mutasi`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dashboard_stats`
--
ALTER TABLE `dashboard_stats`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `draft_laporan`
--
ALTER TABLE `draft_laporan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unik_user_laporan` (`user_id`,`jenis_laporan`);

--
-- Indexes for table `draft_mutasi`
--
ALTER TABLE `draft_mutasi`
  ADD PRIMARY KEY (`regu`);

--
-- Indexes for table `karupam_inventaris`
--
ALTER TABLE `karupam_inventaris`
  ADD PRIMARY KEY (`id`),
  ADD KEY `laporan_id` (`laporan_id`);

--
-- Indexes for table `karupam_personel`
--
ALTER TABLE `karupam_personel`
  ADD PRIMARY KEY (`id`),
  ADD KEY `laporan_id` (`laporan_id`);

--
-- Indexes for table `karupam_uraian`
--
ALTER TABLE `karupam_uraian`
  ADD PRIMARY KEY (`id`),
  ADD KEY `laporan_id` (`laporan_id`);

--
-- Indexes for table `laporan_karupam`
--
ALTER TABLE `laporan_karupam`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `laporan_kejadian`
--
ALTER TABLE `laporan_kejadian`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `laporan_kunci`
--
ALTER TABLE `laporan_kunci`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `laporan_kunci_detail`
--
ALTER TABLE `laporan_kunci_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `laporan_id` (`laporan_id`);

--
-- Indexes for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `log_aktivitas_ibfk_1` (`user_id`);

--
-- Indexes for table `log_inventaris`
--
ALTER TABLE `log_inventaris`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `log_kegiatan`
--
ALTER TABLE `log_kegiatan`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `master_inventaris`
--
ALTER TABLE `master_inventaris`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `mutasi_inventaris`
--
ALTER TABLE `mutasi_inventaris`
  ADD PRIMARY KEY (`id`),
  ADD KEY `mutasi_id` (`mutasi_id`),
  ADD KEY `barang_id` (`barang_id`);

--
-- Indexes for table `mutasi_kegiatan`
--
ALTER TABLE `mutasi_kegiatan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `mutasi_id` (`mutasi_id`);

--
-- Indexes for table `mutasi_personel`
--
ALTER TABLE `mutasi_personel`
  ADD PRIMARY KEY (`id`),
  ADD KEY `mutasi_id` (`mutasi_id`);

--
-- Indexes for table `mutasi_uraian`
--
ALTER TABLE `mutasi_uraian`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_mutasi` (`id_mutasi`);

--
-- Indexes for table `penggeledahan`
--
ALTER TABLE `penggeledahan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `petugas_id` (`petugas_id`);

--
-- Indexes for table `penghuni_detail`
--
ALTER TABLE `penghuni_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `laporan_id` (`laporan_id`);

--
-- Indexes for table `penghuni_laporan`
--
ALTER TABLE `penghuni_laporan`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `piket_kontrol`
--
ALTER TABLE `piket_kontrol`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `piket_kontrol_personel`
--
ALTER TABLE `piket_kontrol_personel`
  ADD PRIMARY KEY (`id`),
  ADD KEY `piket_id` (`piket_id`);

--
-- Indexes for table `piket_kontrol_uraian`
--
ALTER TABLE `piket_kontrol_uraian`
  ADD PRIMARY KEY (`id`),
  ADD KEY `piket_id` (`piket_id`);

--
-- Indexes for table `piket_kpr`
--
ALTER TABLE `piket_kpr`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `piket_kpr_personel`
--
ALTER TABLE `piket_kpr_personel`
  ADD PRIMARY KEY (`id`),
  ADD KEY `kpr_id` (`kpr_id`);

--
-- Indexes for table `piket_kpr_uraian`
--
ALTER TABLE `piket_kpr_uraian`
  ADD PRIMARY KEY (`id`),
  ADD KEY `kpr_id` (`kpr_id`);

--
-- Indexes for table `pos_atas`
--
ALTER TABLE `pos_atas`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pos_atas_inventaris`
--
ALTER TABLE `pos_atas_inventaris`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pos_id` (`pos_id`);

--
-- Indexes for table `pos_atas_personel`
--
ALTER TABLE `pos_atas_personel`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pos_id` (`pos_id`);

--
-- Indexes for table `pos_atas_uraian`
--
ALTER TABLE `pos_atas_uraian`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pos_id` (`pos_id`);

--
-- Indexes for table `pos_dalam`
--
ALTER TABLE `pos_dalam`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pos_dalam_personel`
--
ALTER TABLE `pos_dalam_personel`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pos_id` (`pos_id`);

--
-- Indexes for table `pos_dalam_uraian`
--
ALTER TABLE `pos_dalam_uraian`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pos_id` (`pos_id`);

--
-- Indexes for table `pos_wasrik`
--
ALTER TABLE `pos_wasrik`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pos_wasrik_inventaris`
--
ALTER TABLE `pos_wasrik_inventaris`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pos_id` (`pos_id`);

--
-- Indexes for table `pos_wasrik_personel`
--
ALTER TABLE `pos_wasrik_personel`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pos_id` (`pos_id`);

--
-- Indexes for table `pos_wasrik_uraian`
--
ALTER TABLE `pos_wasrik_uraian`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pos_id` (`pos_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `anggota_bantuan`
--
ALTER TABLE `anggota_bantuan`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `anggota_bantuan_personel`
--
ALTER TABLE `anggota_bantuan_personel`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `anggota_bantuan_uraian`
--
ALTER TABLE `anggota_bantuan_uraian`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `barang_sitaan`
--
ALTER TABLE `barang_sitaan`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `buku_mutasi`
--
ALTER TABLE `buku_mutasi`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `dashboard_stats`
--
ALTER TABLE `dashboard_stats`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `draft_laporan`
--
ALTER TABLE `draft_laporan`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=69;

--
-- AUTO_INCREMENT for table `karupam_inventaris`
--
ALTER TABLE `karupam_inventaris`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `karupam_personel`
--
ALTER TABLE `karupam_personel`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `karupam_uraian`
--
ALTER TABLE `karupam_uraian`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `laporan_karupam`
--
ALTER TABLE `laporan_karupam`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `laporan_kejadian`
--
ALTER TABLE `laporan_kejadian`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `laporan_kunci`
--
ALTER TABLE `laporan_kunci`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `laporan_kunci_detail`
--
ALTER TABLE `laporan_kunci_detail`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=282;

--
-- AUTO_INCREMENT for table `log_inventaris`
--
ALTER TABLE `log_inventaris`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `log_kegiatan`
--
ALTER TABLE `log_kegiatan`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `master_inventaris`
--
ALTER TABLE `master_inventaris`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `mutasi_inventaris`
--
ALTER TABLE `mutasi_inventaris`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=85;

--
-- AUTO_INCREMENT for table `mutasi_kegiatan`
--
ALTER TABLE `mutasi_kegiatan`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `mutasi_personel`
--
ALTER TABLE `mutasi_personel`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `mutasi_uraian`
--
ALTER TABLE `mutasi_uraian`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `penggeledahan`
--
ALTER TABLE `penggeledahan`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `penghuni_detail`
--
ALTER TABLE `penghuni_detail`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `penghuni_laporan`
--
ALTER TABLE `penghuni_laporan`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `piket_kontrol`
--
ALTER TABLE `piket_kontrol`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `piket_kontrol_personel`
--
ALTER TABLE `piket_kontrol_personel`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `piket_kontrol_uraian`
--
ALTER TABLE `piket_kontrol_uraian`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `piket_kpr`
--
ALTER TABLE `piket_kpr`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `piket_kpr_personel`
--
ALTER TABLE `piket_kpr_personel`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `piket_kpr_uraian`
--
ALTER TABLE `piket_kpr_uraian`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `pos_atas`
--
ALTER TABLE `pos_atas`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `pos_atas_inventaris`
--
ALTER TABLE `pos_atas_inventaris`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `pos_atas_personel`
--
ALTER TABLE `pos_atas_personel`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pos_atas_uraian`
--
ALTER TABLE `pos_atas_uraian`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pos_dalam`
--
ALTER TABLE `pos_dalam`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `pos_dalam_personel`
--
ALTER TABLE `pos_dalam_personel`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `pos_dalam_uraian`
--
ALTER TABLE `pos_dalam_uraian`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `pos_wasrik`
--
ALTER TABLE `pos_wasrik`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `pos_wasrik_inventaris`
--
ALTER TABLE `pos_wasrik_inventaris`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `pos_wasrik_personel`
--
ALTER TABLE `pos_wasrik_personel`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `pos_wasrik_uraian`
--
ALTER TABLE `pos_wasrik_uraian`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `anggota_bantuan_personel`
--
ALTER TABLE `anggota_bantuan_personel`
  ADD CONSTRAINT `anggota_bantuan_personel_ibfk_1` FOREIGN KEY (`bantuan_id`) REFERENCES `anggota_bantuan` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `anggota_bantuan_uraian`
--
ALTER TABLE `anggota_bantuan_uraian`
  ADD CONSTRAINT `anggota_bantuan_uraian_ibfk_1` FOREIGN KEY (`bantuan_id`) REFERENCES `anggota_bantuan` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `barang_sitaan`
--
ALTER TABLE `barang_sitaan`
  ADD CONSTRAINT `barang_sitaan_ibfk_1` FOREIGN KEY (`penggeledahan_id`) REFERENCES `penggeledahan` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `karupam_inventaris`
--
ALTER TABLE `karupam_inventaris`
  ADD CONSTRAINT `karupam_inventaris_ibfk_1` FOREIGN KEY (`laporan_id`) REFERENCES `laporan_karupam` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `karupam_personel`
--
ALTER TABLE `karupam_personel`
  ADD CONSTRAINT `karupam_personel_ibfk_1` FOREIGN KEY (`laporan_id`) REFERENCES `laporan_karupam` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `karupam_uraian`
--
ALTER TABLE `karupam_uraian`
  ADD CONSTRAINT `karupam_uraian_ibfk_1` FOREIGN KEY (`laporan_id`) REFERENCES `laporan_karupam` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `laporan_kunci_detail`
--
ALTER TABLE `laporan_kunci_detail`
  ADD CONSTRAINT `laporan_kunci_detail_ibfk_1` FOREIGN KEY (`laporan_id`) REFERENCES `laporan_kunci` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD CONSTRAINT `log_aktivitas_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `mutasi_inventaris`
--
ALTER TABLE `mutasi_inventaris`
  ADD CONSTRAINT `mutasi_inventaris_ibfk_1` FOREIGN KEY (`mutasi_id`) REFERENCES `buku_mutasi` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `mutasi_inventaris_ibfk_2` FOREIGN KEY (`barang_id`) REFERENCES `master_inventaris` (`id`);

--
-- Constraints for table `mutasi_kegiatan`
--
ALTER TABLE `mutasi_kegiatan`
  ADD CONSTRAINT `mutasi_kegiatan_ibfk_1` FOREIGN KEY (`mutasi_id`) REFERENCES `buku_mutasi` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `mutasi_personel`
--
ALTER TABLE `mutasi_personel`
  ADD CONSTRAINT `mutasi_personel_ibfk_1` FOREIGN KEY (`mutasi_id`) REFERENCES `buku_mutasi` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `penggeledahan`
--
ALTER TABLE `penggeledahan`
  ADD CONSTRAINT `penggeledahan_ibfk_1` FOREIGN KEY (`petugas_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `penghuni_detail`
--
ALTER TABLE `penghuni_detail`
  ADD CONSTRAINT `penghuni_detail_ibfk_1` FOREIGN KEY (`laporan_id`) REFERENCES `penghuni_laporan` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `piket_kontrol_personel`
--
ALTER TABLE `piket_kontrol_personel`
  ADD CONSTRAINT `piket_kontrol_personel_ibfk_1` FOREIGN KEY (`piket_id`) REFERENCES `piket_kontrol` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `piket_kontrol_uraian`
--
ALTER TABLE `piket_kontrol_uraian`
  ADD CONSTRAINT `piket_kontrol_uraian_ibfk_1` FOREIGN KEY (`piket_id`) REFERENCES `piket_kontrol` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `piket_kpr_personel`
--
ALTER TABLE `piket_kpr_personel`
  ADD CONSTRAINT `piket_kpr_personel_ibfk_1` FOREIGN KEY (`kpr_id`) REFERENCES `piket_kpr` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `piket_kpr_uraian`
--
ALTER TABLE `piket_kpr_uraian`
  ADD CONSTRAINT `piket_kpr_uraian_ibfk_1` FOREIGN KEY (`kpr_id`) REFERENCES `piket_kpr` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pos_atas_inventaris`
--
ALTER TABLE `pos_atas_inventaris`
  ADD CONSTRAINT `pos_atas_inventaris_ibfk_1` FOREIGN KEY (`pos_id`) REFERENCES `pos_atas` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pos_atas_personel`
--
ALTER TABLE `pos_atas_personel`
  ADD CONSTRAINT `pos_atas_personel_ibfk_1` FOREIGN KEY (`pos_id`) REFERENCES `pos_atas` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pos_atas_uraian`
--
ALTER TABLE `pos_atas_uraian`
  ADD CONSTRAINT `pos_atas_uraian_ibfk_1` FOREIGN KEY (`pos_id`) REFERENCES `pos_atas` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pos_dalam_personel`
--
ALTER TABLE `pos_dalam_personel`
  ADD CONSTRAINT `pos_dalam_personel_ibfk_1` FOREIGN KEY (`pos_id`) REFERENCES `pos_dalam` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pos_dalam_uraian`
--
ALTER TABLE `pos_dalam_uraian`
  ADD CONSTRAINT `pos_dalam_uraian_ibfk_1` FOREIGN KEY (`pos_id`) REFERENCES `pos_dalam` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pos_wasrik_inventaris`
--
ALTER TABLE `pos_wasrik_inventaris`
  ADD CONSTRAINT `pos_wasrik_inventaris_ibfk_1` FOREIGN KEY (`pos_id`) REFERENCES `pos_wasrik` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pos_wasrik_personel`
--
ALTER TABLE `pos_wasrik_personel`
  ADD CONSTRAINT `pos_wasrik_personel_ibfk_1` FOREIGN KEY (`pos_id`) REFERENCES `pos_wasrik` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pos_wasrik_uraian`
--
ALTER TABLE `pos_wasrik_uraian`
  ADD CONSTRAINT `pos_wasrik_uraian_ibfk_1` FOREIGN KEY (`pos_id`) REFERENCES `pos_wasrik` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
