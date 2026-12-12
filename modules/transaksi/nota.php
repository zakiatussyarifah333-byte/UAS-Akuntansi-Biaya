<?php
require_login();
$pdo = db();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT p.*, COALESCE(pl.nama_pelanggan, 'Pelanggan Umum') AS nama_pelanggan, pl.no_hp, pl.alamat, u.nama_lengkap AS kasir
    FROM transaksi_penjualan p
    LEFT JOIN pelanggan pl ON pl.id = p.pelanggan_id
    JOIN users u ON u.id = p.user_id
    WHERE p.id = ?
");
$stmt->execute([$id]);
$pj = $stmt->fetch();
if (!$pj) {
    die('Nota penjualan tidak ditemukan.');
}

$detStmt = $pdo->prepare("
    SELECT d.*, b.kode_barang, b.nama_barang, b.kadar
    FROM transaksi_penjualan_detail d
    JOIN barang_emas b ON b.id = d.barang_id
    WHERE d.penjualan_id = ?
");
$detStmt->execute([$id]);
$details = $detStmt->fetchAll();

$namaToko = get_setting($pdo, 'nama_toko', 'TOKO EMAS KIA');
$alamatToko = get_setting($pdo, 'alamat_toko', '');
$telpToko = get_setting($pdo, 'telepon_toko', '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Nota Penjualan <?= e($pj['no_faktur']) ?> - <?= e($namaToko) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Plus Jakarta Sans', sans-serif; background: #faf6ee; color: #231c0f; margin: 0; padding: 24px; }
    .nota-wrap { max-width: 780px; margin: 0 auto; background: #fff; border: 2px solid #d4af37; border-radius: 14px; padding: 28px 32px; box-shadow: 0 12px 32px rgba(122,87,11,.12); }
    .nota-head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #d4af37; padding-bottom: 14px; margin-bottom: 16px; }
    .brand { font-family: 'Playfair Display', serif; font-size: 24px; color: #9e7412; margin: 0; letter-spacing: 0.04em; }
    table { width: 100%; border-collapse: collapse; margin: 14px 0; font-size: 13px; }
    th { background: #fbf3df; color: #4a3b22; text-align: left; padding: 9px 10px; border-bottom: 2px solid #d4af37; }
    td { padding: 9px 10px; border-bottom: 1px solid #eee4cf; }
    .right { text-align: right; }
    .actions { max-width: 780px; margin: 0 auto 14px; display: flex; justify-content: space-between; }
    .btn { padding: 8px 16px; border-radius: 8px; border: 1px solid #d4af37; background: #c29622; color: #fff; font-weight: 600; cursor: pointer; text-decoration: none; font-size: 13px; }
    .btn-back { background: #fff; color: #7a570b; }
    @media print {
      body { background: #fff; padding: 0; }
      .actions { display: none; }
      .nota-wrap { border: 1px solid #9e7412; box-shadow: none; }
    }
  </style>
</head>
<body>
  <div class="actions">
    <a href="<?= e(page_url('transaksi/penjualan')) ?>" class="btn btn-back">&larr; Kembali ke Penjualan</a>
    <button type="button" class="btn" onclick="window.print()">Cetak Nota / Simpan PDF</button>
  </div>

  <div class="nota-wrap">
    <div class="nota-head">
      <div>
        <h1 class="brand"><?= e($namaToko) ?></h1>
        <div style="font-size:12.5px;color:#6e614b;"><?= e($alamatToko) ?></div>
        <div style="font-size:12.5px;color:#6e614b;">Telp: <?= e($telpToko) ?></div>
      </div>
      <div style="text-align:right;">
        <div style="font-size:16px;font-weight:700;color:#7a570b;">NOTA PENJUALAN EMAS</div>
        <div style="font-family:monospace;font-size:14px;font-weight:700;"><?= e($pj['no_faktur']) ?></div>
        <div style="font-size:12.5px;">Tanggal: <?= e(tgl_indo($pj['tanggal'])) ?></div>
      </div>
    </div>

    <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:14px;">
      <div>
        <strong>Kepada Yth:</strong> <?= e($pj['nama_pelanggan']) ?><br>
        <span style="color:#6e614b;"><?= e($pj['alamat'] ?? '-') ?> | <?= e($pj['no_hp'] ?? '-') ?></span>
      </div>
      <div style="text-align:right;">
        <strong>Metode Bayar:</strong> <?= e($pj['metode_pembayaran']) ?><br>
        <strong>Kasir:</strong> <?= e($pj['kasir']) ?>
      </div>
    </div>

    <table>
      <thead>
        <tr>
          <th>Kode</th>
          <th>Nama Barang Emas</th>
          <th>Kadar</th>
          <th class="right">Qty</th>
          <th class="right">Berat</th>
          <th class="right">Harga/gr</th>
          <th class="right">Ongkos</th>
          <th class="right">Total</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($details as $d): ?>
          <tr>
            <td><?= e($d['kode_barang']) ?></td>
            <td><?= e($d['nama_barang']) ?></td>
            <td><?= e($d['kadar']) ?></td>
            <td class="right"><?= (int)$d['qty'] ?></td>
            <td class="right"><?= gram($d['qty'] * $d['berat_gram']) ?></td>
            <td class="right"><?= rupiah($d['harga_jual_per_gram']) ?></td>
            <td class="right"><?= rupiah($d['ongkos_pembuatan']) ?></td>
            <td class="right"><strong><?= rupiah((float)$d['subtotal_emas'] + (float)$d['ongkos_pembuatan']) ?></strong></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div style="display:flex;justify-content:space-between;align-items:flex-end;margin-top:16px;">
      <div style="font-size:12px;color:#6e614b;max-width:340px;">
        <strong>Ketentuan Toko Emas KIA:</strong><br>
        1. Emas yang dibeli telah diuji kadar dan beratnya sesuai nota.<br>
        2. Nota ini wajib dibawa saat melakukan penjualan kembali (buyback) atau penukaran.<br>
        <?php if ($pj['catatan']): ?>Catatan: <?= e($pj['catatan']) ?><?php endif; ?>
      </div>
      <table style="width:300px;margin:0;">
        <tr><td>Subtotal Emas</td><td class="right"><?= rupiah($pj['subtotal']) ?></td></tr>
        <tr><td>Ongkos Pembuatan</td><td class="right"><?= rupiah($pj['total_ongkos']) ?></td></tr>
        <tr><td>Diskon</td><td class="right">-<?= rupiah($pj['diskon']) ?></td></tr>
        <tr style="background:#fbf3df;"><th>Total Pembayaran</th><th class="right"><?= rupiah($pj['total_pembayaran']) ?></th></tr>
        <tr><td>Uang Diterima</td><td class="right"><?= rupiah($pj['uang_diterima']) ?></td></tr>
        <tr><td>Kembalian</td><td class="right"><?= rupiah($pj['kembalian']) ?></td></tr>
      </table>
    </div>

    <div style="display:flex;justify-content:space-between;margin-top:34px;font-size:12.5px;text-align:center;">
      <div style="width:180px;">Pelanggan,<br><br><br><u>( <?= e($pj['nama_pelanggan']) ?> )</u></div>
      <div style="width:180px;">Hormat Kami, <?= e($namaToko) ?><br><br><br><u>( <?= e($pj['kasir']) ?> )</u></div>
    </div>
  </div>
</body>
</html>
