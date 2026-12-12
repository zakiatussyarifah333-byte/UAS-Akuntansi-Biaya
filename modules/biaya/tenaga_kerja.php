<?php
require_login();
$pageTitle = 'Biaya Tenaga Kerja Tidak Langsung';
$pageDesc = 'Catat gaji pokok dan tunjangan staf penunjang toko emas per periode beserta penjurnalan otomatis.';
$breadcrumbs = [['label' => 'Dashboard', 'url' => page_url('dashboard')], ['label' => 'Akuntansi Biaya'], ['label' => 'Biaya TKL Tidak Langsung']];
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_admin()) {
    verify_csrf();
    try {
        $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
        $karyawanId = (int)($_POST['karyawan_id'] ?? 0);
        $periodeBulan = (int)($_POST['periode_bulan'] ?? date('n'));
        $periodeTahun = (int)($_POST['periode_tahun'] ?? date('Y'));
        $gajiPokok = max(0, (float)($_POST['gaji_pokok'] ?? 0));
        $tunjangan = max(0, (float)($_POST['tunjangan'] ?? 0));
        $totalBiaya = round($gajiPokok + $tunjangan, 2);
        $klasifikasiId = !empty($_POST['klasifikasi_id']) ? (int)$_POST['klasifikasi_id'] : null;
        $metode = $_POST['metode_pembayaran'] ?? 'Transfer Bank';
        $ket = trim($_POST['keterangan'] ?? '');

        $kStmt = $pdo->prepare("SELECT * FROM karyawan WHERE id = ?");
        $kStmt->execute([$karyawanId]);
        $kar = $kStmt->fetch();
        if (!$kar || $totalBiaya <= 0) {
            throw new RuntimeException('Karyawan dan nominal gaji/tunjangan wajib valid.');
        }

        $kode = generate_kode_transaksi($pdo, 'biaya_tenaga_kerja', 'kode_biaya', 'TKL', $tanggal);
        $pdo->beginTransaction();
        $pdo->prepare("
            INSERT INTO biaya_tenaga_kerja (kode_biaya, tanggal, karyawan_id, nama_karyawan, jabatan, periode_bulan, periode_tahun, gaji_pokok, tunjangan, total_biaya, klasifikasi_id, metode_pembayaran, keterangan, user_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ")->execute([$kode, $tanggal, $karyawanId, $kar['nama_karyawan'], $kar['jabatan'], $periodeBulan, $periodeTahun, $gajiPokok, $tunjangan, $totalBiaya, $klasifikasiId, $metode, $ket, current_user()['id']]);
        $id = (int)$pdo->lastInsertId();

        $akunBiaya = get_akun_id_by_kode($pdo, '5301');
        if ($klasifikasiId) {
            $ks = $pdo->prepare("SELECT akun_id FROM klasifikasi_biaya WHERE id = ?");
            $ks->execute([$klasifikasiId]);
            if ($aid = $ks->fetchColumn()) $akunBiaya = (int)$aid;
        }
        $akunKas = get_akun_kas_bank_by_metode($pdo, $metode);

        $lblPeriode = nama_bulan($periodeBulan) . ' ' . $periodeTahun;
        buat_jurnal($pdo, [
            'tanggal'        => $tanggal,
            'jenis_jurnal'   => 'pengeluaran_kas',
            'referensi_tipe' => 'biaya_tenaga_kerja',
            'referensi_id'   => $id,
            'referensi_no'   => $kode,
            'keterangan'     => "Biaya TKL Tidak Langsung: {$kar['nama_karyawan']} ({$lblPeriode})",
            'user_id'        => current_user()['id'],
        ], [
            ['akun_id' => $akunBiaya, 'debit' => $totalBiaya, 'kredit' => 0, 'keterangan_baris' => "Gaji & Tunjangan {$kar['nama_karyawan']} - {$lblPeriode}"],
            ['akun_id' => $akunKas, 'debit' => 0, 'kredit' => $totalBiaya, 'keterangan_baris' => "Pembayaran {$metode} {$kode}"],
        ]);
        $pdo->commit();
        set_flash('success', "Biaya TKL Tidak Langsung {$kode} berhasil disimpan & dijurnal.");
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('error', 'Gagal menyimpan biaya TKL: ' . $ex->getMessage());
    }
    redirect_to(page_url('biaya/tenaga_kerja'));
}

$karyawanList = $pdo->query("SELECT * FROM karyawan WHERE status = 'aktif' ORDER BY nama_karyawan ASC")->fetchAll();
$klasifikasi = $pdo->query("SELECT * FROM klasifikasi_biaya WHERE kelompok = 'Tenaga Kerja Tidak Langsung' ORDER BY kode_klasifikasi")->fetchAll();
$rows = $pdo->query("SELECT * FROM biaya_tenaga_kerja ORDER BY tanggal DESC, id DESC")->fetchAll();
$totalSemua = array_sum(array_column($rows, 'total_biaya'));

require __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <div class="card-header">
    <h2 class="card-title">Daftar Biaya Tenaga Kerja Tidak Langsung</h2>
    <div style="display:flex;gap:8px;align-items:center;">
      <span class="badge badge-gold">Total: <?= rupiah($totalSemua) ?></span>
      <?php if (is_admin()): ?>
        <button type="button" class="btn btn-gold" onclick="openModal('modalTambahTKL')">+ Catat Biaya TKL</button>
      <?php endif; ?>
    </div>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>Kode</th><th>Tanggal</th><th>Nama Karyawan</th><th>Jabatan</th><th>Periode</th><th class="text-right">Gaji Pokok</th><th class="text-right">Tunjangan</th><th class="text-right">Total Biaya</th></tr></thead>
        <tbody>
          <?php if (empty($rows)): ?>
            <tr><td colspan="8" class="text-center">Belum ada catatan biaya tenaga kerja tidak langsung.</td></tr>
          <?php else: foreach ($rows as $r): ?>
            <tr>
              <td class="font-mono"><?= e($r['kode_biaya']) ?></td>
              <td><?= e(tgl_indo($r['tanggal'])) ?></td>
              <td><strong><?= e($r['nama_karyawan']) ?></strong></td>
              <td><?= e($r['jabatan']) ?></td>
              <td><?= e(nama_bulan((int)$r['periode_bulan']) . ' ' . $r['periode_tahun']) ?></td>
              <td class="text-right"><?= rupiah($r['gaji_pokok']) ?></td>
              <td class="text-right"><?= rupiah($r['tunjangan']) ?></td>
              <td class="text-right"><strong><?= rupiah($r['total_biaya']) ?></strong></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
        <tfoot><tr><th colspan="7" class="text-right">Total Biaya TKL Tidak Langsung</th><th class="text-right"><?= rupiah($totalSemua) ?></th></tr></tfoot>
      </table>
    </div>
  </div>
</div>

<?php if (is_admin()): ?>
<div class="modal-backdrop" id="modalTambahTKL">
  <div class="modal-box" style="max-width:740px;">
    <div class="modal-header">
      <h3 class="card-title">Catat Biaya Tenaga Kerja Tidak Langsung</h3>
      <button type="button" class="btn btn-neutral btn-sm" onclick="closeModal('modalTambahTKL')">✕</button>
    </div>
    <div class="modal-body">
    <form method="post">
      <?= csrf_field() ?>
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Tanggal Pembayaran *</label>
          <input type="date" name="tanggal" class="form-control" required value="<?= date('Y-m-d') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Karyawan *</label>
          <select name="karyawan_id" id="tklKar" class="form-control" required onchange="onPilihKar()">
            <option value="">-- Pilih Karyawan --</option>
            <?php foreach ($karyawanList as $k): ?>
              <option value="<?= (int)$k['id'] ?>" data-jabatan="<?= e($k['jabatan']) ?>" data-gaji="<?= e($k['gaji_pokok']) ?>" data-tunj="<?= e($k['tunjangan']) ?>">
                <?= e($k['kode_karyawan'] . ' - ' . $k['nama_karyawan'] . ' (' . $k['jabatan'] . ')') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Jabatan</label>
          <input type="text" id="tklJabatan" class="form-control" readonly placeholder="Otomatis dari data karyawan">
        </div>
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Periode Bulan</label>
          <select name="periode_bulan" class="form-control">
            <?php for ($m = 1; $m <= 12; $m++): ?>
              <option value="<?= $m ?>" <?= $m === (int)date('n') ? 'selected' : '' ?>><?= e(nama_bulan($m)) ?></option>
            <?php endfor; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Periode Tahun</label>
          <input type="number" name="periode_tahun" class="form-control" value="<?= date('Y') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Gaji Pokok (Rp) *</label>
          <input type="number" step="1000" min="0" name="gaji_pokok" id="tklGaji" class="form-control" value="0" oninput="hitungTKL()">
        </div>
        <div class="form-group">
          <label class="form-label">Tunjangan (Rp)</label>
          <input type="number" step="1000" min="0" name="tunjangan" id="tklTunj" class="form-control" value="0" oninput="hitungTKL()">
        </div>
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Klasifikasi Biaya</label>
          <select name="klasifikasi_id" class="form-control">
            <?php foreach ($klasifikasi as $kl): ?>
              <option value="<?= (int)$kl['id'] ?>"><?= e($kl['nama_klasifikasi']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Metode Pembayaran</label>
          <select name="metode_pembayaran" class="form-control">
            <option value="Transfer Bank">Transfer Bank</option>
            <option value="Tunai">Tunai (Kas)</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Keterangan</label>
          <input type="text" name="keterangan" class="form-control" placeholder="Catatan penggajian...">
        </div>
      </div>
      <div style="display:flex;justify-content:space-between;align-items:center;">
        <div><span style="font-size:12px;color:var(--ink-muted);">Total Biaya TKL:</span> <strong id="lblTotalTKL" style="font-size:18px;color:var(--gold-700);">Rp 0</strong></div>
        <div>
          <button type="button" class="btn btn-neutral" onclick="closeModal('modalTambahTKL')">Batal</button>
          <button type="submit" class="btn btn-gold">Simpan &amp; Jurnal Otomatis</button>
        </div>
      </div>
    </form>
    </div>
  </div>
</div>
<?php endif; ?>
<script>
function onPilihKar() {
  const opt = document.getElementById('tklKar').selectedOptions[0];
  document.getElementById('tklJabatan').value = opt?.dataset?.jabatan || '';
  document.getElementById('tklGaji').value = opt?.dataset?.gaji || 0;
  document.getElementById('tklTunj').value = opt?.dataset?.tunj || 0;
  hitungTKL();
}
function hitungTKL() {
  const g = parseFloat(document.getElementById('tklGaji').value || 0);
  const t = parseFloat(document.getElementById('tklTunj').value || 0);
  document.getElementById('lblTotalTKL').innerText = formatRupiah(g + t);
}
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
