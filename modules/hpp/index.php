<?php
require_login();
$pageTitle = 'Perhitungan HPP';
$pageDesc = 'Hitung Harga Pokok Penjualan menggunakan metode FIFO atau Rata-Rata Tertimbang berdasarkan jenis barang dan berat emas.';
$breadcrumbs = [['label' => 'Dashboard', 'url' => page_url('dashboard')], ['label' => 'Perhitungan HPP'], ['label' => 'Perhitungan HPP']];
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_admin()) {
    verify_csrf();
    $m = $_POST['metode_hpp'] === 'AVERAGE' ? 'AVERAGE' : 'FIFO';
    set_setting($pdo, 'metode_hpp', $m);
    set_flash('success', "Metode perhitungan HPP aktif diubah ke {$m}.");
    redirect_to(page_url('hpp/index'));
}

$periode = parse_periode_filter();
$metodeAktif = get_setting($pdo, 'metode_hpp', 'FIFO');
$metodeView = $_GET['metode'] ?? $metodeAktif;
if (!in_array($metodeView, ['FIFO', 'AVERAGE'], true)) {
    $metodeView = $metodeAktif;
}

$hppData = hitung_analisis_hpp($pdo, $periode['dari'], $periode['sampai'], $metodeView);
$hppFifo = $metodeView === 'FIFO' ? $hppData : hitung_analisis_hpp($pdo, $periode['dari'], $periode['sampai'], 'FIFO');
$hppAvg = $metodeView === 'AVERAGE' ? $hppData : hitung_analisis_hpp($pdo, $periode['dari'], $periode['sampai'], 'AVERAGE');

require __DIR__ . '/../../includes/header.php';
?>

<div class="card">
  <div class="card-header">
    <h2 class="card-title">Metode &amp; Periode Perhitungan HPP</h2>
    <?php if (is_admin()): ?>
    <form method="post" style="display:flex;align-items:center;gap:8px;">
      <?= csrf_field() ?>
      <label style="font-size:12.5px;font-weight:600;">Metode Aktif Transaksi:</label>
      <select name="metode_hpp" class="form-control" style="width:auto;">
        <option value="FIFO" <?= $metodeAktif === 'FIFO' ? 'selected' : '' ?>>FIFO (First-In, First-Out)</option>
        <option value="AVERAGE" <?= $metodeAktif === 'AVERAGE' ? 'selected' : '' ?>>Rata-Rata Tertimbang (Weighted Average)</option>
      </select>
      <button type="submit" class="btn btn-gold btn-sm">Simpan Metode</button>
    </form>
    <?php endif; ?>
  </div>
  <div class="card-body">
    <form method="get" class="filter-bar">
      <input type="hidden" name="page" value="hpp/index">
      <div>
        <label class="form-label">Simulasi Metode Tampilan</label>
        <select name="metode" class="form-control">
          <option value="FIFO" <?= $metodeView === 'FIFO' ? 'selected' : '' ?>>FIFO (First-In, First-Out)</option>
          <option value="AVERAGE" <?= $metodeView === 'AVERAGE' ? 'selected' : '' ?>>Rata-Rata Tertimbang</option>
        </select>
      </div>
      <div>
        <label class="form-label">Mode Periode</label>
        <select name="filter_mode" class="form-control">
          <option value="bulan" <?= $periode['mode'] === 'bulan' ? 'selected' : '' ?>>Per Bulan</option>
          <option value="tahun" <?= $periode['mode'] === 'tahun' ? 'selected' : '' ?>>Per Tahun</option>
          <option value="tanggal" <?= $periode['mode'] === 'tanggal' ? 'selected' : '' ?>>Rentang Tanggal</option>
        </select>
      </div>
      <div>
        <label class="form-label">Bulan / Tahun</label>
        <div style="display:flex;gap:6px;">
          <select name="bulan" class="form-control">
            <?php for ($m = 1; $m <= 12; $m++): ?><option value="<?= $m ?>" <?= $periode['bulan'] === $m ? 'selected' : '' ?>><?= e(nama_bulan($m)) ?></option><?php endfor; ?>
          </select>
          <input type="number" name="tahun" class="form-control" value="<?= $periode['tahun'] ?>" style="width:90px;">
        </div>
      </div>
      <div>
        <label class="form-label">Atau Tanggal (Dari - Sampai)</label>
        <div style="display:flex;gap:6px;">
          <input type="date" name="dari" class="form-control" value="<?= e($periode['dari']) ?>">
          <input type="date" name="sampai" class="form-control" value="<?= e($periode['sampai']) ?>">
        </div>
      </div>
      <button type="submit" class="btn btn-gold">Hitung HPP</button>
    </form>

    <div class="kpi-grid">
      <div class="kpi-card">
        <div class="kpi-label">Persediaan Awal</div>
        <div class="kpi-value"><?= rupiah($hppData['persediaan_awal']) ?></div>
        <div class="kpi-sub">Nilai awal periode <?= e($periode['label']) ?></div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">Pembelian Bersih</div>
        <div class="kpi-value"><?= rupiah($hppData['pembelian_bersih']) ?></div>
        <div class="kpi-sub">Pembelian + Buyback - Retur Beli</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">Persediaan Akhir</div>
        <div class="kpi-value"><?= rupiah($hppData['persediaan_akhir']) ?></div>
        <div class="kpi-sub">Barang Tersedia: <?= rupiah($hppData['barang_tersedia']) ?></div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">HPP (<?= e($metodeView) ?>)</div>
        <div class="kpi-value" style="color:var(--gold-700);"><?= rupiah($hppData['total_hpp']) ?></div>
        <div class="kpi-sub">Terjual: <?= (int)$hppData['total_qty_terjual'] ?> unit (<?= gram($hppData['total_gram_terjual']) ?>)</div>
      </div>
    </div>

    <div class="alert alert-info" style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;">
      <span><strong>Perbandingan Metode Periode Ini:</strong></span>
      <span>HPP FIFO: <strong><?= rupiah($hppFifo['total_hpp']) ?></strong> (Persediaan Akhir: <?= rupiah($hppFifo['persediaan_akhir']) ?>)</span>
      <span>HPP Rata-Rata Tertimbang: <strong><?= rupiah($hppAvg['total_hpp']) ?></strong> (Persediaan Akhir: <?= rupiah($hppAvg['persediaan_akhir']) ?>)</span>
    </div>

    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Kode</th>
            <th>Jenis / Nama Barang Emas</th>
            <th>Kategori &amp; Kadar</th>
            <th class="text-right">Berat/Unit</th>
            <th class="text-right">Pers. Awal</th>
            <th class="text-right">Pembelian Bersih</th>
            <th class="text-right">Pers. Akhir</th>
            <th class="text-right">Berat Terjual</th>
            <th class="text-right">HPP / Gram</th>
            <th class="text-right">Total HPP</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($hppData['items'] as $it): ?>
            <tr>
              <td class="font-mono"><?= e($it['kode_barang']) ?></td>
              <td><strong><?= e($it['nama_barang']) ?></strong></td>
              <td><?= e($it['nama_kategori']) ?> <span class="badge badge-gold"><?= e($it['kadar']) ?></span></td>
              <td class="text-right"><?= gram($it['berat_gram']) ?></td>
              <td class="text-right"><?= rupiah($it['awal_nilai']) ?></td>
              <td class="text-right"><?= rupiah($it['beli_bersih_nilai']) ?></td>
              <td class="text-right"><?= rupiah($it['akhir_nilai']) ?></td>
              <td class="text-right"><?= gram($it['terjual_gram']) ?> (<?= (int)$it['terjual_qty'] ?>)</td>
              <td class="text-right"><?= $it['hpp_per_gram'] > 0 ? rupiah($it['hpp_per_gram']) : '-' ?></td>
              <td class="text-right"><strong><?= rupiah($it['hpp']) ?></strong></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="4" class="text-right">TOTAL KESELURUHAN</th>
            <th class="text-right"><?= rupiah($hppData['persediaan_awal']) ?></th>
            <th class="text-right"><?= rupiah($hppData['pembelian_bersih']) ?></th>
            <th class="text-right"><?= rupiah($hppData['persediaan_akhir']) ?></th>
            <th class="text-right"><?= gram($hppData['total_gram_terjual']) ?></th>
            <th></th>
            <th class="text-right" style="color:var(--gold-700);"><?= rupiah($hppData['total_hpp']) ?></th>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
