-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 26 Nov 2026 pada 07.43
-- Versi server: 10.11.16-MariaDB
-- Versi PHP: 8.3.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Basis data: `db_toko_pulih`
--

DELIMITER $$
--
-- Prosedur
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `CariPelanggan` (IN `p_id` INT)   BEGIN
    SELECT *
    FROM tbl_pelanggan
    WHERE id_pelanggan = p_id;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `HitungPelanggan` (OUT `jumlah` INT)   BEGIN
    SELECT COUNT(*)
    INTO jumlah
    FROM tbl_pelanggan;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `LaporanTransaksi` (IN `p_id_pelanggan` INT)   BEGIN
    SELECT
        t.id_transaksi,
        t.tanggal,
        p.nama_pelanggan,
        p.kota,
        t.total_belanja
    FROM tbl_transaksi t
    INNER JOIN tbl_pelanggan p
    ON t.id_pelanggan = p.id_pelanggan
    WHERE p.id_pelanggan = p_id_pelanggan;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `TambahPelanggan` (IN `p_nama` VARCHAR(100), IN `p_kota` VARCHAR(50))   BEGIN
    INSERT INTO tbl_pelanggan
    (nama_pelanggan, kota)
    VALUES
    (p_nama, p_kota);
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `TampilPelanggan` ()   BEGIN
    SELECT * FROM tbl_pelanggan;
END$$

--
-- Fungsi
--
CREATE DEFINER=`root`@`localhost` FUNCTION `HitungDiskon` (`harga` DECIMAL(15,2), `diskon` DECIMAL(5,2)) RETURNS DECIMAL(15,2) DETERMINISTIC BEGIN
    DECLARE hasil DECIMAL(15,2);

    SET hasil = harga - (harga * diskon / 100);

    RETURN hasil;
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `HitungJumlahTransaksi` (`p_id_pelanggan` INT) RETURNS INT(11) DETERMINISTIC BEGIN
    DECLARE jumlah INT;

    SELECT COUNT(*)
    INTO jumlah
    FROM tbl_transaksi
    WHERE id_pelanggan = p_id_pelanggan;

    RETURN jumlah;
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `HitungPajak` (`harga` DECIMAL(15,2)) RETURNS DECIMAL(15,2) DETERMINISTIC BEGIN
    DECLARE pajak DECIMAL(15,2);

    SET pajak = harga * 0.11;

    RETURN pajak;
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `HitungTotal` (`harga` DECIMAL(15,2), `jumlah` INT) RETURNS DECIMAL(15,2) DETERMINISTIC BEGIN
    DECLARE hasil DECIMAL(15,2);

    SET hasil = harga * jumlah;

    RETURN hasil;
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `HitungTotalBelanja` (`p_id_pelanggan` INT) RETURNS DECIMAL(15,2) DETERMINISTIC BEGIN
    DECLARE total DECIMAL(15,2);

    SELECT COALESCE(SUM(total_belanja), 0)
    INTO total
    FROM tbl_transaksi
    WHERE id_pelanggan = p_id_pelanggan;

    RETURN total;
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `KategoriBelanja` (`p_total` DECIMAL(15,2)) RETURNS VARCHAR(20) CHARSET utf8mb4 COLLATE utf8mb4_general_ci DETERMINISTIC BEGIN
    DECLARE kategori VARCHAR(20);

    IF p_total >= 1000000 THEN
        SET kategori = 'Besar';
    ELSEIF p_total >= 500000 THEN
        SET kategori = 'Sedang';
    ELSE
        SET kategori = 'Kecil';
    END IF;

    RETURN kategori;
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `KonversiNilai` (`nilai` INT) RETURNS CHAR(1) CHARSET utf8mb4 COLLATE utf8mb4_general_ci DETERMINISTIC BEGIN
    DECLARE hasil CHAR(1);

    IF nilai < 0 OR nilai > 100 THEN
        SET hasil = 'X';
    ELSEIF nilai >= 90 THEN
        SET hasil = 'A';
    ELSEIF nilai >= 80 THEN
        SET hasil = 'B';
    ELSEIF nilai >= 70 THEN
        SET hasil = 'C';
    ELSEIF nilai >= 60 THEN
        SET hasil = 'D';
    ELSE
        SET hasil = 'E';
    END IF;

    RETURN hasil;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `log_hapus_pelanggan`
--

CREATE TABLE `log_hapus_pelanggan` (
  `id_log` int(11) NOT NULL,
  `id_pelanggan` int(11) DEFAULT NULL,
  `nama_pelanggan` varchar(100) DEFAULT NULL,
  `kota` varchar(50) DEFAULT NULL,
  `waktu_hapus` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `log_hapus_pelanggan`
--

INSERT INTO `log_hapus_pelanggan` (`id_log`, `id_pelanggan`, `nama_pelanggan`, `kota`, `waktu_hapus`) VALUES
(1, 15, 'Pelanggan Percobaan', 'Ponorogo', '2026-11-09 10:59:16');

-- --------------------------------------------------------

--
-- Struktur dari tabel `log_transaksi`
--

CREATE TABLE `log_transaksi` (
  `id_log` int(11) NOT NULL,
  `id_transaksi` int(11) DEFAULT NULL,
  `aktivitas` varchar(50) DEFAULT NULL,
  `waktu` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `log_transaksi`
--

INSERT INTO `log_transaksi` (`id_log`, `id_transaksi`, `aktivitas`, `waktu`) VALUES
(1, 21, 'Transaksi ditambahkan', '2026-11-09 10:58:20'),
(3, 23, 'Transaksi ditambahkan', '2026-11-23 10:58:17'),
(4, 24, 'Transaksi ditambahkan', '2026-11-23 10:59:32'),
(5, 25, 'Transaksi ditambahkan', '2026-11-23 11:01:31'),
(6, 26, 'Transaksi ditambahkan', '2026-11-23 11:37:58'),
(7, 27, 'Transaksi ditambahkan', '2026-11-23 11:42:30'),
(8, 28, 'Transaksi ditambahkan', '2026-11-23 11:46:37'),
(9, 29, 'Transaksi ditambahkan', '2026-11-23 13:09:54'),
(10, 30, 'Transaksi ditambahkan', '2026-11-23 13:48:47'),
(11, 31, 'Transaksi ditambahkan', '2026-11-23 13:56:17'),
(12, 32, 'Transaksi ditambahkan', '2026-11-25 10:55:28'),
(13, 33, 'Transaksi ditambahkan', '2026-11-25 12:43:13'),
(14, 34, 'Transaksi ditambahkan', '2026-11-25 12:49:00'),
(15, 35, 'Transaksi ditambahkan', '2026-11-25 12:49:22'),
(16, 36, 'Transaksi ditambahkan', '2026-11-25 13:03:59'),
(17, 37, 'Transaksi ditambahkan', '2026-11-25 13:54:57'),
(18, 38, 'Transaksi ditambahkan', '2026-11-26 08:22:17'),
(19, 39, 'Transaksi ditambahkan', '2026-11-26 08:24:06'),
(20, 40, 'Transaksi ditambahkan', '2026-11-26 08:37:19'),
(21, 41, 'Transaksi ditambahkan', '2026-11-26 08:57:51'),
(22, 42, 'Transaksi ditambahkan', '2026-11-26 10:27:36'),
(23, 43, 'Transaksi ditambahkan', '2026-11-26 10:29:51'),
(24, 44, 'Transaksi ditambahkan', '2026-11-26 10:33:57'),
(25, 45, 'Transaksi ditambahkan', '2026-11-26 10:44:56'),
(26, 46, 'Transaksi ditambahkan', '2026-11-26 10:56:27'),
(27, 47, 'Transaksi ditambahkan', '2026-11-26 10:58:28'),
(28, 48, 'Transaksi ditambahkan', '2026-11-26 10:59:00'),
(29, 49, 'Transaksi ditambahkan', '2026-11-26 10:59:47'),
(30, 50, 'Transaksi ditambahkan', '2026-11-26 11:00:24'),
(31, 51, 'Transaksi ditambahkan', '2026-11-26 11:04:23'),
(32, 52, 'Transaksi ditambahkan', '2026-11-26 11:08:31'),
(33, 53, 'Transaksi ditambahkan', '2026-11-26 11:17:35'),
(34, 54, 'Transaksi ditambahkan', '2026-11-26 11:18:19'),
(35, 55, 'Transaksi ditambahkan', '2026-11-26 11:19:07'),
(36, 56, 'Transaksi ditambahkan', '2026-11-26 11:34:36'),
(37, 57, 'Transaksi ditambahkan', '2026-11-26 11:35:49'),
(38, 58, 'Transaksi ditambahkan', '2026-11-26 11:37:19'),
(39, 59, 'Transaksi ditambahkan', '2026-11-26 13:15:57'),
(40, 60, 'Transaksi ditambahkan', '2026-11-26 13:28:14');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_bukti_pembayaran`
--

CREATE TABLE `tbl_bukti_pembayaran` (
  `id_bukti` int(11) NOT NULL,
  `id_transaksi` int(11) NOT NULL,
  `nama_file` varchar(255) NOT NULL,
  `tanggal_upload` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_cabang`
--

CREATE TABLE `tbl_cabang` (
  `id_cabang` int(11) NOT NULL,
  `nama_cabang` varchar(100) DEFAULT NULL,
  `kota` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_cabang`
--

INSERT INTO `tbl_cabang` (`id_cabang`, `nama_cabang`, `kota`) VALUES
(1, 'Cabang Utama', 'Ponorogo'),
(2, 'Cabang Madiun', 'Madiun'),
(3, 'Cabang Surabaya', 'Surabaya'),
(4, 'Cabang Pacitan', 'Pacitan');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_detail_transaksi`
--

CREATE TABLE `tbl_detail_transaksi` (
  `id_detail` int(11) NOT NULL,
  `id_transaksi` int(11) NOT NULL,
  `id_produk` int(11) DEFAULT NULL,
  `nama_produk` varchar(100) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `harga` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_detail_transaksi`
--

INSERT INTO `tbl_detail_transaksi` (`id_detail`, `id_transaksi`, `id_produk`, `nama_produk`, `jumlah`, `harga`) VALUES
(1, 1, NULL, 'Laptop', 1, 250000.00),
(2, 2, NULL, 'Mouse', 2, 175000.00),
(3, 3, NULL, 'Keyboard', 1, 150000.00),
(4, 4, NULL, 'Monitor', 1, 500000.00),
(5, 5, NULL, 'Flashdisk', 5, 55000.00),
(6, 6, NULL, 'Printer', 1, 400000.00),
(7, 7, NULL, 'Mouse', 1, 175000.00),
(8, 8, NULL, 'Laptop', 1, 600000.00),
(9, 9, NULL, 'Keyboard', 2, 162500.00),
(10, 10, NULL, 'Printer', 1, 450000.00),
(11, 11, NULL, 'Monitor', 1, 550000.00),
(12, 12, NULL, 'Mouse', 1, 225000.00),
(13, 13, NULL, 'Flashdisk', 1, 125000.00),
(14, 14, NULL, 'Laptop', 1, 700000.00),
(15, 15, NULL, 'Keyboard', 2, 150000.00),
(16, 16, NULL, 'Mouse', 1, 275000.00),
(17, 17, NULL, 'Printer', 2, 400000.00),
(18, 18, NULL, 'Flashdisk', 3, 50000.00),
(19, 19, NULL, 'Monitor', 1, 350000.00),
(20, 20, NULL, 'Laptop', 1, 425000.00),
(21, 23, 20, 'Ultra Milk', 1, 7000.00),
(22, 23, 19, 'Teh Pucuk', 1, 5000.00),
(23, 24, 18, 'Sunlight', 1, 5000.00),
(24, 25, 2, 'Aqua 600ml', 1, 4000.00),
(25, 25, 18, 'Sunlight', 1, 5000.00),
(26, 26, 1, 'Aqua', 1, 3500.00),
(27, 26, 3, 'Baterai ABC', 1, 12000.00),
(28, 27, 2, 'Aqua 600ml', 1, 4000.00),
(29, 27, 3, 'Baterai ABC', 1, 12000.00),
(30, 28, 4, 'Beras', 1, 75000.00),
(31, 28, 6, 'Chitato', 1, 12000.00),
(32, 29, 8, 'Goodday', 1, 2000.00),
(33, 30, 1, 'Aqua', 1, 3500.00),
(34, 30, 2, 'Aqua 600ml', 1, 4000.00),
(35, 31, 10, 'iPhone', 2, 12000000.00),
(36, 32, 10, 'iPhone', 1, 60000000.00),
(37, 34, 1, 'Aqua', 1, 3500.00),
(38, 35, 5, 'Buku Sidu', 1, 5000.00),
(39, 36, 3, 'Baterai ABC', 1, 12000.00),
(40, 36, 5, 'Buku Sidu', 1, 5000.00),
(41, 37, 15, 'Tissue Echo Whale', 1, 7000.00),
(42, 37, 20, 'Ultra Milk', 1, 7000.00),
(43, 38, 18, 'Sunlight', 1, 5000.00),
(44, 38, 19, 'Teh Pucuk', 1, 5000.00),
(45, 39, 18, 'Sunlight', 1, 5000.00),
(46, 40, 8, 'Goodday', 1, 2000.00),
(47, 41, 19, 'Teh Pucuk', 1, 5000.00),
(48, 41, 18, 'Sunlight', 1, 5000.00),
(49, 42, 19, 'Teh Pucuk', 1, 5000.00),
(50, 42, 18, 'Sunlight', 1, 5000.00),
(51, 43, 20, 'Ultra Milk', 1, 7000.00),
(52, 43, 19, 'Teh Pucuk', 1, 5000.00),
(53, 44, 20, 'Ultra Milk', 1, 7000.00),
(54, 44, 19, 'Teh Pucuk', 1, 5000.00),
(55, 45, 18, 'Sunlight', 1, 5000.00),
(56, 46, 19, 'Teh Pucuk', 1, 5000.00),
(57, 46, 20, 'Ultra Milk', 1, 7000.00),
(58, 47, 19, 'Teh Pucuk', 1, 5000.00),
(59, 48, 18, 'Sunlight', 1, 5000.00),
(60, 49, 18, 'Sunlight', 1, 5000.00),
(61, 50, 18, 'Sunlight', 1, 5000.00),
(62, 50, 19, 'Teh Pucuk', 1, 5000.00),
(63, 51, 20, 'Ultra Milk', 1, 7000.00),
(64, 51, 19, 'Teh Pucuk', 1, 5000.00),
(65, 52, 18, 'Sunlight', 1, 5000.00),
(66, 52, 19, 'Teh Pucuk', 1, 5000.00),
(67, 53, 18, 'Sunlight', 1, 5000.00),
(68, 54, 18, 'Sunlight', 2, 5000.00),
(69, 54, 19, 'Teh Pucuk', 1, 5000.00),
(70, 55, 18, 'Sunlight', 3, 5000.00),
(71, 55, 19, 'Teh Pucuk', 1, 5000.00),
(72, 56, 18, 'Sunlight', 3, 5000.00),
(73, 56, 19, 'Teh Pucuk', 1, 5000.00),
(74, 57, 18, 'Sunlight', 3, 5000.00),
(75, 57, 19, 'Teh Pucuk', 1, 5000.00),
(76, 58, 18, 'Sunlight', 1, 5000.00),
(77, 58, 19, 'Teh Pucuk', 1, 5000.00),
(78, 59, 19, 'Teh Pucuk', 1, 5000.00),
(79, 59, 20, 'Ultra Milk', 1, 7000.00),
(80, 60, 18, 'Sunlight', 1, 5000.00),
(81, 60, 19, 'Teh Pucuk', 1, 5000.00);

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_kategori`
--

CREATE TABLE `tbl_kategori` (
  `id_kategori` int(11) NOT NULL,
  `nama_kategori` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_kategori`
--

INSERT INTO `tbl_kategori` (`id_kategori`, `nama_kategori`, `deskripsi`) VALUES
(1, 'Elektronik', 'Produk elektronik dan aksesoris'),
(2, 'Makanan', 'Produk makanan dan minuman'),
(3, 'Minuman', 'Berbagai jenis minuman'),
(4, 'Peralatan Rumah', 'Peralatan kebutuhan rumah tangga'),
(5, 'Fashion', 'Pakaian dan aksesoris fashion'),
(6, 'Alat Tulis', 'Perlengkapan sekolah dan kantor'),
(7, 'Perawatan & Kebersihan', 'Produk perawatan diri dan kebersihan rumah');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_pelanggan`
--

CREATE TABLE `tbl_pelanggan` (
  `id_pelanggan` int(11) NOT NULL,
  `nama_pelanggan` varchar(100) NOT NULL,
  `kota` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_pelanggan`
--

INSERT INTO `tbl_pelanggan` (`id_pelanggan`, `nama_pelanggan`, `kota`) VALUES
(1, 'Andi', 'Surabaya'),
(2, 'Budi', 'Madiun'),
(3, 'Citra', 'Surabaya'),
(4, 'Dewi', 'Ponorogo'),
(5, 'Eko', 'Magetan'),
(6, 'Fajar', 'Madiun'),
(7, 'Gita', 'Surabaya'),
(8, 'Hani', 'Ponorogo'),
(9, 'Indra', 'Ngawi'),
(10, 'Joko', 'Magetan'),
(11, 'Dewi Lestari', 'Ponorogo'),
(12, 'Rina', 'Madiun'),
(13, 'Rina', 'Madiun'),
(14, 'Rina', 'Madiun');

--
-- Trigger `tbl_pelanggan`
--
DELIMITER $$
CREATE TRIGGER `SebelumTambahPelanggan` BEFORE INSERT ON `tbl_pelanggan` FOR EACH ROW BEGIN
    IF NEW.nama_pelanggan IS NULL
       OR TRIM(NEW.nama_pelanggan) = '' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Nama pelanggan tidak boleh kosong';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `SebelumUpdatePelanggan` BEFORE UPDATE ON `tbl_pelanggan` FOR EACH ROW BEGIN
    IF NEW.nama_pelanggan IS NULL
       OR TRIM(NEW.nama_pelanggan) = '' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Nama pelanggan tidak boleh kosong';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `SetelahHapusPelanggan` AFTER DELETE ON `tbl_pelanggan` FOR EACH ROW BEGIN
    INSERT INTO log_hapus_pelanggan
        (id_pelanggan, nama_pelanggan, kota)
    VALUES
        (OLD.id_pelanggan, OLD.nama_pelanggan, OLD.kota);
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_produk`
--

CREATE TABLE `tbl_produk` (
  `id_produk` int(11) NOT NULL,
  `nama_produk` varchar(150) NOT NULL,
  `gambar` varchar(255) DEFAULT NULL,
  `id_kategori` int(11) NOT NULL,
  `harga` decimal(15,2) NOT NULL DEFAULT 0.00,
  `stok` int(11) NOT NULL DEFAULT 0,
  `barcode` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_produk`
--

INSERT INTO `tbl_produk` (`id_produk`, `nama_produk`, `gambar`, `id_kategori`, `harga`, `stok`, `barcode`) VALUES
(1, 'Aqua', 'aqua.jpg', 3, 3500.00, 97, NULL),
(2, 'Aqua 600ml', 'aqua-600ml.jpg', 3, 4000.00, 97, NULL),
(3, 'Baterai ABC', 'baterai-abc.jpg', 1, 12000.00, 27, NULL),
(4, 'Beras', 'beras.jpg', 2, 75000.00, 19, NULL),
(5, 'Buku Sidu', 'buku-sidu.jpg', 6, 5000.00, 48, '8990092030141'),
(6, 'Chitato', 'chitato.jpg', 2, 12000.00, 39, NULL),
(7, 'Fanta', 'fanta.jpg', 3, 6000.00, 50, NULL),
(8, 'Goodday', 'goodday.jpg', 3, 2000.00, 49, NULL),
(9, 'Indomie Goreng', 'indomie-goreng.jpg', 2, 3500.00, 100, NULL),
(10, 'iPhone', 'Iphone.jpg', 1, 60000000.00, 2, '(90)MD222882002700395'),
(11, 'Le Minerale', 'le-minerale.jpg', 3, 3500.00, 100, NULL),
(12, 'Lifebuoy', 'lifebuoy.jpg', 7, 5000.00, 40, NULL),
(13, 'Mie Sedaap', 'mie-sedaap.jpg', 2, 3500.00, 100, NULL),
(14, 'Oreo', 'oreo.jpg', 2, 10000.00, 40, NULL),
(15, 'Tissue Echo Whale', 'produk_6b03df0547689.jpg', 7, 7000.00, 9, '6978838190108'),
(16, 'Sari Roti', 'sari-roti.jpg', 2, 8000.00, 30, NULL),
(17, 'SilverQueen', 'silverqueen.jpg', 2, 15000.00, 30, NULL),
(18, 'Sunlight', 'sunlight.jpg', 7, 5000.00, 34, NULL),
(19, 'Teh Pucuk', 'teh-pucuk.jpg', 3, 5000.00, 44, '8998866610087'),
(20, 'Ultra Milk', 'ultra-milk.jpg', 3, 7000.00, 47, NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_transaksi`
--

CREATE TABLE `tbl_transaksi` (
  `id_transaksi` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `id_pelanggan` int(11) NOT NULL,
  `id_kasir` int(11) DEFAULT NULL,
  `total_belanja` decimal(12,2) NOT NULL,
  `metode_pembayaran` varchar(50) DEFAULT NULL,
  `uang_diterima` decimal(12,2) DEFAULT NULL,
  `kembalian` decimal(12,2) DEFAULT NULL,
  `status_pesanan` varchar(30) NOT NULL DEFAULT 'Menunggu Pembayaran',
  `duitku_reference` varchar(100) DEFAULT NULL,
  `duitku_order_id` varchar(100) DEFAULT NULL,
  `tanggal_pembayaran` datetime DEFAULT NULL,
  `duitku_payment_data` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_transaksi`
--

INSERT INTO `tbl_transaksi` (`id_transaksi`, `tanggal`, `id_pelanggan`, `id_kasir`, `total_belanja`, `metode_pembayaran`, `uang_diterima`, `kembalian`, `status_pesanan`, `duitku_reference`, `duitku_order_id`, `tanggal_pembayaran`, `duitku_payment_data`) VALUES
(1, '2026-10-01', 1, NULL, 250000.00, NULL, NULL, NULL, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(2, '2026-10-02', 2, NULL, 350000.00, NULL, NULL, NULL, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(3, '2026-10-03', 1, NULL, 150000.00, NULL, NULL, NULL, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(4, '2026-10-04', 3, NULL, 500000.00, NULL, NULL, NULL, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(5, '2026-10-05', 4, NULL, 275000.00, NULL, NULL, NULL, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(6, '2026-10-06', 5, NULL, 400000.00, NULL, NULL, NULL, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(7, '2026-10-07', 6, NULL, 175000.00, NULL, NULL, NULL, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(8, '2026-10-08', 7, NULL, 600000.00, NULL, NULL, NULL, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(9, '2026-10-09', 8, NULL, 325000.00, NULL, NULL, NULL, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(10, '2026-10-10', 9, NULL, 450000.00, NULL, NULL, NULL, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(11, '2026-10-11', 10, NULL, 550000.00, NULL, NULL, NULL, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(12, '2026-10-12', 2, NULL, 225000.00, NULL, NULL, NULL, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(13, '2026-10-13', 3, NULL, 125000.00, NULL, NULL, NULL, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(14, '2026-10-14', 4, NULL, 700000.00, NULL, NULL, NULL, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(15, '2026-10-15', 5, NULL, 300000.00, NULL, NULL, NULL, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(16, '2026-10-16', 6, NULL, 275000.00, NULL, NULL, NULL, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(17, '2026-10-17', 7, NULL, 800000.00, NULL, NULL, NULL, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(18, '2026-10-18', 8, NULL, 150000.00, NULL, NULL, NULL, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(19, '2026-10-19', 1, NULL, 350000.00, NULL, NULL, NULL, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(20, '2026-10-20', 10, NULL, 425000.00, NULL, NULL, NULL, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(21, '2026-11-09', 1, NULL, 150000.00, NULL, NULL, NULL, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(23, '2026-11-23', 11, NULL, 12000.00, 'QRIS', NULL, NULL, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(24, '2026-11-23', 11, NULL, 5000.00, NULL, NULL, NULL, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(25, '2026-11-23', 4, NULL, 9000.00, 'Tunai', 10000.00, 1000.00, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(26, '2026-11-23', 3, NULL, 15500.00, 'QRIS', 0.00, 0.00, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(27, '2026-11-23', 2, NULL, 16000.00, 'Tunai', 20000.00, 4000.00, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(28, '2026-11-23', 5, NULL, 96570.00, 'QRIS', 0.00, 0.00, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(29, '2026-11-23', 11, NULL, 2220.00, 'QRIS', 0.00, 0.00, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(30, '2026-11-23', 11, NULL, 8325.00, 'QRIS', 0.00, 0.00, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(31, '2026-11-23', 4, NULL, 26640000.00, 'QRIS', 0.00, 0.00, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(32, '2026-11-25', 4, NULL, 60000000.00, 'Tunai', 60000000.00, 0.00, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(33, '2026-11-25', 1, 1, 50000.00, 'Tunai', 50000.00, 0.00, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(34, '2026-11-25', 3, 2, 3500.00, 'QRIS', 0.00, 0.00, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(35, '2026-11-25', 2, 2, 5000.00, 'Tunai', 5000.00, 0.00, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(36, '2026-11-25', 3, 14, 17000.00, 'Tunai', 20000.00, 3000.00, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(37, '2026-11-25', 11, NULL, 14000.00, 'QRIS', 14000.00, 0.00, 'Menunggu Verifikasi', NULL, NULL, NULL, NULL),
(38, '2026-11-26', 11, NULL, 10000.00, 'Tunai', 20000.00, 10000.00, 'Menunggu Pembayaran', NULL, NULL, NULL, NULL),
(39, '2026-11-26', 11, NULL, 5000.00, 'Duitku', 0.00, 0.00, 'Menunggu Pembayaran', 'DS3858526SYQ8E4J4RI5EYF6', 'TM-20261126022406-11-8bb341', NULL, NULL),
(40, '2026-11-26', 11, NULL, 2000.00, 'Duitku', 0.00, 0.00, 'Menunggu Pembayaran', 'DS3858526AFVA7RAGMNK3N1E', 'TM-20261126023719-11-ec7e5d', NULL, NULL),
(41, '2026-11-26', 11, NULL, 10000.00, 'Duitku', 0.00, 0.00, 'Menunggu Pembayaran', 'DS3858526P8OV6OMWRHPYM0V', 'TM-20261126025751-11-8111ea', NULL, NULL),
(42, '2026-11-26', 11, NULL, 10000.00, 'Duitku', 0.00, 0.00, 'Menunggu Pembayaran', 'DS3858526FYB03A2D6DICPJZ', 'TM-20261126042736-11-921b87', NULL, NULL),
(43, '2026-11-26', 11, NULL, 12000.00, 'Duitku', 0.00, 0.00, 'Menunggu Pembayaran', 'DS3858526RGQZQQ04UOKZ87M', 'TM-20261126042951-11-ada365', NULL, NULL),
(44, '2026-11-26', 11, NULL, 12000.00, 'Duitku', 0.00, 0.00, 'Menunggu Pembayaran', 'DS3858526XW0110DP0ABULN2', 'TM-20261126043357-11-b482ed', NULL, NULL),
(45, '2026-11-26', 11, NULL, 5000.00, 'Duitku', 0.00, 0.00, 'Menunggu Pembayaran', 'DS38585262R4JGXBXRLZP6YA', 'TM-20261126044456-11-5347e4', NULL, NULL),
(46, '2026-11-26', 11, NULL, 12000.00, 'Duitku', 0.00, 0.00, 'Menunggu Pembayaran', 'DS3858526YG8DILLONYQOUOP', 'TM-20261126045627-11-8763bc', NULL, NULL),
(47, '2026-11-26', 11, NULL, 5000.00, 'Duitku', 0.00, 0.00, 'Menunggu Pembayaran', 'DS3858526Z5TAAODV7RHWD7K', 'TM-20261126045828-11-930def', NULL, NULL),
(48, '2026-11-26', 11, NULL, 5000.00, 'Duitku', 0.00, 0.00, 'Menunggu Pembayaran', 'DS3858526AT3KV1V8I42WKYP', 'TM-20261126045900-11-8ff781', NULL, NULL),
(49, '2026-11-26', 11, NULL, 5000.00, 'Duitku', 0.00, 0.00, 'Menunggu Pembayaran', 'DS3858526XV1G3FMA0PEBF1G', 'TM-20261126045947-11-e35951', NULL, NULL),
(50, '2026-11-26', 11, NULL, 10000.00, 'Duitku', 0.00, 0.00, 'Menunggu Pembayaran', 'DS3858526J5B2IP8UDSGDM2B', 'TM-20261126050024-11-87b8ac', NULL, NULL),
(51, '2026-11-26', 11, NULL, 12000.00, 'Duitku', 0.00, 0.00, 'Menunggu Pembayaran', 'DS3858526Y8YMB8F33DPAB6K', 'TM-20261126050423-11-de4f57', NULL, NULL),
(52, '2026-11-26', 11, NULL, 10000.00, 'Duitku', 0.00, 0.00, 'Lunas', 'DS38585265YYBQKUVLXA0JJE', 'TM-20261126050831-11-79c751', NULL, NULL),
(53, '2026-11-26', 11, NULL, 5000.00, 'Duitku', 0.00, 0.00, 'Gagal', NULL, 'TM-20261126051735-11-974887', NULL, NULL),
(54, '2026-11-26', 11, NULL, 15000.00, 'Duitku', 0.00, 0.00, 'Gagal', NULL, 'TM-20261126051819-11-2b0f3a', NULL, NULL),
(55, '2026-11-26', 11, NULL, 20000.00, 'Duitku', 0.00, 0.00, 'Gagal', NULL, 'TM-20261126051907-11-3b282b', NULL, NULL),
(56, '2026-11-26', 11, NULL, 20000.00, 'Duitku', 0.00, 0.00, 'Gagal', NULL, 'TM-20261126053436-11-435ca1', NULL, NULL),
(57, '2026-11-26', 11, NULL, 20000.00, 'Duitku', 0.00, 0.00, 'Gagal', NULL, 'TM-20261126053549-11-ee4e3a', NULL, NULL),
(58, '2026-11-26', 11, NULL, 10000.00, 'Duitku', 0.00, 0.00, 'Lunas', 'DS38585266XX2BD5XJVYLKO3', 'TM-20261126053719-11-bb0315', NULL, NULL),
(59, '2026-11-26', 11, NULL, 12000.00, 'Duitku', 0.00, 0.00, 'Lunas', 'DS3858526XS6DVA5VQC3LS5F', 'TM-20261126071557-11-07648d', NULL, NULL),
(60, '2026-11-26', 11, NULL, 10000.00, 'Duitku', 0.00, 0.00, 'Lunas', 'DS3858526GMNZZHPN4Q73XNQ', 'TM-20261126072814-11-062783', NULL, NULL);

--
-- Trigger `tbl_transaksi`
--
DELIMITER $$
CREATE TRIGGER `CekTotalTransaksi` BEFORE INSERT ON `tbl_transaksi` FOR EACH ROW BEGIN
    IF NEW.total_belanja < 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Total belanja tidak boleh negatif';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `SetelahTambahTransaksi` AFTER INSERT ON `tbl_transaksi` FOR EACH ROW BEGIN
    INSERT INTO log_transaksi
        (id_transaksi, aktivitas)
    VALUES
        (NEW.id_transaksi, 'Transaksi ditambahkan');
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `role` varchar(20) NOT NULL,
  `id_pelanggan` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `nama`, `role`, `id_pelanggan`) VALUES
(1, 'admin', '$2y$10$vkPxiMDlZfYxgwCDuR23LeAN469HXbYw0ZZzXDBQko.4PFDH9/J5C', 'Administrator', 'admin', NULL),
(2, 'kasir', '$2y$10$GcSF/GkHFOhvovnkLPAel.mTxuw9/ulPJgmyM/xLGcRDz51OaR3lO', 'Petugas Kasir', 'kasir', NULL),
(3, 'pelanggan', '$2y$10$ciRlt2ctRrldeXjt0twF7.a6MeTyrXGWwgcApRQR72MyIKVqJYCC.', 'Pelanggan Toko', 'pelanggan', 11),
(14, 'kasir2', '$2y$10$IYiFVaUx1iXuw8arvMFCAudXnqokKq4RjV9Ty.rpFTf34qIaximxu', 'kirana', 'kasir', NULL);

-- --------------------------------------------------------

--
-- Stand-in struktur untuk tampilan `view_total_belanja`
-- (Lihat di bawah untuk tampilan aktual)
--
CREATE TABLE `view_total_belanja` (
`id_pelanggan` int(11)
,`nama_pelanggan` varchar(100)
,`total_transaksi` bigint(21)
,`total_belanja` decimal(34,2)
);

-- --------------------------------------------------------

--
-- Stand-in struktur untuk tampilan `view_transaksi_pelanggan`
-- (Lihat di bawah untuk tampilan aktual)
--
CREATE TABLE `view_transaksi_pelanggan` (
`id_transaksi` int(11)
,`tanggal` date
,`nama_pelanggan` varchar(100)
,`kota` varchar(50)
,`total_belanja` decimal(12,2)
);

--
-- Indeks untuk tabel yang dibuang
--

--
-- Indeks untuk tabel `log_hapus_pelanggan`
--
ALTER TABLE `log_hapus_pelanggan`
  ADD PRIMARY KEY (`id_log`);

--
-- Indeks untuk tabel `log_transaksi`
--
ALTER TABLE `log_transaksi`
  ADD PRIMARY KEY (`id_log`);

--
-- Indeks untuk tabel `tbl_bukti_pembayaran`
--
ALTER TABLE `tbl_bukti_pembayaran`
  ADD PRIMARY KEY (`id_bukti`),
  ADD KEY `id_transaksi` (`id_transaksi`);

--
-- Indeks untuk tabel `tbl_cabang`
--
ALTER TABLE `tbl_cabang`
  ADD PRIMARY KEY (`id_cabang`);

--
-- Indeks untuk tabel `tbl_detail_transaksi`
--
ALTER TABLE `tbl_detail_transaksi`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `id_transaksi` (`id_transaksi`);

--
-- Indeks untuk tabel `tbl_kategori`
--
ALTER TABLE `tbl_kategori`
  ADD PRIMARY KEY (`id_kategori`);

--
-- Indeks untuk tabel `tbl_pelanggan`
--
ALTER TABLE `tbl_pelanggan`
  ADD PRIMARY KEY (`id_pelanggan`);

--
-- Indeks untuk tabel `tbl_produk`
--
ALTER TABLE `tbl_produk`
  ADD PRIMARY KEY (`id_produk`),
  ADD UNIQUE KEY `barcode` (`barcode`),
  ADD KEY `id_kategori` (`id_kategori`);

--
-- Indeks untuk tabel `tbl_transaksi`
--
ALTER TABLE `tbl_transaksi`
  ADD PRIMARY KEY (`id_transaksi`),
  ADD UNIQUE KEY `unique_duitku_order_id` (`duitku_order_id`),
  ADD KEY `id_pelanggan` (`id_pelanggan`),
  ADD KEY `idx_transaksi_kasir` (`id_kasir`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `log_hapus_pelanggan`
--
ALTER TABLE `log_hapus_pelanggan`
  MODIFY `id_log` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `log_transaksi`
--
ALTER TABLE `log_transaksi`
  MODIFY `id_log` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT untuk tabel `tbl_bukti_pembayaran`
--
ALTER TABLE `tbl_bukti_pembayaran`
  MODIFY `id_bukti` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbl_cabang`
--
ALTER TABLE `tbl_cabang`
  MODIFY `id_cabang` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `tbl_detail_transaksi`
--
ALTER TABLE `tbl_detail_transaksi`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=82;

--
-- AUTO_INCREMENT untuk tabel `tbl_kategori`
--
ALTER TABLE `tbl_kategori`
  MODIFY `id_kategori` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `tbl_pelanggan`
--
ALTER TABLE `tbl_pelanggan`
  MODIFY `id_pelanggan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT untuk tabel `tbl_produk`
--
ALTER TABLE `tbl_produk`
  MODIFY `id_produk` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT untuk tabel `tbl_transaksi`
--
ALTER TABLE `tbl_transaksi`
  MODIFY `id_transaksi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=61;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

-- --------------------------------------------------------

--
-- Struktur untuk view `view_total_belanja`
--
DROP TABLE IF EXISTS `view_total_belanja`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `view_total_belanja`  AS SELECT `p`.`id_pelanggan` AS `id_pelanggan`, `p`.`nama_pelanggan` AS `nama_pelanggan`, count(`t`.`id_transaksi`) AS `total_transaksi`, coalesce(sum(`t`.`total_belanja`),0) AS `total_belanja` FROM (`tbl_pelanggan` `p` left join `tbl_transaksi` `t` on(`p`.`id_pelanggan` = `t`.`id_pelanggan`)) GROUP BY `p`.`id_pelanggan`, `p`.`nama_pelanggan` ;

-- --------------------------------------------------------

--
-- Struktur untuk view `view_transaksi_pelanggan`
--
DROP TABLE IF EXISTS `view_transaksi_pelanggan`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `view_transaksi_pelanggan`  AS SELECT `t`.`id_transaksi` AS `id_transaksi`, `t`.`tanggal` AS `tanggal`, `p`.`nama_pelanggan` AS `nama_pelanggan`, `p`.`kota` AS `kota`, `t`.`total_belanja` AS `total_belanja` FROM (`tbl_transaksi` `t` join `tbl_pelanggan` `p` on(`t`.`id_pelanggan` = `p`.`id_pelanggan`)) ;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `tbl_detail_transaksi`
--
ALTER TABLE `tbl_detail_transaksi`
  ADD CONSTRAINT `tbl_detail_transaksi_ibfk_1` FOREIGN KEY (`id_transaksi`) REFERENCES `tbl_transaksi` (`id_transaksi`);

--
-- Ketidakleluasaan untuk tabel `tbl_produk`
--
ALTER TABLE `tbl_produk`
  ADD CONSTRAINT `tbl_produk_ibfk_1` FOREIGN KEY (`id_kategori`) REFERENCES `tbl_kategori` (`id_kategori`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tbl_transaksi`
--
ALTER TABLE `tbl_transaksi`
  ADD CONSTRAINT `tbl_transaksi_ibfk_1` FOREIGN KEY (`id_pelanggan`) REFERENCES `tbl_pelanggan` (`id_pelanggan`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
