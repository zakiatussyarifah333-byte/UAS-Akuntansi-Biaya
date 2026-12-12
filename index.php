<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$page = $_GET['page'] ?? (is_logged_in() ? 'dashboard' : 'login');

$routes = [
    'login'                       => __DIR__ . '/modules/auth/login.php',
    'logout'                      => __DIR__ . '/modules/auth/logout.php',
    'dashboard'                   => __DIR__ . '/modules/dashboard/index.php',

    'master/barang'               => __DIR__ . '/modules/master/barang.php',
    'master/kategori'             => __DIR__ . '/modules/master/kategori.php',
    'master/pelanggan'            => __DIR__ . '/modules/master/pelanggan.php',
    'master/supplier'             => __DIR__ . '/modules/master/supplier.php',
    'master/karyawan'             => __DIR__ . '/modules/master/karyawan.php',
    'master/akun'                 => __DIR__ . '/modules/master/akun.php',

    'transaksi/penjualan'         => __DIR__ . '/modules/transaksi/penjualan.php',
    'transaksi/pembelian'         => __DIR__ . '/modules/transaksi/pembelian.php',
    'transaksi/buyback'           => __DIR__ . '/modules/transaksi/buyback.php',
    'transaksi/retur_penjualan'   => __DIR__ . '/modules/transaksi/retur_penjualan.php',
    'transaksi/retur_pembelian'   => __DIR__ . '/modules/transaksi/retur_pembelian.php',
    'transaksi/kas'               => __DIR__ . '/modules/transaksi/kas.php',
    'transaksi/persetujuan'       => __DIR__ . '/modules/transaksi/persetujuan.php',
    'transaksi/detail'            => __DIR__ . '/modules/transaksi/detail.php',
    'transaksi/nota'              => __DIR__ . '/modules/transaksi/nota.php',

    'biaya/bahan_penolong'        => __DIR__ . '/modules/biaya/bahan_penolong.php',
    'biaya/tenaga_kerja'          => __DIR__ . '/modules/biaya/tenaga_kerja.php',
    'biaya/overhead'              => __DIR__ . '/modules/biaya/overhead.php',
    'biaya/klasifikasi'           => __DIR__ . '/modules/biaya/klasifikasi.php',

    'persediaan/index'            => __DIR__ . '/modules/persediaan/index.php',
    'persediaan/kartu'            => __DIR__ . '/modules/persediaan/kartu.php',
    'persediaan/penyesuaian'      => __DIR__ . '/modules/persediaan/penyesuaian.php',
    'persediaan/mutasi'           => __DIR__ . '/modules/persediaan/mutasi.php',

    'hpp/index'                   => __DIR__ . '/modules/hpp/index.php',

    'akuntansi/coa'               => __DIR__ . '/modules/akuntansi/coa.php',
    'akuntansi/jurnal'            => __DIR__ . '/modules/akuntansi/jurnal.php',
    'akuntansi/buku_besar'        => __DIR__ . '/modules/akuntansi/buku_besar.php',
    'akuntansi/neraca_saldo'      => __DIR__ . '/modules/akuntansi/neraca_saldo.php',

    'laporan/index'               => __DIR__ . '/modules/laporan/index.php',
    'laporan/export_excel'        => __DIR__ . '/modules/laporan/export_excel.php',
];

if (!isset($routes[$page]) || !file_exists($routes[$page])) {
    http_response_code(404);
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>404 - Halaman Tidak Ditemukan</title></head><body style="font-family:sans-serif;text-align:center;padding:60px;"><h2>404 - Halaman Tidak Ditemukan</h2><p><a href="index.php">Kembali ke Dashboard</a></p></body></html>';
    exit;
}

require $routes[$page];
