<?php
require_login();
$pageTitle = 'Penerimaan dan Pengeluaran Kas';
$pageDesc = 'Catat arus kas masuk dan kas keluar non-penjualan seperti pelunasan utang supplier, setoran modal, atau transaksi kas lainnya.';
$breadcrumbs = [['label' => 'Dashboard', 'url' => page_url('dashboard')], ['label' => 'Transaksi'], ['label' => 'Penerimaan & Pengeluaran Kas']];
$pdo = db();
$batasApproval = (float)get_setting($pdo, 'batas_approval', '25000000');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_admin()) {
    verify_csrf();
    try {
        $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
        $jenis = $_POST['jenis'] === 'penerimaan' ? 'penerimaan' : 'pengeluaran';
        $akunKasId = (int)($_POST['akun_kas_id'] ?? 0);
        $akunLawanId = (int)($_POST['akun_lawan_id'] ?? 0);
        $jumlah = (float)($_POST['jumlah'] ?? 0);
        $pihak = trim($_POST['pihak_terkait'] ?? '');
        $ket = trim($_POST['keterangan'] ?? '');
        $ajukan = !empty($_POST['ajukan_approval']);

        if ($akunKasId <= 0 || $akunLawanId <= 0 || $akunKasId === $akunLawanId || $jumlah <= 0 || $ket === '') {
            throw new RuntimeException('Akun kas, akun lawan berbeda, nominal (>0), dan keterangan wajib diisi.');
        }

        $prefix = $jenis === 'penerimaan' ? 'KM' : 'KK';
        $noTx = generate_kode_transaksi($pdo, 'transaksi_kas', 'no_transaksi', $prefix, $tanggal);
        $status = ($ajukan || $jumlah >= $batasApproval) ? 'pending' : 'approved';

        $pdo->beginTransaction();
        $pdo->prepare("
            INSERT INTO transaksi_kas (no_transaksi, tanggal, jenis, akun_kas_id, akun_lawan_id, jumlah, pihak_terkait, keterangan, user_id, status_approval)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ")->execute([$noTx, $tanggal, $jenis, $akunKasId, $akunLawanId, $jumlah, $pihak, $ket, current_user()['id'], $status]);
        $kasId = (int)$pdo->lastInsertId();

        if ($status === 'approved') {
            eksekusi_transaksi_kas($pdo, $kasId, current_user()['id']);
            set_flash('success', "Transaksi kas {$noTx} berhasil disimpan dan dijurnal otomatis.");
        } else {
            set_flash('warning', "Transaksi kas {$noTx} menunggu persetujuan Pemilik.");
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('error', 'Gagal memproses transaksi kas: ' . $ex->getMessage());
    }
    redirect_to(page_url('transaksi/kas'));
}

$akunKasList = $pdo->query("SELECT * FROM akun_akuntansi WHERE kode_akun IN ('1101','1102') AND is_active = 1 ORDER BY kode_akun")->fetchAll();
$akunAll = $pdo->query("SELECT * FROM akun_akuntansi WHERE is_active = 1 ORDER BY kode_akun ASC")->fetchAll();
$riwayat = $pdo->query("
    SELECT tk.*, ak.nama_akun AS nama_kas, al.kode_akun AS kode_lawan, al.nama_akun AS nama_lawan
    FROM transaksi_kas tk
    JOIN akun_akuntansi ak ON ak.id = tk.akun_kas_id
    JOIN akun_akuntansi al ON al.id = tk.akun_lawan_id
    ORDER BY tk.tanggal DESC, tk.id DESC LIMIT 100
")->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <div class="card-header">
    <h2 class="card-title">Riwayat Pembayaran &amp; Penerimaan Kas</h2>
    <?php if (is_admin()): ?>
      <button type="button" class="btn btn-gold" onclick="openModal('modalTambahKas')">+ Tambah Transaksi Kas</button>
    <?php endif; ?>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>No. Transaksi</th><th>Tanggal</th><th>Jenis</th><th>Akun Kas/Bank</th><th>Akun Lawan</th><th>Keterangan</th><th class="text-right">Jumlah</th><th>Status</th></tr></thead>
        <tbody>
          <?php if (empty($riwayat)): ?>
            <tr><td colspan="8" class="text-center">Belum ada transaksi kas umum.</td></tr>
          <?php else: foreach ($riwayat as $r): ?>
            <tr>
              <td class="font-mono"><strong><?= e($r['no_transaksi']) ?></strong></td>
              <td><?= e(tgl_indo($r['tanggal'])) ?></td>
              <td><span class="badge <?= $r['jenis'] === 'penerimaan' ? 'badge-success' : 'badge-warning' ?>"><?= e(ucfirst($r['jenis'])) ?></span></td>
              <td><?= e($r['nama_kas']) ?></td>
              <td><?= e($r['kode_lawan'] . ' - ' . $r['nama_lawan']) ?></td>
              <td><?= e($r['keterangan']) ?></td>
              <td class="text-right"><strong><?= rupiah($r['jumlah']) ?></strong></td>
              <td><?= badge_approval($r['status_approval']) ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php if (is_admin()): ?>
<div class="modal-backdrop" id="modalTambahKas">
  <div class="modal-box" style="max-width:740px;">
    <div class="modal-header">
      <h3 class="card-title">Form Penerimaan &amp; Pengeluaran Kas / Bank</h3>
      <button type="button" class="btn btn-neutral btn-sm" onclick="closeModal('modalTambahKas')">✕</button>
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
          <label class="form-label">Jenis Transaksi Kas *</label>
          <select name="jenis" class="form-control" required>
            <option value="penerimaan">Penerimaan Kas (Kas Masuk)</option>
            <option value="pengeluaran">Pengeluaran Kas (Kas Keluar)</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Akun Kas / Bank *</label>
          <select name="akun_kas_id" class="form-control" required>
            <?php foreach ($akunKasList as $ak): ?>
              <option value="<?= (int)$ak['id'] ?>"><?= e($ak['kode_akun'] . ' - ' . $ak['nama_akun']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Akun Lawan (Sumber / Tujuan) *</label>
          <select name="akun_lawan_id" class="form-control" required>
            <?php foreach ($akunAll as $al): ?>
              <option value="<?= (int)$al['id'] ?>" <?= $al['kode_akun'] === '2101' ? 'selected' : '' ?>>
                <?= e($al['kode_akun'] . ' - ' . $al['nama_akun'] . ' (' . $al['tipe_akun'] . ')') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Nominal (Rp) *</label>
          <input type="number" name="jumlah" class="form-control" min="1" step="1000" required>
        </div>
        <div class="form-group">
          <label class="form-label">Pihak Terkait (Supplier / Pemilik / Pelanggan)</label>
          <input type="text" name="pihak_terkait" class="form-control" placeholder="Contoh: PT Hartadinata Abadi / Pemilik">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Keterangan *</label>
        <input type="text" name="keterangan" class="form-control" required placeholder="Contoh: Pelunasan utang supplier / Tambahan modal kerja">
      </div>
      <div style="display:flex;justify-content:space-between;align-items:center;">
        <label style="font-size:13px;"><input type="checkbox" name="ajukan_approval" value="1"> Ajukan persetujuan Pemilik</label>
        <div>
          <button type="button" class="btn btn-neutral" onclick="closeModal('modalTambahKas')">Batal</button>
          <button type="submit" class="btn btn-gold">Simpan &amp; Posting Jurnal Kas</button>
        </div>
      </div>
    </form>
    </div>
  </div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
