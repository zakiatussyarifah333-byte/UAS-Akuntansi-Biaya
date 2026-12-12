<?php
require_login();
$pageTitle = 'Kartu Persediaan';
$pageDesc = 'Pelacakan detail masuk, keluar, dan saldo akhir kuantitas, berat gram, serta nilai buku per produk emas.';
$breadcrumbs = [['label' => 'Dashboard', 'url' => page_url('dashboard')], ['label' => 'Persediaan'], ['label' => 'Kartu Persediaan']];
$pdo = db();

$barangList = $pdo->query("SELECT * FROM barang_emas ORDER BY kode_barang ASC")->fetchAll();
$barangId = (int)($_GET['barang_id'] ?? ($barangList[0]['id'] ?? 0));
$dari = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');

$barang = null;
foreach ($barangList as $b) {
    if ((int)$b['id'] === $barangId) $barang = $b;
}

$mutasi = [];
if ($barangId > 0) {
    $st = $pdo->prepare("
        SELECT * FROM mutasi_persediaan
        WHERE barang_id = ? AND tanggal BETWEEN ? AND ?
        ORDER BY tanggal ASC, id ASC
    ");
    $st->execute([$barangId, $dari, $sampai]);
    $mutasi = $st->fetchAll();
}

require __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <div class="card-header">
    <h2 class="card-title">Kartu Persediaan (Perpetual Inventory Card)</h2>
    <button type="button" class="btn btn-outline btn-sm no-print" onclick="window.print()">Cetak Kartu</button>
  </div>
  <div class="card-body">
    <form method="get" class="filter-bar">
      <input type="hidden" name="page" value="persediaan/kartu">
      <div>
        <label class="form-label">Pilih Barang Emas</label>
        <select name="barang_id" class="form-control" style="min-width:260px;">
          <?php foreach ($barangList as $b): ?>
            <option value="<?= (int)$b['id'] ?>" <?= (int)$b['id'] === $barangId ? 'selected' : '' ?>>
              <?= e($b['kode_barang'] . ' - ' . $b['nama_barang'] . ' (' . $b['kadar'] . ')') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="form-label">Dari Tanggal</label>
        <input type="date" name="dari" class="form-control" value="<?= e($dari) ?>">
      </div>
      <div>
        <label class="form-label">Sampai Tanggal</label>
        <input type="date" name="sampai" class="form-control" value="<?= e($sampai) ?>">
      </div>
      <button type="submit" class="btn btn-gold">Tampilkan Kartu</button>
    </form>

    <?php if ($barang): ?>
      <div style="margin-bottom:14px;padding:12px 16px;background:var(--gold-50);border:1px solid var(--gold-200);border-radius:10px;display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;">
        <div><strong>Produk:</strong> <?= e($barang['kode_barang'] . ' - ' . $barang['nama_barang']) ?> | <strong>Kadar:</strong> <?= e($barang['kadar']) ?></div>
        <div><strong>Berat/Unit:</strong> <?= gram($barang['berat_gram']) ?> | <strong>Stok Saat Ini:</strong> <?= (int)$barang['stok'] ?> unit (<?= gram($barang['stok'] * $barang['berat_gram']) ?>)</div>
      </div>
    <?php endif; ?>

    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th rowspan="2">Tanggal</th>
            <th rowspan="2">No. Ref</th>
            <th rowspan="2">Jenis Mutasi</th>
            <th colspan="3" class="text-center" style="background:#EAF7F0;">Masuk</th>
            <th colspan="3" class="text-center" style="background:#FEECEB;">Keluar</th>
            <th colspan="3" class="text-center" style="background:#FDF9EC;">Saldo</th>
          </tr>
          <tr>
            <th class="text-center">Qty</th><th class="text-right">Gram</th><th class="text-right">Nilai (Rp)</th>
            <th class="text-center">Qty</th><th class="text-right">Gram</th><th class="text-right">Nilai (Rp)</th>
            <th class="text-center">Qty</th><th class="text-right">Gram</th><th class="text-right">Nilai (Rp)</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($mutasi)): ?>
            <tr><td colspan="12" class="text-center">Tidak ada mutasi persediaan pada periode ini.</td></tr>
          <?php else: foreach ($mutasi as $m): ?>
            <tr>
              <td><?= e(tgl_indo($m['tanggal'])) ?></td>
              <td class="font-mono"><?= e($m['referensi_no']) ?></td>
              <td><?= e(str_replace('_', ' ', ucfirst($m['jenis_mutasi']))) ?></td>
              <td class="text-center"><?= $m['qty_masuk'] > 0 ? (int)$m['qty_masuk'] : '-' ?></td>
              <td class="text-right"><?= $m['gram_masuk'] > 0 ? gram($m['gram_masuk']) : '-' ?></td>
              <td class="text-right"><?= $m['nilai_masuk'] > 0 ? rupiah($m['nilai_masuk']) : '-' ?></td>
              <td class="text-center"><?= $m['qty_keluar'] > 0 ? (int)$m['qty_keluar'] : '-' ?></td>
              <td class="text-right"><?= $m['gram_keluar'] > 0 ? gram($m['gram_keluar']) : '-' ?></td>
              <td class="text-right"><?= $m['nilai_keluar'] > 0 ? rupiah($m['nilai_keluar']) : '-' ?></td>
              <td class="text-center"><strong><?= (int)$m['saldo_qty'] ?></strong></td>
              <td class="text-right"><strong><?= gram($m['saldo_gram']) ?></strong></td>
              <td class="text-right"><strong><?= rupiah($m['saldo_nilai']) ?></strong></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
