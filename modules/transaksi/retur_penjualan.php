<?php
require_login();
$pageTitle = 'Retur Penjualan';
$pageDesc = 'Catat pengembalian emas dari pelanggan beserta pemulihan stok dan jurnal pembalik HPP.';
$breadcrumbs = [['label' => 'Dashboard', 'url' => page_url('dashboard')], ['label' => 'Transaksi'], ['label' => 'Retur Penjualan']];
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_admin()) {
    verify_csrf();
    try {
        $penjualanId = (int)($_POST['referensi_id'] ?? 0);
        $barangId = (int)($_POST['barang_id'] ?? 0);
        $qty = max(1, (int)($_POST['qty'] ?? 1));
        $nilaiRetur = max(0, (float)($_POST['nilai_retur'] ?? 0));
        $metode = $_POST['metode_pembayaran'] ?? 'Tunai';
        $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
        $alasan = trim($_POST['alasan'] ?? '');
        $langsungProses = !empty($_POST['langsung_proses']);

        $pjStmt = $pdo->prepare("SELECT * FROM transaksi_penjualan WHERE id = ? AND status_approval = 'approved'");
        $pjStmt->execute([$penjualanId]);
        $pj = $pjStmt->fetch();
        if (!$pj) throw new RuntimeException('Faktur penjualan referensi tidak valid.');

        $detStmt = $pdo->prepare("SELECT * FROM transaksi_penjualan_detail WHERE penjualan_id = ? AND barang_id = ? LIMIT 1");
        $detStmt->execute([$penjualanId, $barangId]);
        $det = $detStmt->fetch();
        if (!$det) throw new RuntimeException('Barang tidak ada pada faktur penjualan tersebut.');
        if ($qty > (int)$det['qty']) throw new RuntimeException("Qty retur melebihi qty terjual ({$det['qty']}).");

        $hppPerUnit = ((float)$det['hpp_total']) / ((int)$det['qty']);
        $hppRetur = round($hppPerUnit * $qty, 2);
        $beratTotal = round(((float)$det['berat_gram']) * $qty, 3);
        $noRetur = generate_kode_transaksi($pdo, 'transaksi_retur', 'no_retur', 'RJ', $tanggal);
        $status = $langsungProses ? 'approved' : 'pending';

        $pdo->beginTransaction();
        $pdo->prepare("
            INSERT INTO transaksi_retur (no_retur, jenis_retur, referensi_id, referensi_no, tanggal, barang_id, user_id, qty, berat_gram, nilai_retur, hpp_retur, metode_pembayaran, alasan, status_approval)
            VALUES (?, 'penjualan', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ")->execute([$noRetur, $penjualanId, $pj['no_faktur'], $tanggal, $barangId, current_user()['id'], $qty, $beratTotal, $nilaiRetur, $hppRetur, $metode, $alasan, $status]);
        $returId = (int)$pdo->lastInsertId();

        if ($status === 'approved') {
            eksekusi_retur($pdo, $returId, current_user()['id']);
            set_flash('success', "Retur penjualan {$noRetur} diproses, stok & jurnal pembalik tercatat.");
        } else {
            set_flash('warning', "Retur penjualan {$noRetur} diajukan ke Pemilik untuk persetujuan.");
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('error', 'Gagal memproses retur: ' . $ex->getMessage());
    }
    redirect_to(page_url('transaksi/retur_penjualan'));
}

$fakturList = $pdo->query("
    SELECT p.id, p.no_faktur, p.tanggal, p.total_pembayaran, COALESCE(pl.nama_pelanggan,'Pelanggan Umum') AS nama_pelanggan
    FROM transaksi_penjualan p
    LEFT JOIN pelanggan pl ON pl.id = p.pelanggan_id
    WHERE p.status_approval = 'approved'
    ORDER BY p.tanggal DESC, p.id DESC LIMIT 50
")->fetchAll();

$detailMap = [];
$detAll = $pdo->query("
    SELECT d.penjualan_id, d.barang_id, d.qty, d.berat_gram, d.subtotal_emas, d.ongkos_pembuatan, b.kode_barang, b.nama_barang
    FROM transaksi_penjualan_detail d
    JOIN barang_emas b ON b.id = d.barang_id
")->fetchAll();
foreach ($detAll as $da) {
    $detailMap[$da['penjualan_id']][] = $da;
}

$riwayat = $pdo->query("
    SELECT r.*, b.kode_barang, b.nama_barang
    FROM transaksi_retur r
    JOIN barang_emas b ON b.id = r.barang_id
    WHERE r.jenis_retur = 'penjualan'
    ORDER BY r.tanggal DESC, r.id DESC
")->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <div class="card-header">
    <h2 class="card-title">Riwayat Retur Penjualan</h2>
    <?php if (is_admin()): ?>
      <button type="button" class="btn btn-gold" onclick="openModal('modalTambahReturJual')">+ Tambah Retur Penjualan</button>
    <?php endif; ?>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>No. Retur</th><th>Tanggal</th><th>Ref. Faktur</th><th>Barang</th><th class="text-center">Qty</th><th class="text-right">Nilai Retur</th><th>Alasan</th><th>Status</th></tr></thead>
        <tbody>
          <?php if (empty($riwayat)): ?>
            <tr><td colspan="8" class="text-center">Belum ada retur penjualan.</td></tr>
          <?php else: foreach ($riwayat as $r): ?>
            <tr>
              <td class="font-mono"><strong><?= e($r['no_retur']) ?></strong></td>
              <td><?= e(tgl_indo($r['tanggal'])) ?></td>
              <td class="font-mono"><?= e($r['referensi_no']) ?></td>
              <td><?= e($r['kode_barang'] . ' - ' . $r['nama_barang']) ?></td>
              <td class="text-center"><?= (int)$r['qty'] ?></td>
              <td class="text-right"><strong><?= rupiah($r['nilai_retur']) ?></strong></td>
              <td><?= e($r['alasan']) ?></td>
              <td><?= badge_approval($r['status_approval']) ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php if (is_admin()): ?>
<div class="modal-backdrop" id="modalTambahReturJual">
  <div class="modal-box" style="max-width:740px;">
    <div class="modal-header">
      <h3 class="card-title">Form Retur Penjualan</h3>
      <button type="button" class="btn btn-neutral btn-sm" onclick="closeModal('modalTambahReturJual')">✕</button>
    </div>
    <div class="modal-body">
    <form method="post">
      <?= csrf_field() ?>
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Tanggal Retur *</label>
          <input type="date" name="tanggal" class="form-control" required value="<?= date('Y-m-d') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Referensi Faktur Penjualan *</label>
          <select name="referensi_id" id="rjFaktur" class="form-control" required onchange="loadBarangFaktur()">
            <option value="">-- Pilih Faktur --</option>
            <?php foreach ($fakturList as $f): ?>
              <option value="<?= (int)$f['id'] ?>"><?= e($f['no_faktur'] . ' - ' . $f['nama_pelanggan'] . ' (' . tgl_indo($f['tanggal']) . ')') ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Barang Diretur *</label>
          <select name="barang_id" id="rjBarang" class="form-control" required onchange="onPilihBarangRetur()">
            <option value="">-- Pilih Faktur Dahulu --</option>
          </select>
        </div>
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Qty Retur *</label>
          <input type="number" name="qty" id="rjQty" class="form-control" value="1" min="1">
        </div>
        <div class="form-group">
          <label class="form-label">Nilai Pengembalian (Rp) *</label>
          <input type="number" name="nilai_retur" id="rjNilai" class="form-control" value="0" step="1000" required>
        </div>
        <div class="form-group">
          <label class="form-label">Metode Pengembalian</label>
          <select name="metode_pembayaran" class="form-control">
            <option value="Tunai">Tunai (Kas)</option>
            <option value="Transfer Bank">Transfer Bank</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Alasan Retur *</label>
        <input type="text" name="alasan" class="form-control" required placeholder="Contoh: Ukuran cincin kebesaran / cacat pengait">
      </div>
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <label style="font-size:13px;"><input type="checkbox" name="langsung_proses" value="1"> Langsung proses (tanpa antre persetujuan Pemilik)</label>
        <div>
          <button type="button" class="btn btn-neutral" onclick="closeModal('modalTambahReturJual')">Batal</button>
          <button type="submit" class="btn btn-gold">Simpan Retur Penjualan</button>
        </div>
      </div>
    </form>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
const fakturItems = <?= json_encode($detailMap) ?>;
function loadBarangFaktur() {
  const fid = document.getElementById('rjFaktur').value;
  const sel = document.getElementById('rjBarang');
  sel.innerHTML = '<option value="">-- Pilih Barang --</option>';
  (fakturItems[fid] || []).forEach(it => {
    const unitVal = (parseFloat(it.subtotal_emas) + parseFloat(it.ongkos_pembuatan)) / parseInt(it.qty, 10);
    const opt = document.createElement('option');
    opt.value = it.barang_id;
    opt.dataset.max = it.qty;
    opt.dataset.unitval = Math.round(unitVal);
    opt.textContent = `${it.kode_barang} - ${it.nama_barang} (Qty: ${it.qty})`;
    sel.appendChild(opt);
  });
}
function onPilihBarangRetur() {
  const opt = document.getElementById('rjBarang').selectedOptions[0];
  if (!opt) return;
  document.getElementById('rjQty').max = opt.dataset.max || 1;
  document.getElementById('rjNilai').value = (parseInt(document.getElementById('rjQty').value || 1, 10)) * (parseFloat(opt.dataset.unitval || 0));
}
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
