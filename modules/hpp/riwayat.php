<?php
require_login();
$pageTitle = 'Riwayat Perhitungan HPP';
$pageDesc = 'Histori Harga Pokok Penjualan (HPP) yang tercatat pada setiap faktur dan item penjualan emas.';
$breadcrumbs = [['label' => 'Dashboard', 'url' => page_url('dashboard')], ['label' => 'Perhitungan HPP', 'url' => page_url('hpp/index')], ['label' => 'Riwayat Perhitungan']];
$pdo = db();

$dari = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');

$st = $pdo->prepare("
    SELECT p.no_faktur, p.tanggal, b.kode_barang, b.nama_barang, b.kadar, k.nama_kategori,
           d.qty, (d.qty * d.berat_gram) AS total_gram, (d.subtotal_emas + d.ongkos_pembuatan) AS nilai_jual,
           d.hpp_total
    FROM transaksi_penjualan_detail d
    JOIN transaksi_penjualan p ON p.id = d.penjualan_id
    JOIN barang_emas b ON b.id = d.barang_id
    JOIN kategori_emas k ON k.id = b.kategori_id
    WHERE p.status_approval = 'approved' AND p.tanggal BETWEEN ? AND ?
    ORDER BY p.tanggal DESC, p.id DESC
");
$st->execute([$dari, $sampai]);
$rows = $st->fetchAll();

$totGram = array_sum(array_column($rows, 'total_gram'));
$totJual = array_sum(array_column($rows, 'nilai_jual'));
$totHpp = array_sum(array_column($rows, 'hpp_total'));

require __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <div class="card-header"><h2 class="card-title">Riwayat HPP per Transaksi Penjualan</h2></div>
  <div class="card-body">
    <form method="get" class="filter-bar">
      <input type="hidden" name="page" value="hpp/riwayat">
      <div><label class="form-label">Dari Tanggal</label><input type="date" name="dari" class="form-control" value="<?= e($dari) ?>"></div>
      <div><label class="form-label">Sampai Tanggal</label><input type="date" name="sampai" class="form-control" value="<?= e($sampai) ?>"></div>
      <button type="submit" class="btn btn-gold">Filter</button>
    </form>

    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>No. Faktur</th><th>Tanggal</th><th>Barang Emas</th><th>Kategori &amp; Kadar</th><th class="text-center">Qty</th><th class="text-right">Berat Terjual</th><th class="text-right">Nilai Jual</th><th class="text-right">HPP Tercatat</th><th class="text-right">Laba Kotor</th></tr></thead>
        <tbody>
          <?php if (empty($rows)): ?>
            <tr><td colspan="9" class="text-center">Belum ada riwayat HPP penjualan pada periode ini.</td></tr>
          <?php else: foreach ($rows as $r): $laba = (float)$r['nilai_jual'] - (float)$r['hpp_total']; ?>
            <tr>
              <td class="font-mono"><?= e($r['no_faktur']) ?></td>
              <td><?= e(tgl_indo($r['tanggal'])) ?></td>
              <td><strong><?= e($r['kode_barang']) ?></strong> - <?= e($r['nama_barang']) ?></td>
              <td><?= e($r['nama_kategori']) ?> <span class="badge badge-gold"><?= e($r['kadar']) ?></span></td>
              <td class="text-center"><?= (int)$r['qty'] ?></td>
              <td class="text-right"><?= gram($r['total_gram']) ?></td>
              <td class="text-right"><?= rupiah($r['nilai_jual']) ?></td>
              <td class="text-right"><strong><?= rupiah($r['hpp_total']) ?></strong></td>
              <td class="text-right" style="color:var(--success);"><strong><?= rupiah($laba) ?></strong></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
        <tfoot><tr><th colspan="5" class="text-right">TOTAL</th><th class="text-right"><?= gram($totGram) ?></th><th class="text-right"><?= rupiah($totJual) ?></th><th class="text-right"><?= rupiah($totHpp) ?></th><th class="text-right" style="color:var(--success);"><?= rupiah($totJual - $totHpp) ?></th></tr></tfoot>
      </table>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
