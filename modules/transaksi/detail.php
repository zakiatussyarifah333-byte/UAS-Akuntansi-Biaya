<?php
require_login();
$pdo = db();
$tipe = $_GET['tipe'] ?? 'penjualan';
$id = (int)($_GET['id'] ?? 0);
$pageTitle = 'Detail Transaksi';
$pageDesc = 'Rincian item transaksi dan entri jurnal akuntansi otomatis yang dihasilkan.';
$breadcrumbs = [['label' => 'Dashboard', 'url' => page_url('dashboard')], ['label' => 'Transaksi'], ['label' => 'Detail Transaksi']];

$header = null;
$details = [];
$refNo = '';

if ($tipe === 'penjualan') {
    $st = $pdo->prepare("SELECT p.*, COALESCE(pl.nama_pelanggan,'Pelanggan Umum') AS pihak, u.nama_lengkap AS petugas FROM transaksi_penjualan p LEFT JOIN pelanggan pl ON pl.id = p.pelanggan_id JOIN users u ON u.id = p.user_id WHERE p.id = ?");
    $st->execute([$id]);
    $header = $st->fetch();
    if ($header) {
        $refNo = $header['no_faktur'];
        $ds = $pdo->prepare("SELECT d.*, b.kode_barang, b.nama_barang, b.kadar FROM transaksi_penjualan_detail d JOIN barang_emas b ON b.id = d.barang_id WHERE d.penjualan_id = ?");
        $ds->execute([$id]);
        $details = $ds->fetchAll();
    }
} elseif ($tipe === 'pembelian') {
    $st = $pdo->prepare("SELECT pb.*, s.nama_supplier AS pihak, u.nama_lengkap AS petugas FROM transaksi_pembelian pb JOIN supplier s ON s.id = pb.supplier_id JOIN users u ON u.id = pb.user_id WHERE pb.id = ?");
    $st->execute([$id]);
    $header = $st->fetch();
    if ($header) {
        $refNo = $header['no_pembelian'];
        $ds = $pdo->prepare("SELECT d.*, b.kode_barang, b.nama_barang, b.kadar FROM transaksi_pembelian_detail d JOIN barang_emas b ON b.id = d.barang_id WHERE d.pembelian_id = ?");
        $ds->execute([$id]);
        $details = $ds->fetchAll();
    }
} elseif ($tipe === 'buyback') {
    $st = $pdo->prepare("SELECT bb.*, COALESCE(pl.nama_pelanggan,'Pelanggan Umum') AS pihak, b.kode_barang, b.nama_barang, u.nama_lengkap AS petugas FROM transaksi_buyback bb LEFT JOIN pelanggan pl ON pl.id = bb.pelanggan_id JOIN barang_emas b ON b.id = bb.barang_id JOIN users u ON u.id = bb.user_id WHERE bb.id = ?");
    $st->execute([$id]);
    $header = $st->fetch();
    if ($header) $refNo = $header['no_buyback'];
}

if (!$header) {
    set_flash('error', 'Detail transaksi tidak ditemukan.');
    redirect_to(page_url('dashboard'));
}

// Ambil jurnal terkait transaksi
$jStmt = $pdo->prepare("
    SELECT jh.no_jurnal, jh.tanggal, jh.keterangan, jd.debit, jd.kredit, a.kode_akun, a.nama_akun
    FROM jurnal_header jh
    JOIN jurnal_detail jd ON jd.jurnal_id = jh.id
    JOIN akun_akuntansi a ON a.id = jd.akun_id
    WHERE jh.referensi_tipe = ? AND jh.referensi_id = ?
    ORDER BY jd.id ASC
");
$jStmt->execute([$tipe, $id]);
$jurnalRows = $jStmt->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <div class="card-header">
    <h2 class="card-title">Detail <?= e(ucfirst($tipe)) ?>: <?= e($refNo) ?></h2>
    <div style="display:flex;gap:8px;">
      <?php if ($tipe === 'penjualan'): ?>
        <a href="<?= e(page_url('transaksi/nota', ['id' => $id])) ?>" target="_blank" class="btn btn-gold btn-sm">Cetak Nota</a>
      <?php endif; ?>
      <a href="javascript:history.back()" class="btn btn-outline btn-sm">&larr; Kembali</a>
    </div>
  </div>
  <div class="card-body">
    <div class="grid-2">
      <div>
        <p><strong>Nomor Transaksi:</strong> <span class="font-mono"><?= e($refNo) ?></span></p>
        <p><strong>Tanggal:</strong> <?= e(tgl_indo($header['tanggal'])) ?></p>
        <p><strong>Pihak Terkait:</strong> <?= e($header['pihak']) ?></p>
        <p><strong>Petugas Input:</strong> <?= e($header['petugas']) ?></p>
      </div>
      <div>
        <p><strong>Metode Pembayaran:</strong> <span class="badge badge-info"><?= e($header['metode_pembayaran']) ?></span></p>
        <p><strong>Status Persetujuan:</strong> <?= badge_approval($header['status_approval']) ?></p>
        <p><strong>Catatan:</strong> <?= e($header['catatan'] ?: '-') ?></p>
      </div>
    </div>

    <?php if ($tipe === 'penjualan'): ?>
      <table class="table" style="margin-top:12px;">
        <thead><tr><th>Kode</th><th>Barang</th><th>Kadar</th><th class="text-center">Qty</th><th class="text-right">Berat Total</th><th class="text-right">Subtotal Emas</th><th class="text-right">Ongkos</th><th class="text-right">HPP</th></tr></thead>
        <tbody>
          <?php foreach ($details as $d): ?>
            <tr>
              <td class="font-mono"><?= e($d['kode_barang']) ?></td>
              <td><?= e($d['nama_barang']) ?></td>
              <td><?= e($d['kadar']) ?></td>
              <td class="text-center"><?= (int)$d['qty'] ?></td>
              <td class="text-right"><?= gram($d['qty'] * $d['berat_gram']) ?></td>
              <td class="text-right"><?= rupiah($d['subtotal_emas']) ?></td>
              <td class="text-right"><?= rupiah($d['ongkos_pembuatan']) ?></td>
              <td class="text-right"><?= rupiah($d['hpp_total']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr><td colspan="6" class="text-right">Diskon: -<?= rupiah($header['diskon']) ?></td><td class="text-right">Total Bayar:</td><td class="text-right"><?= rupiah($header['total_pembayaran']) ?></td></tr>
        </tfoot>
      </table>
    <?php elseif ($tipe === 'pembelian'): ?>
      <table class="table" style="margin-top:12px;">
        <thead><tr><th>Kode</th><th>Barang</th><th>Kadar</th><th class="text-center">Qty</th><th class="text-right">Berat Total</th><th class="text-right">Harga Beli/gr</th><th class="text-right">Subtotal</th></tr></thead>
        <tbody>
          <?php foreach ($details as $d): ?>
            <tr>
              <td class="font-mono"><?= e($d['kode_barang']) ?></td>
              <td><?= e($d['nama_barang']) ?></td>
              <td><?= e($d['kadar']) ?></td>
              <td class="text-center"><?= (int)$d['qty'] ?></td>
              <td class="text-right"><?= gram($d['qty'] * $d['berat_gram']) ?></td>
              <td class="text-right"><?= rupiah($d['harga_beli_per_gram']) ?></td>
              <td class="text-right"><?= rupiah($d['subtotal']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td colspan="6" class="text-right">Total Pembelian:</td><td class="text-right"><?= rupiah($header['total_pembelian']) ?></td></tr></tfoot>
      </table>
    <?php elseif ($tipe === 'buyback'): ?>
      <table class="table" style="margin-top:12px;">
        <thead><tr><th>Barang</th><th>Kadar</th><th class="text-center">Qty</th><th class="text-right">Berat</th><th class="text-right">Harga/gr</th><th class="text-right">Potongan</th><th class="text-right">Total Bayar</th></tr></thead>
        <tbody>
          <tr>
            <td><?= e($header['kode_barang'] . ' - ' . $header['nama_barang']) ?></td>
            <td><?= e($header['kadar']) ?></td>
            <td class="text-center"><?= (int)$header['qty'] ?></td>
            <td class="text-right"><?= gram($header['qty'] * $header['berat_gram']) ?></td>
            <td class="text-right"><?= rupiah($header['harga_buyback_per_gram']) ?></td>
            <td class="text-right"><?= rupiah($header['potongan_uji']) ?></td>
            <td class="text-right"><strong><?= rupiah($header['total_bayar']) ?></strong></td>
          </tr>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<div class="card">
  <div class="card-header"><h2 class="card-title">Jurnal Akuntansi Otomatis Terkait</h2></div>
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>No. Jurnal</th><th>Akun</th><th>Keterangan</th><th class="text-right">Debit</th><th class="text-right">Kredit</th></tr></thead>
        <tbody>
          <?php if (empty($jurnalRows)): ?>
            <tr><td colspan="5" class="text-center">Belum ada jurnal (transaksi belum disetujui).</td></tr>
          <?php else: foreach ($jurnalRows as $jr): ?>
            <tr>
              <td class="font-mono"><?= e($jr['no_jurnal']) ?></td>
              <td><strong><?= e($jr['kode_akun']) ?></strong> - <?= e($jr['nama_akun']) ?></td>
              <td><?= e($jr['keterangan']) ?></td>
              <td class="text-right"><?= $jr['debit'] > 0 ? rupiah($jr['debit']) : '-' ?></td>
              <td class="text-right"><?= $jr['kredit'] > 0 ? rupiah($jr['kredit']) : '-' ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
