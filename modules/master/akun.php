<?php
require_admin();
$pageTitle = 'Akun Akuntansi (Chart of Accounts)';
$pageDesc = 'Kelola daftar akun akuntansi, saldo normal, kategori laporan, dan saldo awal neraca.';
$breadcrumbs = [['label' => 'Dashboard', 'url' => page_url('dashboard')], ['label' => 'Master Data'], ['label' => 'Akun Akuntansi']];
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            $pdo->prepare("INSERT INTO akun_akuntansi (kode_akun, nama_akun, tipe_akun, saldo_normal, kategori_laporan, saldo_awal, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)")
                ->execute([trim($_POST['kode_akun']), trim($_POST['nama_akun']), $_POST['tipe_akun'], $_POST['saldo_normal'], $_POST['kategori_laporan'], (float)$_POST['saldo_awal'], isset($_POST['is_active']) ? 1 : 0]);
            set_flash('success', 'Akun akuntansi berhasil ditambahkan.');
        } elseif ($action === 'update') {
            $pdo->prepare("UPDATE akun_akuntansi SET kode_akun = ?, nama_akun = ?, tipe_akun = ?, saldo_normal = ?, kategori_laporan = ?, saldo_awal = ?, is_active = ? WHERE id = ?")
                ->execute([trim($_POST['kode_akun']), trim($_POST['nama_akun']), $_POST['tipe_akun'], $_POST['saldo_normal'], $_POST['kategori_laporan'], (float)$_POST['saldo_awal'], isset($_POST['is_active']) ? 1 : 0, (int)$_POST['id']]);
            set_flash('success', 'Akun akuntansi berhasil diperbarui.');
        } elseif ($action === 'delete') {
            $pdo->prepare("DELETE FROM akun_akuntansi WHERE id = ?")->execute([(int)$_POST['id']]);
            set_flash('success', 'Akun akuntansi berhasil dihapus.');
        }
    } catch (Throwable $ex) {
        set_flash('error', 'Operasi gagal: ' . $ex->getMessage());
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
$detailRow = null;
if (!empty($_GET['detail'])) {
    $ds = $pdo->prepare("SELECT * FROM akun_akuntansi WHERE id = ?");
    $ds->execute([(int)$_GET['detail']]);
    $detailRow = $ds->fetch();
}

require __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <div class="card-header">
    <h2 class="card-title">Daftar Akun Akuntansi</h2>
    <button type="button" class="btn btn-gold" onclick="openModal('modalTambahAkun')">+ Tambah Data</button>
  </div>
  <div class="card-body">
    <form method="get" class="filter-bar">
      <input type="hidden" name="page" value="master/akun">
      <div style="flex:1;min-width:220px;"><label class="form-label">Pencarian</label><input type="text" name="q" class="form-control" placeholder="Cari kode atau nama akun..." value="<?= e($q) ?>"></div>
      <button class="btn btn-outline">Cari</button>
      <a href="<?= e(page_url('master/akun')) ?>" class="btn btn-neutral">Reset</a>
    </form>

    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>Kode</th><th>Nama Akun</th><th>Tipe</th><th>Saldo Normal</th><th>Laporan</th><th class="text-right">Saldo Awal</th><th class="text-center">Aksi</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td class="font-mono"><strong><?= e($r['kode_akun']) ?></strong></td>
              <td><?= e($r['nama_akun']) ?></td>
              <td><span class="badge badge-gold"><?= e($r['tipe_akun']) ?></span></td>
              <td><?= e($r['saldo_normal']) ?></td>
              <td><?= e($r['kategori_laporan']) ?></td>
              <td class="text-right"><?= rupiah($r['saldo_awal']) ?></td>
              <td class="text-center">
                <a href="<?= e(page_url('master/akun', ['detail' => $r['id']])) ?>" class="btn btn-neutral btn-sm">Detail</a>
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

<div class="modal-backdrop" id="modalTambahAkun">
  <div class="modal-box">
    <div class="modal-header"><h3 class="card-title">Tambah Akun Akuntansi</h3><button type="button" class="btn btn-neutral btn-sm" onclick="closeModal('modalTambahAkun')">✕</button></div>
    <div class="modal-body">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Kode Akun *</label><input type="text" name="kode_akun" class="form-control" required placeholder="5408"></div>
          <div class="form-group"><label class="form-label">Tipe Akun *</label><select name="tipe_akun" class="form-control" required><?php foreach (['Aset','Liabilitas','Ekuitas','Pendapatan','HPP','Beban'] as $t): ?><option value="<?= $t ?>"><?= $t ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="form-group"><label class="form-label">Nama Akun *</label><input type="text" name="nama_akun" class="form-control" required></div>
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Saldo Normal</label><select name="saldo_normal" class="form-control"><option value="Debit">Debit</option><option value="Kredit">Kredit</option></select></div>
          <div class="form-group"><label class="form-label">Kategori Laporan</label><select name="kategori_laporan" class="form-control"><option value="Neraca">Neraca</option><option value="Laba Rugi">Laba Rugi</option></select></div>
          <div class="form-group"><label class="form-label">Saldo Awal (Rp)</label><input type="number" step="100" name="saldo_awal" class="form-control" value="0"></div>
        </div>
        <div class="form-group"><label><input type="checkbox" name="is_active" value="1" checked> Akun Aktif</label></div>
        <div style="text-align:right;"><button type="button" class="btn btn-neutral" onclick="closeModal('modalTambahAkun')">Batal</button> <button type="submit" class="btn btn-gold">Simpan Data</button></div>
      </form>
    </div>
  </div>
</div>

<?php if ($editRow): ?>
<div class="modal-backdrop open">
  <div class="modal-box">
    <div class="modal-header"><h3 class="card-title">Edit Akun: <?= e($editRow['kode_akun']) ?></h3><a href="<?= e(page_url('master/akun')) ?>" class="btn btn-neutral btn-sm">✕</a></div>
    <div class="modal-body">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$editRow['id'] ?>">
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Kode Akun *</label><input type="text" name="kode_akun" class="form-control" required value="<?= e($editRow['kode_akun']) ?>"></div>
          <div class="form-group"><label class="form-label">Tipe Akun *</label><select name="tipe_akun" class="form-control" required><?php foreach (['Aset','Liabilitas','Ekuitas','Pendapatan','HPP','Beban'] as $t): ?><option value="<?= $t ?>" <?= $editRow['tipe_akun'] === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="form-group"><label class="form-label">Nama Akun *</label><input type="text" name="nama_akun" class="form-control" required value="<?= e($editRow['nama_akun']) ?>"></div>
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Saldo Normal</label><select name="saldo_normal" class="form-control"><option value="Debit" <?= $editRow['saldo_normal'] === 'Debit' ? 'selected' : '' ?>>Debit</option><option value="Kredit" <?= $editRow['saldo_normal'] === 'Kredit' ? 'selected' : '' ?>>Kredit</option></select></div>
          <div class="form-group"><label class="form-label">Kategori Laporan</label><select name="kategori_laporan" class="form-control"><option value="Neraca" <?= $editRow['kategori_laporan'] === 'Neraca' ? 'selected' : '' ?>>Neraca</option><option value="Laba Rugi" <?= $editRow['kategori_laporan'] === 'Laba Rugi' ? 'selected' : '' ?>>Laba Rugi</option></select></div>
          <div class="form-group"><label class="form-label">Saldo Awal (Rp)</label><input type="number" step="100" name="saldo_awal" class="form-control" value="<?= e($editRow['saldo_awal']) ?>"></div>
        </div>
        <div class="form-group"><label><input type="checkbox" name="is_active" value="1" <?= !empty($editRow['is_active']) ? 'checked' : '' ?>> Akun Aktif</label></div>
        <div style="text-align:right;"><a href="<?= e(page_url('master/akun')) ?>" class="btn btn-neutral">Batal</a> <button type="submit" class="btn btn-gold">Simpan Perubahan</button></div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if ($detailRow): ?>
<div class="modal-backdrop open">
  <div class="modal-box">
    <div class="modal-header"><h3 class="card-title">Detail Akun Akuntansi</h3><a href="<?= e(page_url('master/akun')) ?>" class="btn btn-neutral btn-sm">✕</a></div>
    <div class="modal-body">
      <table class="table">
        <tr><th>Kode Akun</th><td class="font-mono"><?= e($detailRow['kode_akun']) ?></td></tr>
        <tr><th>Nama Akun</th><td><strong><?= e($detailRow['nama_akun']) ?></strong></td></tr>
        <tr><th>Tipe Akun</th><td><?= e($detailRow['tipe_akun']) ?></td></tr>
        <tr><th>Saldo Normal</th><td><?= e($detailRow['saldo_normal']) ?></td></tr>
        <tr><th>Kategori Laporan</th><td><?= e($detailRow['kategori_laporan']) ?></td></tr>
        <tr><th>Saldo Awal</th><td><?= rupiah($detailRow['saldo_awal']) ?></td></tr>
      </table>
      <div style="text-align:right;margin-top:12px;">
        <a href="<?= e(page_url('akuntansi/buku_besar', ['akun_id' => $detailRow['id']])) ?>" class="btn btn-outline btn-sm">Buka Buku Besar</a>
        <a href="<?= e(page_url('master/akun')) ?>" class="btn btn-gold btn-sm">Tutup</a>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
