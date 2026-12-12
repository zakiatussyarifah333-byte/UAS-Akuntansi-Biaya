<?php
require_login();
$pageTitle = 'Biaya Bahan Penolong';
$pageDesc = 'Catat dan pantau pengeluaran bahan penunjang perhiasan seperti kotak beludru, cairan poles, sertifikat kadar, dan segel.';
$breadcrumbs = [['label' => 'Dashboard', 'url' => page_url('dashboard')], ['label' => 'Akuntansi Biaya'], ['label' => 'Biaya Bahan Penolong']];
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_admin()) {
    verify_csrf();
    try {
        $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
        $nama = trim($_POST['nama_bahan'] ?? '');
        $jumlah = max(0.01, (float)($_POST['jumlah'] ?? 0));
        $satuan = trim($_POST['satuan'] ?? 'pcs');
        $hargaSatuan = max(0, (float)($_POST['harga_satuan'] ?? 0));
        $totalBiaya = round($jumlah * $hargaSatuan, 2);
        $klasifikasiId = !empty($_POST['klasifikasi_id']) ? (int)$_POST['klasifikasi_id'] : null;
        $metode = $_POST['metode_pembayaran'] ?? 'Tunai';
        $ket = trim($_POST['keterangan'] ?? '');

        if ($nama === '' || $totalBiaya <= 0) {
            throw new RuntimeException('Nama bahan, jumlah, dan harga satuan wajib diisi.');
        }

        $kode = generate_kode_transaksi($pdo, 'biaya_bahan_penolong', 'kode_biaya', 'BP', $tanggal);

        $pdo->beginTransaction();
        $pdo->prepare("
            INSERT INTO biaya_bahan_penolong (kode_biaya, tanggal, nama_bahan, jumlah, satuan, harga_satuan, total_biaya, klasifikasi_id, metode_pembayaran, keterangan, user_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ")->execute([$kode, $tanggal, $nama, $jumlah, $satuan, $hargaSatuan, $totalBiaya, $klasifikasiId, $metode, $ket, current_user()['id']]);
        $id = (int)$pdo->lastInsertId();

        $akunBiaya = get_akun_id_by_kode($pdo, '5201');
        if ($klasifikasiId) {
            $kStmt = $pdo->prepare("SELECT akun_id FROM klasifikasi_biaya WHERE id = ?");
            $kStmt->execute([$klasifikasiId]);
            if ($aid = $kStmt->fetchColumn()) {
                $akunBiaya = (int)$aid;
            }
        }
        $akunKas = get_akun_kas_bank_by_metode($pdo, $metode);

        buat_jurnal($pdo, [
            'tanggal'        => $tanggal,
            'jenis_jurnal'   => 'pengeluaran_kas',
            'referensi_tipe' => 'biaya_bahan_penolong',
            'referensi_id'   => $id,
            'referensi_no'   => $kode,
            'keterangan'     => "Biaya Bahan Penolong: {$nama}",
            'user_id'        => current_user()['id'],
        ], [
            ['akun_id' => $akunBiaya, 'debit' => $totalBiaya, 'kredit' => 0, 'keterangan_baris' => "{$nama} ({$jumlah} {$satuan})"],
            ['akun_id' => $akunKas, 'debit' => 0, 'kredit' => $totalBiaya, 'keterangan_baris' => "Pembayaran {$metode} {$kode}"],
        ]);

        $pdo->commit();
        set_flash('success', "Biaya bahan penolong {$kode} berhasil dicatat & dijurnal otomatis.");
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('error', 'Gagal mencatat biaya bahan penolong: ' . $ex->getMessage());
    }
    redirect_to(page_url('biaya/bahan_penolong'));
}

$klasifikasi = $pdo->query("SELECT * FROM klasifikasi_biaya WHERE kelompok = 'Bahan Penolong' ORDER BY kode_klasifikasi")->fetchAll();
$rows = $pdo->query("
    SELECT bp.*, kb.nama_klasifikasi
    FROM biaya_bahan_penolong bp
    LEFT JOIN klasifikasi_biaya kb ON kb.id = bp.klasifikasi_id
    ORDER BY bp.tanggal DESC, bp.id DESC
")->fetchAll();
$totalSemua = array_sum(array_column($rows, 'total_biaya'));

require __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <div class="card-header">
    <h2 class="card-title">Daftar Biaya Bahan Penolong</h2>
    <div style="display:flex;gap:8px;align-items:center;">
      <span class="badge badge-gold">Total: <?= rupiah($totalSemua) ?></span>
      <?php if (is_admin()): ?>
        <button type="button" class="btn btn-gold" onclick="openModal('modalTambahBP')">+ Tambah Biaya Bahan Penolong</button>
      <?php endif; ?>
    </div>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>Kode</th><th>Tanggal</th><th>Nama Bahan</th><th>Klasifikasi</th><th class="text-right">Jumlah</th><th class="text-right">Harga Satuan</th><th class="text-right">Total Biaya</th><th>Keterangan</th></tr></thead>
        <tbody>
          <?php if (empty($rows)): ?>
            <tr><td colspan="8" class="text-center">Belum ada biaya bahan penolong.</td></tr>
          <?php else: foreach ($rows as $r): ?>
            <tr>
              <td class="font-mono"><?= e($r['kode_biaya']) ?></td>
              <td><?= e(tgl_indo($r['tanggal'])) ?></td>
              <td><strong><?= e($r['nama_bahan']) ?></strong></td>
              <td><span class="badge badge-neutral"><?= e($r['nama_klasifikasi'] ?: 'Bahan Penolong') ?></span></td>
              <td class="text-right"><?= number_format((float)$r['jumlah'], 2, ',', '.') . ' ' . e($r['satuan']) ?></td>
              <td class="text-right"><?= rupiah($r['harga_satuan']) ?></td>
              <td class="text-right"><strong><?= rupiah($r['total_biaya']) ?></strong></td>
              <td><?= e($r['keterangan']) ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
        <tfoot><tr><th colspan="6" class="text-right">Total Biaya Bahan Penolong</th><th class="text-right"><?= rupiah($totalSemua) ?></th><th></th></tr></tfoot>
      </table>
    </div>
  </div>
</div>

<?php if (is_admin()): ?>
<div class="modal-backdrop" id="modalTambahBP">
  <div class="modal-box" style="max-width:740px;">
    <div class="modal-header">
      <h3 class="card-title">Catat Biaya Bahan Penolong Toko Emas</h3>
      <button type="button" class="btn btn-neutral btn-sm" onclick="closeModal('modalTambahBP')">✕</button>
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
          <label class="form-label">Nama Bahan Penolong *</label>
          <input type="text" name="nama_bahan" class="form-control" required placeholder="Kotak beludru, cairan poles, sertifikat kadar, segel...">
        </div>
        <div class="form-group">
          <label class="form-label">Klasifikasi Biaya</label>
          <select name="klasifikasi_id" class="form-control">
            <?php foreach ($klasifikasi as $kl): ?>
              <option value="<?= (int)$kl['id'] ?>"><?= e($kl['nama_klasifikasi'] . ' (' . $kl['peran_usaha'] . ')') ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Jumlah *</label>
          <input type="number" step="0.01" min="0.01" name="jumlah" id="bpJml" class="form-control" value="1" oninput="hitungBP()">
        </div>
        <div class="form-group">
          <label class="form-label">Satuan</label>
          <input type="text" name="satuan" class="form-control" value="pcs" placeholder="pcs / botol / pack">
        </div>
        <div class="form-group">
          <label class="form-label">Harga Satuan (Rp) *</label>
          <input type="number" step="100" min="0" name="harga_satuan" id="bpHarga" class="form-control" value="0" oninput="hitungBP()">
        </div>
        <div class="form-group">
          <label class="form-label">Metode Pembayaran</label>
          <select name="metode_pembayaran" class="form-control">
            <option value="Tunai">Tunai (Kas)</option>
            <option value="Transfer Bank">Transfer Bank</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Keterangan</label>
        <input type="text" name="keterangan" class="form-control" placeholder="Keterangan penggunaan bahan penolong...">
      </div>
      <div style="display:flex;justify-content:space-between;align-items:center;">
        <div><span style="font-size:12px;color:var(--ink-muted);">Total Biaya:</span> <strong id="lblTotalBP" style="font-size:18px;color:var(--gold-700);">Rp 0</strong></div>
        <div>
          <button type="button" class="btn btn-neutral" onclick="closeModal('modalTambahBP')">Batal</button>
          <button type="submit" class="btn btn-gold">Simpan &amp; Jurnal Otomatis</button>
        </div>
      </div>
    </form>
    </div>
  </div>
</div>
<?php endif; ?>
<script>
function hitungBP() {
  const j = parseFloat(document.getElementById('bpJml').value || 0);
  const h = parseFloat(document.getElementById('bpHarga').value || 0);
  document.getElementById('lblTotalBP').innerText = formatRupiah(j * h);
}
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
