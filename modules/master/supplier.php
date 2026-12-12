<?php
require_admin();
$pageTitle = 'Data Supplier';
$pageDesc = 'Kelola data pemasok emas dan logam mulia untuk transaksi pembelian dan retur pembelian.';
$breadcrumbs = [['label' => 'Dashboard', 'url' => page_url('dashboard')], ['label' => 'Master Data'], ['label' => 'Data Supplier']];
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            $pdo->prepare("INSERT INTO supplier (kode_supplier, nama_supplier, kontak_person, no_hp, alamat, keterangan) VALUES (?, ?, ?, ?, ?, ?)")
                ->execute([trim($_POST['kode_supplier']), trim($_POST['nama_supplier']), trim($_POST['kontak_person'] ?? ''), trim($_POST['no_hp'] ?? ''), trim($_POST['alamat'] ?? ''), trim($_POST['keterangan'] ?? '')]);
            set_flash('success', 'Data supplier berhasil ditambahkan.');
        } elseif ($action === 'update') {
            $pdo->prepare("UPDATE supplier SET kode_supplier = ?, nama_supplier = ?, kontak_person = ?, no_hp = ?, alamat = ?, keterangan = ? WHERE id = ?")
                ->execute([trim($_POST['kode_supplier']), trim($_POST['nama_supplier']), trim($_POST['kontak_person'] ?? ''), trim($_POST['no_hp'] ?? ''), trim($_POST['alamat'] ?? ''), trim($_POST['keterangan'] ?? ''), (int)$_POST['id']]);
            set_flash('success', 'Data supplier berhasil diperbarui.');
        } elseif ($action === 'delete') {
            $pdo->prepare("DELETE FROM supplier WHERE id = ?")->execute([(int)$_POST['id']]);
            set_flash('success', 'Data supplier berhasil dihapus.');
        }
    } catch (Throwable $ex) {
        set_flash('error', 'Operasi gagal: ' . $ex->getMessage());
    }
    redirect_to(page_url('master/supplier'));
}

$q = trim($_GET['q'] ?? '');
$stmt = $pdo->prepare("SELECT * FROM supplier WHERE nama_supplier LIKE ? OR kode_supplier LIKE ? ORDER BY kode_supplier ASC");
$stmt->execute(["%{$q}%", "%{$q}%"]);
$rows = $stmt->fetchAll();

$editRow = null;
if (!empty($_GET['edit'])) {
    $es = $pdo->prepare("SELECT * FROM supplier WHERE id = ?");
    $es->execute([(int)$_GET['edit']]);
    $editRow = $es->fetch();
}
$detailRow = null;
if (!empty($_GET['detail'])) {
    $ds = $pdo->prepare("SELECT * FROM supplier WHERE id = ?");
    $ds->execute([(int)$_GET['detail']]);
    $detailRow = $ds->fetch();
}
$nextKode = generate_kode_master($pdo, 'supplier', 'kode_supplier', 'SUP');

require __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <div class="card-header">
    <h2 class="card-title">Daftar Supplier Emas</h2>
    <button type="button" class="btn btn-gold" onclick="openModal('modalTambahSupplier')">+ Tambah Data</button>
  </div>
  <div class="card-body">
    <form method="get" class="filter-bar">
      <input type="hidden" name="page" value="master/supplier">
      <div style="flex:1;min-width:220px;"><label class="form-label">Pencarian</label><input type="text" name="q" class="form-control" placeholder="Cari kode atau nama supplier..." value="<?= e($q) ?>"></div>
      <button class="btn btn-outline">Cari</button>
      <a href="<?= e(page_url('master/supplier')) ?>" class="btn btn-neutral">Reset</a>
    </form>

    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>Kode</th><th>Nama Supplier</th><th>Kontak (PIC)</th><th>No. Telepon</th><th>Alamat</th><th class="text-center">Aksi</th></tr></thead>
        <tbody>
          <?php if (empty($rows)): ?>
            <tr><td colspan="6" class="text-center">Belum ada data supplier.</td></tr>
          <?php else: foreach ($rows as $r): ?>
            <tr>
              <td class="font-mono"><strong><?= e($r['kode_supplier']) ?></strong></td>
              <td><strong><?= e($r['nama_supplier']) ?></strong></td>
              <td><?= e($r['kontak_person'] ?: '-') ?></td>
              <td><?= e($r['no_hp'] ?: '-') ?></td>
              <td><?= e($r['alamat'] ?: '-') ?></td>
              <td class="text-center">
                <a href="<?= e(page_url('master/supplier', ['detail' => $r['id']])) ?>" class="btn btn-neutral btn-sm">Detail</a>
                <a href="<?= e(page_url('master/supplier', ['edit' => $r['id']])) ?>" class="btn btn-outline btn-sm">Edit</a>
                <form method="post" style="display:inline;" onsubmit="return confirm('Hapus supplier ini?')">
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

<div class="modal-backdrop" id="modalTambahSupplier">
  <div class="modal-box">
    <div class="modal-header"><h3 class="card-title">Tambah Supplier Baru</h3><button type="button" class="btn btn-neutral btn-sm" onclick="closeModal('modalTambahSupplier')">✕</button></div>
    <div class="modal-body">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Kode Supplier *</label><input type="text" name="kode_supplier" class="form-control" required value="<?= e($nextKode) ?>"></div>
          <div class="form-group"><label class="form-label">Kontak Person (PIC)</label><input type="text" name="kontak_person" class="form-control"></div>
        </div>
        <div class="form-group"><label class="form-label">Nama Supplier *</label><input type="text" name="nama_supplier" class="form-control" required></div>
        <div class="form-group"><label class="form-label">No. Telepon / HP</label><input type="text" name="no_hp" class="form-control"></div>
        <div class="form-group"><label class="form-label">Alamat</label><textarea name="alamat" class="form-control" rows="2"></textarea></div>
        <div class="form-group"><label class="form-label">Keterangan</label><input type="text" name="keterangan" class="form-control"></div>
        <div style="text-align:right;"><button type="button" class="btn btn-neutral" onclick="closeModal('modalTambahSupplier')">Batal</button> <button type="submit" class="btn btn-gold">Simpan Data</button></div>
      </form>
    </div>
  </div>
</div>

<?php if ($editRow): ?>
<div class="modal-backdrop open">
  <div class="modal-box">
    <div class="modal-header"><h3 class="card-title">Edit Supplier: <?= e($editRow['kode_supplier']) ?></h3><a href="<?= e(page_url('master/supplier')) ?>" class="btn btn-neutral btn-sm">✕</a></div>
    <div class="modal-body">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$editRow['id'] ?>">
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Kode Supplier *</label><input type="text" name="kode_supplier" class="form-control" required value="<?= e($editRow['kode_supplier']) ?>"></div>
          <div class="form-group"><label class="form-label">Kontak Person (PIC)</label><input type="text" name="kontak_person" class="form-control" value="<?= e($editRow['kontak_person']) ?>"></div>
        </div>
        <div class="form-group"><label class="form-label">Nama Supplier *</label><input type="text" name="nama_supplier" class="form-control" required value="<?= e($editRow['nama_supplier']) ?>"></div>
        <div class="form-group"><label class="form-label">No. Telepon / HP</label><input type="text" name="no_hp" class="form-control" value="<?= e($editRow['no_hp']) ?>"></div>
        <div class="form-group"><label class="form-label">Alamat</label><textarea name="alamat" class="form-control" rows="2"><?= e($editRow['alamat']) ?></textarea></div>
        <div class="form-group"><label class="form-label">Keterangan</label><input type="text" name="keterangan" class="form-control" value="<?= e($editRow['keterangan']) ?>"></div>
        <div style="text-align:right;"><a href="<?= e(page_url('master/supplier')) ?>" class="btn btn-neutral">Batal</a> <button type="submit" class="btn btn-gold">Simpan Perubahan</button></div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if ($detailRow): ?>
<div class="modal-backdrop open">
  <div class="modal-box">
    <div class="modal-header"><h3 class="card-title">Detail Supplier</h3><a href="<?= e(page_url('master/supplier')) ?>" class="btn btn-neutral btn-sm">✕</a></div>
    <div class="modal-body">
      <table class="table">
        <tr><th>Kode Supplier</th><td class="font-mono"><?= e($detailRow['kode_supplier']) ?></td></tr>
        <tr><th>Nama Supplier</th><td><strong><?= e($detailRow['nama_supplier']) ?></strong></td></tr>
        <tr><th>Kontak Person</th><td><?= e($detailRow['kontak_person'] ?: '-') ?></td></tr>
        <tr><th>No. HP / Telp</th><td><?= e($detailRow['no_hp'] ?: '-') ?></td></tr>
        <tr><th>Alamat</th><td><?= e($detailRow['alamat'] ?: '-') ?></td></tr>
        <tr><th>Keterangan</th><td><?= e($detailRow['keterangan'] ?: '-') ?></td></tr>
      </table>
      <div style="text-align:right;margin-top:12px;"><a href="<?= e(page_url('master/supplier')) ?>" class="btn btn-gold btn-sm">Tutup</a></div>
    </div>
  </div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
