<?php
require_admin();
$pageTitle = 'Kategori Emas';
$pageDesc = 'Kelola pengelompokan kategori perhiasan dan logam mulia pada TOKO EMAS KIA.';
$breadcrumbs = [['label' => 'Dashboard', 'url' => page_url('dashboard')], ['label' => 'Master Data'], ['label' => 'Kategori Emas']];
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            $pdo->prepare("INSERT INTO kategori_emas (kode_kategori, nama_kategori, deskripsi) VALUES (?, ?, ?)")
                ->execute([trim($_POST['kode_kategori']), trim($_POST['nama_kategori']), trim($_POST['deskripsi'] ?? '')]);
            set_flash('success', 'Kategori emas berhasil ditambahkan.');
        } elseif ($action === 'update') {
            $pdo->prepare("UPDATE kategori_emas SET kode_kategori = ?, nama_kategori = ?, deskripsi = ? WHERE id = ?")
                ->execute([trim($_POST['kode_kategori']), trim($_POST['nama_kategori']), trim($_POST['deskripsi'] ?? ''), (int)$_POST['id']]);
            set_flash('success', 'Kategori emas berhasil diperbarui.');
        } elseif ($action === 'delete') {
            $pdo->prepare("DELETE FROM kategori_emas WHERE id = ?")->execute([(int)$_POST['id']]);
            set_flash('success', 'Kategori emas berhasil dihapus.');
        }
    } catch (Throwable $ex) {
        set_flash('error', 'Operasi gagal: ' . $ex->getMessage());
    }
    redirect_to(page_url('master/kategori'));
}

$q = trim($_GET['q'] ?? '');
$stmt = $pdo->prepare("SELECT k.*, (SELECT COUNT(*) FROM barang_emas b WHERE b.kategori_id = k.id) AS jml_barang FROM kategori_emas k WHERE k.nama_kategori LIKE ? OR k.kode_kategori LIKE ? ORDER BY k.kode_kategori ASC");
$stmt->execute(["%{$q}%", "%{$q}%"]);
$rows = $stmt->fetchAll();

$editRow = null;
if (!empty($_GET['edit'])) {
    $es = $pdo->prepare("SELECT * FROM kategori_emas WHERE id = ?");
    $es->execute([(int)$_GET['edit']]);
    $editRow = $es->fetch();
}
$detailRow = null;
if (!empty($_GET['detail'])) {
    $ds = $pdo->prepare("SELECT k.*, (SELECT COUNT(*) FROM barang_emas b WHERE b.kategori_id = k.id) AS jml_barang FROM kategori_emas k WHERE k.id = ?");
    $ds->execute([(int)$_GET['detail']]);
    $detailRow = $ds->fetch();
}
$nextKode = generate_kode_master($pdo, 'kategori_emas', 'kode_kategori', 'KAT');

require __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <div class="card-header">
    <h2 class="card-title">Daftar Kategori Emas</h2>
    <button type="button" class="btn btn-gold" onclick="openModal('modalTambahKategori')">+ Tambah Data</button>
  </div>
  <div class="card-body">
    <form method="get" class="filter-bar">
      <input type="hidden" name="page" value="master/kategori">
      <div style="flex:1;min-width:220px;">
        <label class="form-label">Pencarian</label>
        <input type="text" name="q" class="form-control" placeholder="Cari kode atau nama kategori..." value="<?= e($q) ?>">
      </div>
      <button class="btn btn-outline">Cari</button>
      <a href="<?= e(page_url('master/kategori')) ?>" class="btn btn-neutral">Reset</a>
    </form>

    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>Kode</th><th>Nama Kategori</th><th>Deskripsi</th><th class="text-center">Jumlah Produk</th><th class="text-center">Aksi</th></tr></thead>
        <tbody>
          <?php if (empty($rows)): ?>
            <tr><td colspan="5" class="text-center">Belum ada kategori emas.</td></tr>
          <?php else: foreach ($rows as $r): ?>
            <tr>
              <td class="font-mono"><strong><?= e($r['kode_kategori']) ?></strong></td>
              <td><strong><?= e($r['nama_kategori']) ?></strong></td>
              <td><?= e($r['deskripsi'] ?: '-') ?></td>
              <td class="text-center"><span class="badge badge-gold"><?= (int)$r['jml_barang'] ?> item</span></td>
              <td class="text-center">
                <a href="<?= e(page_url('master/kategori', ['detail' => $r['id']])) ?>" class="btn btn-neutral btn-sm">Detail</a>
                <a href="<?= e(page_url('master/kategori', ['edit' => $r['id']])) ?>" class="btn btn-outline btn-sm">Edit</a>
                <form method="post" style="display:inline;" onsubmit="return confirm('Hapus kategori ini?')">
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

<div class="modal-backdrop" id="modalTambahKategori">
  <div class="modal-box">
    <div class="modal-header"><h3 class="card-title">Tambah Kategori Emas</h3><button type="button" class="btn btn-neutral btn-sm" onclick="closeModal('modalTambahKategori')">✕</button></div>
    <div class="modal-body">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="form-group"><label class="form-label">Kode Kategori *</label><input type="text" name="kode_kategori" class="form-control" required value="<?= e($nextKode) ?>"></div>
        <div class="form-group"><label class="form-label">Nama Kategori *</label><input type="text" name="nama_kategori" class="form-control" required placeholder="Contoh: Gelang Keroncong"></div>
        <div class="form-group"><label class="form-label">Deskripsi</label><textarea name="deskripsi" class="form-control" rows="3"></textarea></div>
        <div style="text-align:right;"><button type="button" class="btn btn-neutral" onclick="closeModal('modalTambahKategori')">Batal</button> <button type="submit" class="btn btn-gold">Simpan Data</button></div>
      </form>
    </div>
  </div>
</div>

<?php if ($editRow): ?>
<div class="modal-backdrop open">
  <div class="modal-box">
    <div class="modal-header"><h3 class="card-title">Edit Kategori: <?= e($editRow['kode_kategori']) ?></h3><a href="<?= e(page_url('master/kategori')) ?>" class="btn btn-neutral btn-sm">✕</a></div>
    <div class="modal-body">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$editRow['id'] ?>">
        <div class="form-group"><label class="form-label">Kode Kategori *</label><input type="text" name="kode_kategori" class="form-control" required value="<?= e($editRow['kode_kategori']) ?>"></div>
        <div class="form-group"><label class="form-label">Nama Kategori *</label><input type="text" name="nama_kategori" class="form-control" required value="<?= e($editRow['nama_kategori']) ?>"></div>
        <div class="form-group"><label class="form-label">Deskripsi</label><textarea name="deskripsi" class="form-control" rows="3"><?= e($editRow['deskripsi']) ?></textarea></div>
        <div style="text-align:right;"><a href="<?= e(page_url('master/kategori')) ?>" class="btn btn-neutral">Batal</a> <button type="submit" class="btn btn-gold">Simpan Perubahan</button></div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if ($detailRow): ?>
<div class="modal-backdrop open">
  <div class="modal-box">
    <div class="modal-header"><h3 class="card-title">Detail Kategori Emas</h3><a href="<?= e(page_url('master/kategori')) ?>" class="btn btn-neutral btn-sm">✕</a></div>
    <div class="modal-body">
      <table class="table">
        <tr><th>Kode Kategori</th><td class="font-mono"><?= e($detailRow['kode_kategori']) ?></td></tr>
        <tr><th>Nama Kategori</th><td><strong><?= e($detailRow['nama_kategori']) ?></strong></td></tr>
        <tr><th>Deskripsi</th><td><?= e($detailRow['deskripsi'] ?: '-') ?></td></tr>
        <tr><th>Jumlah Barang Emas</th><td><?= (int)$detailRow['jml_barang'] ?> produk</td></tr>
      </table>
      <div style="text-align:right;margin-top:12px;"><a href="<?= e(page_url('master/kategori')) ?>" class="btn btn-gold btn-sm">Tutup</a></div>
    </div>
  </div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
