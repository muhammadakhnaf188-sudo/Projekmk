-- PassGo relational ERD schema; DDL matches the active passgo database.
-- Example INSERT rows are synthetic and for demonstration only.
-- This creates a separate demo database and does not overwrite the live passgo database.

CREATE DATABASE IF NOT EXISTS `passgo_erd_demo` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `passgo_erd_demo`;
SET FOREIGN_KEY_CHECKS=0;

CREATE TABLE `pengguna` (
  `id_pengguna` int unsigned NOT NULL AUTO_INCREMENT,
  `nama_pengguna` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kata_sandi` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `peran` enum('admin','pengguna','petugas','vendor') COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_telepon` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id_pengguna`),
  UNIQUE KEY `pengguna_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `paket_anggaran` (
  `id_paket` int unsigned NOT NULL AUTO_INCREMENT,
  `nama_paket` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `anggaran_min` decimal(12,2) NOT NULL,
  `anggaran_maks` decimal(12,2) NOT NULL,
  `durasi_hari` int unsigned NOT NULL,
  `deskripsi` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id_paket`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `lokasi` (
  `id_lokasi` int unsigned NOT NULL AUTO_INCREMENT,
  `nama_lokasi` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kategori` enum('WISATA','PICKUP','UMKM','KULINER') COLLATE utf8mb4_unicode_ci NOT NULL,
  `alamat` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id_lokasi`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `lokasi_paket` (
  `id_lokasi_paket` int unsigned NOT NULL AUTO_INCREMENT,
  `id_paket` int unsigned NOT NULL,
  `id_lokasi` int unsigned NOT NULL,
  `hari_ke` int unsigned NOT NULL,
  PRIMARY KEY (`id_lokasi_paket`),
  KEY `lokasi_paket_id_paket_foreign` (`id_paket`),
  KEY `lokasi_paket_id_lokasi_foreign` (`id_lokasi`),
  CONSTRAINT `lokasi_paket_id_lokasi_foreign` FOREIGN KEY (`id_lokasi`) REFERENCES `lokasi` (`id_lokasi`) ON DELETE RESTRICT,
  CONSTRAINT `lokasi_paket_id_paket_foreign` FOREIGN KEY (`id_paket`) REFERENCES `paket_anggaran` (`id_paket`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `produk` (
  `id_produk` int unsigned NOT NULL AUTO_INCREMENT,
  `id_vendor` int unsigned NOT NULL,
  `id_lokasi` int unsigned NOT NULL,
  `nama_produk` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `harga` decimal(12,2) NOT NULL,
  `stok` int unsigned NOT NULL,
  PRIMARY KEY (`id_produk`),
  KEY `produk_id_vendor_foreign` (`id_vendor`),
  KEY `produk_id_lokasi_foreign` (`id_lokasi`),
  CONSTRAINT `produk_id_lokasi_foreign` FOREIGN KEY (`id_lokasi`) REFERENCES `lokasi` (`id_lokasi`) ON DELETE RESTRICT,
  CONSTRAINT `produk_id_vendor_foreign` FOREIGN KEY (`id_vendor`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `grup_perjalanan` (
  `id_perjalanan` int unsigned NOT NULL AUTO_INCREMENT,
  `id_pembuat` int unsigned NOT NULL,
  `id_paket` int unsigned DEFAULT NULL,
  `nama_perjalanan` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_anggaran` decimal(12,2) NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  PRIMARY KEY (`id_perjalanan`),
  KEY `grup_perjalanan_id_pembuat_foreign` (`id_pembuat`),
  KEY `grup_perjalanan_id_paket_foreign` (`id_paket`),
  CONSTRAINT `grup_perjalanan_id_paket_foreign` FOREIGN KEY (`id_paket`) REFERENCES `paket_anggaran` (`id_paket`) ON DELETE SET NULL,
  CONSTRAINT `grup_perjalanan_id_pembuat_foreign` FOREIGN KEY (`id_pembuat`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pesanan` (
  `id_pesanan` int unsigned NOT NULL AUTO_INCREMENT,
  `id_pengguna` int unsigned NOT NULL,
  `id_titik_pickup` int unsigned NOT NULL,
  `id_petugas_verif` int unsigned DEFAULT NULL,
  `tanggal_pesan` datetime NOT NULL,
  `tanggal_ambil` datetime DEFAULT NULL,
  `status_pesanan` enum('Menunggu Pembayaran','Menunggu Verifikasi','Dibayar','Diproses','Siap Diambil','Selesai','Dibatalkan','Kedaluwarsa') COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_bayar` decimal(12,2) NOT NULL,
  `kode_qr_ambil` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `waktu_verifikasi` datetime DEFAULT NULL,
  PRIMARY KEY (`id_pesanan`),
  UNIQUE KEY `pesanan_kode_qr_ambil_unique` (`kode_qr_ambil`),
  KEY `pesanan_id_pengguna_foreign` (`id_pengguna`),
  KEY `pesanan_id_titik_pickup_foreign` (`id_titik_pickup`),
  KEY `pesanan_id_petugas_verif_foreign` (`id_petugas_verif`),
  CONSTRAINT `pesanan_id_pengguna_foreign` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT,
  CONSTRAINT `pesanan_id_petugas_verif_foreign` FOREIGN KEY (`id_petugas_verif`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE SET NULL,
  CONSTRAINT `pesanan_id_titik_pickup_foreign` FOREIGN KEY (`id_titik_pickup`) REFERENCES `lokasi` (`id_lokasi`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `detail_pesanan` (
  `id_detail` int unsigned NOT NULL AUTO_INCREMENT,
  `id_pesanan` int unsigned NOT NULL,
  `id_produk` int unsigned NOT NULL,
  `jumlah` int unsigned NOT NULL,
  `harga_satuan` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id_detail`),
  KEY `detail_pesanan_id_pesanan_foreign` (`id_pesanan`),
  KEY `detail_pesanan_id_produk_foreign` (`id_produk`),
  CONSTRAINT `detail_pesanan_id_pesanan_foreign` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON DELETE CASCADE,
  CONSTRAINT `detail_pesanan_id_produk_foreign` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `anggota_grup` (
  `id_anggota` int unsigned NOT NULL AUTO_INCREMENT,
  `id_perjalanan` int unsigned NOT NULL,
  `id_pengguna` int unsigned NOT NULL,
  `status` enum('Menunggu','Aktif','Keluar') COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_anggota`),
  KEY `anggota_grup_id_perjalanan_foreign` (`id_perjalanan`),
  KEY `anggota_grup_id_pengguna_foreign` (`id_pengguna`),
  CONSTRAINT `anggota_grup_id_pengguna_foreign` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT,
  CONSTRAINT `anggota_grup_id_perjalanan_foreign` FOREIGN KEY (`id_perjalanan`) REFERENCES `grup_perjalanan` (`id_perjalanan`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pengeluaran` (
  `id_pengeluaran` int unsigned NOT NULL AUTO_INCREMENT,
  `id_perjalanan` int unsigned NOT NULL,
  `id_pembayar` int unsigned NOT NULL,
  `keterangan` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nominal` decimal(12,2) NOT NULL,
  `tgl_pengeluaran` datetime NOT NULL,
  PRIMARY KEY (`id_pengeluaran`),
  KEY `pengeluaran_id_perjalanan_foreign` (`id_perjalanan`),
  KEY `pengeluaran_id_pembayar_foreign` (`id_pembayar`),
  CONSTRAINT `pengeluaran_id_pembayar_foreign` FOREIGN KEY (`id_pembayar`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT,
  CONSTRAINT `pengeluaran_id_perjalanan_foreign` FOREIGN KEY (`id_perjalanan`) REFERENCES `grup_perjalanan` (`id_perjalanan`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `rincian_patungan` (
  `id_patungan` int unsigned NOT NULL AUTO_INCREMENT,
  `id_pengeluaran` int unsigned NOT NULL,
  `id_anggota` int unsigned NOT NULL,
  `nominal_bagian` decimal(12,2) NOT NULL,
  `status_lunas` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id_patungan`),
  KEY `rincian_patungan_id_pengeluaran_foreign` (`id_pengeluaran`),
  KEY `rincian_patungan_id_anggota_foreign` (`id_anggota`),
  CONSTRAINT `rincian_patungan_id_anggota_foreign` FOREIGN KEY (`id_anggota`) REFERENCES `anggota_grup` (`id_anggota`) ON DELETE CASCADE,
  CONSTRAINT `rincian_patungan_id_pengeluaran_foreign` FOREIGN KEY (`id_pengeluaran`) REFERENCES `pengeluaran` (`id_pengeluaran`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS=1;

-- Synthetic seed data demonstrating the ERD relationships.
INSERT INTO `pengguna` (`id_pengguna`,`nama_pengguna`,`kata_sandi`,`peran`,`email`,`no_telepon`) VALUES
(9001,'Admin Contoh','DEMO-ONLY-NOT-A-VALID-PASSWORD-HASH','admin',NULL,NULL),
(9002,'Mitra UMKM Contoh','DEMO-ONLY-NOT-A-VALID-PASSWORD-HASH','vendor',NULL,NULL),
(9003,'Pelanggan Contoh','DEMO-ONLY-NOT-A-VALID-PASSWORD-HASH','pengguna',NULL,'080000000001'),
(9004,'Petugas Contoh','DEMO-ONLY-NOT-A-VALID-PASSWORD-HASH','petugas',NULL,NULL);

INSERT INTO `paket_anggaran` (`id_paket`,`nama_paket`,`anggaran_min`,`anggaran_maks`,`durasi_hari`,`deskripsi`) VALUES (5001,'Paket Hemat Contoh',250000,750000,2,'Contoh paket anggaran perjalanan.');

INSERT INTO `lokasi` (`id_lokasi`,`nama_lokasi`,`kategori`,`alamat`) VALUES
(6001,'Hutan Pinus Contoh','WISATA','Banyumas'),
(6002,'Pickup Contoh','PICKUP','Pusat informasi Banyumas'),
(6003,'UMKM Contoh','UMKM','Sokaraja, Banyumas'),
(6004,'Kuliner Contoh','KULINER','Purwokerto, Banyumas');

INSERT INTO `lokasi_paket` (`id_lokasi_paket`,`id_paket`,`id_lokasi`,`hari_ke`) VALUES (7001,5001,6001,1);

INSERT INTO `produk` (`id_produk`,`id_vendor`,`id_lokasi`,`nama_produk`,`harga`,`stok`) VALUES
(8001,9002,6001,'Tiket Masuk Contoh',25000,50),
(8002,9002,6003,'Getuk Contoh',40000,20),
(8003,9002,6004,'Mendoan Contoh',15000,30);

INSERT INTO `grup_perjalanan` (`id_perjalanan`,`id_pembuat`,`id_paket`,`nama_perjalanan`,`total_anggaran`,`tanggal_mulai`,`tanggal_selesai`) VALUES (9005,9003,5001,'Trip Contoh','500000','2026-12-10','2026-12-11');

INSERT INTO `pesanan` (`id_pesanan`,`id_pengguna`,`id_titik_pickup`,`id_petugas_verif`,`tanggal_pesan`,`tanggal_ambil`,`status_pesanan`,`total_bayar`,`kode_qr_ambil`,`waktu_verifikasi`) VALUES (9006,9003,6002,NULL,'2026-12-03 10:00:00',NULL,'Menunggu Pembayaran',25000,'PG-DEMO-ORDER-0001',NULL);

INSERT INTO `detail_pesanan` (`id_detail`,`id_pesanan`,`id_produk`,`jumlah`,`harga_satuan`,`subtotal`) VALUES (9007,9006,8001,1,25000,25000);

INSERT INTO `anggota_grup` (`id_anggota`,`id_perjalanan`,`id_pengguna`,`status`) VALUES (9008,9005,9003,'Aktif');

INSERT INTO `pengeluaran` (`id_pengeluaran`,`id_perjalanan`,`id_pembayar`,`keterangan`,`nominal`,`tgl_pengeluaran`) VALUES (9009,9005,9003,'Tiket masuk contoh',25000,'2026-12-03 10:00:00');

INSERT INTO `rincian_patungan` (`id_patungan`,`id_pengeluaran`,`id_anggota`,`nominal_bagian`,`status_lunas`) VALUES (9010,9009,9008,25000,FALSE);
