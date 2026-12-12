<?php
require_login();
require_once __DIR__ . '/data_laporan.php';

$pdo = db();
$meta = get_laporan_meta();
$jenis = $_GET['jenis'] ?? 'penjualan';
if (!isset($meta[$jenis])) {
    $jenis = 'penjualan';
}
$periode = parse_periode_filter();
$barangId = (int)($_GET['barang_id'] ?? 0);
$data = build_laporan_data($pdo, $jenis, $periode, $barangId);

$filename = 'TOKO_EMAS_KIA_' . $jenis . '_' . date('Ymd') . '.xls';
header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');
?>
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body>
<h2>TOKO EMAS KIA - <?= e($meta[$jenis]) ?></h2>
<p>Periode: <?= e($periode['label']) ?></p>

<?php if ($jenis === 'penjualan'): ?>
<table border="1" cellpadding="5" cellspacing="0">
  <tr><th>No. Faktur</th><th>Tanggal</th><th>Pelanggan</th><th>Metode</th><th>Subtotal</th><th>Ongkos</th><th>Diskon</th><th>Total Bayar</th><th>HPP</th></tr>
  <?php foreach ($data['rows'] as $r): ?>
  <tr><td><?= e($r['no_faktur']) ?></td><td><?= e($r['tanggal']) ?></td><td><?= e($r['nama_pelanggan']) ?></td><td><?= e($r['metode_pembayaran']) ?></td><td><?= $r['subtotal'] ?></td><td><?= $r['total_ongkos'] ?></td><td><?= $r['diskon'] ?></td><td><?= $r['total_pembayaran'] ?></td><td><?= $r['total_hpp'] ?></td></tr>
  <?php endforeach; ?>
</table>
<?php elseif ($jenis === 'pembelian'): ?>
<table border="1" cellpadding="5" cellspacing="0">
  <tr><th>No. Pembelian</th><th>Tanggal</th><th>Supplier</th><th>Faktur Supplier</th><th>Metode</th><th>Total Pembelian</th></tr>
  <?php foreach ($data['rows'] as $r): ?>
  <tr><td><?= e($r['no_pembelian']) ?></td><td><?= e($r['tanggal']) ?></td><td><?= e($r['nama_supplier']) ?></td><td><?= e($r['no_faktur_supplier']) ?></td><td><?= e($r['metode_pembayaran']) ?></td><td><?= $r['total_pembelian'] ?></td></tr>
  <?php endforeach; ?>
</table>
<?php elseif ($jenis === 'persediaan'): ?>
<table border="1" cellpadding="5" cellspacing="0">
  <tr><th>Kode</th><th>Nama Barang</th><th>Kategori</th><th>Kadar</th><th>Berat/Unit</th><th>Stok</th><th>Total Gram</th><th>Nilai Buku</th></tr>
  <?php foreach ($data['rows'] as $r): ?>
  <tr><td><?= e($r['kode_barang']) ?></td><td><?= e($r['nama_barang']) ?></td><td><?= e($r['nama_kategori']) ?></td><td><?= e($r['kadar']) ?></td><td><?= $r['berat_gram'] ?></td><td><?= $r['stok'] ?></td><td><?= $r['stok'] * $r['berat_gram'] ?></td><td><?= $r['nilai_buku'] ?></td></tr>
  <?php endforeach; ?>
</table>
<?php elseif ($jenis === 'kartu_persediaan'): ?>
<table border="1" cellpadding="5" cellspacing="0">
  <tr><th>Tanggal</th><th>Kode</th><th>Barang</th><th>Ref</th><th>Jenis Mutasi</th><th>Qty Masuk</th><th>Qty Keluar</th><th>Saldo Qty</th><th>Saldo Gram</th><th>Saldo Nilai</th></tr>
  <?php foreach ($data['rows'] as $r): ?>
  <tr><td><?= e($r['tanggal']) ?></td><td><?= e($r['kode_barang']) ?></td><td><?= e($r['nama_barang']) ?></td><td><?= e($r['referensi_no']) ?></td><td><?= e($r['jenis_mutasi']) ?></td><td><?= $r['qty_masuk'] ?></td><td><?= $r['qty_keluar'] ?></td><td><?= $r['saldo_qty'] ?></td><td><?= $r['saldo_gram'] ?></td><td><?= $r['saldo_nilai'] ?></td></tr>
  <?php endforeach; ?>
</table>
<?php elseif ($jenis === 'hpp'): $h = $data['hpp']; ?>
<table border="1" cellpadding="5" cellspacing="0">
  <tr><th>Kode</th><th>Nama Barang</th><th>Kategori</th><th>Pers. Awal</th><th>Pembelian Bersih</th><th>Pers. Akhir</th><th>Berat Terjual</th><th>HPP</th></tr>
  <?php foreach ($h['items'] as $it): ?>
  <tr><td><?= e($it['kode_barang']) ?></td><td><?= e($it['nama_barang']) ?></td><td><?= e($it['nama_kategori']) ?></td><td><?= $it['awal_nilai'] ?></td><td><?= $it['beli_bersih_nilai'] ?></td><td><?= $it['akhir_nilai'] ?></td><td><?= $it['terjual_gram'] ?></td><td><?= $it['hpp'] ?></td></tr>
  <?php endforeach; ?>
</table>
<?php elseif ($jenis === 'bahan_penolong'): ?>
<table border="1" cellpadding="5" cellspacing="0">
  <tr><th>Kode</th><th>Tanggal</th><th>Nama Bahan</th><th>Klasifikasi</th><th>Jumlah</th><th>Satuan</th><th>Harga Satuan</th><th>Total Biaya</th><th>Keterangan</th></tr>
  <?php foreach ($data['rows'] as $r): ?>
  <tr><td><?= e($r['kode_biaya']) ?></td><td><?= e($r['tanggal']) ?></td><td><?= e($r['nama_bahan']) ?></td><td><?= e($r['nama_klasifikasi']) ?></td><td><?= $r['jumlah'] ?></td><td><?= e($r['satuan']) ?></td><td><?= $r['harga_satuan'] ?></td><td><?= $r['total_biaya'] ?></td><td><?= e($r['keterangan']) ?></td></tr>
  <?php endforeach; ?>
</table>
<?php elseif ($jenis === 'tenaga_kerja'): ?>
<table border="1" cellpadding="5" cellspacing="0">
  <tr><th>Kode</th><th>Tanggal</th><th>Nama Karyawan</th><th>Jabatan</th><th>Periode</th><th>Gaji Pokok</th><th>Tunjangan</th><th>Total Biaya</th></tr>
  <?php foreach ($data['rows'] as $r): ?>
  <tr><td><?= e($r['kode_biaya']) ?></td><td><?= e($r['tanggal']) ?></td><td><?= e($r['nama_karyawan']) ?></td><td><?= e($r['jabatan']) ?></td><td><?= e($r['periode_bulan'] . '/' . $r['periode_tahun']) ?></td><td><?= $r['gaji_pokok'] ?></td><td><?= $r['tunjangan'] ?></td><td><?= $r['total_biaya'] ?></td></tr>
  <?php endforeach; ?>
</table>
<?php elseif ($jenis === 'overhead'): ?>
<table border="1" cellpadding="5" cellspacing="0">
  <tr><th>Kode</th><th>Tanggal</th><th>Kategori Overhead</th><th>Klasifikasi</th><th>Metode</th><th>Keterangan</th><th>Jumlah</th></tr>
  <?php foreach ($data['rows'] as $r): ?>
  <tr><td><?= e($r['kode_biaya']) ?></td><td><?= e($r['tanggal']) ?></td><td><?= e($r['kategori_overhead']) ?></td><td><?= e($r['nama_klasifikasi']) ?></td><td><?= e($r['metode_pembayaran']) ?></td><td><?= e($r['keterangan']) ?></td><td><?= $r['jumlah'] ?></td></tr>
  <?php endforeach; ?>
</table>
<?php elseif ($jenis === 'laba_rugi'): ?>
<table border="1" cellpadding="5" cellspacing="0">
  <tr><th>Kode</th><th>Uraian</th><th>Jumlah</th></tr>
  <?php foreach ($data['pendapatan'] as $p): ?><tr><td><?= e($p['kode_akun']) ?></td><td><?= e($p['nama_akun']) ?></td><td><?= $p['mutasi_periode'] ?></td></tr><?php endforeach; ?>
  <?php foreach ($data['kontraPendapatan'] as $kp): ?><tr><td><?= e($kp['kode_akun']) ?></td><td>(-) <?= e($kp['nama_akun']) ?></td><td>-<?= $kp['mutasi_periode'] ?></td></tr><?php endforeach; ?>
  <tr><th colspan="2">Penjualan Bersih</th><th><?= $data['penjualanBersih'] ?></th></tr>
  <?php foreach ($data['hpp'] as $hp): ?><tr><td><?= e($hp['kode_akun']) ?></td><td><?= e($hp['nama_akun']) ?></td><td><?= $hp['mutasi_periode'] ?></td></tr><?php endforeach; ?>
  <tr><th colspan="2">Laba Kotor</th><th><?= $data['labaKotor'] ?></th></tr>
  <?php foreach ($data['beban'] as $bb): ?><tr><td><?= e($bb['kode_akun']) ?></td><td><?= e($bb['nama_akun']) ?></td><td><?= $bb['mutasi_periode'] ?></td></tr><?php endforeach; ?>
  <tr><th colspan="2">Laba Bersih</th><th><?= $data['labaBersih'] ?></th></tr>
</table>
<?php elseif ($jenis === 'posisi_keuangan'): ?>
<table border="1" cellpadding="5" cellspacing="0">
  <tr><th>Kelompok</th><th>Kode</th><th>Akun</th><th>Nilai</th></tr>
  <?php foreach ($data['aset'] as $a): ?><tr><td>Aset</td><td><?= e($a['kode_akun']) ?></td><td><?= e($a['nama_akun']) ?></td><td><?= $a['nilai_neraca'] ?></td></tr><?php endforeach; ?>
  <tr><th colspan="3">Total Aset</th><th><?= $data['totAset'] ?></th></tr>
  <?php foreach ($data['liabilitas'] as $l): ?><tr><td>Liabilitas</td><td><?= e($l['kode_akun']) ?></td><td><?= e($l['nama_akun']) ?></td><td><?= $l['nilai_neraca'] ?></td></tr><?php endforeach; ?>
  <?php foreach ($data['ekuitas'] as $eq): ?><tr><td>Ekuitas</td><td><?= e($eq['kode_akun']) ?></td><td><?= e($eq['nama_akun']) ?></td><td><?= $eq['nilai_neraca'] ?></td></tr><?php endforeach; ?>
  <tr><td>Ekuitas</td><td>-</td><td>Laba Berjalan</td><td><?= $data['labaBerjalan'] ?></td></tr>
  <tr><th colspan="3">Total Liabilitas + Ekuitas</th><th><?= $data['totLiabilitas'] + $data['totEkuitas'] ?></th></tr>
</table>
<?php elseif ($jenis === 'arus_kas'): ?>
<table border="1" cellpadding="5" cellspacing="0">
  <tr><th>Keterangan</th><th>Jumlah</th></tr>
  <tr><td>Arus Kas Bersih Operasi</td><td><?= $data['operasiNet'] ?></td></tr>
  <tr><td>Arus Kas Bersih Investasi</td><td><?= $data['investasiNet'] ?></td></tr>
  <tr><td>Arus Kas Bersih Pendanaan</td><td><?= $data['pendanaanNet'] ?></td></tr>
  <tr><td>Saldo Kas Awal</td><td><?= $data['kasAwal'] ?></td></tr>
  <tr><th>Saldo Kas Akhir</th><th><?= $data['kasAkhir'] ?></th></tr>
</table>
<?php elseif ($jenis === 'keuntungan'): ?>
<table border="1" cellpadding="5" cellspacing="0">
  <tr><th>Faktur</th><th>Tanggal</th><th>Barang</th><th>Kadar</th><th>Qty</th><th>Gram</th><th>Nilai Jual</th><th>HPP</th><th>Keuntungan</th></tr>
  <?php foreach ($data['rows'] as $r): ?>
  <tr><td><?= e($r['no_faktur']) ?></td><td><?= e($r['tanggal']) ?></td><td><?= e($r['nama_barang']) ?></td><td><?= e($r['kadar']) ?></td><td><?= $r['qty'] ?></td><td><?= $r['total_gram'] ?></td><td><?= $r['nilai_jual_item'] ?></td><td><?= $r['hpp_total'] ?></td><td><?= $r['laba_kotor_item'] ?></td></tr>
  <?php endforeach; ?>
</table>
<?php endif; ?>
</body>
</html>
