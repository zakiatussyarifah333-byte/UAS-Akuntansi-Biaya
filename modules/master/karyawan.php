<?php
require_admin();
$pageTitle = 'Master Data Karyawan';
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
$stmt = $pdo->prepare("SELECT * FROM karyawan WHERE nama_karyawan LIKE ? OR jabatan LIKE ? ORDER BY kode_karyawan ASC");
$stmt->execute(["%{$q}%", "%{$q}%"]);
$rows = $stmt->fetchAll();

$editRow = null;
if (!empty($_GET['edit'])) {
    $es = $pdo->prepare("SELECT * FROM karyawan WHERE id = ?");
    $es->execute([(int)$_GET['edit']]);
    $editRow = $es->fetch();
}
$nextKode = generate_kode_master($pdo, 'karyawan', 'kode_karyawan', 'KRY');

require __DIR__ . '/../../includes/header.php';
?>
<div class="grid-2">
  <div class="card">
    <div class="card-header"><h2 class="card-title"><?= $editRow ? 'Edit Karyawan' : 'Tambah Karyawan' ?></h2></div>
    <div class="card-body">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $editRow ? 'update' : 'create' ?>">
        <?php if ($editRow): ?><input type="hidden" name="id" value="<?= (int)$editRow['id'] ?>"><?php endif; ?>
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Kode Karyawan *</label>
            <input type="text" name="kode_karyawan" class="form-control" required value="<?= e($editRow['kode_karyawan'] ?? $nextKode) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
              <option value="aktif" <?= ($editRow['status'] ?? '') === 'aktif' ? 'selected' : '' ?>>Aktif</option>
              <option value="nonaktif" <?= ($editRow['status'] ?? '') === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Nama Karyawan *</label>
          <input type="text" name="nama_karyawan" class="form-control" required value="<?= e($editRow['nama_karyawan'] ?? '') ?>">
        </div>
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Jabatan *</label>
            <input type="text" name="jabatan" class="form-control" required value="<?= e($editRow['jabatan'] ?? '') ?>" placeholder="Contoh: Staf Pengemasan & Poles Emas">
          </div>
          <div class="form-group">
            <label class="form-label">No. HP</label>
            <input type="text" name="no_hp" class="form-control" value="<?= e($editRow['no_hp'] ?? '') ?>">
          </div>
        </div>
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Gaji Pokok (Rp) *</label>
            <input type="number" step="1000" min="0" name="gaji_pokok" class="form-control" required value="<?= e($editRow['gaji_pokok'] ?? '0') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Tunjangan (Rp)</label>
            <input type="number" step="1000" min="0" name="tunjangan" class="form-control" value="<?= e($editRow['tunjangan'] ?? '0') ?>">
          </div>
        </div>
        <button type="submit" class="btn btn-gold"><?= $editRow ? 'Simpan Perubahan' : '+ Tambah Karyawan' ?></button>
        <?php if ($editRow): ?><a href="<?= e(page_url('master/karyawan')) ?>" class="btn btn-neutral">Batal</a><?php endif; ?>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <h2 class="card-title">Daftar Karyawan</h2>
      <form method="get" style="display:flex;gap:6px;">
        <input type="hidden" name="page" value="master/karyawan">
        <input type="text" name="q" class="form-control" placeholder="Cari karyawan..." value="<?= e($q) ?>">
        <button class="btn btn-outline btn-sm">Cari</button>
      </form>
    </div>
    <div class="card-body" style="padding:0;">
      <div class="table-responsive">
        <table class="table">
          <thead><tr><th>Kode</th><th>Nama &amp; Jabatan</th><th class="text-right">Gaji + Tunjangan</th><th>Status</th><th class="text-center">Aksi</th></tr></thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td class="font-mono"><?= e($r['kode_karyawan']) ?></td>
                <td><strong><?= e($r['nama_karyawan']) ?></strong><div style="font-size:12px;color:var(--ink-muted);"><?= e($r['jabatan']) ?></div></td>
                <td class="text-right"><?= rupiah((float)$r['gaji_pokok'] + (float)$r['tunjangan']) ?></td>
                <td><span class="badge <?= $r['status'] === 'aktif' ? 'badge-success' : 'badge-neutral' ?>"><?= e(ucfirst($r['status'])) ?></span></td>
                <td class="text-center">
                  <a href="<?= e(page_url('master/karyawan', ['edit' => $r['id']])) ?>" class="btn btn-outline btn-sm">Edit</a>
                  <form method="post" style="display:inline;" onsubmit="return confirm('Hapus karyawan ini?')">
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
