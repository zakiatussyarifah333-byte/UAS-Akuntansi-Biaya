<?php
require_admin();
$pageTitle = 'Data Barang Emas';
$pageDesc = 'Kelola katalog produk perhiasan dan logam mulia beserta kadar, berat gram, harga, dan stok minimum.';
$breadcrumbs = [['label' => 'Dashboard', 'url' => page_url('dashboard')], ['label' => 'Master Data'], ['label' => 'Data Barang Emas']];
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            $kode = trim($_POST['kode_barang'] ?? '');
            $nama = trim($_POST['nama_barang'] ?? '');
            $katId = (int)($_POST['kategori_id'] ?? 0);
            $berat = (float)($_POST['berat_gram'] ?? 0);
            $kadar = trim($_POST['kadar'] ?? '');
            $hBeli = (float)($_POST['harga_beli_per_gram'] ?? 0);
            $hJual = (float)($_POST['harga_jual_per_gram'] ?? 0);
            $ongkos = (float)($_POST['ongkos_pembuatan'] ?? 0);
            $stok = max(0, (int)($_POST['stok'] ?? 0));
            $stokMin = max(0, (int)($_POST['stok_minimum'] ?? 2));
            $status = $_POST['status_barang'] ?? 'tersedia';

            if ($kode === '' || $nama === '' || $katId <= 0 || $berat <= 0) {
                throw new RuntimeException('Kode, nama barang, kategori, dan berat gram wajib diisi.');
            }

            $pdo->beginTransaction();
            $stmt = $pdo->prepare("
                INSERT INTO barang_emas (kode_barang, nama_barang, kategori_id, berat_gram, kadar, harga_beli_per_gram, harga_jual_per_gram, ongkos_pembuatan, stok, stok_minimum, status_barang)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$kode, $nama, $katId, $berat, $kadar, $hBeli, $hJual, $ongkos, $stok, $stokMin, $status]);
            $newId = (int)$pdo->lastInsertId();

            if ($stok > 0) {
                $unitCost = $berat * $hBeli;
                $totalVal = $stok * $unitCost;
                tambah_layer_persediaan($pdo, $newId, date('Y-m-d'), 'saldo_awal', null, $stok, $berat, $unitCost);
                $pdo->prepare("
                    INSERT INTO mutasi_persediaan (tanggal, barang_id, jenis_mutasi, referensi_no, qty_masuk, gram_masuk, nilai_masuk, saldo_qty, saldo_gram, saldo_nilai, keterangan)
                    VALUES (?, ?, 'saldo_awal', ?, ?, ?, ?, ?, ?, ?, ?)
                ")->execute([date('Y-m-d'), $newId, 'SA-' . $kode, $stok, $stok * $berat, $totalVal, $stok, $stok * $berat, $totalVal, 'Stok awal barang baru']);
            }
            $pdo->commit();
            set_flash('success', "Barang emas {$nama} berhasil ditambahkan.");
        } elseif ($action === 'update') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("
                UPDATE barang_emas SET
                  kode_barang = ?, nama_barang = ?, kategori_id = ?, berat_gram = ?, kadar = ?,
                  harga_beli_per_gram = ?, harga_jual_per_gram = ?, ongkos_pembuatan = ?,
                  stok = ?, stok_minimum = ?, status_barang = ?
                WHERE id = ?
            ");
            $stmt->execute([
                trim($_POST['kode_barang']),
                trim($_POST['nama_barang']),
                (int)$_POST['kategori_id'],
                (float)$_POST['berat_gram'],
                trim($_POST['kadar']),
                (float)$_POST['harga_beli_per_gram'],
                (float)$_POST['harga_jual_per_gram'],
                (float)$_POST['ongkos_pembuatan'],
                max(0, (int)$_POST['stok']),
                max(0, (int)$_POST['stok_minimum']),
                $_POST['status_barang'],
                $id,
            ]);
            set_flash('success', 'Data barang emas berhasil diperbarui.');
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare("DELETE FROM barang_emas WHERE id = ?")->execute([$id]);
            set_flash('success', 'Barang emas berhasil dihapus.');
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('error', 'Gagal memproses data barang: ' . $ex->getMessage());
    }
    redirect_to(page_url('master/barang'));
}

$q = trim($_GET['q'] ?? '');
$katFilter = (int)($_GET['kategori_id'] ?? 0);
$kadarFilter = trim($_GET['kadar'] ?? '');

$sql = "SELECT b.*, k.nama_kategori FROM barang_emas b JOIN kategori_emas k ON k.id = b.kategori_id WHERE 1=1";
$params = [];
if ($q !== '') {
    $sql .= " AND (b.kode_barang LIKE ? OR b.nama_barang LIKE ?)";
    $params[] = "%{$q}%";
    $params[] = "%{$q}%";
}
if ($katFilter > 0) {
    $sql .= " AND b.kategori_id = ?";
    $params[] = $katFilter;
}
if ($kadarFilter !== '') {
    $sql .= " AND b.kadar = ?";
    $params[] = $kadarFilter;
}
$sql .= " ORDER BY b.kode_barang ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

$kategoriList = $pdo->query("SELECT * FROM kategori_emas ORDER BY nama_kategori ASC")->fetchAll();
$kadarList = $pdo->query("SELECT DISTINCT kadar FROM barang_emas ORDER BY kadar ASC")->fetchAll(PDO::FETCH_COLUMN);
$editItem = null;
if (!empty($_GET['edit'])) {
    $es = $pdo->prepare("SELECT * FROM barang_emas WHERE id = ?");
    $es->execute([(int)$_GET['edit']]);
    $editItem = $es->fetch();
}
$detailItem = null;
if (!empty($_GET['detail'])) {
    $ds = $pdo->prepare("SELECT b.*, k.nama_kategori FROM barang_emas b JOIN kategori_emas k ON k.id = b.kategori_id WHERE b.id = ?");
    $ds->execute([(int)$_GET['detail']]);
    $detailItem = $ds->fetch();
}
$nextKode = generate_kode_master($pdo, 'barang_emas', 'kode_barang', 'EM');

require __DIR__ . '/../../includes/header.php';
?>

<div class="card">
  <div class="card-header">
    <h2 class="card-title">Daftar Barang Emas</h2>
    <button type="button" class="btn btn-gold" onclick="openModal('modalTambahBarang')">+ Tambah Barang Emas</button>
  </div>
  <div class="card-body">
    <form method="get" class="filter-bar">
      <input type="hidden" name="page" value="master/barang">
      <div>
        <label class="form-label">Pencarian</label>
        <input type="text" name="q" class="form-control" placeholder="Kode / nama barang..." value="<?= e($q) ?>">
      </div>
      <div>
        <label class="form-label">Kategori</label>
        <select name="kategori_id" class="form-control">
          <option value="0">Semua Kategori</option>
          <?php foreach ($kategoriList as $k): ?>
            <option value="<?= (int)$k['id'] ?>" <?= $katFilter === (int)$k['id'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="form-label">Kadar</label>
        <select name="kadar" class="form-control">
          <option value="">Semua Kadar</option>
          <?php foreach ($kadarList as $kd): ?>
            <option value="<?= e($kd) ?>" <?= $kadarFilter === $kd ? 'selected' : '' ?>><?= e($kd) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-outline">Filter</button>
      <a href="<?= e(page_url('master/barang')) ?>" class="btn btn-neutral">Reset</a>
    </form>

    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Kode</th>
            <th>Nama Barang</th>
            <th>Kategori</th>
            <th class="text-right">Berat</th>
            <th>Kadar</th>
            <th class="text-right">Beli/gr</th>
            <th class="text-right">Jual/gr</th>
            <th class="text-right">Ongkos</th>
            <th class="text-center">Stok</th>
            <th>Status</th>
            <th class="text-center">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($items)): ?>
            <tr><td colspan="11" class="text-center">Belum ada data barang emas.</td></tr>
          <?php else: foreach ($items as $row): ?>
            <tr>
              <td class="font-mono"><?= e($row['kode_barang']) ?></td>
              <td><strong><?= e($row['nama_barang']) ?></strong></td>
              <td><?= e($row['nama_kategori']) ?></td>
              <td class="text-right"><?= gram($row['berat_gram']) ?></td>
              <td><span class="badge badge-gold"><?= e($row['kadar']) ?></span></td>
              <td class="text-right"><?= rupiah($row['harga_beli_per_gram']) ?></td>
              <td class="text-right"><?= rupiah($row['harga_jual_per_gram']) ?></td>
              <td class="text-right"><?= rupiah($row['ongkos_pembuatan']) ?></td>
              <td class="text-center">
                <strong><?= (int)$row['stok'] ?></strong>
                <?php if ((int)$row['stok'] <= (int)$row['stok_minimum']): ?>
                  <div style="font-size:10.5px;color:var(--danger);">Min: <?= (int)$row['stok_minimum'] ?></div>
                <?php endif; ?>
              </td>
              <td>
                <span class="badge <?= $row['status_barang'] === 'tersedia' ? 'badge-success' : ($row['status_barang'] === 'habis' ? 'badge-warning' : 'badge-neutral') ?>">
                  <?= e(ucfirst($row['status_barang'])) ?>
                </span>
              </td>
              <td class="text-center">
                <a href="<?= e(page_url('master/barang', ['detail' => $row['id']])) ?>" class="btn btn-neutral btn-sm">Detail</a>
                <a href="<?= e(page_url('master/barang', ['edit' => $row['id']])) ?>" class="btn btn-outline btn-sm">Edit</a>
                <form method="post" style="display:inline;" onsubmit="return confirm('Hapus barang emas ini?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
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

<!-- Modal Tambah -->
<div class="modal-backdrop" id="modalTambahBarang">
  <div class="modal-box">
    <div class="modal-header">
      <h3 class="card-title">Tambah Barang Emas Baru</h3>
      <button type="button" class="btn btn-neutral btn-sm" onclick="closeModal('modalTambahBarang')">✕</button>
    </div>
    <div class="modal-body">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Kode Barang *</label>
            <input type="text" name="kode_barang" class="form-control" required value="<?= e($nextKode) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Kategori Emas *</label>
            <select name="kategori_id" class="form-control" required>
              <?php foreach ($kategoriList as $k): ?>
                <option value="<?= (int)$k['id'] ?>"><?= e($k['nama_kategori']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Nama Barang Emas *</label>
          <input type="text" name="nama_barang" class="form-control" required placeholder="Contoh: Cincin Berlian Solitaire 18K">
        </div>
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Berat Emas (gram) *</label>
            <input type="number" step="0.001" min="0.001" name="berat_gram" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">Kadar Emas *</label>
            <input type="text" name="kadar" class="form-control" required placeholder="24K (99.9%) / 22K (91.6%) / 18K (75.0%)">
          </div>
        </div>
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Harga Beli / Gram (Rp) *</label>
            <input type="number" step="100" min="0" name="harga_beli_per_gram" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">Harga Jual / Gram (Rp) *</label>
            <input type="number" step="100" min="0" name="harga_jual_per_gram" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">Ongkos Pembuatan (Rp)</label>
            <input type="number" step="100" min="0" name="ongkos_pembuatan" class="form-control" value="0">
          </div>
        </div>
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Stok Awal (Unit)</label>
            <input type="number" min="0" name="stok" class="form-control" value="0">
          </div>
          <div class="form-group">
            <label class="form-label">Stok Minimum</label>
            <input type="number" min="0" name="stok_minimum" class="form-control" value="2">
          </div>
          <div class="form-group">
            <label class="form-label">Status Barang</label>
            <select name="status_barang" class="form-control">
              <option value="tersedia">Tersedia</option>
              <option value="habis">Habis</option>
              <option value="nonaktif">Nonaktif</option>
            </select>
          </div>
        </div>
        <div style="text-align:right;margin-top:10px;">
          <button type="button" class="btn btn-neutral" onclick="closeModal('modalTambahBarang')">Batal</button>
          <button type="submit" class="btn btn-gold">Simpan Barang Emas</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php if ($editItem): ?>
<div class="modal-backdrop open" id="modalEditBarang">
  <div class="modal-box">
    <div class="modal-header">
      <h3 class="card-title">Edit Barang Emas: <?= e($editItem['kode_barang']) ?></h3>
      <a href="<?= e(page_url('master/barang')) ?>" class="btn btn-neutral btn-sm">✕</a>
    </div>
    <div class="modal-body">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" value="<?= (int)$editItem['id'] ?>">
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Kode Barang *</label>
            <input type="text" name="kode_barang" class="form-control" required value="<?= e($editItem['kode_barang']) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Kategori *</label>
            <select name="kategori_id" class="form-control" required>
              <?php foreach ($kategoriList as $k): ?>
                <option value="<?= (int)$k['id'] ?>" <?= (int)$editItem['kategori_id'] === (int)$k['id'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Nama Barang *</label>
          <input type="text" name="nama_barang" class="form-control" required value="<?= e($editItem['nama_barang']) ?>">
        </div>
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Berat (gram) *</label>
            <input type="number" step="0.001" name="berat_gram" class="form-control" required value="<?= e($editItem['berat_gram']) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Kadar *</label>
            <input type="text" name="kadar" class="form-control" required value="<?= e($editItem['kadar']) ?>">
          </div>
        </div>
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Harga Beli/gr *</label>
            <input type="number" step="100" name="harga_beli_per_gram" class="form-control" required value="<?= e($editItem['harga_beli_per_gram']) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Harga Jual/gr *</label>
            <input type="number" step="100" name="harga_jual_per_gram" class="form-control" required value="<?= e($editItem['harga_jual_per_gram']) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Ongkos Pembuatan</label>
            <input type="number" step="100" name="ongkos_pembuatan" class="form-control" value="<?= e($editItem['ongkos_pembuatan']) ?>">
          </div>
        </div>
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Stok</label>
            <input type="number" min="0" name="stok" class="form-control" value="<?= (int)$editItem['stok'] ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Stok Minimum</label>
            <input type="number" min="0" name="stok_minimum" class="form-control" value="<?= (int)$editItem['stok_minimum'] ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status_barang" class="form-control">
              <option value="tersedia" <?= $editItem['status_barang'] === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
              <option value="habis" <?= $editItem['status_barang'] === 'habis' ? 'selected' : '' ?>>Habis</option>
              <option value="nonaktif" <?= $editItem['status_barang'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
          </div>
        </div>
        <div style="text-align:right;margin-top:10px;">
          <a href="<?= e(page_url('master/barang')) ?>" class="btn btn-neutral">Batal</a>
          <button type="submit" class="btn btn-gold">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if ($detailItem): ?>
<div class="modal-backdrop open" id="modalDetailBarang">
  <div class="modal-box">
    <div class="modal-header">
      <h3 class="card-title">Detail Barang Emas: <?= e($detailItem['kode_barang']) ?></h3>
      <a href="<?= e(page_url('master/barang')) ?>" class="btn btn-neutral btn-sm">✕</a>
    </div>
    <div class="modal-body">
      <table class="table">
        <tr><th>Kode Barang</th><td class="font-mono"><?= e($detailItem['kode_barang']) ?></td></tr>
        <tr><th>Nama Barang</th><td><strong><?= e($detailItem['nama_barang']) ?></strong></td></tr>
        <tr><th>Kategori Emas</th><td><?= e($detailItem['nama_kategori']) ?></td></tr>
        <tr><th>Berat Emas</th><td><?= gram($detailItem['berat_gram']) ?></td></tr>
        <tr><th>Kadar Emas</th><td><span class="badge badge-gold"><?= e($detailItem['kadar']) ?></span></td></tr>
        <tr><th>Harga Beli / Gram</th><td><?= rupiah($detailItem['harga_beli_per_gram']) ?></td></tr>
        <tr><th>Harga Jual / Gram</th><td><?= rupiah($detailItem['harga_jual_per_gram']) ?></td></tr>
        <tr><th>Ongkos Pembuatan</th><td><?= rupiah($detailItem['ongkos_pembuatan']) ?></td></tr>
        <tr><th>Stok Tersedia</th><td><strong><?= (int)$detailItem['stok'] ?> unit</strong> (Minimum: <?= (int)$detailItem['stok_minimum'] ?> unit)</td></tr>
        <tr><th>Status Barang</th><td><?= e(ucfirst($detailItem['status_barang'])) ?></td></tr>
      </table>
      <div style="text-align:right;margin-top:14px;">
        <a href="<?= e(page_url('persediaan/kartu', ['barang_id' => $detailItem['id']])) ?>" class="btn btn-outline btn-sm">Lihat Kartu Persediaan</a>
        <a href="<?= e(page_url('master/barang')) ?>" class="btn btn-gold btn-sm">Tutup</a>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
