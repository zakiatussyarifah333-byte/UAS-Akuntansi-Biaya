<?php
require_login();
$pageTitle = 'Retur Pembelian';
$pageDesc = 'Catat pengembalian barang emas ke supplier beserta pengurangan stok dan jurnal retur.';
$breadcrumbs = [['label' => 'Dashboard', 'url' => page_url('dashboard')], ['label' => 'Transaksi'], ['label' => 'Retur Pembelian']];
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_admin()) {
    verify_csrf();
    try {
        $pembelianId = (int)($_POST['referensi_id'] ?? 0);
        $barangId = (int)($_POST['barang_id'] ?? 0);
        $qty = max(1, (int)($_POST['qty'] ?? 1));
        $nilaiRetur = max(0, (float)($_POST['nilai_retur'] ?? 0));
        $metode = $_POST['metode_pembayaran'] ?? 'Transfer Bank';
        $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
        $alasan = trim($_POST['alasan'] ?? '');
        $langsungProses = !empty($_POST['langsung_proses']);

        $pbStmt = $pdo->prepare("SELECT * FROM transaksi_pembelian WHERE id = ? AND status_approval = 'approved'");
        $pbStmt->execute([$pembelianId]);
        $pb = $pbStmt->fetch();
        if (!$pb) throw new RuntimeException('Referensi pembelian tidak valid.');

        $detStmt = $pdo->prepare("SELECT * FROM transaksi_pembelian_detail WHERE pembelian_id = ? AND barang_id = ? LIMIT 1");
        $detStmt->execute([$pembelianId, $barangId]);
        $det = $detStmt->fetch();
        if (!$det) throw new RuntimeException('Barang tidak ada pada transaksi pembelian tersebut.');
        if ($qty > (int)$det['qty']) throw new RuntimeException("Qty retur melebihi qty pembelian ({$det['qty']}).");

        $beratTotal = round(((float)$det['berat_gram']) * $qty, 3);
        $noRetur = generate_kode_transaksi($pdo, 'transaksi_retur', 'no_retur', 'RB', $tanggal);
        $status = $langsungProses ? 'approved' : 'pending';

        $pdo->beginTransaction();
        $pdo->prepare("
            INSERT INTO transaksi_retur (no_retur, jenis_retur, referensi_id, referensi_no, tanggal, barang_id, user_id, qty, berat_gram, nilai_retur, hpp_retur, metode_pembayaran, alasan, status_approval)
            VALUES (?, 'pembelian', ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?)
        ")->execute([$noRetur, $pembelianId, $pb['no_pembelian'], $tanggal, $barangId, current_user()['id'], $qty, $beratTotal, $nilaiRetur, $metode, $alasan, $status]);
        $returId = (int)$pdo->lastInsertId();

        if ($status === 'approved') {
            eksekusi_retur($pdo, $returId, current_user()['id']);
            set_flash('success', "Retur pembelian {$noRetur} diproses, stok & jurnal otomatis tercatat.");
        } else {
            set_flash('warning', "Retur pembelian {$noRetur} diajukan ke Pemilik untuk persetujuan.");
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('error', 'Gagal memproses retur pembelian: ' . $ex->getMessage());
    }
    redirect_to(page_url('transaksi/retur_pembelian'));
}

$beliList = $pdo->query("
    SELECT pb.id, pb.no_pembelian, pb.tanggal, s.nama_supplier
    FROM transaksi_pembelian pb
    JOIN supplier s ON s.id = pb.supplier_id
    WHERE pb.status_approval = 'approved'
    ORDER BY pb.tanggal DESC, pb.id DESC LIMIT 50
")->fetchAll();

$detailMap = [];
$detAll = $pdo->query("
    SELECT d.pembelian_id, d.barang_id, d.qty, d.subtotal, b.kode_barang, b.nama_barang
    FROM transaksi_pembelian_detail d
    JOIN barang_emas b ON b.id = d.barang_id
")->fetchAll();
foreach ($detAll as $da) {
    $detailMap[$da['pembelian_id']][] = $da;
}

$riwayat = $pdo->query("
    SELECT r.*, b.kode_barang, b.nama_barang
    FROM transaksi_retur r
    JOIN barang_emas b ON b.id = r.barang_id
    WHERE r.jenis_retur = 'pembelian'
    ORDER BY r.tanggal DESC, r.id DESC
")->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <div class="card-header">
    <h2 class="card-title">Riwayat Retur Pembelian</h2>
    <?php if (is_admin()): ?>
      <button type="button" class="btn btn-gold" onclick="openModal('modalTambahReturBeli')">+ Tambah Retur Pembelian</button>
    <?php endif; ?>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>No. Retur</th><th>Tanggal</th><th>Ref. Pembelian</th><th>Barang</th><th class="text-center">Qty</th><th class="text-right">Nilai Retur</th><th>Alasan</th><th>Status</th></tr></thead>
        <tbody>
          <?php if (empty($riwayat)): ?>
            <tr><td colspan="8" class="text-center">Belum ada retur pembelian.</td></tr>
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
<div class="modal-backdrop" id="modalTambahReturBeli">
  <div class="modal-box" style="max-width:740px;">
    <div class="modal-header">
      <h3 class="card-title">Form Retur Pembelian ke Supplier</h3>
      <button type="button" class="btn btn-neutral btn-sm" onclick="closeModal('modalTambahReturBeli')">✕</button>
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
          <label class="form-label">Referensi No. Pembelian *</label>
          <select name="referensi_id" id="rbFaktur" class="form-control" required onchange="loadBarangBeli()">
            <option value="">-- Pilih Transaksi Pembelian --</option>
            <?php foreach ($beliList as $b): ?>
              <option value="<?= (int)$b['id'] ?>"><?= e($b['no_pembelian'] . ' - ' . $b['nama_supplier'] . ' (' . tgl_indo($b['tanggal']) . ')') ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Barang Diretur *</label>
          <select name="barang_id" id="rbBarang" class="form-control" required onchange="onPilihBarangRB()">
            <option value="">-- Pilih Pembelian Dahulu --</option>
          </select>
        </div>
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Qty Retur *</label>
          <input type="number" name="qty" id="rbQty" class="form-control" value="1" min="1">
        </div>
        <div class="form-group">
          <label class="form-label">Nilai Retur (Rp) *</label>
          <input type="number" name="nilai_retur" id="rbNilai" class="form-control" value="0" step="1000" required>
        </div>
        <div class="form-group">
          <label class="form-label">Penyelesaian Dana</label>
          <select name="metode_pembayaran" class="form-control">
            <option value="Transfer Bank">Refund Transfer Bank</option>
            <option value="Tunai">Refund Tunai</option>
            <option value="Kurangi Utang">Potong Utang Usaha Supplier</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Alasan Retur *</label>
        <input type="text" name="alasan" class="form-control" required placeholder="Contoh: Kadar tidak sesuai sertifikat / cacat produksi">
      </div>
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <label style="font-size:13px;"><input type="checkbox" name="langsung_proses" value="1"> Langsung proses (tanpa antre persetujuan Pemilik)</label>
        <div>
          <button type="button" class="btn btn-neutral" onclick="closeModal('modalTambahReturBeli')">Batal</button>
          <button type="submit" class="btn btn-gold">Simpan Retur Pembelian</button>
        </div>
      </div>
    </form>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
const beliItems = <?= json_encode($detailMap) ?>;
function loadBarangBeli() {
  const id = document.getElementById('rbFaktur').value;
  const sel = document.getElementById('rbBarang');
  sel.innerHTML = '<option value="">-- Pilih Barang --</option>';
  (beliItems[id] || []).forEach(it => {
    const unitVal = parseFloat(it.subtotal) / parseInt(it.qty, 10);
    const opt = document.createElement('option');
    opt.value = it.barang_id;
    opt.dataset.max = it.qty;
    opt.dataset.unitval = Math.round(unitVal);
    opt.textContent = `${it.kode_barang} - ${it.nama_barang} (Qty: ${it.qty})`;
    sel.appendChild(opt);
  });
}
function onPilihBarangRB() {
  const opt = document.getElementById('rbBarang').selectedOptions[0];
  if (!opt) return;
  document.getElementById('rbQty').max = opt.dataset.max || 1;
  document.getElementById('rbNilai').value = (parseInt(document.getElementById('rbQty').value || 1, 10)) * (parseFloat(opt.dataset.unitval || 0));
}
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
