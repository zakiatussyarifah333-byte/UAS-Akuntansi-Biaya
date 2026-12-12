-- ============================================================================
-- TOKO EMAS KIA - Sistem Informasi Akuntansi Penjualan & Akuntansi Biaya
-- Database Schema & Balanced Seed Data (MySQL 5.7+ / 8.0+ / MariaDB 10.3+)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `toko_emas_kia`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `toko_emas_kia`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `jurnal_detail`;
DROP TABLE IF EXISTS `jurnal_header`;
DROP TABLE IF EXISTS `penyesuaian_stok`;
DROP TABLE IF EXISTS `mutasi_persediaan`;
DROP TABLE IF EXISTS `biaya_overhead`;
DROP TABLE IF EXISTS `biaya_tenaga_kerja`;
DROP TABLE IF EXISTS `biaya_bahan_penolong`;
DROP TABLE IF EXISTS `transaksi_kas`;
DROP TABLE IF EXISTS `transaksi_retur`;
DROP TABLE IF EXISTS `transaksi_buyback`;
DROP TABLE IF EXISTS `transaksi_pembelian_detail`;
DROP TABLE IF EXISTS `transaksi_pembelian`;
DROP TABLE IF EXISTS `transaksi_penjualan_detail`;
DROP TABLE IF EXISTS `transaksi_penjualan`;
DROP TABLE IF EXISTS `persediaan_layers`;
DROP TABLE IF EXISTS `klasifikasi_biaya`;
DROP TABLE IF EXISTS `akun_akuntansi`;
DROP TABLE IF EXISTS `karyawan`;
DROP TABLE IF EXISTS `supplier`;
DROP TABLE IF EXISTS `pelanggan`;
DROP TABLE IF EXISTS `barang_emas`;
DROP TABLE IF EXISTS `kategori_emas`;
DROP TABLE IF EXISTS `pengaturan`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Users & Hak Akses
CREATE TABLE `users` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `role` ENUM('admin', 'pemilik') NOT NULL DEFAULT 'admin',
  `status` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
  `last_login` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Pengaturan Sistem
CREATE TABLE `pengaturan` (
  `kunci` VARCHAR(50) NOT NULL,
  `nilai` VARCHAR(255) NOT NULL,
  `keterangan` VARCHAR(255) NULL,
  PRIMARY KEY (`kunci`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Master Kategori Emas
CREATE TABLE `kategori_emas` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kode_kategori` VARCHAR(20) NOT NULL,
  `nama_kategori` VARCHAR(100) NOT NULL,
  `deskripsi` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kategori_kode` (`kode_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Master Barang Emas
CREATE TABLE `barang_emas` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kode_barang` VARCHAR(30) NOT NULL,
  `nama_barang` VARCHAR(150) NOT NULL,
  `kategori_id` INT NOT NULL,
  `berat_gram` DECIMAL(10,3) NOT NULL,
  `kadar` VARCHAR(30) NOT NULL,
  `harga_beli_per_gram` DECIMAL(15,2) NOT NULL,
  `harga_jual_per_gram` DECIMAL(15,2) NOT NULL,
  `ongkos_pembuatan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `stok` INT NOT NULL DEFAULT 0,
  `stok_minimum` INT NOT NULL DEFAULT 2,
  `status_barang` ENUM('tersedia', 'habis', 'nonaktif') NOT NULL DEFAULT 'tersedia',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_barang_kode` (`kode_barang`),
  KEY `idx_barang_kategori` (`kategori_id`),
  CONSTRAINT `fk_barang_kategori` FOREIGN KEY (`kategori_id`) REFERENCES `kategori_emas` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Master Pelanggan
CREATE TABLE `pelanggan` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kode_pelanggan` VARCHAR(20) NOT NULL,
  `nama_pelanggan` VARCHAR(120) NOT NULL,
  `no_hp` VARCHAR(25) NULL,
  `email` VARCHAR(100) NULL,
  `alamat` TEXT NULL,
  `catatan` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pelanggan_kode` (`kode_pelanggan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Master Supplier
CREATE TABLE `supplier` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kode_supplier` VARCHAR(20) NOT NULL,
  `nama_supplier` VARCHAR(120) NOT NULL,
  `kontak_person` VARCHAR(100) NULL,
  `no_hp` VARCHAR(25) NULL,
  `alamat` TEXT NULL,
  `keterangan` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_supplier_kode` (`kode_supplier`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Master Karyawan
CREATE TABLE `karyawan` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kode_karyawan` VARCHAR(20) NOT NULL,
  `nama_karyawan` VARCHAR(120) NOT NULL,
  `jabatan` VARCHAR(80) NOT NULL,
  `gaji_pokok` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `tunjangan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `no_hp` VARCHAR(25) NULL,
  `status` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_karyawan_kode` (`kode_karyawan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Master Akun Akuntansi (Chart of Accounts)
CREATE TABLE `akun_akuntansi` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kode_akun` VARCHAR(20) NOT NULL,
  `nama_akun` VARCHAR(120) NOT NULL,
  `tipe_akun` ENUM('Aset', 'Liabilitas', 'Ekuitas', 'Pendapatan', 'HPP', 'Beban') NOT NULL,
  `saldo_normal` ENUM('Debit', 'Kredit') NOT NULL,
  `kategori_laporan` ENUM('Neraca', 'Laba Rugi') NOT NULL,
  `saldo_awal` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_akun_kode` (`kode_akun`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Klasifikasi Biaya (Konteks Usaha Perdagangan Toko Emas)
CREATE TABLE `klasifikasi_biaya` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kode_klasifikasi` VARCHAR(30) NOT NULL,
  `nama_klasifikasi` VARCHAR(120) NOT NULL,
  `kelompok` ENUM('Bahan Penolong', 'Tenaga Kerja Tidak Langsung', 'Overhead Lainnya') NOT NULL,
  `peran_usaha` ENUM('Biaya Penyiapan & Kemasan', 'Biaya Penunjang Operasional Toko', 'Biaya Penyusutan & Keamanan', 'Biaya Administrasi Umum') NOT NULL,
  `akun_id` INT NOT NULL,
  `keterangan` TEXT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_klasifikasi_kode` (`kode_klasifikasi`),
  KEY `idx_klasifikasi_akun` (`akun_id`),
  CONSTRAINT `fk_klasifikasi_akun` FOREIGN KEY (`akun_id`) REFERENCES `akun_akuntansi` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Layer Persediaan (Untuk Metode FIFO & Pelacakan Nilai Perolehan)
CREATE TABLE `persediaan_layers` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `barang_id` INT NOT NULL,
  `tanggal` DATE NOT NULL,
  `sumber_tipe` ENUM('saldo_awal', 'pembelian', 'buyback', 'retur_penjualan', 'penyesuaian') NOT NULL,
  `sumber_id` INT NULL,
  `qty_awal` INT NOT NULL,
  `qty_sisa` INT NOT NULL,
  `berat_gram_per_unit` DECIMAL(10,3) NOT NULL,
  `harga_pokok_per_unit` DECIMAL(15,2) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_layer_barang_tanggal` (`barang_id`, `tanggal`, `id`),
  CONSTRAINT `fk_layer_barang` FOREIGN KEY (`barang_id`) REFERENCES `barang_emas` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Transaksi Penjualan
CREATE TABLE `transaksi_penjualan` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `no_faktur` VARCHAR(35) NOT NULL,
  `tanggal` DATE NOT NULL,
  `pelanggan_id` INT NULL,
  `user_id` INT NOT NULL,
  `subtotal` DECIMAL(15,2) NOT NULL,
  `total_ongkos` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `diskon` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `total_pembayaran` DECIMAL(15,2) NOT NULL,
  `total_hpp` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `metode_pembayaran` ENUM('Tunai', 'Transfer Bank', 'QRIS') NOT NULL DEFAULT 'Tunai',
  `uang_diterima` DECIMAL(15,2) NOT NULL,
  `kembalian` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `status_approval` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'approved',
  `approved_by` INT NULL,
  `approved_at` DATETIME NULL,
  `catatan` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_penjualan_faktur` (`no_faktur`),
  KEY `idx_penjualan_tanggal` (`tanggal`),
  KEY `idx_penjualan_pelanggan` (`pelanggan_id`),
  KEY `idx_penjualan_user` (`user_id`),
  CONSTRAINT `fk_penjualan_pelanggan` FOREIGN KEY (`pelanggan_id`) REFERENCES `pelanggan` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_penjualan_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_penjualan_approver` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `transaksi_penjualan_detail` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `penjualan_id` INT NOT NULL,
  `barang_id` INT NOT NULL,
  `qty` INT NOT NULL,
  `berat_gram` DECIMAL(10,3) NOT NULL,
  `harga_jual_per_gram` DECIMAL(15,2) NOT NULL,
  `ongkos_pembuatan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `subtotal_emas` DECIMAL(15,2) NOT NULL,
  `hpp_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_jual_detail_header` (`penjualan_id`),
  KEY `idx_jual_detail_barang` (`barang_id`),
  CONSTRAINT `fk_jual_detail_header` FOREIGN KEY (`penjualan_id`) REFERENCES `transaksi_penjualan` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_jual_detail_barang` FOREIGN KEY (`barang_id`) REFERENCES `barang_emas` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Transaksi Pembelian
CREATE TABLE `transaksi_pembelian` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `no_pembelian` VARCHAR(35) NOT NULL,
  `no_faktur_supplier` VARCHAR(50) NULL,
  `tanggal` DATE NOT NULL,
  `supplier_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `total_pembelian` DECIMAL(15,2) NOT NULL,
  `metode_pembayaran` ENUM('Tunai', 'Transfer Bank', 'Kredit') NOT NULL DEFAULT 'Transfer Bank',
  `status_approval` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'approved',
  `approved_by` INT NULL,
  `approved_at` DATETIME NULL,
  `catatan` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pembelian_no` (`no_pembelian`),
  KEY `idx_pembelian_tanggal` (`tanggal`),
  KEY `idx_pembelian_supplier` (`supplier_id`),
  CONSTRAINT `fk_pembelian_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `supplier` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pembelian_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pembelian_approver` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `transaksi_pembelian_detail` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `pembelian_id` INT NOT NULL,
  `barang_id` INT NOT NULL,
  `qty` INT NOT NULL,
  `berat_gram` DECIMAL(10,3) NOT NULL,
  `harga_beli_per_gram` DECIMAL(15,2) NOT NULL,
  `subtotal` DECIMAL(15,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_beli_detail_header` (`pembelian_id`),
  KEY `idx_beli_detail_barang` (`barang_id`),
  CONSTRAINT `fk_beli_detail_header` FOREIGN KEY (`pembelian_id`) REFERENCES `transaksi_pembelian` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_beli_detail_barang` FOREIGN KEY (`barang_id`) REFERENCES `barang_emas` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Transaksi Buyback (Penjualan Kembali)
CREATE TABLE `transaksi_buyback` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `no_buyback` VARCHAR(35) NOT NULL,
  `tanggal` DATE NOT NULL,
  `pelanggan_id` INT NULL,
  `barang_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `qty` INT NOT NULL DEFAULT 1,
  `berat_gram` DECIMAL(10,3) NOT NULL,
  `kadar` VARCHAR(30) NOT NULL,
  `harga_buyback_per_gram` DECIMAL(15,2) NOT NULL,
  `potongan_uji` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `total_bayar` DECIMAL(15,2) NOT NULL,
  `metode_pembayaran` ENUM('Tunai', 'Transfer Bank') NOT NULL DEFAULT 'Tunai',
  `status_approval` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'approved',
  `approved_by` INT NULL,
  `approved_at` DATETIME NULL,
  `catatan` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_buyback_no` (`no_buyback`),
  KEY `idx_buyback_tanggal` (`tanggal`),
  CONSTRAINT `fk_buyback_pelanggan` FOREIGN KEY (`pelanggan_id`) REFERENCES `pelanggan` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_buyback_barang` FOREIGN KEY (`barang_id`) REFERENCES `barang_emas` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_buyback_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_buyback_approver` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Transaksi Retur (Penjualan & Pembelian)
CREATE TABLE `transaksi_retur` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `no_retur` VARCHAR(35) NOT NULL,
  `jenis_retur` ENUM('penjualan', 'pembelian') NOT NULL,
  `referensi_id` INT NOT NULL,
  `referensi_no` VARCHAR(35) NOT NULL,
  `tanggal` DATE NOT NULL,
  `barang_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `qty` INT NOT NULL,
  `berat_gram` DECIMAL(10,3) NOT NULL,
  `nilai_retur` DECIMAL(15,2) NOT NULL,
  `hpp_retur` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `metode_pembayaran` ENUM('Tunai', 'Transfer Bank', 'Kurangi Utang') NOT NULL DEFAULT 'Tunai',
  `alasan` TEXT NOT NULL,
  `status_approval` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `approved_by` INT NULL,
  `approved_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_retur_no` (`no_retur`),
  KEY `idx_retur_tanggal` (`tanggal`),
  CONSTRAINT `fk_retur_barang` FOREIGN KEY (`barang_id`) REFERENCES `barang_emas` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_retur_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_retur_approver` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. Transaksi Kas (Penerimaan & Pengeluaran Kas)
CREATE TABLE `transaksi_kas` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `no_transaksi` VARCHAR(35) NOT NULL,
  `tanggal` DATE NOT NULL,
  `jenis` ENUM('penerimaan', 'pengeluaran') NOT NULL,
  `akun_kas_id` INT NOT NULL,
  `akun_lawan_id` INT NOT NULL,
  `jumlah` DECIMAL(15,2) NOT NULL,
  `pihak_terkait` VARCHAR(120) NULL,
  `keterangan` TEXT NOT NULL,
  `user_id` INT NOT NULL,
  `status_approval` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'approved',
  `approved_by` INT NULL,
  `approved_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kas_no` (`no_transaksi`),
  KEY `idx_kas_tanggal` (`tanggal`),
  CONSTRAINT `fk_kas_akun` FOREIGN KEY (`akun_kas_id`) REFERENCES `akun_akuntansi` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_kas_lawan` FOREIGN KEY (`akun_lawan_id`) REFERENCES `akun_akuntansi` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_kas_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_kas_approver` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. Akuntansi Biaya: Biaya Bahan Penolong
CREATE TABLE `biaya_bahan_penolong` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kode_biaya` VARCHAR(35) NOT NULL,
  `tanggal` DATE NOT NULL,
  `nama_bahan` VARCHAR(150) NOT NULL,
  `jumlah` DECIMAL(10,2) NOT NULL,
  `satuan` VARCHAR(30) NOT NULL DEFAULT 'pcs',
  `harga_satuan` DECIMAL(15,2) NOT NULL,
  `total_biaya` DECIMAL(15,2) NOT NULL,
  `klasifikasi_id` INT NULL,
  `metode_pembayaran` ENUM('Tunai', 'Transfer Bank') NOT NULL DEFAULT 'Tunai',
  `keterangan` TEXT NULL,
  `user_id` INT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bp_kode` (`kode_biaya`),
  KEY `idx_bp_tanggal` (`tanggal`),
  CONSTRAINT `fk_bp_klasifikasi` FOREIGN KEY (`klasifikasi_id`) REFERENCES `klasifikasi_biaya` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_bp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. Akuntansi Biaya: Biaya Tenaga Kerja Tidak Langsung
CREATE TABLE `biaya_tenaga_kerja` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kode_biaya` VARCHAR(35) NOT NULL,
  `tanggal` DATE NOT NULL,
  `karyawan_id` INT NOT NULL,
  `nama_karyawan` VARCHAR(120) NOT NULL,
  `jabatan` VARCHAR(80) NOT NULL,
  `periode_bulan` TINYINT NOT NULL,
  `periode_tahun` SMALLINT NOT NULL,
  `gaji_pokok` DECIMAL(15,2) NOT NULL,
  `tunjangan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `total_biaya` DECIMAL(15,2) NOT NULL,
  `klasifikasi_id` INT NULL,
  `metode_pembayaran` ENUM('Tunai', 'Transfer Bank') NOT NULL DEFAULT 'Transfer Bank',
  `keterangan` TEXT NULL,
  `user_id` INT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tkl_kode` (`kode_biaya`),
  KEY `idx_tkl_tanggal` (`tanggal`),
  CONSTRAINT `fk_tkl_karyawan` FOREIGN KEY (`karyawan_id`) REFERENCES `karyawan` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_tkl_klasifikasi` FOREIGN KEY (`klasifikasi_id`) REFERENCES `klasifikasi_biaya` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_tkl_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 18. Akuntansi Biaya: Biaya Overhead Lainnya
CREATE TABLE `biaya_overhead` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kode_biaya` VARCHAR(35) NOT NULL,
  `tanggal` DATE NOT NULL,
  `kategori_overhead` ENUM('Biaya Listrik', 'Biaya Air', 'Biaya Penyusutan Peralatan', 'Biaya Pemeliharaan', 'Biaya Sewa', 'Biaya Keamanan', 'Biaya Lainnya') NOT NULL,
  `jumlah` DECIMAL(15,2) NOT NULL,
  `klasifikasi_id` INT NULL,
  `metode_pembayaran` ENUM('Tunai', 'Transfer Bank', 'Non-Kas (Penyusutan)') NOT NULL DEFAULT 'Transfer Bank',
  `keterangan` TEXT NULL,
  `user_id` INT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ovh_kode` (`kode_biaya`),
  KEY `idx_ovh_tanggal` (`tanggal`),
  CONSTRAINT `fk_ovh_klasifikasi` FOREIGN KEY (`klasifikasi_id`) REFERENCES `klasifikasi_biaya` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_ovh_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 19. Mutasi Persediaan (Kartu Persediaan & Riwayat Mutasi)
CREATE TABLE `mutasi_persediaan` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `tanggal` DATE NOT NULL,
  `barang_id` INT NOT NULL,
  `jenis_mutasi` ENUM('saldo_awal', 'masuk_pembelian', 'keluar_penjualan', 'masuk_buyback', 'masuk_retur_jual', 'keluar_retur_beli', 'penyesuaian_tambah', 'penyesuaian_kurang') NOT NULL,
  `referensi_no` VARCHAR(40) NOT NULL,
  `qty_masuk` INT NOT NULL DEFAULT 0,
  `qty_keluar` INT NOT NULL DEFAULT 0,
  `gram_masuk` DECIMAL(10,3) NOT NULL DEFAULT 0.000,
  `gram_keluar` DECIMAL(10,3) NOT NULL DEFAULT 0.000,
  `nilai_masuk` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `nilai_keluar` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `saldo_qty` INT NOT NULL,
  `saldo_gram` DECIMAL(10,3) NOT NULL,
  `saldo_nilai` DECIMAL(15,2) NOT NULL,
  `keterangan` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_mutasi_barang_tgl` (`barang_id`, `tanggal`, `id`),
  CONSTRAINT `fk_mutasi_barang` FOREIGN KEY (`barang_id`) REFERENCES `barang_emas` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 20. Penyesuaian Stok (Stock Opname)
CREATE TABLE `penyesuaian_stok` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `no_penyesuaian` VARCHAR(35) NOT NULL,
  `tanggal` DATE NOT NULL,
  `barang_id` INT NOT NULL,
  `stok_sistem` INT NOT NULL,
  `stok_fisik` INT NOT NULL,
  `selisih` INT NOT NULL,
  `nilai_penyesuaian` DECIMAL(15,2) NOT NULL,
  `alasan` TEXT NOT NULL,
  `status_approval` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `user_id` INT NOT NULL,
  `approved_by` INT NULL,
  `approved_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_penyesuaian_no` (`no_penyesuaian`),
  CONSTRAINT `fk_adj_barang` FOREIGN KEY (`barang_id`) REFERENCES `barang_emas` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_adj_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_adj_approver` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 21. Jurnal Akuntansi (Header & Detail)
CREATE TABLE `jurnal_header` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `no_jurnal` VARCHAR(35) NOT NULL,
  `tanggal` DATE NOT NULL,
  `jenis_jurnal` ENUM('umum', 'penjualan', 'pembelian', 'penerimaan_kas', 'pengeluaran_kas') NOT NULL,
  `referensi_tipe` VARCHAR(40) NULL,
  `referensi_id` INT NULL,
  `referensi_no` VARCHAR(40) NULL,
  `keterangan` TEXT NOT NULL,
  `total_debit` DECIMAL(15,2) NOT NULL,
  `total_kredit` DECIMAL(15,2) NOT NULL,
  `user_id` INT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_jurnal_no` (`no_jurnal`),
  KEY `idx_jurnal_tanggal` (`tanggal`),
  KEY `idx_jurnal_jenis` (`jenis_jurnal`),
  CONSTRAINT `fk_jurnal_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `jurnal_detail` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `jurnal_id` INT NOT NULL,
  `akun_id` INT NOT NULL,
  `debit` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `kredit` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `keterangan_baris` VARCHAR(255) NULL,
  PRIMARY KEY (`id`),
  KEY `idx_jd_jurnal` (`jurnal_id`),
  KEY `idx_jd_akun` (`akun_id`),
  CONSTRAINT `fk_jd_jurnal` FOREIGN KEY (`jurnal_id`) REFERENCES `jurnal_header` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_jd_akun` FOREIGN KEY (`akun_id`) REFERENCES `akun_akuntansi` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA (Konsisten & Seimbang Secara Akuntansi)
-- ============================================================================

-- Password default:
-- admin   -> admin123
-- pemilik -> pemilik123
INSERT INTO `users` (`id`, `username`, `password_hash`, `nama_lengkap`, `role`, `status`) VALUES
(1, 'admin', '$2y$10$laEV6E2FolpfYRfzV5qqYOgBNT1R1HZrljJOGPvX5ywW8MvrEgFl.', 'Nadia Kusuma (Admin & Kasir)', 'admin', 'aktif'),
(2, 'pemilik', '$2y$10$Xmzg3i48c1d7X7wsAVTxOu0EUS7UcsgveeXcurZspgpwEjhAV2oWu', 'Hj. Kia Maharani (Pemilik)', 'pemilik', 'aktif');

INSERT INTO `pengaturan` (`kunci`, `nilai`, `keterangan`) VALUES
('nama_toko', 'TOKO EMAS KIA', 'Nama identitas usaha'),
('alamat_toko', 'Jl. Ahmad Yani No. 88, Kawasan Niaga Emas, Surabaya', 'Alamat toko untuk kop nota dan laporan'),
('telepon_toko', '(031) 555-8899 / 0812-3456-7890', 'Nomor kontak resmi toko'),
('metode_hpp', 'FIFO', 'Metode perhitungan HPP aktif: FIFO atau AVERAGE'),
('batas_approval', '25000000', 'Batas nominal transaksi (Rp) yang otomatis memerlukan persetujuan Pemilik');

INSERT INTO `kategori_emas` (`id`, `kode_kategori`, `nama_kategori`, `deskripsi`) VALUES
(1, 'KAT-CNC', 'Cincin Emas', 'Cincin kawin, cincin fashion, dan cincin klasik berbagai kadar'),
(2, 'KAT-KLG', 'Kalung Emas', 'Kalung rantai Italia, kalung polos, dan kalung kombinasi'),
(3, 'KAT-GLG', 'Gelang Emas', 'Gelang bangle, gelang rantai, dan gelang keroncong'),
(4, 'KAT-ANT', 'Anting Emas', 'Anting tusuk, anting gantung, dan anting mutiara'),
(5, 'KAT-LNT', 'Liontin Emas', 'Liontin berlian minimalis dan liontin huruf/simbol'),
(6, 'KAT-LM', 'Logam Mulia', 'Emas batangan bersertifikat Antam & UBS 24K');

-- Master Barang Emas (Total nilai saldo awal 2026-12-01 = Rp 200.050.000, stok awal sebelum transaksi bulan Des)
-- Stok saat ini di tabel barang_emas mencerminkan posisi setelah transaksi awal Des di bawah!
INSERT INTO `barang_emas` (`id`, `kode_barang`, `nama_barang`, `kategori_id`, `berat_gram`, `kadar`, `harga_beli_per_gram`, `harga_jual_per_gram`, `ongkos_pembuatan`, `stok`, `stok_minimum`, `status_barang`) VALUES
(1, 'EM-001', 'Cincin Polos Classic 24K', 1, 5.000, '24K (99.9%)', 1320000.00, 1450000.00, 150000.00, 4, 2, 'tersedia'),
(2, 'EM-002', 'Kalung Rantai Italia 22K', 2, 10.000, '22K (91.6%)', 1210000.00, 1340000.00, 250000.00, 3, 2, 'tersedia'),
(3, 'EM-003', 'Gelang Bangle Ukir 22K', 3, 8.000, '22K (91.6%)', 1210000.00, 1335000.00, 225000.00, 3, 2, 'tersedia'),
(4, 'EM-004', 'Anting Tusuk Mutiara 18K', 4, 2.500, '18K (75.0%)', 990000.00, 1120000.00, 120000.00, 5, 2, 'tersedia'),
(5, 'EM-005', 'Liontin Berlian Minimalis 18K', 5, 3.000, '18K (75.0%)', 990000.00, 1130000.00, 175000.00, 4, 2, 'tersedia'),
(6, 'EM-006', 'Logam Mulia Antam 5 Gram', 6, 5.000, '24K (99.9%)', 1350000.00, 1460000.00, 50000.00, 4, 3, 'tersedia'),
(7, 'EM-007', 'Logam Mulia Antam 10 Gram', 6, 10.000, '24K (99.9%)', 1345000.00, 1455000.00, 75000.00, 3, 2, 'tersedia'),
(8, 'EM-008', 'Gelang Rantai Fashion 17K', 3, 4.000, '17K (70.0%)', 935000.00, 1060000.00, 135000.00, 1, 2, 'tersedia');

INSERT INTO `pelanggan` (`id`, `kode_pelanggan`, `nama_pelanggan`, `no_hp`, `email`, `alamat`, `catatan`) VALUES
(1, 'PLG-001', 'Pelanggan Umum (Walk-In)', '-', '-', 'Transaksi Toko Langsung', 'Pelanggan retail harian'),
(2, 'PLG-002', 'Ibu Ratna Sari Dewi', '08129001122', 'ratna.dewi@email.com', 'Jl. Dharmahusada Indah No. 14, Surabaya', 'Pelanggan VIP perhiasan 22K'),
(3, 'PLG-003', 'Bpk. Hendra Wijaya', '081388776655', 'hendra.w@email.com', 'Perum Citraland Blok C-9, Surabaya', 'Kolektor Logam Mulia'),
(4, 'PLG-004', 'Sdr. Amanda Putri', '085611223344', 'amanda.p@email.com', 'Jl. Raya Darmo Permai No. 45, Surabaya', 'Pembeli cincin & anting 18K');

INSERT INTO `supplier` (`id`, `kode_supplier`, `nama_supplier`, `kontak_person`, `no_hp`, `alamat`, `keterangan`) VALUES
(1, 'SUP-001', 'PT Hartadinata Abadi Tbk', 'Bpk. Antonius', '022-5401122', 'Kawasan Industri Emas Bandung', 'Pemasok utama perhiasan 22K & 24K'),
(2, 'SUP-002', 'PT Untung Bersama Sejahtera (UBS)', 'Ibu Melati', '031-3719988', 'Jl. Kenjeran No. 395, Surabaya', 'Pemasok perhiasan 17K, 18K & LM UBS'),
(3, 'SUP-003', 'Butik Emas Antam Surabaya', 'Bpk. Dimas Pratama', '031-5342211', 'Jl. Pemuda No. 60, Surabaya', 'Pemasok resmi Logam Mulia Antam 24K');

INSERT INTO `karyawan` (`id`, `kode_karyawan`, `nama_karyawan`, `jabatan`, `gaji_pokok`, `tunjangan`, `no_hp`, `status`) VALUES
(1, 'KRY-001', 'Rizky Ramadhan', 'Staf Pengemasan & Poles Emas', 3200000.00, 600000.00, '081233445511', 'aktif'),
(2, 'KRY-002', 'Siti Nurhaliza', 'Admin Persediaan & Kasir', 3600000.00, 750000.00, '081233445522', 'aktif'),
(3, 'KRY-003', 'Agus Santoso', 'Petugas Keamanan Toko', 2900000.00, 500000.00, '081233445533', 'aktif');

-- Chart of Accounts (Saldo awal neraca per 01-12-2026 seimbang: Aset 760.050.000 = Liabilitas 30.000.000 + Ekuitas 730.050.000)
INSERT INTO `akun_akuntansi` (`id`, `kode_akun`, `nama_akun`, `tipe_akun`, `saldo_normal`, `kategori_laporan`, `saldo_awal`, `is_active`) VALUES
(1, '1101', 'Kas Toko', 'Aset', 'Debit', 'Neraca', 150000000.00, 1),
(2, '1102', 'Bank BCA / QRIS', 'Aset', 'Debit', 'Neraca', 350000000.00, 1),
(3, '1103', 'Piutang Usaha', 'Aset', 'Debit', 'Neraca', 0.00, 1),
(4, '1104', 'Persediaan Barang Emas', 'Aset', 'Debit', 'Neraca', 200050000.00, 1),
(5, '1201', 'Peralatan Toko Emas', 'Aset', 'Debit', 'Neraca', 75000000.00, 1),
(6, '1202', 'Akumulasi Penyusutan Peralatan', 'Aset', 'Kredit', 'Neraca', 15000000.00, 1),
(7, '2101', 'Utang Usaha Supplier', 'Liabilitas', 'Kredit', 'Neraca', 30000000.00, 1),
(8, '2102', 'Utang Biaya & Gaji', 'Liabilitas', 'Kredit', 'Neraca', 0.00, 1),
(9, '3101', 'Modal Pemilik', 'Ekuitas', 'Kredit', 'Neraca', 650000000.00, 1),
(10, '3102', 'Laba Ditahan', 'Ekuitas', 'Kredit', 'Neraca', 80050000.00, 1),
(11, '4101', 'Penjualan Emas', 'Pendapatan', 'Kredit', 'Laba Rugi', 0.00, 1),
(12, '4102', 'Pendapatan Ongkos Pembuatan', 'Pendapatan', 'Kredit', 'Laba Rugi', 0.00, 1),
(13, '4103', 'Retur Penjualan', 'Pendapatan', 'Debit', 'Laba Rugi', 0.00, 1),
(14, '4104', 'Potongan Penjualan', 'Pendapatan', 'Debit', 'Laba Rugi', 0.00, 1),
(15, '5101', 'Harga Pokok Penjualan (HPP)', 'HPP', 'Debit', 'Laba Rugi', 0.00, 1),
(16, '5201', 'Biaya Bahan Penolong', 'Beban', 'Debit', 'Laba Rugi', 0.00, 1),
(17, '5301', 'Biaya Tenaga Kerja Tidak Langsung', 'Beban', 'Debit', 'Laba Rugi', 0.00, 1),
(18, '5401', 'Biaya Listrik', 'Beban', 'Debit', 'Laba Rugi', 0.00, 1),
(19, '5402', 'Biaya Air', 'Beban', 'Debit', 'Laba Rugi', 0.00, 1),
(20, '5403', 'Biaya Penyusutan Peralatan', 'Beban', 'Debit', 'Laba Rugi', 0.00, 1),
(21, '5404', 'Biaya Pemeliharaan', 'Beban', 'Debit', 'Laba Rugi', 0.00, 1),
(22, '5405', 'Biaya Sewa', 'Beban', 'Debit', 'Laba Rugi', 0.00, 1),
(23, '5406', 'Biaya Keamanan', 'Beban', 'Debit', 'Laba Rugi', 0.00, 1),
(24, '5407', 'Biaya Overhead Lainnya', 'Beban', 'Debit', 'Laba Rugi', 0.00, 1);

INSERT INTO `klasifikasi_biaya` (`id`, `kode_klasifikasi`, `nama_klasifikasi`, `kelompok`, `peran_usaha`, `akun_id`, `keterangan`) VALUES
(1, 'KLS-BP01', 'Kemasan Kotak Beludru & Sertifikat Kadar', 'Bahan Penolong', 'Biaya Penyiapan & Kemasan', 16, 'Kotak perhiasan premium, kantong segel, dan kartu garansi toko emas'),
(2, 'KLS-BP02', 'Bahan Cuci, Poles & Uji Kadar Emas', 'Bahan Penolong', 'Biaya Penyiapan & Kemasan', 16, 'Cairan pembersih ultrasonic, kain poles, dan larutan uji kadar'),
(3, 'KLS-TKL01', 'Gaji Staf Penyiapan, Kasir & Keamanan', 'Tenaga Kerja Tidak Langsung', 'Biaya Penunjang Operasional Toko', 17, 'Tenaga kerja yang menunjang penjualan & pengemasan perhiasan emas'),
(4, 'KLS-OVH01', 'Utilitas Etalase & Pencahayaan Toko', 'Overhead Lainnya', 'Biaya Penunjang Operasional Toko', 18, 'Listrik lampu sorot etalase perhiasan dan AC ruang showroom'),
(5, 'KLS-OVH02', 'Penyusutan Etalase, Timbangan & Alat XRF', 'Overhead Lainnya', 'Biaya Penyusutan & Keamanan', 20, 'Alokasi penyusutan peralatan presisi toko emas setiap bulan'),
(6, 'KLS-OVH03', 'Keamanan Brankas, CCTV & Sewa Lokasi', 'Overhead Lainnya', 'Biaya Penyusutan & Keamanan', 23, 'Biaya penjagaan fisik, asuransi brankas, dan sewa gerai');

-- Layer Persediaan Awal (01 Des 2026 -> Total Rp 200.050.000)
INSERT INTO `persediaan_layers` (`id`, `barang_id`, `tanggal`, `sumber_tipe`, `sumber_id`, `qty_awal`, `qty_sisa`, `berat_gram_per_unit`, `harga_pokok_per_unit`) VALUES
(1, 1, '2026-12-01', 'saldo_awal', NULL, 4, 2, 5.000, 6600000.00),
(2, 2, '2026-12-01', 'saldo_awal', NULL, 3, 2, 10.000, 12100000.00),
(3, 3, '2026-12-01', 'saldo_awal', NULL, 3, 3, 8.000, 9680000.00),
(4, 4, '2026-12-01', 'saldo_awal', NULL, 6, 5, 2.500, 2475000.00),
(5, 5, '2026-12-01', 'saldo_awal', NULL, 4, 4, 3.000, 2970000.00),
(6, 6, '2026-12-01', 'saldo_awal', NULL, 5, 4, 5.000, 6750000.00),
(7, 7, '2026-12-01', 'saldo_awal', NULL, 3, 3, 10.000, 13450000.00),
(8, 8, '2026-12-01', 'saldo_awal', NULL, 2, 1, 4.000, 3740000.00),
(9, 1, '2026-12-04', 'pembelian', 1, 2, 2, 5.000, 6700000.00),
(10, 2, '2026-12-04', 'pembelian', 1, 1, 1, 10.000, 12200000.00);

-- Catatan Mutasi Saldo Awal
INSERT INTO `mutasi_persediaan` (`tanggal`, `barang_id`, `jenis_mutasi`, `referensi_no`, `qty_masuk`, `qty_keluar`, `gram_masuk`, `gram_keluar`, `nilai_masuk`, `nilai_keluar`, `saldo_qty`, `saldo_gram`, `saldo_nilai`, `keterangan`) VALUES
('2026-12-01', 1, 'saldo_awal', 'SA-202612', 4, 0, 20.000, 0.000, 26400000.00, 0.00, 4, 20.000, 26400000.00, 'Saldo awal periode Desember 2026'),
('2026-12-01', 2, 'saldo_awal', 'SA-202612', 3, 0, 30.000, 0.000, 36300000.00, 0.00, 3, 30.000, 36300000.00, 'Saldo awal periode Desember 2026'),
('2026-12-01', 3, 'saldo_awal', 'SA-202612', 3, 0, 24.000, 0.000, 29040000.00, 0.00, 3, 24.000, 29040000.00, 'Saldo awal periode Desember 2026'),
('2026-12-01', 4, 'saldo_awal', 'SA-202612', 6, 0, 15.000, 0.000, 14850000.00, 0.00, 6, 15.000, 14850000.00, 'Saldo awal periode Desember 2026'),
('2026-12-01', 5, 'saldo_awal', 'SA-202612', 4, 0, 12.000, 0.000, 11880000.00, 0.00, 4, 12.000, 11880000.00, 'Saldo awal periode Desember 2026'),
('2026-12-01', 6, 'saldo_awal', 'SA-202612', 5, 0, 25.000, 0.000, 33750000.00, 0.00, 5, 25.000, 33750000.00, 'Saldo awal periode Desember 2026'),
('2026-12-01', 7, 'saldo_awal', 'SA-202612', 3, 0, 30.000, 0.000, 40350000.00, 0.00, 3, 30.000, 40350000.00, 'Saldo awal periode Desember 2026'),
('2026-12-01', 8, 'saldo_awal', 'SA-202612', 2, 0, 8.000, 0.000, 7480000.00, 0.00, 2, 8.000, 7480000.00, 'Saldo awal periode Desember 2026');

-- Contoh Pembelian 1 (04 Des 2026): EM-001 (2 pcs @ 6.700.000 = 13.400.000) + EM-002 (1 pc @ 12.200.000) = Total 25.600.000 via Transfer Bank
INSERT INTO `transaksi_pembelian` (`id`, `no_pembelian`, `no_faktur_supplier`, `tanggal`, `supplier_id`, `user_id`, `total_pembelian`, `metode_pembayaran`, `status_approval`, `approved_by`, `approved_at`, `catatan`) VALUES
(1, 'PB-202612-001', 'HRT-88219', '2026-12-04', 1, 1, 25600000.00, 'Transfer Bank', 'approved', 2, '2026-12-04 10:15:00', 'Restock cincin 24K dan kalung 22K');

INSERT INTO `transaksi_pembelian_detail` (`pembelian_id`, `barang_id`, `qty`, `berat_gram`, `harga_beli_per_gram`, `subtotal`) VALUES
(1, 1, 2, 5.000, 1340000.00, 13400000.00),
(1, 2, 1, 10.000, 1220000.00, 12200000.00);

INSERT INTO `mutasi_persediaan` (`tanggal`, `barang_id`, `jenis_mutasi`, `referensi_no`, `qty_masuk`, `qty_keluar`, `gram_masuk`, `gram_keluar`, `nilai_masuk`, `nilai_keluar`, `saldo_qty`, `saldo_gram`, `saldo_nilai`, `keterangan`) VALUES
('2026-12-04', 1, 'masuk_pembelian', 'PB-202612-001', 2, 0, 10.000, 0.000, 13400000.00, 0.00, 6, 30.000, 39800000.00, 'Pembelian dari PT Hartadinata Abadi Tbk'),
('2026-12-04', 2, 'masuk_pembelian', 'PB-202612-001', 1, 0, 10.000, 0.000, 12200000.00, 0.00, 4, 40.000, 48500000.00, 'Pembelian dari PT Hartadinata Abadi Tbk');

INSERT INTO `jurnal_header` (`id`, `no_jurnal`, `tanggal`, `jenis_jurnal`, `referensi_tipe`, `referensi_id`, `referensi_no`, `keterangan`, `total_debit`, `total_kredit`, `user_id`) VALUES
(1, 'JRN-202612-001', '2026-12-04', 'pembelian', 'pembelian', 1, 'PB-202612-001', 'Pembelian emas dari PT Hartadinata Abadi Tbk (Transfer Bank)', 25600000.00, 25600000.00, 1);

INSERT INTO `jurnal_detail` (`jurnal_id`, `akun_id`, `debit`, `kredit`, `keterangan_baris`) VALUES
(1, 4, 25600000.00, 0.00, 'Persediaan Barang Emas masuk PB-202612-001'),
(1, 2, 0.00, 25600000.00, 'Pembayaran transfer bank ke PT Hartadinata Abadi Tbk');

-- Contoh Penjualan 1 (06 Des 2026): EM-001 (2 pcs = 14.500.000 + ongkos 300.000 - diskon 200.000 = 14.600.000, Tunai, HPP FIFO = 2 * 6.600.000 = 13.200.000)
INSERT INTO `transaksi_penjualan` (`id`, `no_faktur`, `tanggal`, `pelanggan_id`, `user_id`, `subtotal`, `total_ongkos`, `diskon`, `total_pembayaran`, `total_hpp`, `metode_pembayaran`, `uang_diterima`, `kembalian`, `status_approval`, `catatan`) VALUES
(1, 'PJ-202612-001', '2026-12-06', 2, 1, 14500000.00, 300000.00, 200000.00, 14600000.00, 13200000.00, 'Tunai', 15000000.00, 400000.00, 'approved', 'Penjualan cincin pasangan Ibu Ratna');

INSERT INTO `transaksi_penjualan_detail` (`penjualan_id`, `barang_id`, `qty`, `berat_gram`, `harga_jual_per_gram`, `ongkos_pembuatan`, `subtotal_emas`, `hpp_total`) VALUES
(1, 1, 2, 5.000, 1450000.00, 300000.00, 14500000.00, 13200000.00);

INSERT INTO `mutasi_persediaan` (`tanggal`, `barang_id`, `jenis_mutasi`, `referensi_no`, `qty_masuk`, `qty_keluar`, `gram_masuk`, `gram_keluar`, `nilai_masuk`, `nilai_keluar`, `saldo_qty`, `saldo_gram`, `saldo_nilai`, `keterangan`) VALUES
('2026-12-06', 1, 'keluar_penjualan', 'PJ-202612-001', 0, 2, 0.000, 10.000, 0.00, 13200000.00, 4, 20.000, 26600000.00, 'Penjualan ke Ibu Ratna Sari Dewi');

INSERT INTO `jurnal_header` (`id`, `no_jurnal`, `tanggal`, `jenis_jurnal`, `referensi_tipe`, `referensi_id`, `referensi_no`, `keterangan`, `total_debit`, `total_kredit`, `user_id`) VALUES
(2, 'JRN-202612-002', '2026-12-06', 'penjualan', 'penjualan', 1, 'PJ-202612-001', 'Penjualan Emas & HPP PJ-202612-001 (Tunai)', 28000000.00, 28000000.00, 1);

INSERT INTO `jurnal_detail` (`jurnal_id`, `akun_id`, `debit`, `kredit`, `keterangan_baris`) VALUES
(2, 1, 14600000.00, 0.00, 'Penerimaan kas tunai PJ-202612-001'),
(2, 14, 200000.00, 0.00, 'Potongan penjualan PJ-202612-001'),
(2, 11, 0.00, 14500000.00, 'Pendapatan penjualan emas PJ-202612-001'),
(2, 12, 0.00, 300000.00, 'Pendapatan ongkos pembuatan PJ-202612-001'),
(2, 15, 13200000.00, 0.00, 'Harga Pokok Penjualan PJ-202612-001'),
(2, 4, 0.00, 13200000.00, 'Pengurangan Persediaan Barang Emas PJ-202612-001');

-- Contoh Penjualan 2 (08 Des 2026): EM-002 (1 pc = 13.400.000 + ongkos 250.000 = 13.650.000) + EM-004 (1 pc = 2.800.000 + ongkos 120.000 = 2.920.000) -> Total = 16.570.000 via Transfer Bank
-- HPP: EM-002 (12.100.000) + EM-004 (2.475.000) = 14.575.000
INSERT INTO `transaksi_penjualan` (`id`, `no_faktur`, `tanggal`, `pelanggan_id`, `user_id`, `subtotal`, `total_ongkos`, `diskon`, `total_pembayaran`, `total_hpp`, `metode_pembayaran`, `uang_diterima`, `kembalian`, `status_approval`, `catatan`) VALUES
(2, 'PJ-202612-002', '2026-12-08', 4, 1, 16200000.00, 370000.00, 0.00, 16570000.00, 14575000.00, 'Transfer Bank', 16570000.00, 0.00, 'approved', 'Pembelian set kalung & anting Sdr. Amanda');

INSERT INTO `transaksi_penjualan_detail` (`penjualan_id`, `barang_id`, `qty`, `berat_gram`, `harga_jual_per_gram`, `ongkos_pembuatan`, `subtotal_emas`, `hpp_total`) VALUES
(2, 2, 1, 10.000, 1340000.00, 250000.00, 13400000.00, 12100000.00),
(2, 4, 1, 2.500, 1120000.00, 120000.00, 2800000.00, 2475000.00);

INSERT INTO `mutasi_persediaan` (`tanggal`, `barang_id`, `jenis_mutasi`, `referensi_no`, `qty_masuk`, `qty_keluar`, `gram_masuk`, `gram_keluar`, `nilai_masuk`, `nilai_keluar`, `saldo_qty`, `saldo_gram`, `saldo_nilai`, `keterangan`) VALUES
('2026-12-08', 2, 'keluar_penjualan', 'PJ-202612-002', 0, 1, 0.000, 10.000, 0.00, 12100000.00, 3, 30.000, 36400000.00, 'Penjualan ke Sdr. Amanda Putri'),
('2026-12-08', 4, 'keluar_penjualan', 'PJ-202612-002', 0, 1, 0.000, 2.500, 0.00, 2475000.00, 5, 12.500, 12375000.00, 'Penjualan ke Sdr. Amanda Putri');

INSERT INTO `jurnal_header` (`id`, `no_jurnal`, `tanggal`, `jenis_jurnal`, `referensi_tipe`, `referensi_id`, `referensi_no`, `keterangan`, `total_debit`, `total_kredit`, `user_id`) VALUES
(3, 'JRN-202612-003', '2026-12-08', 'penjualan', 'penjualan', 2, 'PJ-202612-002', 'Penjualan Emas & HPP PJ-202612-002 (Transfer Bank)', 31145000.00, 31145000.00, 1);

INSERT INTO `jurnal_detail` (`jurnal_id`, `akun_id`, `debit`, `kredit`, `keterangan_baris`) VALUES
(3, 2, 16570000.00, 0.00, 'Penerimaan transfer bank PJ-202612-002'),
(3, 11, 0.00, 16200000.00, 'Pendapatan penjualan emas PJ-202612-002'),
(3, 12, 0.00, 370000.00, 'Pendapatan ongkos pembuatan PJ-202612-002'),
(3, 15, 14575000.00, 0.00, 'Harga Pokok Penjualan PJ-202612-002'),
(3, 4, 0.00, 14575000.00, 'Pengurangan Persediaan Barang Emas PJ-202612-002');

-- Contoh Penjualan 3 (10 Des 2026): EM-006 (1 pc = 7.300.000 + ongkos 50.000 = 7.350.000) + EM-008 (1 pc = 4.240.000 + ongkos 135.000 = 4.375.000) -> Total = 11.725.000 via QRIS
-- HPP: EM-006 (6.750.000) + EM-008 (3.740.000) = 10.490.000
INSERT INTO `transaksi_penjualan` (`id`, `no_faktur`, `tanggal`, `pelanggan_id`, `user_id`, `subtotal`, `total_ongkos`, `diskon`, `total_pembayaran`, `total_hpp`, `metode_pembayaran`, `uang_diterima`, `kembalian`, `status_approval`, `catatan`) VALUES
(3, 'PJ-202612-003', '2026-12-10', 3, 1, 11540000.00, 185000.00, 0.00, 11725000.00, 10490000.00, 'QRIS', 11725000.00, 0.00, 'approved', 'Penjualan LM Antam 5gr & Gelang 17K via QRIS');

INSERT INTO `transaksi_penjualan_detail` (`penjualan_id`, `barang_id`, `qty`, `berat_gram`, `harga_jual_per_gram`, `ongkos_pembuatan`, `subtotal_emas`, `hpp_total`) VALUES
(3, 6, 1, 5.000, 1460000.00, 50000.00, 7300000.00, 6750000.00),
(3, 8, 1, 4.000, 1060000.00, 135000.00, 4240000.00, 3740000.00);

INSERT INTO `mutasi_persediaan` (`tanggal`, `barang_id`, `jenis_mutasi`, `referensi_no`, `qty_masuk`, `qty_keluar`, `gram_masuk`, `gram_keluar`, `nilai_masuk`, `nilai_keluar`, `saldo_qty`, `saldo_gram`, `saldo_nilai`, `keterangan`) VALUES
('2026-12-10', 6, 'keluar_penjualan', 'PJ-202612-003', 0, 1, 0.000, 5.000, 0.00, 6750000.00, 4, 20.000, 27000000.00, 'Penjualan ke Bpk. Hendra Wijaya'),
('2026-12-10', 8, 'keluar_penjualan', 'PJ-202612-003', 0, 1, 0.000, 4.000, 0.00, 3740000.00, 1, 4.000, 3740000.00, 'Penjualan ke Bpk. Hendra Wijaya');

INSERT INTO `jurnal_header` (`id`, `no_jurnal`, `tanggal`, `jenis_jurnal`, `referensi_tipe`, `referensi_id`, `referensi_no`, `keterangan`, `total_debit`, `total_kredit`, `user_id`) VALUES
(4, 'JRN-202612-004', '2026-12-10', 'penjualan', 'penjualan', 3, 'PJ-202612-003', 'Penjualan Emas & HPP PJ-202612-003 (QRIS)', 22215000.00, 22215000.00, 1);

INSERT INTO `jurnal_detail` (`jurnal_id`, `akun_id`, `debit`, `kredit`, `keterangan_baris`) VALUES
(4, 2, 11725000.00, 0.00, 'Penerimaan QRIS masuk ke Bank BCA PJ-202612-003'),
(4, 11, 0.00, 11540000.00, 'Pendapatan penjualan emas PJ-202612-003'),
(4, 12, 0.00, 185000.00, 'Pendapatan ongkos pembuatan PJ-202612-003'),
(4, 15, 10490000.00, 0.00, 'Harga Pokok Penjualan PJ-202612-003'),
(4, 4, 0.00, 10490000.00, 'Pengurangan Persediaan Barang Emas PJ-202612-003');

-- Contoh Penjualan Pending Approval untuk Pemilik (12 Des 2026): EM-007 (2 pcs = 29.100.000 + ongkos 150.000 = 29.250.000 >= 25jt -> Pending)
INSERT INTO `transaksi_penjualan` (`id`, `no_faktur`, `tanggal`, `pelanggan_id`, `user_id`, `subtotal`, `total_ongkos`, `diskon`, `total_pembayaran`, `total_hpp`, `metode_pembayaran`, `uang_diterima`, `kembalian`, `status_approval`, `catatan`) VALUES
(4, 'PJ-202612-004', '2026-12-12', 3, 1, 29100000.00, 150000.00, 0.00, 29250000.00, 0.00, 'Transfer Bank', 29250000.00, 0.00, 'pending', 'Transaksi nilai besar (>= Rp 25 Juta) menunggu persetujuan Pemilik');

INSERT INTO `transaksi_penjualan_detail` (`penjualan_id`, `barang_id`, `qty`, `berat_gram`, `harga_jual_per_gram`, `ongkos_pembuatan`, `subtotal_emas`, `hpp_total`) VALUES
(4, 7, 2, 10.000, 1455000.00, 150000.00, 29100000.00, 0.00);

-- Contoh Akuntansi Biaya (Desember 2026) + Jurnal Otomatis
-- A. Biaya Bahan Penolong
INSERT INTO `biaya_bahan_penolong` (`id`, `kode_biaya`, `tanggal`, `nama_bahan`, `jumlah`, `satuan`, `harga_satuan`, `total_biaya`, `klasifikasi_id`, `metode_pembayaran`, `keterangan`, `user_id`) VALUES
(1, 'BP-202612-001', '2026-12-02', 'Kotak Perhiasan Beludru Premium Logo KIA', 50.00, 'pcs', 25000.00, 1250000.00, 1, 'Tunai', 'Pengadaan kotak kemasan perhiasan eksklusif', 1),
(2, 'BP-202612-002', '2026-12-05', 'Cairan Pembersih Ultrasonic & Kain Poles Emas', 10.00, 'botol', 65000.00, 650000.00, 2, 'Tunai', 'Kebutuhan poles & cuci perhiasan', 1);

INSERT INTO `jurnal_header` (`id`, `no_jurnal`, `tanggal`, `jenis_jurnal`, `referensi_tipe`, `referensi_id`, `referensi_no`, `keterangan`, `total_debit`, `total_kredit`, `user_id`) VALUES
(5, 'JRN-202612-005', '2026-12-02', 'pengeluaran_kas', 'biaya_bahan_penolong', 1, 'BP-202612-001', 'Biaya Bahan Penolong: Kotak Perhiasan Beludru Premium Logo KIA', 1250000.00, 1250000.00, 1),
(6, 'JRN-202612-006', '2026-12-05', 'pengeluaran_kas', 'biaya_bahan_penolong', 2, 'BP-202612-002', 'Biaya Bahan Penolong: Cairan Pembersih Ultrasonic & Kain Poles Emas', 650000.00, 650000.00, 1);

INSERT INTO `jurnal_detail` (`jurnal_id`, `akun_id`, `debit`, `kredit`, `keterangan_baris`) VALUES
(5, 16, 1250000.00, 0.00, 'Biaya Bahan Penolong kemasan premium'),
(5, 1, 0.00, 1250000.00, 'Pengeluaran kas tunai BP-202612-001'),
(6, 16, 650000.00, 0.00, 'Biaya Bahan Penolong cairan poles'),
(6, 1, 0.00, 650000.00, 'Pengeluaran kas tunai BP-202612-002');

-- B. Biaya Tenaga Kerja Tidak Langsung
INSERT INTO `biaya_tenaga_kerja` (`id`, `kode_biaya`, `tanggal`, `karyawan_id`, `nama_karyawan`, `jabatan`, `periode_bulan`, `periode_tahun`, `gaji_pokok`, `tunjangan`, `total_biaya`, `klasifikasi_id`, `metode_pembayaran`, `keterangan`, `user_id`) VALUES
(1, 'TKL-202612-001', '2026-12-10', 1, 'Rizky Ramadhan', 'Staf Pengemasan & Poles Emas', 12, 2026, 3200000.00, 600000.00, 3800000.00, 3, 'Transfer Bank', 'Gaji & tunjangan periode Desember 2026', 1),
(2, 'TKL-202612-002', '2026-12-10', 3, 'Agus Santoso', 'Petugas Keamanan Toko', 12, 2026, 2900000.00, 500000.00, 3400000.00, 3, 'Transfer Bank', 'Gaji & tunjangan petugas keamanan Desember 2026', 1);

INSERT INTO `jurnal_header` (`id`, `no_jurnal`, `tanggal`, `jenis_jurnal`, `referensi_tipe`, `referensi_id`, `referensi_no`, `keterangan`, `total_debit`, `total_kredit`, `user_id`) VALUES
(7, 'JRN-202612-007', '2026-12-10', 'pengeluaran_kas', 'biaya_tenaga_kerja', 1, 'TKL-202612-001', 'Biaya TKL Tidak Langsung: Rizky Ramadhan (Des 2026)', 3800000.00, 3800000.00, 1),
(8, 'JRN-202612-008', '2026-12-10', 'pengeluaran_kas', 'biaya_tenaga_kerja', 2, 'TKL-202612-002', 'Biaya TKL Tidak Langsung: Agus Santoso (Des 2026)', 3400000.00, 3400000.00, 1);

INSERT INTO `jurnal_detail` (`jurnal_id`, `akun_id`, `debit`, `kredit`, `keterangan_baris`) VALUES
(7, 17, 3800000.00, 0.00, 'Biaya Tenaga Kerja Tidak Langsung TKL-202612-001'),
(7, 2, 0.00, 3800000.00, 'Pembayaran gaji transfer bank'),
(8, 17, 3400000.00, 0.00, 'Biaya Tenaga Kerja Tidak Langsung TKL-202612-002'),
(8, 2, 0.00, 3400000.00, 'Pembayaran gaji transfer bank');

-- C. Biaya Overhead Lainnya
INSERT INTO `biaya_overhead` (`id`, `kode_biaya`, `tanggal`, `kategori_overhead`, `jumlah`, `klasifikasi_id`, `metode_pembayaran`, `keterangan`, `user_id`) VALUES
(1, 'OVH-202612-001', '2026-12-05', 'Biaya Listrik', 1450000.00, 4, 'Transfer Bank', 'Tagihan listrik showroom & lampu sorot etalase Desember', 1),
(2, 'OVH-202612-002', '2026-12-05', 'Biaya Air', 250000.00, 4, 'Tunai', 'Tagihan PDAM toko Desember', 1),
(3, 'OVH-202612-003', '2026-12-10', 'Biaya Penyusutan Peralatan', 1250000.00, 5, 'Non-Kas (Penyusutan)', 'Penyusutan etalase, timbangan digital & alat uji kadar Desember', 1),
(4, 'OVH-202612-004', '2026-12-11', 'Biaya Keamanan', 750000.00, 6, 'Transfer Bank', 'Langganan sistem alarm, CCTV cloud & asuransi brankas', 1);

INSERT INTO `jurnal_header` (`id`, `no_jurnal`, `tanggal`, `jenis_jurnal`, `referensi_tipe`, `referensi_id`, `referensi_no`, `keterangan`, `total_debit`, `total_kredit`, `user_id`) VALUES
(9,  'JRN-202612-009', '2026-12-05', 'pengeluaran_kas', 'biaya_overhead', 1, 'OVH-202612-001', 'Biaya Listrik showroom & etalase', 1450000.00, 1450000.00, 1),
(10, 'JRN-202612-010', '2026-12-05', 'pengeluaran_kas', 'biaya_overhead', 2, 'OVH-202612-002', 'Biaya Air PDAM toko', 250000.00, 250000.00, 1),
(11, 'JRN-202612-011', '2026-12-10', 'umum', 'biaya_overhead', 3, 'OVH-202612-003', 'Penyusutan Peralatan Toko Emas Desember 2026', 1250000.00, 1250000.00, 1),
(12, 'JRN-202612-012', '2026-12-11', 'pengeluaran_kas', 'biaya_overhead', 4, 'OVH-202612-004', 'Biaya Keamanan CCTV & Brankas', 750000.00, 750000.00, 1);

INSERT INTO `jurnal_detail` (`jurnal_id`, `akun_id`, `debit`, `kredit`, `keterangan_baris`) VALUES
(9, 18, 1450000.00, 0.00, 'Biaya Listrik OVH-202612-001'),
(9, 2, 0.00, 1450000.00, 'Pembayaran transfer bank'),
(10, 19, 250000.00, 0.00, 'Biaya Air OVH-202612-002'),
(10, 1, 0.00, 250000.00, 'Pembayaran kas tunai'),
(11, 20, 1250000.00, 0.00, 'Beban Penyusutan Peralatan OVH-202612-003'),
(11, 6, 0.00, 1250000.00, 'Akumulasi Penyusutan Peralatan'),
(12, 23, 750000.00, 0.00, 'Biaya Keamanan OVH-202612-004'),
(12, 2, 0.00, 750000.00, 'Pembayaran transfer bank');
