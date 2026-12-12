<?php
require_admin();
$pageTitle = 'Data Pelanggan';
$pageDesc = 'Kelola database pelanggan toko emas untuk transaksi penjualan, buyback, dan pencetakan nota.';
$breadcrumbs = [['label' => 'Dashboard', 'url' => page_url('dashboard')], ['label' => 'Master Data'], ['label' => 'Data Pelanggan']];
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            $pdo->prepare("INSERT INTO pelanggan (kode_pelanggan, nama_pelanggan, no_hp, email, alamat, catatan) VALUES (?, ?, ?, ?, ?, ?)")
                ->execute([trim($_POST['kode_pelanggan']), trim($_POST['nama_pelanggan']), trim($_POST['no_hp'] ?? ''), trim($_POST['email'] ?? ''), trim($_POST['alamat'] ?? ''), trim($_POST['catatan'] ?? '')]);
            set_flash('success', 'Data pelanggan berhasil ditambahkan.');
        } elseif ($action === 'update') {
            $pdo->prepare("UPDATE pelanggan SET kode_pelanggan = ?, nama_pelanggan = ?, no_hp = ?, email = ?, alamat = ?, catatan = ? WHERE id = ?")
                ->execute([trim($_POST['kode_pelanggan']), trim($_POST['nama_pelanggan']), trim($_POST['no_hp'] ?? ''), trim($_POST['email'] ?? ''), trim($_POST['alamat'] ?? ''), trim($_POST['catatan'] ?? ''), (int)$_POST['id']]);
            set_flash('success', 'Data pelanggan berhasil diperbarui.');
        } elseif ($action === 'delete') {
            $pdo->prepare("DELETE FROM pelanggan WHERE id = ?")->execute([(int)$_POST['id']]);
            set_flash('success', 'Data pelanggan berhasil dihapus.');
        }
    } catch (Throwable $ex) {
        set_flash('error', 'Operasi gagal: ' . $ex->getMessage());
    }
    redirect_to(page_url('master/pelanggan'));
}

$q = trim($_GET['q'] ?? '');
$stmt = $pdo->prepare("SELECT * FROM pelanggan WHERE nama_pelanggan LIKE ? OR kode_pelanggan LIKE ? OR no_hp LIKE ? ORDER BY kode_pelanggan ASC");
$stmt->execute(["%{$q}%", "%{$q}%", "%{$q}%"]);
$rows = $stmt->fetchAll();

$editRow = null;
if (!empty($_GET['edit'])) {
    $es = $pdo->prepare("SELECT * FROM pelanggan WHERE id = ?");
    $es->execute([(int)$_GET['edit']]);
    $editRow = $es->fetch();
}
$detailRow = null;
if (!empty($_GET['detail'])) {
    $ds = $pdo->prepare("SELECT * FROM pelanggan WHERE id = ?");
    $ds->execute([(int)$_GET['detail']]);
    $detailRow = $ds->fetch();
}
$nextKode = generate_kode_master($pdo, 'pelanggan', 'kode_pelanggan', 'PLG');

require __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <div class="card-header">
    <h2 class="card-title">Daftar Pelanggan</h2>
    <button type="button" class="btn btn-gold" onclick="openModal('modalTambahPelanggan')">+ Tambah Data</button>
  </div>
  <div class="card-body">
    <form method="get" class="filter-bar">
      <input type="hidden" name="page" value="master/pelanggan">
      <div style="flex:1;min-width:220px;"><label class="form-label">Pencarian</label><input type="text" name="q" class="form-control" placeholder="Cari kode, nama, atau nomor HP..." value="<?= e($q) ?>"></div>
      <button class="btn btn-outline">Cari</button>
      <a href="<?= e(page_url('master/pelanggan')) ?>" class="btn btn-neutral">Reset</a>
    </form>

    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>Kode</th><th>Nama Pelanggan</th><th>No. HP</th><th>Email</th><th>Alamat</th><th class="text-center">Aksi</th></tr></thead>
        <tbody>
          <?php if (empty($rows)): ?>
            <tr><td colspan="6" class="text-center">Belum ada data pelanggan.</td></tr>
          <?php else: foreach ($rows as $r): ?>
            <tr>
              <td class="font-mono"><strong><?= e($r['kode_pelanggan']) ?></strong></td>
              <td><strong><?= e($r['nama_pelanggan']) ?></strong></td>
              <td><?= e($r['no_hp'] ?: '-') ?></td>
              <td><?= e($r['email'] ?: '-') ?></td>
              <td><?= e($r['alamat'] ?: '-') ?></td>
              <td class="text-center">
                <a href="<?= e(page_url('master/pelanggan', ['detail' => $r['id']])) ?>" class="btn btn-neutral btn-sm">Detail</a>
                <a href="<?= e(page_url('master/pelanggan', ['edit' => $r['id']])) ?>" class="btn btn-outline btn-sm">Edit</a>
                <form method="post" style="display:inline;" onsubmit="return confirm('Hapus pelanggan ini?')">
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

<div class="modal-backdrop" id="modalTambahPelanggan">
  <div class="modal-box">
    <div class="modal-header"><h3 class="card-title">Tambah Pelanggan Baru</h3><button type="button" class="btn btn-neutral btn-sm" onclick="closeModal('modalTambahPelanggan')">✕</button></div>
    <div class="modal-body">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Kode Pelanggan *</label><input type="text" name="kode_pelanggan" class="form-control" required value="<?= e($nextKode) ?>"></div>
          <div class="form-group"><label class="form-label">No. HP / WhatsApp</label><input type="text" name="no_hp" class="form-control"></div>
        </div>
        <div class="form-group"><label class="form-label">Nama Lengkap Pelanggan *</label><input type="text" name="nama_pelanggan" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" class="form-control"></div>
        <div class="form-group"><label class="form-label">Alamat</label><textarea name="alamat" class="form-control" rows="2"></textarea></div>
        <div class="form-group"><label class="form-label">Catatan</label><input type="text" name="catatan" class="form-control"></div>
        <div style="text-align:right;"><button type="button" class="btn btn-neutral" onclick="closeModal('modalTambahPelanggan')">Batal</button> <button type="submit" class="btn btn-gold">Simpan Data</button></div>
      </form>
    </div>
  </div>
</div>

<?php if ($editRow): ?>
<div class="modal-backdrop open">
  <div class="modal-box">
    <div class="modal-header"><h3 class="card-title">Edit Pelanggan: <?= e($editRow['kode_pelanggan']) ?></h3><a href="<?= e(page_url('master/pelanggan')) ?>" class="btn btn-neutral btn-sm">✕</a></div>
    <div class="modal-body">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$editRow['id'] ?>">
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Kode Pelanggan *</label><input type="text" name="kode_pelanggan" class="form-control" required value="<?= e($editRow['kode_pelanggan']) ?>"></div>
          <div class="form-group"><label class="form-label">No. HP / WhatsApp</label><input type="text" name="no_hp" class="form-control" value="<?= e($editRow['no_hp']) ?>"></div>
        </div>
        <div class="form-group"><label class="form-label">Nama Lengkap Pelanggan *</label><input type="text" name="nama_pelanggan" class="form-control" required value="<?= e($editRow['nama_pelanggan']) ?>"></div>
        <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= e($editRow['email']) ?>"></div>
        <div class="form-group"><label class="form-label">Alamat</label><textarea name="alamat" class="form-control" rows="2"><?= e($editRow['alamat']) ?></textarea></div>
        <div class="form-group"><label class="form-label">Catatan</label><input type="text" name="catatan" class="form-control" value="<?= e($editRow['catatan']) ?>"></div>
        <div style="text-align:right;"><a href="<?= e(page_url('master/pelanggan')) ?>" class="btn btn-neutral">Batal</a> <button type="submit" class="btn btn-gold">Simpan Perubahan</button></div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if ($detailRow): ?>
<div class="modal-backdrop open">
  <div class="modal-box">
    <div class="modal-header"><h3 class="card-title">Detail Pelanggan</h3><a href="<?= e(page_url('master/pelanggan')) ?>" class="btn btn-neutral btn-sm">✕</a></div>
    <div class="modal-body">
      <table class="table">
        <tr><th>Kode Pelanggan</th><td class="font-mono"><?= e($detailRow['kode_pelanggan']) ?></td></tr>
        <tr><th>Nama Lengkap</th><td><strong><?= e($detailRow['nama_pelanggan']) ?></strong></td></tr>
        <tr><th>No. HP</th><td><?= e($detailRow['no_hp'] ?: '-') ?></td></tr>
        <tr><th>Email</th><td><?= e($detailRow['email'] ?: '-') ?></td></tr>
        <tr><th>Alamat</th><td><?= e($detailRow['alamat'] ?: '-') ?></td></tr>
        <tr><th>Catatan</th><td><?= e($detailRow['catatan'] ?: '-') ?></td></tr>
      </table>
      <div style="text-align:right;margin-top:12px;"><a href="<?= e(page_url('master/pelanggan')) ?>" class="btn btn-gold btn-sm">Tutup</a></div>
    </div>
  </div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
