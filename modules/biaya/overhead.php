<?php
require_login();
$pageTitle = 'Biaya Overhead Lainnya';
$pageDesc = 'Catat biaya listrik, air, penyusutan peralatan, pemeliharaan, sewa, keamanan, dan overhead lainnya.';
$breadcrumbs = [['label' => 'Dashboard', 'url' => page_url('dashboard')], ['label' => 'Akuntansi Biaya'], ['label' => 'Biaya Overhead Lainnya']];
$pdo = db();

$kategoriMap = [
    'Biaya Listrik'              => '5401',
    'Biaya Air'                  => '5402',
    'Biaya Penyusutan Peralatan' => '5403',
    'Biaya Pemeliharaan'         => '5404',
    'Biaya Sewa'                 => '5405',
    'Biaya Keamanan'             => '5406',
    'Biaya Lainnya'              => '5407',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_admin()) {
    verify_csrf();
    try {
        $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
        $kategori = $_POST['kategori_overhead'] ?? 'Biaya Listrik';
        $jumlah = max(0, (float)($_POST['jumlah'] ?? 0));
        $klasifikasiId = !empty($_POST['klasifikasi_id']) ? (int)$_POST['klasifikasi_id'] : null;
        $metode = $_POST['metode_pembayaran'] ?? 'Transfer Bank';
        $ket = trim($_POST['keterangan'] ?? '');

        if (!isset($kategoriMap[$kategori]) || $jumlah <= 0) {
            throw new RuntimeException('Kategori overhead dan nominal biaya wajib valid.');
        }

        if ($kategori === 'Biaya Penyusutan Peralatan') {
            $metode = 'Non-Kas (Penyusutan)';
        }

        $kode = generate_kode_transaksi($pdo, 'biaya_overhead', 'kode_biaya', 'OVH', $tanggal);

        $pdo->beginTransaction();
        $pdo->prepare("
            INSERT INTO biaya_overhead (kode_biaya, tanggal, kategori_overhead, jumlah, klasifikasi_id, metode_pembayaran, keterangan, user_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ")->execute([$kode, $tanggal, $kategori, $jumlah, $klasifikasiId, $metode, $ket, current_user()['id']]);
        $id = (int)$pdo->lastInsertId();

        $akunBeban = get_akun_id_by_kode($pdo, $kategoriMap[$kategori]);
        $akunKredit = ($metode === 'Non-Kas (Penyusutan)')
            ? get_akun_id_by_kode($pdo, '1202')
            : get_akun_kas_bank_by_metode($pdo, $metode);

        buat_jurnal($pdo, [
            'tanggal'        => $tanggal,
            'jenis_jurnal'   => $metode === 'Non-Kas (Penyusutan)' ? 'umum' : 'pengeluaran_kas',
            'referensi_tipe' => 'biaya_overhead',
            'referensi_id'   => $id,
            'referensi_no'   => $kode,
            'keterangan'     => "{$kategori}: {$ket}",
            'user_id'        => current_user()['id'],
        ], [
            ['akun_id' => $akunBeban, 'debit' => $jumlah, 'kredit' => 0, 'keterangan_baris' => "{$kategori} {$kode}"],
            ['akun_id' => $akunKredit, 'debit' => 0, 'kredit' => $jumlah, 'keterangan_baris' => $metode === 'Non-Kas (Penyusutan)' ? 'Akumulasi Penyusutan Peralatan' : "Pembayaran {$metode} {$kode}"],
        ]);
        $pdo->commit();
        set_flash('success', "Biaya overhead {$kode} ({$kategori}) berhasil dicatat & dijurnal.");
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('error', 'Gagal mencatat biaya overhead: ' . $ex->getMessage());
    }
    redirect_to(page_url('biaya/overhead'));
}

$klasifikasi = $pdo->query("SELECT * FROM klasifikasi_biaya WHERE kelompok = 'Overhead Lainnya' ORDER BY kode_klasifikasi")->fetchAll();
$rows = $pdo->query("
    SELECT o.*, kb.nama_klasifikasi
    FROM biaya_overhead o
    LEFT JOIN klasifikasi_biaya kb ON kb.id = o.klasifikasi_id
    ORDER BY o.tanggal DESC, o.id DESC
")->fetchAll();
$totalSemua = array_sum(array_column($rows, 'jumlah'));

require __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <div class="card-header">
    <h2 class="card-title">Daftar Biaya Overhead Lainnya</h2>
    <div style="display:flex;gap:8px;align-items:center;">
      <span class="badge badge-gold">Total: <?= rupiah($totalSemua) ?></span>
      <?php if (is_admin()): ?>
        <button type="button" class="btn btn-gold" onclick="openModal('modalTambahOVH')">+ Catat Biaya Overhead</button>
      <?php endif; ?>
    </div>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>Kode</th><th>Tanggal</th><th>Kategori Overhead</th><th>Klasifikasi</th><th>Metode</th><th>Keterangan</th><th class="text-right">Jumlah</th></tr></thead>
        <tbody>
          <?php if (empty($rows)): ?>
            <tr><td colspan="7" class="text-center">Belum ada data biaya overhead.</td></tr>
          <?php else: foreach ($rows as $r): ?>
            <tr>
              <td class="font-mono"><?= e($r['kode_biaya']) ?></td>
              <td><?= e(tgl_indo($r['tanggal'])) ?></td>
              <td><strong><?= e($r['kategori_overhead']) ?></strong></td>
              <td><span class="badge badge-neutral"><?= e($r['nama_klasifikasi'] ?: '-') ?></span></td>
              <td><?= e($r['metode_pembayaran']) ?></td>
              <td><?= e($r['keterangan']) ?></td>
              <td class="text-right"><strong><?= rupiah($r['jumlah']) ?></strong></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
        <tfoot><tr><th colspan="6" class="text-right">Total Biaya Overhead Lainnya</th><th class="text-right"><?= rupiah($totalSemua) ?></th></tr></tfoot>
      </table>
    </div>
  </div>
</div>

<?php if (is_admin()): ?>
<div class="modal-backdrop" id="modalTambahOVH">
  <div class="modal-box" style="max-width:740px;">
    <div class="modal-header">
      <h3 class="card-title">Catat Biaya Overhead Lainnya Toko Emas</h3>
      <button type="button" class="btn btn-neutral btn-sm" onclick="closeModal('modalTambahOVH')">✕</button>
    </div>
    <div class="modal-body">
    <form method="post">
      <?= csrf_field() ?>
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Tanggal *</label>
          <input type="date" name="tanggal" class="form-control" required value="<?= date('Y-m-d') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Komponen Biaya Overhead *</label>
          <select name="kategori_overhead" id="ovhKat" class="form-control" required onchange="onPilihOvh()">
            <?php foreach (array_keys($kategoriMap) as $kat): ?>
              <option value="<?= e($kat) ?>"><?= e($kat) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Jumlah Biaya (Rp) *</label>
          <input type="number" step="1000" min="1" name="jumlah" class="form-control" required>
        </div>
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Klasifikasi Peran Usaha</label>
          <select name="klasifikasi_id" class="form-control">
            <?php foreach ($klasifikasi as $kl): ?>
              <option value="<?= (int)$kl['id'] ?>"><?= e($kl['nama_klasifikasi'] . ' (' . $kl['peran_usaha'] . ')') ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Metode Pembayaran / Pencatatan</label>
          <select name="metode_pembayaran" id="ovhMetode" class="form-control">
            <option value="Transfer Bank">Transfer Bank</option>
            <option value="Tunai">Tunai (Kas)</option>
            <option value="Non-Kas (Penyusutan)">Non-Kas (Akumulasi Penyusutan)</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Keterangan *</label>
          <input type="text" name="keterangan" class="form-control" required placeholder="Contoh: Tagihan listrik etalase / sewa gerai bulan ini">
        </div>
      </div>
      <div style="text-align:right;">
        <button type="button" class="btn btn-neutral" onclick="closeModal('modalTambahOVH')">Batal</button>
        <button type="submit" class="btn btn-gold">Simpan Biaya Overhead &amp; Jurnal</button>
      </div>
    </form>
    </div>
  </div>
</div>
<?php endif; ?>
<script>
function onPilihOvh() {
  const kat = document.getElementById('ovhKat').value;
  const met = document.getElementById('ovhMetode');
  if (kat === 'Biaya Penyusutan Peralatan') {
    met.value = 'Non-Kas (Penyusutan)';
  } else if (met.value === 'Non-Kas (Penyusutan)') {
    met.value = 'Transfer Bank';
  }
}
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
