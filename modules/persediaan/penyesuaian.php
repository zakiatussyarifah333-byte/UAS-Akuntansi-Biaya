<?php
require_login();
$pageTitle = 'Penyesuaian Stok';
$pageDesc = 'Catat hasil stock opname fisik dan penyesuaian selisih stok beserta jurnal otomatis.';
$breadcrumbs = [['label' => 'Dashboard', 'url' => page_url('dashboard')], ['label' => 'Persediaan'], ['label' => 'Penyesuaian Stok']];
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_admin()) {
    verify_csrf();
    try {
        $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
        $barangId = (int)($_POST['barang_id'] ?? 0);
        $stokFisik = max(0, (int)($_POST['stok_fisik'] ?? 0));
        $alasan = trim($_POST['alasan'] ?? '');
        $langsung = !empty($_POST['langsung_proses']);

        $bStmt = $pdo->prepare("SELECT * FROM barang_emas WHERE id = ?");
        $bStmt->execute([$barangId]);
        $brg = $bStmt->fetch();
        if (!$brg) throw new RuntimeException('Barang tidak ditemukan.');

        $stokSistem = (int)$brg['stok'];
        $selisih = $stokFisik - $stokSistem;
        if ($selisih === 0) throw new RuntimeException('Stok fisik sama dengan stok sistem (tidak ada selisih).');
        if ($alasan === '') throw new RuntimeException('Alasan penyesuaian stok wajib diisi.');

        $nilai = abs($selisih) * (float)$brg['berat_gram'] * (float)$brg['harga_beli_per_gram'];
        $noAdj = generate_kode_transaksi($pdo, 'penyesuaian_stok', 'no_penyesuaian', 'ADJ', $tanggal);
        $status = $langsung ? 'approved' : 'pending';

        $pdo->beginTransaction();
        $pdo->prepare("
            INSERT INTO penyesuaian_stok (no_penyesuaian, tanggal, barang_id, stok_sistem, stok_fisik, selisih, nilai_penyesuaian, alasan, status_approval, user_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ")->execute([$noAdj, $tanggal, $barangId, $stokSistem, $stokFisik, $selisih, $nilai, $alasan, $status, current_user()['id']]);
        $adjId = (int)$pdo->lastInsertId();

        if ($status === 'approved') {
            eksekusi_penyesuaian_stok($pdo, $adjId, current_user()['id']);
            set_flash('success', "Penyesuaian stok {$noAdj} berhasil diproses, kartu persediaan & jurnal diperbarui.");
        } else {
            set_flash('warning', "Penyesuaian stok {$noAdj} diajukan ke Pemilik untuk persetujuan.");
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('error', 'Gagal memproses penyesuaian stok: ' . $ex->getMessage());
    }
    redirect_to(page_url('persediaan/penyesuaian'));
}

$barangList = $pdo->query("SELECT * FROM barang_emas ORDER BY kode_barang ASC")->fetchAll();
$rows = $pdo->query("
    SELECT ps.*, b.kode_barang, b.nama_barang
    FROM penyesuaian_stok ps
    JOIN barang_emas b ON b.id = ps.barang_id
    ORDER BY ps.tanggal DESC, ps.id DESC
")->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <div class="card-header">
    <h2 class="card-title">Riwayat Penyesuaian Stok</h2>
    <?php if (is_admin()): ?>
      <button type="button" class="btn btn-gold" onclick="openModal('modalTambahOpname')">+ Tambah Penyesuaian Stok</button>
    <?php endif; ?>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>No. Adj</th><th>Tanggal</th><th>Barang</th><th class="text-center">Sistem</th><th class="text-center">Fisik</th><th class="text-center">Selisih</th><th class="text-right">Nilai</th><th>Alasan</th><th>Status</th></tr></thead>
        <tbody>
          <?php if (empty($rows)): ?>
            <tr><td colspan="9" class="text-center">Belum ada riwayat penyesuaian stok.</td></tr>
          <?php else: foreach ($rows as $r): ?>
            <tr>
              <td class="font-mono"><strong><?= e($r['no_penyesuaian']) ?></strong></td>
              <td><?= e(tgl_indo($r['tanggal'])) ?></td>
              <td><?= e($r['kode_barang'] . ' - ' . $r['nama_barang']) ?></td>
              <td class="text-center"><?= (int)$r['stok_sistem'] ?></td>
              <td class="text-center"><?= (int)$r['stok_fisik'] ?></td>
              <td class="text-center"><strong style="color:<?= $r['selisih'] >= 0 ? 'var(--success)' : 'var(--danger)' ?>;"><?= $r['selisih'] > 0 ? '+' . $r['selisih'] : $r['selisih'] ?></strong></td>
              <td class="text-right"><?= rupiah($r['nilai_penyesuaian']) ?></td>
              <td><?= e($r['alasan']) ?></td>
              <td><?= badge_approval($r['status_approval']) ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php if (is_admin()): ?>
<div class="modal-backdrop" id="modalTambahOpname">
  <div class="modal-box" style="max-width:680px;">
    <div class="modal-header">
      <h3 class="card-title">Form Penyesuaian Stok Fisik (Stock Opname)</h3>
      <button type="button" class="btn btn-neutral btn-sm" onclick="closeModal('modalTambahOpname')">✕</button>
    </div>
    <div class="modal-body">
    <form method="post">
      <?= csrf_field() ?>
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Tanggal *</label>
          <input type="date" name="tanggal" class="form-control" required value="<?= date('Y-m-d') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Barang Emas *</label>
          <select name="barang_id" id="adjBarang" class="form-control" required onchange="onPilihAdj()">
            <option value="">-- Pilih Barang --</option>
            <?php foreach ($barangList as $b): ?>
              <option value="<?= (int)$b['id'] ?>" data-stok="<?= (int)$b['stok'] ?>">
                <?= e($b['kode_barang'] . ' - ' . $b['nama_barang'] . ' (Stok Sistem: ' . $b['stok'] . ')') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Stok Sistem</label>
          <input type="number" id="adjStokSistem" class="form-control" readonly value="0">
        </div>
        <div class="form-group">
          <label class="form-label">Stok Fisik Aktual *</label>
          <input type="number" name="stok_fisik" id="adjStokFisik" class="form-control" min="0" required value="0">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Alasan Penyesuaian *</label>
        <input type="text" name="alasan" class="form-control" required placeholder="Hasil stock opname bulanan / barang rusak / temuan etalase">
      </div>
      <div style="display:flex;justify-content:space-between;align-items:center;">
        <label style="font-size:13px;"><input type="checkbox" name="langsung_proses" value="1"> Langsung proses (tanpa menunggu persetujuan Pemilik)</label>
        <div>
          <button type="button" class="btn btn-neutral" onclick="closeModal('modalTambahOpname')">Batal</button>
          <button type="submit" class="btn btn-gold">Simpan Penyesuaian Stok</button>
        </div>
      </div>
    </form>
    </div>
  </div>
</div>
<?php endif; ?>
<script>
function onPilihAdj() {
  const opt = document.getElementById('adjBarang').selectedOptions[0];
  const s = parseInt(opt?.dataset?.stok || 0, 10);
  document.getElementById('adjStokSistem').value = s;
  document.getElementById('adjStokFisik').value = s;
}
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
