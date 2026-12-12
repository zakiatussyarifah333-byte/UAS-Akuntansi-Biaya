<?php
require_admin();
$pageTitle = 'Master Akun Akuntansi (Chart of Accounts)';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            $stmt = $pdo->prepare("INSERT INTO akun_akuntansi (kode_akun, nama_akun, tipe_akun, saldo_normal, kategori_laporan, saldo_awal, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                trim($_POST['kode_akun']),
                trim($_POST['nama_akun']),
                $_POST['tipe_akun'],
                $_POST['saldo_normal'],
                $_POST['kategori_laporan'],
                (float)$_POST['saldo_awal'],
                isset($_POST['is_active']) ? 1 : 0,
            ]);
            set_flash('success', 'Akun akuntansi berhasil ditambahkan.');
        } elseif ($action === 'update') {
            $stmt = $pdo->prepare("UPDATE akun_akuntansi SET kode_akun = ?, nama_akun = ?, tipe_akun = ?, saldo_normal = ?, kategori_laporan = ?, saldo_awal = ?, is_active = ? WHERE id = ?");
            $stmt->execute([
                trim($_POST['kode_akun']),
                trim($_POST['nama_akun']),
                $_POST['tipe_akun'],
                $_POST['saldo_normal'],
                $_POST['kategori_laporan'],
                (float)$_POST['saldo_awal'],
                isset($_POST['is_active']) ? 1 : 0,
                (int)$_POST['id'],
            ]);
            set_flash('success', 'Akun akuntansi berhasil diperbarui.');
        } elseif ($action === 'delete') {
            $pdo->prepare("DELETE FROM akun_akuntansi WHERE id = ?")->execute([(int)$_POST['id']]);
            set_flash('success', 'Akun akuntansi berhasil dihapus.');
        }
    } catch (Throwable $ex) {
        set_flash('error', 'Operasi gagal (pastikan kode akun unik dan tidak sedang dipakai di jurnal): ' . $ex->getMessage());
    }
    redirect_to(page_url('master/akun'));
}

$q = trim($_GET['q'] ?? '');
$stmt = $pdo->prepare("SELECT * FROM akun_akuntansi WHERE kode_akun LIKE ? OR nama_akun LIKE ? ORDER BY kode_akun ASC");
$stmt->execute(["%{$q}%", "%{$q}%"]);
$rows = $stmt->fetchAll();

$editRow = null;
if (!empty($_GET['edit'])) {
    $es = $pdo->prepare("SELECT * FROM akun_akuntansi WHERE id = ?");
    $es->execute([(int)$_GET['edit']]);
    $editRow = $es->fetch();
}

require __DIR__ . '/../../includes/header.php';
?>
<div class="grid-2">
  <div class="card">
    <div class="card-header"><h2 class="card-title"><?= $editRow ? 'Edit Akun Akuntansi' : 'Tambah Akun Akuntansi' ?></h2></div>
    <div class="card-body">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $editRow ? 'update' : 'create' ?>">
        <?php if ($editRow): ?><input type="hidden" name="id" value="<?= (int)$editRow['id'] ?>"><?php endif; ?>
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Kode Akun *</label>
            <input type="text" name="kode_akun" class="form-control" required value="<?= e($editRow['kode_akun'] ?? '') ?>" placeholder="Contoh: 5408">
          </div>
          <div class="form-group">
            <label class="form-label">Tipe Akun *</label>
            <select name="tipe_akun" class="form-control" required>
              <?php foreach (['Aset', 'Liabilitas', 'Ekuitas', 'Pendapatan', 'HPP', 'Beban'] as $t): ?>
                <option value="<?= $t ?>" <?= ($editRow['tipe_akun'] ?? '') === $t ? 'selected' : '' ?>><?= $t ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Nama Akun *</label>
          <input type="text" name="nama_akun" class="form-control" required value="<?= e($editRow['nama_akun'] ?? '') ?>">
        </div>
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Saldo Normal</label>
            <select name="saldo_normal" class="form-control">
              <option value="Debit" <?= ($editRow['saldo_normal'] ?? '') === 'Debit' ? 'selected' : '' ?>>Debit</option>
              <option value="Kredit" <?= ($editRow['saldo_normal'] ?? '') === 'Kredit' ? 'selected' : '' ?>>Kredit</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Kategori Laporan</label>
            <select name="kategori_laporan" class="form-control">
              <option value="Neraca" <?= ($editRow['kategori_laporan'] ?? '') === 'Neraca' ? 'selected' : '' ?>>Neraca</option>
              <option value="Laba Rugi" <?= ($editRow['kategori_laporan'] ?? '') === 'Laba Rugi' ? 'selected' : '' ?>>Laba Rugi</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Saldo Awal (Rp)</label>
            <input type="number" step="100" name="saldo_awal" class="form-control" value="<?= e($editRow['saldo_awal'] ?? '0') ?>">
          </div>
        </div>
        <div class="form-group">
          <label><input type="checkbox" name="is_active" value="1" <?= !isset($editRow) || !empty($editRow['is_active']) ? 'checked' : '' ?>> Akun Aktif</label>
        </div>
        <button type="submit" class="btn btn-gold"><?= $editRow ? 'Simpan Perubahan' : '+ Tambah Akun' ?></button>
        <?php if ($editRow): ?><a href="<?= e(page_url('master/akun')) ?>" class="btn btn-neutral">Batal</a><?php endif; ?>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <h2 class="card-title">Daftar Akun Akuntansi</h2>
      <form method="get" style="display:flex;gap:6px;">
        <input type="hidden" name="page" value="master/akun">
        <input type="text" name="q" class="form-control" placeholder="Cari kode / nama akun..." value="<?= e($q) ?>">
        <button class="btn btn-outline btn-sm">Cari</button>
      </form>
    </div>
    <div class="card-body" style="padding:0;">
      <div class="table-responsive">
        <table class="table">
          <thead><tr><th>Kode</th><th>Nama Akun</th><th>Tipe</th><th>Normal</th><th class="text-right">Saldo Awal</th><th class="text-center">Aksi</th></tr></thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td class="font-mono"><strong><?= e($r['kode_akun']) ?></strong></td>
                <td><?= e($r['nama_akun']) ?></td>
                <td><span class="badge badge-gold"><?= e($r['tipe_akun']) ?></span></td>
                <td><?= e($r['saldo_normal']) ?></td>
                <td class="text-right"><?= rupiah($r['saldo_awal']) ?></td>
                <td class="text-center">
                  <a href="<?= e(page_url('master/akun', ['edit' => $r['id']])) ?>" class="btn btn-outline btn-sm">Edit</a>
                  <form method="post" style="display:inline;" onsubmit="return confirm('Hapus akun ini?')">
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
