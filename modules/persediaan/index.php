<?php
require_login();
$pageTitle = 'Stok Barang Emas';
$pageDesc = 'Pantau ketersediaan stok per jenis emas, kadar, berat gram, nilai buku, dan peringatan stok minimum.';
$breadcrumbs = [['label' => 'Dashboard', 'url' => page_url('dashboard')], ['label' => 'Persediaan'], ['label' => 'Stok Barang']];
$pdo = db();

// Stok per Jenis / Kategori Emas
$byKategori = $pdo->query("
    SELECT k.nama_kategori, COUNT(b.id) AS jml_sku, COALESCE(SUM(b.stok), 0) AS total_unit,
           COALESCE(SUM(b.stok * b.berat_gram), 0) AS total_gram,
           COALESCE(SUM((SELECT COALESCE(SUM(pl.qty_sisa * pl.harga_pokok_per_unit), 0) FROM persediaan_layers pl WHERE pl.barang_id = b.id AND pl.qty_sisa > 0)), 0) AS nilai_buku
    FROM kategori_emas k
    LEFT JOIN barang_emas b ON b.kategori_id = k.id AND b.status_barang != 'nonaktif'
    GROUP BY k.id
    ORDER BY total_gram DESC
")->fetchAll();

// Stok per Kadar
$byKadar = $pdo->query("
    SELECT kadar, COUNT(*) AS jml_sku, COALESCE(SUM(stok), 0) AS total_unit,
           COALESCE(SUM(stok * berat_gram), 0) AS total_gram
    FROM barang_emas
    WHERE status_barang != 'nonaktif'
    GROUP BY kadar
    ORDER BY kadar DESC
")->fetchAll();

// Barang di bawah / sama dengan stok minimum
$stokMinList = $pdo->query("
    SELECT b.*, k.nama_kategori
    FROM barang_emas b
    JOIN kategori_emas k ON k.id = b.kategori_id
    WHERE b.stok <= b.stok_minimum AND b.status_barang != 'nonaktif'
    ORDER BY b.stok ASC
")->fetchAll();

// Daftar stok lengkap berdasarkan berat gram & masuk/keluar
$barangAll = $pdo->query("
    SELECT b.*, k.nama_kategori,
      (SELECT COALESCE(SUM(m.qty_masuk),0) FROM mutasi_persediaan m WHERE m.barang_id = b.id AND m.jenis_mutasi != 'saldo_awal') AS total_masuk,
      (SELECT COALESCE(SUM(m.qty_keluar),0) FROM mutasi_persediaan m WHERE m.barang_id = b.id) AS total_keluar,
      (SELECT COALESCE(SUM(pl.qty_sisa * pl.harga_pokok_per_unit),0) FROM persediaan_layers pl WHERE pl.barang_id = b.id AND pl.qty_sisa > 0) AS nilai_persediaan
    FROM barang_emas b
    JOIN kategori_emas k ON k.id = b.kategori_id
    ORDER BY b.kode_barang ASC
")->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>

<?php if (!empty($stokMinList)): ?>
<div class="alert alert-warning">
  <strong>Peringatan Stok Minimum (<?= count($stokMinList) ?> Item):</strong>
  <?php foreach ($stokMinList as $sm): ?>
    <span class="badge badge-danger" style="margin-left:6px;"><?= e($sm['kode_barang'] . ' ' . $sm['nama_barang'] . ' (Sisa: ' . $sm['stok'] . ' / Min: ' . $sm['stok_minimum'] . ')') ?></span>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="grid-2">
  <div class="card">
    <div class="card-header"><h2 class="card-title">Stok Berdasarkan Jenis / Kategori Emas</h2></div>
    <div class="card-body" style="padding:0;">
      <table class="table">
        <thead><tr><th>Kategori Emas</th><th class="text-center">Unit</th><th class="text-right">Total Berat</th><th class="text-right">Nilai Buku</th></tr></thead>
        <tbody>
          <?php $tU = 0; $tG = 0; $tN = 0; foreach ($byKategori as $bk): $tU += $bk['total_unit']; $tG += $bk['total_gram']; $tN += $bk['nilai_buku']; ?>
            <tr>
              <td><strong><?= e($bk['nama_kategori']) ?></strong></td>
              <td class="text-center"><?= (int)$bk['total_unit'] ?></td>
              <td class="text-right"><?= gram($bk['total_gram']) ?></td>
              <td class="text-right"><?= rupiah($bk['nilai_buku']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th>Total</th><th class="text-center"><?= $tU ?></th><th class="text-right"><?= gram($tG) ?></th><th class="text-right"><?= rupiah($tN) ?></th></tr></tfoot>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><h2 class="card-title">Stok Berdasarkan Kadar Emas</h2></div>
    <div class="card-body" style="padding:0;">
      <table class="table">
        <thead><tr><th>Kadar Emas</th><th class="text-center">Jenis Produk</th><th class="text-center">Total Unit</th><th class="text-right">Total Berat Gram</th></tr></thead>
        <tbody>
          <?php foreach ($byKadar as $kd): ?>
            <tr>
              <td><span class="badge badge-gold"><?= e($kd['kadar']) ?></span></td>
              <td class="text-center"><?= (int)$kd['jml_sku'] ?></td>
              <td class="text-center"><strong><?= (int)$kd['total_unit'] ?></strong></td>
              <td class="text-right"><strong><?= gram($kd['total_gram']) ?></strong></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h2 class="card-title">Rincian Stok, Berat Gram, &amp; Barang Masuk/Keluar</h2>
    <div style="display:flex;gap:8px;">
      <input type="text" id="cariStok" class="form-control" placeholder="Cari barang / kadar..." oninput="filterTableByText('cariStok', 'tblStok')" style="max-width:220px;">
      <a href="<?= e(page_url('persediaan/penyesuaian')) ?>" class="btn btn-gold btn-sm">Penyesuaian Stok</a>
    </div>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table" id="tblStok">
        <thead>
          <tr>
            <th>Kode</th><th>Nama Barang</th><th>Kategori</th><th>Kadar</th>
            <th class="text-right">Berat/Unit</th><th class="text-center">Masuk</th><th class="text-center">Keluar</th>
            <th class="text-center">Stok Akhir</th><th class="text-right">Total Gram</th><th class="text-right">Nilai Buku</th><th class="text-center">Kartu</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($barangAll as $b): ?>
            <tr>
              <td class="font-mono"><?= e($b['kode_barang']) ?></td>
              <td><strong><?= e($b['nama_barang']) ?></strong></td>
              <td><?= e($b['nama_kategori']) ?></td>
              <td><span class="badge badge-gold"><?= e($b['kadar']) ?></span></td>
              <td class="text-right"><?= gram($b['berat_gram']) ?></td>
              <td class="text-center" style="color:var(--success);">+<?= (int)$b['total_masuk'] ?></td>
              <td class="text-center" style="color:var(--danger);">-<?= (int)$b['total_keluar'] ?></td>
              <td class="text-center">
                <strong style="color:<?= $b['stok'] <= $b['stok_minimum'] ? 'var(--danger)' : 'var(--ink)' ?>;"><?= (int)$b['stok'] ?></strong>
              </td>
              <td class="text-right"><?= gram($b['stok'] * $b['berat_gram']) ?></td>
              <td class="text-right"><?= rupiah($b['nilai_persediaan']) ?></td>
              <td class="text-center"><a href="<?= e(page_url('persediaan/kartu', ['barang_id' => $b['id']])) ?>" class="btn btn-outline btn-sm">Kartu</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
