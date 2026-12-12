<?php
require_login();
$pageTitle = 'Barang Keluar';
$pageDesc = 'Daftar mutasi barang emas keluar dari transaksi penjualan, retur pembelian, dan penyesuaian pengurangan stok.';
$breadcrumbs = [['label' => 'Dashboard', 'url' => page_url('dashboard')], ['label' => 'Persediaan'], ['label' => 'Barang Keluar']];
$pdo = db();

$dari = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');
$st = $pdo->prepare("
    SELECT m.*, b.kode_barang, b.nama_barang, b.kadar, k.nama_kategori
    FROM mutasi_persediaan m
    JOIN barang_emas b ON b.id = m.barang_id
    JOIN kategori_emas k ON k.id = b.kategori_id
    WHERE m.qty_keluar > 0 AND m.tanggal BETWEEN ? AND ?
    ORDER BY m.tanggal DESC, m.id DESC
");
$st->execute([$dari, $sampai]);
$rows = $st->fetchAll();

$totQty = array_sum(array_column($rows, 'qty_keluar'));
$totGram = array_sum(array_column($rows, 'gram_keluar'));
$totNilai = array_sum(array_column($rows, 'nilai_keluar'));

require __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <div class="card-header">
    <h2 class="card-title">Daftar Barang Emas Keluar</h2>
    <?php if (is_admin()): ?>
      <a href="<?= e(page_url('transaksi/penjualan')) ?>" class="btn btn-gold btn-sm">+ Input Penjualan Emas</a>
    <?php endif; ?>
  </div>
  <div class="card-body">
    <form method="get" class="filter-bar">
      <input type="hidden" name="page" value="persediaan/keluar">
      <div><label class="form-label">Dari Tanggal</label><input type="date" name="dari" class="form-control" value="<?= e($dari) ?>"></div>
      <div><label class="form-label">Sampai Tanggal</label><input type="date" name="sampai" class="form-control" value="<?= e($sampai) ?>"></div>
      <button type="submit" class="btn btn-gold">Filter</button>
    </form>

    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>Tanggal</th><th>No. Referensi</th><th>Jenis Keluar</th><th>Kode &amp; Nama Barang</th><th>Kategori &amp; Kadar</th><th class="text-center">Qty Keluar</th><th class="text-right">Berat Keluar</th><th class="text-right">Nilai HPP Keluar</th><th>Keterangan</th></tr></thead>
        <tbody>
          <?php if (empty($rows)): ?>
            <tr><td colspan="9" class="text-center">Belum ada barang keluar pada periode ini.</td></tr>
          <?php else: foreach ($rows as $r): ?>
            <tr>
              <td><?= e(tgl_indo($r['tanggal'])) ?></td>
              <td class="font-mono"><strong><?= e($r['referensi_no']) ?></strong></td>
              <td><span class="badge badge-danger"><?= e(str_replace('_', ' ', ucfirst($r['jenis_mutasi']))) ?></span></td>
              <td><strong><?= e($r['kode_barang']) ?></strong> - <?= e($r['nama_barang']) ?></td>
              <td><?= e($r['nama_kategori']) ?> <span class="badge badge-gold"><?= e($r['kadar']) ?></span></td>
              <td class="text-center"><strong>-<?= (int)$r['qty_keluar'] ?></strong></td>
              <td class="text-right"><?= gram($r['gram_keluar']) ?></td>
              <td class="text-right"><?= rupiah($r['nilai_keluar']) ?></td>
              <td><?= e($r['keterangan']) ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
        <tfoot><tr><th colspan="5" class="text-right">TOTAL BARANG KELUAR</th><th class="text-center"><?= $totQty ?></th><th class="text-right"><?= gram($totGram) ?></th><th class="text-right"><?= rupiah($totNilai) ?></th><th></th></tr></tfoot>
      </table>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
