<?php
require_login();
$pageTitle = 'Rekapitulasi Biaya & Klasifikasi';
$pageDesc = 'Rekapitulasi seluruh biaya bahan penolong, tenaga kerja tidak langsung, overhead, serta penyesuaian klasifikasi biaya toko emas.';
$breadcrumbs = [['label' => 'Dashboard', 'url' => page_url('dashboard')], ['label' => 'Akuntansi Biaya'], ['label' => 'Rekapitulasi Biaya']];
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_admin()) {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            $pdo->prepare("
                INSERT INTO klasifikasi_biaya (kode_klasifikasi, nama_klasifikasi, kelompok, peran_usaha, akun_id, keterangan)
                VALUES (?, ?, ?, ?, ?, ?)
            ")->execute([
                trim($_POST['kode_klasifikasi']),
                trim($_POST['nama_klasifikasi']),
                $_POST['kelompok'],
                $_POST['peran_usaha'],
                (int)$_POST['akun_id'],
                trim($_POST['keterangan'] ?? ''),
            ]);
            set_flash('success', 'Klasifikasi biaya berhasil ditambahkan.');
        } elseif ($action === 'update') {
            $pdo->prepare("
                UPDATE klasifikasi_biaya SET nama_klasifikasi = ?, kelompok = ?, peran_usaha = ?, akun_id = ?, keterangan = ?
                WHERE id = ?
            ")->execute([
                trim($_POST['nama_klasifikasi']),
                $_POST['kelompok'],
                $_POST['peran_usaha'],
                (int)$_POST['akun_id'],
                trim($_POST['keterangan'] ?? ''),
                (int)$_POST['id'],
            ]);
            set_flash('success', 'Penyesuaian klasifikasi biaya berhasil disimpan.');
        } elseif ($action === 'delete') {
            $pdo->prepare("DELETE FROM klasifikasi_biaya WHERE id = ?")->execute([(int)$_POST['id']]);
            set_flash('success', 'Klasifikasi biaya berhasil dihapus.');
        }
    } catch (Throwable $ex) {
        set_flash('error', 'Gagal memproses klasifikasi biaya: ' . $ex->getMessage());
    }
    redirect_to(page_url('biaya/klasifikasi'));
}

$akunBeban = $pdo->query("SELECT * FROM akun_akuntansi WHERE tipe_akun = 'Beban' AND is_active = 1 ORDER BY kode_akun")->fetchAll();
$klasifikasiList = $pdo->query("
    SELECT kb.*, a.kode_akun, a.nama_akun
    FROM klasifikasi_biaya kb
    JOIN akun_akuntansi a ON a.id = kb.akun_id
    ORDER BY kb.kelompok, kb.kode_klasifikasi
")->fetchAll();

$totBP = (float)$pdo->query("SELECT COALESCE(SUM(total_biaya),0) FROM biaya_bahan_penolong")->fetchColumn();
$totTKL = (float)$pdo->query("SELECT COALESCE(SUM(total_biaya),0) FROM biaya_tenaga_kerja")->fetchColumn();
$totOVH = (float)$pdo->query("SELECT COALESCE(SUM(jumlah),0) FROM biaya_overhead")->fetchColumn();
$totSemua = $totBP + $totTKL + $totOVH;

$rekapPeran = $pdo->query("
    SELECT peran_usaha, COALESCE(SUM(nilai), 0) AS total FROM (
        SELECT COALESCE(kb.peran_usaha, 'Biaya Penyiapan & Kemasan') AS peran_usaha, bp.total_biaya AS nilai
        FROM biaya_bahan_penolong bp LEFT JOIN klasifikasi_biaya kb ON kb.id = bp.klasifikasi_id
        UNION ALL
        SELECT COALESCE(kb.peran_usaha, 'Biaya Penunjang Operasional Toko') AS peran_usaha, tkl.total_biaya AS nilai
        FROM biaya_tenaga_kerja tkl LEFT JOIN klasifikasi_biaya kb ON kb.id = tkl.klasifikasi_id
        UNION ALL
        SELECT COALESCE(kb.peran_usaha, 'Biaya Penyusutan & Keamanan') AS peran_usaha, ov.jumlah AS nilai
        FROM biaya_overhead ov LEFT JOIN klasifikasi_biaya kb ON kb.id = ov.klasifikasi_id
    ) x
    GROUP BY peran_usaha
")->fetchAll();

$editRow = null;
if (!empty($_GET['edit'])) {
    $es = $pdo->prepare("SELECT * FROM klasifikasi_biaya WHERE id = ?");
    $es->execute([(int)$_GET['edit']]);
    $editRow = $es->fetch();
}

require __DIR__ . '/../../includes/header.php';
?>

<div class="kpi-grid">
  <div class="kpi-card"><div class="kpi-label">Biaya Bahan Penolong</div><div class="kpi-value"><?= rupiah($totBP) ?></div><div class="kpi-sub">Kemasan, poles &amp; uji kadar</div></div>
  <div class="kpi-card"><div class="kpi-label">Biaya TKL Tidak Langsung</div><div class="kpi-value"><?= rupiah($totTKL) ?></div><div class="kpi-sub">Gaji &amp; tunjangan staf penunjang</div></div>
  <div class="kpi-card"><div class="kpi-label">Biaya Overhead Lainnya</div><div class="kpi-value"><?= rupiah($totOVH) ?></div><div class="kpi-sub">Listrik, air, penyusutan, keamanan</div></div>
  <div class="kpi-card"><div class="kpi-label">Total Akuntansi Biaya</div><div class="kpi-value" style="color:var(--gold-700);"><?= rupiah($totSemua) ?></div><div class="kpi-sub">Keseluruhan komponen biaya</div></div>
</div>

<div class="card">
  <div class="card-header"><h2 class="card-title">Rekapitulasi Menurut Peran Usaha Toko Emas</h2></div>
  <div class="card-body" style="padding:0;">
    <table class="table">
      <thead><tr><th>Peran Usaha Perdagangan Toko Emas</th><th class="text-right">Total Biaya</th><th class="text-right">Porsi (%)</th></tr></thead>
      <tbody>
        <?php foreach ($rekapPeran as $rp): $pct = $totSemua > 0 ? ($rp['total'] / $totSemua) * 100 : 0; ?>
          <tr>
            <td><strong><?= e($rp['peran_usaha']) ?></strong></td>
            <td class="text-right"><strong><?= rupiah($rp['total']) ?></strong></td>
            <td class="text-right"><?= number_format($pct, 1, ',', '.') ?>%</td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h2 class="card-title">Penyesuaian Klasifikasi Biaya Usaha Toko Emas</h2>
    <?php if (is_admin()): ?>
      <button type="button" class="btn btn-gold" onclick="openModal('modalTambahKlasifikasi')">+ Tambah Klasifikasi</button>
    <?php endif; ?>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>Kode</th><th>Nama Klasifikasi</th><th>Kelompok</th><th>Peran Usaha</th><th>Akun Beban</th><?php if (is_admin()): ?><th class="text-center">Aksi</th><?php endif; ?></tr></thead>
        <tbody>
          <?php foreach ($klasifikasiList as $k): ?>
            <tr>
              <td class="font-mono"><?= e($k['kode_klasifikasi']) ?></td>
              <td><strong><?= e($k['nama_klasifikasi']) ?></strong><div style="font-size:12px;color:var(--ink-muted);"><?= e($k['keterangan']) ?></div></td>
              <td><span class="badge badge-gold"><?= e($k['kelompok']) ?></span></td>
              <td><?= e($k['peran_usaha']) ?></td>
              <td class="font-mono"><?= e($k['kode_akun'] . ' - ' . $k['nama_akun']) ?></td>
              <?php if (is_admin()): ?>
              <td class="text-center">
                <a href="<?= e(page_url('biaya/klasifikasi', ['edit' => $k['id']])) ?>" class="btn btn-outline btn-sm">Sesuaikan</a>
                <form method="post" style="display:inline;" onsubmit="return confirm('Hapus klasifikasi ini?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
                  <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                </form>
              </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php if (is_admin()): ?>
<div class="modal-backdrop" id="modalTambahKlasifikasi">
  <div class="modal-box">
    <div class="modal-header"><h3 class="card-title">Tambah Klasifikasi Biaya</h3><button type="button" class="btn btn-neutral btn-sm" onclick="closeModal('modalTambahKlasifikasi')">✕</button></div>
    <div class="modal-body">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Kode Klasifikasi *</label><input type="text" name="kode_klasifikasi" class="form-control" required value="KLS-NEW"></div>
          <div class="form-group"><label class="form-label">Kelompok Akuntansi Biaya *</label><select name="kelompok" class="form-control" required><?php foreach (['Bahan Penolong','Tenaga Kerja Tidak Langsung','Overhead Lainnya'] as $klp): ?><option value="<?= $klp ?>"><?= $klp ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="form-group"><label class="form-label">Nama Klasifikasi *</label><input type="text" name="nama_klasifikasi" class="form-control" required></div>
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Peran Usaha Toko Emas *</label><select name="peran_usaha" class="form-control" required><?php foreach (['Biaya Penyiapan & Kemasan','Biaya Penunjang Operasional Toko','Biaya Penyusutan & Keamanan','Biaya Administrasi Umum'] as $pr): ?><option value="<?= $pr ?>"><?= $pr ?></option><?php endforeach; ?></select></div>
          <div class="form-group"><label class="form-label">Mapping Akun Beban *</label><select name="akun_id" class="form-control" required><?php foreach ($akunBeban as $ab): ?><option value="<?= (int)$ab['id'] ?>"><?= e($ab['kode_akun'] . ' - ' . $ab['nama_akun']) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="form-group"><label class="form-label">Keterangan</label><textarea name="keterangan" class="form-control" rows="2"></textarea></div>
        <div style="text-align:right;"><button type="button" class="btn btn-neutral" onclick="closeModal('modalTambahKlasifikasi')">Batal</button> <button type="submit" class="btn btn-gold">Simpan Klasifikasi</button></div>
      </form>
    </div>
  </div>
</div>

<?php if ($editRow): ?>
<div class="modal-backdrop open">
  <div class="modal-box">
    <div class="modal-header"><h3 class="card-title">Sesuaikan Klasifikasi: <?= e($editRow['kode_klasifikasi']) ?></h3><a href="<?= e(page_url('biaya/klasifikasi')) ?>" class="btn btn-neutral btn-sm">✕</a></div>
    <div class="modal-body">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$editRow['id'] ?>">
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Kode Klasifikasi</label><input type="text" class="form-control" readonly value="<?= e($editRow['kode_klasifikasi']) ?>"></div>
          <div class="form-group"><label class="form-label">Kelompok Akuntansi Biaya *</label><select name="kelompok" class="form-control" required><?php foreach (['Bahan Penolong','Tenaga Kerja Tidak Langsung','Overhead Lainnya'] as $klp): ?><option value="<?= $klp ?>" <?= $editRow['kelompok'] === $klp ? 'selected' : '' ?>><?= $klp ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="form-group"><label class="form-label">Nama Klasifikasi *</label><input type="text" name="nama_klasifikasi" class="form-control" required value="<?= e($editRow['nama_klasifikasi']) ?>"></div>
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Peran Usaha Toko Emas *</label><select name="peran_usaha" class="form-control" required><?php foreach (['Biaya Penyiapan & Kemasan','Biaya Penunjang Operasional Toko','Biaya Penyusutan & Keamanan','Biaya Administrasi Umum'] as $pr): ?><option value="<?= $pr ?>" <?= $editRow['peran_usaha'] === $pr ? 'selected' : '' ?>><?= $pr ?></option><?php endforeach; ?></select></div>
          <div class="form-group"><label class="form-label">Mapping Akun Beban *</label><select name="akun_id" class="form-control" required><?php foreach ($akunBeban as $ab): ?><option value="<?= (int)$ab['id'] ?>" <?= (int)$editRow['akun_id'] === (int)$ab['id'] ? 'selected' : '' ?>><?= e($ab['kode_akun'] . ' - ' . $ab['nama_akun']) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="form-group"><label class="form-label">Keterangan</label><textarea name="keterangan" class="form-control" rows="2"><?= e($editRow['keterangan']) ?></textarea></div>
        <div style="text-align:right;"><a href="<?= e(page_url('biaya/klasifikasi')) ?>" class="btn btn-neutral">Batal</a> <button type="submit" class="btn btn-gold">Simpan Penyesuaian</button></div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
