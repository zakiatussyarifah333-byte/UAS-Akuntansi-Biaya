<?php
require_login();
$pageTitle = 'Penyesuaian Klasifikasi Biaya Usaha Toko Emas';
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

// Rekap total biaya berdasarkan Peran Usaha (adaptasi Akuntansi Biaya ke konteks Perdagangan Toko Emas)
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
<div class="alert alert-info">
  <strong>Konteks Akuntansi Biaya Usaha Perdagangan Toko Emas:</strong> Dalam perusahaan dagang perhiasan emas, konsep biaya manufaktur (Bahan Penolong, TKL Tidak Langsung, Overhead) disesuaikan menjadi biaya penyiapan kemasan/sertifikasi, poles &amp; uji kadar, penjagaan keamanan brankas, dan utilitas showroom toko.
</div>

<div class="kpi-grid">
  <?php foreach ($rekapPeran as $rp): ?>
    <div class="kpi-card">
      <div class="kpi-label"><?= e($rp['peran_usaha']) ?></div>
      <div class="kpi-value"><?= rupiah($rp['total']) ?></div>
      <div class="kpi-sub">Akumulasi klasifikasi aktif</div>
    </div>
  <?php endforeach; ?>
</div>

<div class="grid-2">
  <?php if (is_admin()): ?>
  <div class="card">
    <div class="card-header"><h2 class="card-title"><?= $editRow ? 'Sesuaikan Klasifikasi Biaya' : 'Tambah Klasifikasi Biaya' ?></h2></div>
    <div class="card-body">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $editRow ? 'update' : 'create' ?>">
        <?php if ($editRow): ?><input type="hidden" name="id" value="<?= (int)$editRow['id'] ?>"><?php endif; ?>
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Kode Klasifikasi *</label>
            <input type="text" name="kode_klasifikasi" class="form-control" required <?= $editRow ? 'readonly' : '' ?> value="<?= e($editRow['kode_klasifikasi'] ?? 'KLS-NEW') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Kelompok Akuntansi Biaya *</label>
            <select name="kelompok" class="form-control" required>
              <?php foreach (['Bahan Penolong', 'Tenaga Kerja Tidak Langsung', 'Overhead Lainnya'] as $klp): ?>
                <option value="<?= $klp ?>" <?= ($editRow['kelompok'] ?? '') === $klp ? 'selected' : '' ?>><?= $klp ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Nama Klasifikasi *</label>
          <input type="text" name="nama_klasifikasi" class="form-control" required value="<?= e($editRow['nama_klasifikasi'] ?? '') ?>">
        </div>
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Peran pada Usaha Toko Emas *</label>
            <select name="peran_usaha" class="form-control" required>
              <?php foreach (['Biaya Penyiapan & Kemasan', 'Biaya Penunjang Operasional Toko', 'Biaya Penyusutan & Keamanan', 'Biaya Administrasi Umum'] as $pr): ?>
                <option value="<?= $pr ?>" <?= ($editRow['peran_usaha'] ?? '') === $pr ? 'selected' : '' ?>><?= $pr ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Mapping Akun Beban *</label>
            <select name="akun_id" class="form-control" required>
              <?php foreach ($akunBeban as $ab): ?>
                <option value="<?= (int)$ab['id'] ?>" <?= (int)($editRow['akun_id'] ?? 0) === (int)$ab['id'] ? 'selected' : '' ?>>
                  <?= e($ab['kode_akun'] . ' - ' . $ab['nama_akun']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Keterangan Penyesuaian</label>
          <textarea name="keterangan" class="form-control" rows="2"><?= e($editRow['keterangan'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-gold"><?= $editRow ? 'Simpan Penyesuaian' : '+ Tambah Klasifikasi' ?></button>
        <?php if ($editRow): ?><a href="<?= e(page_url('biaya/klasifikasi')) ?>" class="btn btn-neutral">Batal</a><?php endif; ?>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <div class="card" <?= !is_admin() ? 'style="grid-column:1 / -1;"' : '' ?>>
    <div class="card-header"><h2 class="card-title">Daftar Klasifikasi Biaya Toko Emas KIA</h2></div>
    <div class="card-body" style="padding:0;">
      <div class="table-responsive">
        <table class="table">
          <thead><tr><th>Kode</th><th>Nama Klasifikasi</th><th>Kelompok</th><th>Peran Usaha</th><th>Akun</th><?php if (is_admin()): ?><th class="text-center">Aksi</th><?php endif; ?></tr></thead>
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
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
