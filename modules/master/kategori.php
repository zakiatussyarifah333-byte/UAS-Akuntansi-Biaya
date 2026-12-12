<?php
require_admin();
$pageTitle = 'Master Kategori Emas';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            $stmt = $pdo->prepare("INSERT INTO kategori_emas (kode_kategori, nama_kategori, deskripsi) VALUES (?, ?, ?)");
            $stmt->execute([trim($_POST['kode_kategori']), trim($_POST['nama_kategori']), trim($_POST['deskripsi'] ?? '')]);
            set_flash('success', 'Kategori emas berhasil ditambahkan.');
        } elseif ($action === 'update') {
            $stmt = $pdo->prepare("UPDATE kategori_emas SET kode_kategori = ?, nama_kategori = ?, deskripsi = ? WHERE id = ?");
            $stmt->execute([trim($_POST['kode_kategori']), trim($_POST['nama_kategori']), trim($_POST['deskripsi'] ?? ''), (int)$_POST['id']]);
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
$nextKode = generate_kode_master($pdo, 'kategori_emas', 'kode_kategori', 'KAT');

require __DIR__ . '/../../includes/header.php';
?>
<div class="grid-2">
  <div class="card">
    <div class="card-header">
      <h2 class="card-title"><?= $editRow ? 'Edit Kategori Emas' : 'Tambah Kategori Emas' ?></h2>
    </div>
    <div class="card-body">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $editRow ? 'update' : 'create' ?>">
        <?php if ($editRow): ?><input type="hidden" name="id" value="<?= (int)$editRow['id'] ?>"><?php endif; ?>
        <div class="form-group">
          <label class="form-label">Kode Kategori *</label>
          <input type="text" name="kode_kategori" class="form-control" required value="<?= e($editRow['kode_kategori'] ?? $nextKode) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Nama Kategori *</label>
          <input type="text" name="nama_kategori" class="form-control" required value="<?= e($editRow['nama_kategori'] ?? '') ?>" placeholder="Contoh: Gelang Keroncong">
        </div>
        <div class="form-group">
          <label class="form-label">Deskripsi</label>
          <textarea name="deskripsi" class="form-control" rows="3"><?= e($editRow['deskripsi'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-gold"><?= $editRow ? 'Simpan Perubahan' : '+ Tambah Kategori' ?></button>
        <?php if ($editRow): ?><a href="<?= e(page_url('master/kategori')) ?>" class="btn btn-neutral">Batal</a><?php endif; ?>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <h2 class="card-title">Daftar Kategori Emas</h2>
      <form method="get" style="display:flex;gap:6px;">
        <input type="hidden" name="page" value="master/kategori">
        <input type="text" name="q" class="form-control" placeholder="Cari kategori..." value="<?= e($q) ?>">
        <button class="btn btn-outline btn-sm">Cari</button>
      </form>
    </div>
    <div class="card-body" style="padding:0;">
      <div class="table-responsive">
        <table class="table">
          <thead><tr><th>Kode</th><th>Nama Kategori</th><th class="text-center">Item</th><th class="text-center">Aksi</th></tr></thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td class="font-mono"><?= e($r['kode_kategori']) ?></td>
                <td><strong><?= e($r['nama_kategori']) ?></strong><div style="font-size:12px;color:var(--ink-muted);"><?= e($r['deskripsi']) ?></div></td>
                <td class="text-center"><span class="badge badge-gold"><?= (int)$r['jml_barang'] ?></span></td>
                <td class="text-center">
                  <a href="<?= e(page_url('master/kategori', ['edit' => $r['id']])) ?>" class="btn btn-outline btn-sm">Edit</a>
                  <form method="post" style="display:inline;" onsubmit="return confirm('Hapus kategori ini?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
