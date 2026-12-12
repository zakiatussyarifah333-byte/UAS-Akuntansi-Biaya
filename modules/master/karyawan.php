<?php
require_admin();
$pageTitle = 'Data Karyawan';
$pageDesc = 'Kelola data karyawan toko beserta jabatan, gaji pokok, dan tunjangan untuk modul biaya tenaga kerja.';
$breadcrumbs = [['label' => 'Dashboard', 'url' => page_url('dashboard')], ['label' => 'Master Data'], ['label' => 'Data Karyawan']];
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            $pdo->prepare("INSERT INTO karyawan (kode_karyawan, nama_karyawan, jabatan, gaji_pokok, tunjangan, no_hp, status) VALUES (?, ?, ?, ?, ?, ?, ?)")
                ->execute([trim($_POST['kode_karyawan']), trim($_POST['nama_karyawan']), trim($_POST['jabatan']), (float)$_POST['gaji_pokok'], (float)$_POST['tunjangan'], trim($_POST['no_hp'] ?? ''), $_POST['status']]);
            set_flash('success', 'Data karyawan berhasil ditambahkan.');
        } elseif ($action === 'update') {
            $pdo->prepare("UPDATE karyawan SET kode_karyawan = ?, nama_karyawan = ?, jabatan = ?, gaji_pokok = ?, tunjangan = ?, no_hp = ?, status = ? WHERE id = ?")
                ->execute([trim($_POST['kode_karyawan']), trim($_POST['nama_karyawan']), trim($_POST['jabatan']), (float)$_POST['gaji_pokok'], (float)$_POST['tunjangan'], trim($_POST['no_hp'] ?? ''), $_POST['status'], (int)$_POST['id']]);
            set_flash('success', 'Data karyawan berhasil diperbarui.');
        } elseif ($action === 'delete') {
            $pdo->prepare("DELETE FROM karyawan WHERE id = ?")->execute([(int)$_POST['id']]);
            set_flash('success', 'Data karyawan berhasil dihapus.');
        }
    } catch (Throwable $ex) {
        set_flash('error', 'Operasi gagal: ' . $ex->getMessage());
    }
    redirect_to(page_url('master/karyawan'));
}

$q = trim($_GET['q'] ?? '');
$stmt = $pdo->prepare("SELECT * FROM karyawan WHERE nama_karyawan LIKE ? OR jabatan LIKE ? OR kode_karyawan LIKE ? ORDER BY kode_karyawan ASC");
$stmt->execute(["%{$q}%", "%{$q}%", "%{$q}%"]);
$rows = $stmt->fetchAll();

$editRow = null;
if (!empty($_GET['edit'])) {
    $es = $pdo->prepare("SELECT * FROM karyawan WHERE id = ?");
    $es->execute([(int)$_GET['edit']]);
    $editRow = $es->fetch();
}
$detailRow = null;
if (!empty($_GET['detail'])) {
    $ds = $pdo->prepare("SELECT * FROM karyawan WHERE id = ?");
    $ds->execute([(int)$_GET['detail']]);
    $detailRow = $ds->fetch();
}
$nextKode = generate_kode_master($pdo, 'karyawan', 'kode_karyawan', 'KRY');

require __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <div class="card-header">
    <h2 class="card-title">Daftar Karyawan TOKO EMAS KIA</h2>
    <button type="button" class="btn btn-gold" onclick="openModal('modalTambahKaryawan')">+ Tambah Data</button>
  </div>
  <div class="card-body">
    <form method="get" class="filter-bar">
      <input type="hidden" name="page" value="master/karyawan">
      <div style="flex:1;min-width:220px;"><label class="form-label">Pencarian</label><input type="text" name="q" class="form-control" placeholder="Cari kode, nama, atau jabatan..." value="<?= e($q) ?>"></div>
      <button class="btn btn-outline">Cari</button>
      <a href="<?= e(page_url('master/karyawan')) ?>" class="btn btn-neutral">Reset</a>
    </form>

    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>Kode</th><th>Nama Karyawan</th><th>Jabatan</th><th class="text-right">Gaji Pokok</th><th class="text-right">Tunjangan</th><th>Status</th><th class="text-center">Aksi</th></tr></thead>
        <tbody>
          <?php if (empty($rows)): ?>
            <tr><td colspan="7" class="text-center">Belum ada data karyawan.</td></tr>
          <?php else: foreach ($rows as $r): ?>
            <tr>
              <td class="font-mono"><strong><?= e($r['kode_karyawan']) ?></strong></td>
              <td><strong><?= e($r['nama_karyawan']) ?></strong></td>
              <td><?= e($r['jabatan']) ?></td>
              <td class="text-right"><?= rupiah($r['gaji_pokok']) ?></td>
              <td class="text-right"><?= rupiah($r['tunjangan']) ?></td>
              <td><span class="badge <?= $r['status'] === 'aktif' ? 'badge-success' : 'badge-neutral' ?>"><?= e(ucfirst($r['status'])) ?></span></td>
              <td class="text-center">
                <a href="<?= e(page_url('master/karyawan', ['detail' => $r['id']])) ?>" class="btn btn-neutral btn-sm">Detail</a>
                <a href="<?= e(page_url('master/karyawan', ['edit' => $r['id']])) ?>" class="btn btn-outline btn-sm">Edit</a>
                <form method="post" style="display:inline;" onsubmit="return confirm('Hapus karyawan ini?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                </form>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="modal-backdrop" id="modalTambahKaryawan">
  <div class="modal-box">
    <div class="modal-header"><h3 class="card-title">Tambah Karyawan Baru</h3><button type="button" class="btn btn-neutral btn-sm" onclick="closeModal('modalTambahKaryawan')">✕</button></div>
    <div class="modal-body">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Kode Karyawan *</label><input type="text" name="kode_karyawan" class="form-control" required value="<?= e($nextKode) ?>"></div>
          <div class="form-group"><label class="form-label">Status</label><select name="status" class="form-control"><option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option></select></div>
        </div>
        <div class="form-group"><label class="form-label">Nama Karyawan *</label><input type="text" name="nama_karyawan" class="form-control" required></div>
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Jabatan *</label><input type="text" name="jabatan" class="form-control" required></div>
          <div class="form-group"><label class="form-label">No. HP</label><input type="text" name="no_hp" class="form-control"></div>
        </div>
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Gaji Pokok (Rp) *</label><input type="number" step="1000" min="0" name="gaji_pokok" class="form-control" required value="0"></div>
          <div class="form-group"><label class="form-label">Tunjangan (Rp)</label><input type="number" step="1000" min="0" name="tunjangan" class="form-control" value="0"></div>
        </div>
        <div style="text-align:right;"><button type="button" class="btn btn-neutral" onclick="closeModal('modalTambahKaryawan')">Batal</button> <button type="submit" class="btn btn-gold">Simpan Data</button></div>
      </form>
    </div>
  </div>
</div>

<?php if ($editRow): ?>
<div class="modal-backdrop open">
  <div class="modal-box">
    <div class="modal-header"><h3 class="card-title">Edit Karyawan: <?= e($editRow['kode_karyawan']) ?></h3><a href="<?= e(page_url('master/karyawan')) ?>" class="btn btn-neutral btn-sm">✕</a></div>
    <div class="modal-body">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$editRow['id'] ?>">
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Kode Karyawan *</label><input type="text" name="kode_karyawan" class="form-control" required value="<?= e($editRow['kode_karyawan']) ?>"></div>
          <div class="form-group"><label class="form-label">Status</label><select name="status" class="form-control"><option value="aktif" <?= $editRow['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option><option value="nonaktif" <?= $editRow['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option></select></div>
        </div>
        <div class="form-group"><label class="form-label">Nama Karyawan *</label><input type="text" name="nama_karyawan" class="form-control" required value="<?= e($editRow['nama_karyawan']) ?>"></div>
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Jabatan *</label><input type="text" name="jabatan" class="form-control" required value="<?= e($editRow['jabatan']) ?>"></div>
          <div class="form-group"><label class="form-label">No. HP</label><input type="text" name="no_hp" class="form-control" value="<?= e($editRow['no_hp']) ?>"></div>
        </div>
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Gaji Pokok (Rp) *</label><input type="number" step="1000" min="0" name="gaji_pokok" class="form-control" required value="<?= e($editRow['gaji_pokok']) ?>"></div>
          <div class="form-group"><label class="form-label">Tunjangan (Rp)</label><input type="number" step="1000" min="0" name="tunjangan" class="form-control" value="<?= e($editRow['tunjangan']) ?>"></div>
        </div>
        <div style="text-align:right;"><a href="<?= e(page_url('master/karyawan')) ?>" class="btn btn-neutral">Batal</a> <button type="submit" class="btn btn-gold">Simpan Perubahan</button></div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if ($detailRow): ?>
<div class="modal-backdrop open">
  <div class="modal-box">
    <div class="modal-header"><h3 class="card-title">Detail Karyawan</h3><a href="<?= e(page_url('master/karyawan')) ?>" class="btn btn-neutral btn-sm">✕</a></div>
    <div class="modal-body">
      <table class="table">
        <tr><th>Kode Karyawan</th><td class="font-mono"><?= e($detailRow['kode_karyawan']) ?></td></tr>
        <tr><th>Nama Karyawan</th><td><strong><?= e($detailRow['nama_karyawan']) ?></strong></td></tr>
        <tr><th>Jabatan</th><td><?= e($detailRow['jabatan']) ?></td></tr>
        <tr><th>No. HP</th><td><?= e($detailRow['no_hp'] ?: '-') ?></td></tr>
        <tr><th>Gaji Pokok</th><td><?= rupiah($detailRow['gaji_pokok']) ?></td></tr>
        <tr><th>Tunjangan</th><td><?= rupiah($detailRow['tunjangan']) ?></td></tr>
        <tr><th>Total Kompensasi/Bln</th><td><strong><?= rupiah((float)$detailRow['gaji_pokok'] + (float)$detailRow['tunjangan']) ?></strong></td></tr>
        <tr><th>Status</th><td><?= e(ucfirst($detailRow['status'])) ?></td></tr>
      </table>
      <div style="text-align:right;margin-top:12px;"><a href="<?= e(page_url('master/karyawan')) ?>" class="btn btn-gold btn-sm">Tutup</a></div>
    </div>
  </div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
