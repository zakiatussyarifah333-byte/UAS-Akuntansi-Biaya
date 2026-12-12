<?php
require_admin();
$pageTitle = 'Master Data Supplier';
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
$nextKode = generate_kode_master($pdo, 'supplier', 'kode_supplier', 'SUP');

require __DIR__ . '/../../includes/header.php';
?>
<div class="grid-2">
  <div class="card">
    <div class="card-header"><h2 class="card-title"><?= $editRow ? 'Edit Supplier' : 'Tambah Supplier' ?></h2></div>
    <div class="card-body">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $editRow ? 'update' : 'create' ?>">
        <?php if ($editRow): ?><input type="hidden" name="id" value="<?= (int)$editRow['id'] ?>"><?php endif; ?>
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Kode Supplier *</label>
            <input type="text" name="kode_supplier" class="form-control" required value="<?= e($editRow['kode_supplier'] ?? $nextKode) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Kontak Person (PIC)</label>
            <input type="text" name="kontak_person" class="form-control" value="<?= e($editRow['kontak_person'] ?? '') ?>">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Nama Supplier / Pabrik Emas *</label>
          <input type="text" name="nama_supplier" class="form-control" required value="<?= e($editRow['nama_supplier'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">No. Telepon / HP</label>
          <input type="text" name="no_hp" class="form-control" value="<?= e($editRow['no_hp'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Alamat</label>
          <textarea name="alamat" class="form-control" rows="2"><?= e($editRow['alamat'] ?? '') ?></textarea>
        </div>
        <div class="form-group">
          <label class="form-label">Keterangan</label>
          <input type="text" name="keterangan" class="form-control" value="<?= e($editRow['keterangan'] ?? '') ?>">
        </div>
        <button type="submit" class="btn btn-gold"><?= $editRow ? 'Simpan Perubahan' : '+ Tambah Supplier' ?></button>
        <?php if ($editRow): ?><a href="<?= e(page_url('master/supplier')) ?>" class="btn btn-neutral">Batal</a><?php endif; ?>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <h2 class="card-title">Daftar Supplier</h2>
      <form method="get" style="display:flex;gap:6px;">
        <input type="hidden" name="page" value="master/supplier">
        <input type="text" name="q" class="form-control" placeholder="Cari supplier..." value="<?= e($q) ?>">
        <button class="btn btn-outline btn-sm">Cari</button>
      </form>
    </div>
    <div class="card-body" style="padding:0;">
      <div class="table-responsive">
        <table class="table">
          <thead><tr><th>Kode</th><th>Supplier</th><th>Kontak</th><th class="text-center">Aksi</th></tr></thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td class="font-mono"><?= e($r['kode_supplier']) ?></td>
                <td><strong><?= e($r['nama_supplier']) ?></strong><div style="font-size:12px;color:var(--ink-muted);"><?= e($r['alamat']) ?></div></td>
                <td><?= e($r['kontak_person']) ?><div style="font-size:12px;color:var(--ink-muted);"><?= e($r['no_hp']) ?></div></td>
                <td class="text-center">
                  <a href="<?= e(page_url('master/supplier', ['edit' => $r['id']])) ?>" class="btn btn-outline btn-sm">Edit</a>
                  <form method="post" style="display:inline;" onsubmit="return confirm('Hapus supplier ini?')">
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
