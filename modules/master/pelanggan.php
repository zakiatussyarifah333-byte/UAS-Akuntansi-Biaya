<?php
require_admin();
$pageTitle = 'Master Data Pelanggan';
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
$nextKode = generate_kode_master($pdo, 'pelanggan', 'kode_pelanggan', 'PLG');

require __DIR__ . '/../../includes/header.php';
?>
<div class="grid-2">
  <div class="card">
    <div class="card-header"><h2 class="card-title"><?= $editRow ? 'Edit Pelanggan' : 'Tambah Pelanggan' ?></h2></div>
    <div class="card-body">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $editRow ? 'update' : 'create' ?>">
        <?php if ($editRow): ?><input type="hidden" name="id" value="<?= (int)$editRow['id'] ?>"><?php endif; ?>
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Kode Pelanggan *</label>
            <input type="text" name="kode_pelanggan" class="form-control" required value="<?= e($editRow['kode_pelanggan'] ?? $nextKode) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">No. HP / WhatsApp</label>
            <input type="text" name="no_hp" class="form-control" value="<?= e($editRow['no_hp'] ?? '') ?>">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Nama Lengkap Pelanggan *</label>
          <input type="text" name="nama_pelanggan" class="form-control" required value="<?= e($editRow['nama_pelanggan'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" value="<?= e($editRow['email'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Alamat</label>
          <textarea name="alamat" class="form-control" rows="2"><?= e($editRow['alamat'] ?? '') ?></textarea>
        </div>
        <div class="form-group">
          <label class="form-label">Catatan</label>
          <input type="text" name="catatan" class="form-control" value="<?= e($editRow['catatan'] ?? '') ?>">
        </div>
        <button type="submit" class="btn btn-gold"><?= $editRow ? 'Simpan Perubahan' : '+ Tambah Pelanggan' ?></button>
        <?php if ($editRow): ?><a href="<?= e(page_url('master/pelanggan')) ?>" class="btn btn-neutral">Batal</a><?php endif; ?>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <h2 class="card-title">Daftar Pelanggan</h2>
      <form method="get" style="display:flex;gap:6px;">
        <input type="hidden" name="page" value="master/pelanggan">
        <input type="text" name="q" class="form-control" placeholder="Cari pelanggan..." value="<?= e($q) ?>">
        <button class="btn btn-outline btn-sm">Cari</button>
      </form>
    </div>
    <div class="card-body" style="padding:0;">
      <div class="table-responsive">
        <table class="table">
          <thead><tr><th>Kode</th><th>Nama</th><th>Kontak</th><th class="text-center">Aksi</th></tr></thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td class="font-mono"><?= e($r['kode_pelanggan']) ?></td>
                <td><strong><?= e($r['nama_pelanggan']) ?></strong><div style="font-size:12px;color:var(--ink-muted);"><?= e($r['alamat']) ?></div></td>
                <td><?= e($r['no_hp']) ?><div style="font-size:12px;color:var(--ink-muted);"><?= e($r['email']) ?></div></td>
                <td class="text-center">
                  <a href="<?= e(page_url('master/pelanggan', ['edit' => $r['id']])) ?>" class="btn btn-outline btn-sm">Edit</a>
                  <form method="post" style="display:inline;" onsubmit="return confirm('Hapus pelanggan ini?')">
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
