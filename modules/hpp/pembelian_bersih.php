<?php
require_login();
$pageTitle = 'Pembelian Bersih (Komponen HPP)';
$pageDesc = 'Rincian pembelian emas dari supplier ditambah buyback dikurangi retur pembelian selama periode berjalan.';
$breadcrumbs = [['label' => 'Dashboard', 'url' => page_url('dashboard')], ['label' => 'Perhitungan HPP', 'url' => page_url('hpp/index')], ['label' => 'Pembelian Bersih']];
$pdo = db();

$periode = parse_periode_filter();
$hppData = hitung_analisis_hpp($pdo, $periode['dari'], $periode['sampai']);

require __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <div class="card-header">
    <h2 class="card-title">Rincian Pembelian Bersih — <?= e($periode['label']) ?></h2>
    <span class="badge badge-gold">Total: <?= rupiah($hppData['pembelian_bersih']) ?></span>
  </div>
  <div class="card-body">
    <form method="get" class="filter-bar">
      <input type="hidden" name="page" value="hpp/pembelian_bersih">
      <input type="hidden" name="filter_mode" value="bulan">
      <div><label class="form-label">Bulan</label><select name="bulan" class="form-control"><?php for ($m=1;$m<=12;$m++): ?><option value="<?= $m ?>" <?= $periode['bulan']===$m?'selected':'' ?>><?= e(nama_bulan($m)) ?></option><?php endfor; ?></select></div>
      <div><label class="form-label">Tahun</label><input type="number" name="tahun" class="form-control" value="<?= $periode['tahun'] ?>" style="width:95px;"></div>
      <button type="submit" class="btn btn-gold">Tampilkan</button>
    </form>

    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>Kode</th><th>Nama Barang Emas</th><th>Kategori</th><th>Kadar</th><th class="text-center">Qty Masuk Bersih</th><th class="text-right">Berat Masuk (gr)</th><th class="text-right">Nilai Pembelian Bersih</th></tr></thead>
        <tbody>
          <?php $tQty = 0; $tGram = 0; foreach ($hppData['items'] as $it): $tQty += $it['beli_bersih_qty']; $tGram += $it['beli_bersih_gram']; ?>
            <tr>
              <td class="font-mono"><?= e($it['kode_barang']) ?></td>
              <td><strong><?= e($it['nama_barang']) ?></strong></td>
              <td><?= e($it['nama_kategori']) ?></td>
              <td><span class="badge badge-gold"><?= e($it['kadar']) ?></span></td>
              <td class="text-center"><?= (int)$it['beli_bersih_qty'] ?></td>
              <td class="text-right"><?= gram($it['beli_bersih_gram']) ?></td>
              <td class="text-right"><strong><?= rupiah($it['beli_bersih_nilai']) ?></strong></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th colspan="4" class="text-right">TOTAL PEMBELIAN BERSIH</th><th class="text-center"><?= $tQty ?></th><th class="text-right"><?= gram($tGram) ?></th><th class="text-right"><?= rupiah($hppData['pembelian_bersih']) ?></th></tr></tfoot>
      </table>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
