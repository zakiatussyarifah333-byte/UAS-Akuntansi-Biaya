<?php
require_login();
$pageTitle = 'Persetujuan Pemilik';
$pageDesc = 'Otorisasi Pemilik untuk transaksi bernilai besar, retur, dan penyesuaian stok sebelum diposting ke persediaan dan jurnal.';
$breadcrumbs = [['label' => 'Dashboard', 'url' => page_url('dashboard')], ['label' => 'Transaksi'], ['label' => 'Persetujuan Pemilik']];
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_pemilik();
    verify_csrf();
    $tipe = $_POST['tipe'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $keputusan = $_POST['keputusan'] ?? ''; // approve | reject

    try {
        $pdo->beginTransaction();
        $tableMap = [
            'penjualan' => 'transaksi_penjualan',
            'pembelian' => 'transaksi_pembelian',
            'buyback'   => 'transaksi_buyback',
            'retur'     => 'transaksi_retur',
            'kas'       => 'transaksi_kas',
            'opname'    => 'penyesuaian_stok',
        ];
        if (!isset($tableMap[$tipe])) {
            throw new RuntimeException('Tipe transaksi tidak valid.');
        }
        $table = $tableMap[$tipe];
        $newStatus = $keputusan === 'approve' ? 'approved' : 'rejected';

        $upd = $pdo->prepare("UPDATE `$table` SET status_approval = ?, approved_by = ?, approved_at = NOW() WHERE id = ? AND status_approval = 'pending'");
        $upd->execute([$newStatus, current_user()['id'], $id]);
        if ($upd->rowCount() === 0) {
            throw new RuntimeException('Transaksi sudah diproses sebelumnya atau tidak ditemukan.');
        }

        if ($newStatus === 'approved') {
            match ($tipe) {
                'penjualan' => eksekusi_penjualan($pdo, $id, current_user()['id']),
                'pembelian' => eksekusi_pembelian($pdo, $id, current_user()['id']),
                'buyback'   => eksekusi_buyback($pdo, $id, current_user()['id']),
                'retur'     => eksekusi_retur($pdo, $id, current_user()['id']),
                'kas'       => eksekusi_transaksi_kas($pdo, $id, current_user()['id']),
                'opname'    => eksekusi_penyesuaian_stok($pdo, $id, current_user()['id']),
            };
            set_flash('success', 'Transaksi disetujui. Mutasi stok, HPP, dan jurnal otomatis telah diposting.');
        } else {
            set_flash('warning', 'Transaksi telah ditolak.');
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('error', 'Gagal memproses persetujuan: ' . $ex->getMessage());
    }
    redirect_to(page_url('transaksi/persetujuan'));
}

// Kumpulkan seluruh transaksi pending
$pendingList = $pdo->query("
    SELECT 'penjualan' AS tipe, 'Penjualan Emas' AS label_jenis, p.id, p.no_faktur AS nomor, p.tanggal, p.total_pembayaran AS nilai, p.catatan AS keterangan, u.nama_lengkap AS pembuat
    FROM transaksi_penjualan p JOIN users u ON u.id = p.user_id WHERE p.status_approval = 'pending'
    UNION ALL
    SELECT 'pembelian' AS tipe, 'Pembelian Supplier' AS label_jenis, pb.id, pb.no_pembelian AS nomor, pb.tanggal, pb.total_pembelian AS nilai, pb.catatan AS keterangan, u.nama_lengkap AS pembuat
    FROM transaksi_pembelian pb JOIN users u ON u.id = pb.user_id WHERE pb.status_approval = 'pending'
    UNION ALL
    SELECT 'buyback' AS tipe, 'Buyback Emas' AS label_jenis, bb.id, bb.no_buyback AS nomor, bb.tanggal, bb.total_bayar AS nilai, bb.catatan AS keterangan, u.nama_lengkap AS pembuat
    FROM transaksi_buyback bb JOIN users u ON u.id = bb.user_id WHERE bb.status_approval = 'pending'
    UNION ALL
    SELECT 'retur' AS tipe, CONCAT('Retur ', UPPER(r.jenis_retur)) AS label_jenis, r.id, r.no_retur AS nomor, r.tanggal, r.nilai_retur AS nilai, r.alasan AS keterangan, u.nama_lengkap AS pembuat
    FROM transaksi_retur r JOIN users u ON u.id = r.user_id WHERE r.status_approval = 'pending'
    UNION ALL
    SELECT 'kas' AS tipe, CONCAT('Kas ', UPPER(tk.jenis)) AS label_jenis, tk.id, tk.no_transaksi AS nomor, tk.tanggal, tk.jumlah AS nilai, tk.keterangan AS keterangan, u.nama_lengkap AS pembuat
    FROM transaksi_kas tk JOIN users u ON u.id = tk.user_id WHERE tk.status_approval = 'pending'
    UNION ALL
    SELECT 'opname' AS tipe, 'Penyesuaian Stok' AS label_jenis, ps.id, ps.no_penyesuaian AS nomor, ps.tanggal, ps.nilai_penyesuaian AS nilai, ps.alasan AS keterangan, u.nama_lengkap AS pembuat
    FROM penyesuaian_stok ps JOIN users u ON u.id = ps.user_id WHERE ps.status_approval = 'pending'
    ORDER BY tanggal DESC, id DESC
")->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>
<div class="alert alert-info">
  <strong>Informasi Otorisasi:</strong> Transaksi bernilai &ge; <?= rupiah(get_setting($pdo, 'batas_approval', '25000000')) ?>, retur, dan penyesuaian stok masuk ke antrean ini. Hanya <strong>Pemilik</strong> yang dapat menyetujui atau menolak, dan saat disetujui stok serta jurnal otomatis langsung diposting.
</div>

<div class="card">
  <div class="card-header"><h2 class="card-title">Antrean Menunggu Persetujuan Pemilik (<?= count($pendingList) ?>)</h2></div>
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>Tanggal</th><th>Nomor</th><th>Jenis Transaksi</th><th>Diajukan Oleh</th><th>Keterangan</th><th class="text-right">Nominal / Nilai</th><th class="text-center">Aksi</th></tr></thead>
        <tbody>
          <?php if (empty($pendingList)): ?>
            <tr><td colspan="7" class="text-center">Tidak ada transaksi yang menunggu persetujuan.</td></tr>
          <?php else: foreach ($pendingList as $row): ?>
            <tr>
              <td><?= e(tgl_indo($row['tanggal'])) ?></td>
              <td class="font-mono"><strong><?= e($row['nomor']) ?></strong></td>
              <td><span class="badge badge-warning"><?= e($row['label_jenis']) ?></span></td>
              <td><?= e($row['pembuat']) ?></td>
              <td><?= e($row['keterangan'] ?: '-') ?></td>
              <td class="text-right"><strong><?= rupiah($row['nilai']) ?></strong></td>
              <td class="text-center">
                <?php if (in_array($row['tipe'], ['penjualan', 'pembelian', 'buyback'], true)): ?>
                  <a href="<?= e(page_url('transaksi/detail', ['tipe' => $row['tipe'], 'id' => $row['id']])) ?>" class="btn btn-outline btn-sm">Detail</a>
                <?php endif; ?>
                <?php if (is_pemilik()): ?>
                  <form method="post" style="display:inline;" onsubmit="return confirm('Setujui transaksi ini dan posting stok & jurnal?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="tipe" value="<?= e($row['tipe']) ?>">
                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                    <input type="hidden" name="keputusan" value="approve">
                    <button type="submit" class="btn btn-success btn-sm">Setujui</button>
                  </form>
                  <form method="post" style="display:inline;" onsubmit="return confirm('Tolak transaksi ini?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="tipe" value="<?= e($row['tipe']) ?>">
                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                    <input type="hidden" name="keputusan" value="reject">
                    <button type="submit" class="btn btn-danger btn-sm">Tolak</button>
                  </form>
                <?php else: ?>
                  <span class="badge badge-neutral">Menunggu Pemilik</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
