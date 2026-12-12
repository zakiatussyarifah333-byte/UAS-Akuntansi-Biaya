<?php
require_login();
$pageTitle = 'Persediaan Akhir (Komponen HPP)';
$pageDesc = 'Rincian sisa persediaan emas akhir periode beserta layer harga pokok aktif untuk perhitungan FIFO / Rata-Rata Tertimbang.';
$breadcrumbs = [['label' => 'Dashboard', 'url' => page_url('dashboard')], ['label' => 'Perhitungan HPP', 'url' => page_url('hpp/index')], ['label' => 'Persediaan Akhir']];
$pdo = db();

$periode = parse_periode_filter();
$hppData = hitung_analisis_hpp($pdo, $periode['dari'], $periode['sampai']);

$layers = $pdo->query("
    SELECT pl.*, b.kode_barang, b.nama_barang, b.kadar
    FROM persediaan_layers pl
    JOIN barang_emas b ON b.id = pl.barang_id
    WHERE pl.qty_sisa > 0
    ORDER BY b.kode_barang ASC, pl.tanggal ASC, pl.id ASC
")->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <div class="card-header">
    <h2 class="card-title">Ringkasan Persediaan Akhir — <?= e($periode['label']) ?></h2>
    <span class="badge badge-gold">Total: <?= rupiah($hppData['persediaan_akhir']) ?></span>
  </div>
  <div class="card-body">
    <form method="get" class="filter-bar">
      <input type="hidden" name="page" value="hpp/persediaan_akhir">
      <input type="hidden" name="filter_mode" value="bulan">
      <div><label class="form-label">Bulan</label><select name="bulan" class="form-control"><?php for ($m=1;$m<=12;$m++): ?><option value="<?= $m ?>" <?= $periode['bulan']===$m?'selected':'' ?>><?= e(nama_bulan($m)) ?></option><?php endfor; ?></select></div>
      <div><label class="form-label">Tahun</label><input type="number" name="tahun" class="form-control" value="<?= $periode['tahun'] ?>" style="width:95px;"></div>
      <button type="submit" class="btn btn-gold">Tampilkan</button>
    </form>

    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>Kode</th><th>Nama Barang Emas</th><th>Kategori</th><th>Kadar</th><th class="text-center">Qty Akhir</th><th class="text-right">Berat Akhir (gr)</th><th class="text-right">Nilai Persediaan Akhir</th></tr></thead>
        <tbody>
          <?php $tQty = 0; $tGram = 0; foreach ($hppData['items'] as $it): $tQty += $it['akhir_qty']; $tGram += $it['akhir_gram']; ?>
            <tr>
              <td class="font-mono"><?= e($it['kode_barang']) ?></td>
              <td><strong><?= e($it['nama_barang']) ?></strong></td>
              <td><?= e($it['nama_kategori']) ?></td>
              <td><span class="badge badge-gold"><?= e($it['kadar']) ?></span></td>
              <td class="text-center"><?= (int)$it['akhir_qty'] ?></td>
              <td class="text-right"><?= gram($it['akhir_gram']) ?></td>
              <td class="text-right"><strong><?= rupiah($it['akhir_nilai']) ?></strong></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th colspan="4" class="text-right">TOTAL PERSEDIAAN AKHIR</th><th class="text-center"><?= $tQty ?></th><th class="text-right"><?= gram($tGram) ?></th><th class="text-right"><?= rupiah($hppData['persediaan_akhir']) ?></th></tr></tfoot>
      </table>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header"><h2 class="card-title">Detail Layer Persediaan Aktif (Basis FIFO / Average)</h2></div>
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>Tanggal Layer</th><th>Sumber</th><th>Barang</th><th class="text-center">Sisa Qty</th><th class="text-right">Harga Pokok / Unit</th><th class="text-right">Nilai Sisa Layer</th></tr></thead>
        <tbody>
          <?php foreach ($layers as $l): ?>
            <tr>
              <td><?= e(tgl_indo($l['tanggal'])) ?></td>
              <td><span class="badge badge-neutral"><?= e(str_replace('_', ' ', $l['sumber_tipe'])) ?></span></td>
              <td><?= e($l['kode_barang'] . ' - ' . $l['nama_barang']) ?></td>
              <td class="text-center"><strong><?= (int)$l['qty_sisa'] ?></strong> / <?= (int)$l['qty_awal'] ?></td>
              <td class="text-right"><?= rupiah($l['harga_pokok_per_unit']) ?></td>
              <td class="text-right"><strong><?= rupiah($l['qty_sisa'] * $l['harga_pokok_per_unit']) ?></strong></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
