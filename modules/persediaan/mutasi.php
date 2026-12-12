<?php
require_login();
$pageTitle = 'Riwayat Mutasi Barang';
$pageDesc = 'Histori seluruh pergerakan stok emas masuk dan keluar berdasarkan tanggal dan jenis mutasi.';
$breadcrumbs = [['label' => 'Dashboard', 'url' => page_url('dashboard')], ['label' => 'Persediaan'], ['label' => 'Riwayat Mutasi']];
$pdo = db();

$jenis = $_GET['jenis'] ?? '';
$dari = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');

$sql = "
    SELECT m.*, b.kode_barang, b.nama_barang, b.kadar
    FROM mutasi_persediaan m
    JOIN barang_emas b ON b.id = m.barang_id
    WHERE m.tanggal BETWEEN ? AND ?
";
$params = [$dari, $sampai];
if ($jenis !== '') {
    $sql .= " AND m.jenis_mutasi = ?";
    $params[] = $jenis;
}
$sql .= " ORDER BY m.tanggal DESC, m.id DESC";
$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <div class="card-header"><h2 class="card-title">Log Riwayat Mutasi Persediaan</h2></div>
  <div class="card-body">
    <form method="get" class="filter-bar">
      <input type="hidden" name="page" value="persediaan/mutasi">
      <div>
        <label class="form-label">Dari</label>
        <input type="date" name="dari" class="form-control" value="<?= e($dari) ?>">
      </div>
      <div>
        <label class="form-label">Sampai</label>
        <input type="date" name="sampai" class="form-control" value="<?= e($sampai) ?>">
      </div>
      <div>
        <label class="form-label">Jenis Mutasi</label>
        <select name="jenis" class="form-control">
          <option value="">Semua Mutasi</option>
          <?php foreach (['saldo_awal','masuk_pembelian','keluar_penjualan','masuk_buyback','masuk_retur_jual','keluar_retur_beli','penyesuaian_tambah','penyesuaian_kurang'] as $jm): ?>
            <option value="<?= $jm ?>" <?= $jenis === $jm ? 'selected' : '' ?>><?= e(str_replace('_', ' ', ucfirst($jm))) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-gold">Filter</button>
    </form>

    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>Tanggal</th><th>Ref</th><th>Barang</th><th>Jenis Mutasi</th><th class="text-center">Masuk</th><th class="text-center">Keluar</th><th class="text-center">Saldo Qty</th><th class="text-right">Saldo Gram</th><th class="text-right">Saldo Nilai</th><th>Keterangan</th></tr></thead>
        <tbody>
          <?php if (empty($rows)): ?>
            <tr><td colspan="10" class="text-center">Tidak ada data mutasi.</td></tr>
          <?php else: foreach ($rows as $r): ?>
            <tr>
              <td><?= e(tgl_indo($r['tanggal'])) ?></td>
              <td class="font-mono"><?= e($r['referensi_no']) ?></td>
              <td><strong><?= e($r['kode_barang']) ?></strong> - <?= e($r['nama_barang']) ?></td>
              <td><span class="badge badge-gold"><?= e(str_replace('_', ' ', ucfirst($r['jenis_mutasi']))) ?></span></td>
              <td class="text-center" style="color:var(--success);"><?= $r['qty_masuk'] > 0 ? '+' . $r['qty_masuk'] : '-' ?></td>
              <td class="text-center" style="color:var(--danger);"><?= $r['qty_keluar'] > 0 ? '-' . $r['qty_keluar'] : '-' ?></td>
              <td class="text-center"><strong><?= (int)$r['saldo_qty'] ?></strong></td>
              <td class="text-right"><?= gram($r['saldo_gram']) ?></td>
              <td class="text-right"><?= rupiah($r['saldo_nilai']) ?></td>
              <td><?= e($r['keterangan']) ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
