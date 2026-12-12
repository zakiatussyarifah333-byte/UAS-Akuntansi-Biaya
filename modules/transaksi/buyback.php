<?php
require_login();
$pageTitle = 'Transaksi Buyback';
$pageDesc = 'Catat pembelian kembali emas dari pelanggan dengan potongan uji kadar, penambahan stok, dan jurnal otomatis.';
$breadcrumbs = [['label' => 'Dashboard', 'url' => page_url('dashboard')], ['label' => 'Transaksi'], ['label' => 'Transaksi Buyback']];
$pdo = db();
$batasApproval = (float)get_setting($pdo, 'batas_approval', '25000000');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_admin()) {
    verify_csrf();
    try {
        $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
        $pelangganId = !empty($_POST['pelanggan_id']) ? (int)$_POST['pelanggan_id'] : null;
        $barangId = (int)($_POST['barang_id'] ?? 0);
        $qty = max(1, (int)($_POST['qty'] ?? 1));
        $hargaPerGram = max(0, (float)($_POST['harga_buyback_per_gram'] ?? 0));
        $potongan = max(0, (float)($_POST['potongan_uji'] ?? 0));
        $metode = $_POST['metode_pembayaran'] ?? 'Tunai';
        $catatan = trim($_POST['catatan'] ?? '');
        $ajukanApproval = !empty($_POST['ajukan_approval']);

        $bStmt = $pdo->prepare("SELECT * FROM barang_emas WHERE id = ?");
        $bStmt->execute([$barangId]);
        $brg = $bStmt->fetch();
        if (!$brg) throw new RuntimeException('Barang emas wajib dipilih.');

        $berat = (float)$brg['berat_gram'];
        $totalBayar = max(0, round(($qty * $berat * $hargaPerGram) - $potongan, 2));
        if ($totalBayar <= 0) throw new RuntimeException('Total pembayaran buyback harus lebih dari 0.');

        $statusApproval = ($ajukanApproval || $totalBayar >= $batasApproval) ? 'pending' : 'approved';
        $noBuyback = generate_kode_transaksi($pdo, 'transaksi_buyback', 'no_buyback', 'BB', $tanggal);

        $pdo->beginTransaction();
        $pdo->prepare("
            INSERT INTO transaksi_buyback (no_buyback, tanggal, pelanggan_id, barang_id, user_id, qty, berat_gram, kadar, harga_buyback_per_gram, potongan_uji, total_bayar, metode_pembayaran, status_approval, catatan)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ")->execute([$noBuyback, $tanggal, $pelangganId, $barangId, current_user()['id'], $qty, $berat, $brg['kadar'], $hargaPerGram, $potongan, $totalBayar, $metode, $statusApproval, $catatan]);
        $bbId = (int)$pdo->lastInsertId();

        if ($statusApproval === 'approved') {
            eksekusi_buyback($pdo, $bbId, current_user()['id']);
            set_flash('success', "Buyback {$noBuyback} berhasil dicatat. Stok bertambah & jurnal otomatis dibuat.");
        } else {
            set_flash('warning', "Buyback {$noBuyback} menunggu persetujuan Pemilik.");
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('error', 'Gagal memproses buyback: ' . $ex->getMessage());
    }
    redirect_to(page_url('transaksi/buyback'));
}

$barangList = $pdo->query("SELECT * FROM barang_emas WHERE status_barang != 'nonaktif' ORDER BY nama_barang ASC")->fetchAll();
$pelangganList = $pdo->query("SELECT * FROM pelanggan ORDER BY id ASC")->fetchAll();
$riwayat = $pdo->query("
    SELECT bb.*, b.kode_barang, b.nama_barang, COALESCE(p.nama_pelanggan,'Pelanggan Umum') AS nama_pelanggan
    FROM transaksi_buyback bb
    JOIN barang_emas b ON b.id = bb.barang_id
    LEFT JOIN pelanggan p ON p.id = bb.pelanggan_id
    ORDER BY bb.tanggal DESC, bb.id DESC LIMIT 100
")->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <div class="card-header">
    <h2 class="card-title">Riwayat Transaksi Buyback</h2>
    <?php if (is_admin()): ?>
      <button type="button" class="btn btn-gold" onclick="openModal('modalTambahBuyback')">+ Tambah Buyback</button>
    <?php endif; ?>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>No. Buyback</th><th>Tanggal</th><th>Pelanggan</th><th>Barang</th><th class="text-right">Berat</th><th class="text-right">Total Bayar</th><th>Status</th><th class="text-center">Detail</th></tr></thead>
        <tbody>
          <?php if (empty($riwayat)): ?>
            <tr><td colspan="8" class="text-center">Belum ada transaksi buyback.</td></tr>
          <?php else: foreach ($riwayat as $r): ?>
            <tr>
              <td class="font-mono"><strong><?= e($r['no_buyback']) ?></strong></td>
              <td><?= e(tgl_indo($r['tanggal'])) ?></td>
              <td><?= e($r['nama_pelanggan']) ?></td>
              <td><?= e($r['kode_barang'] . ' - ' . $r['nama_barang']) ?> (<?= (int)$r['qty'] ?>)</td>
              <td class="text-right"><?= gram($r['qty'] * $r['berat_gram']) ?></td>
              <td class="text-right"><strong><?= rupiah($r['total_bayar']) ?></strong></td>
              <td><?= badge_approval($r['status_approval']) ?></td>
              <td class="text-center"><a href="<?= e(page_url('transaksi/detail', ['tipe' => 'buyback', 'id' => $r['id']])) ?>" class="btn btn-outline btn-sm">Detail</a></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php if (is_admin()): ?>
<div class="modal-backdrop" id="modalTambahBuyback">
  <div class="modal-box" style="max-width:760px;">
    <div class="modal-header">
      <h3 class="card-title">Form Buyback (Penjualan Kembali Emas)</h3>
      <button type="button" class="btn btn-neutral btn-sm" onclick="closeModal('modalTambahBuyback')">✕</button>
    </div>
    <div class="modal-body">
    <form method="post">
      <?= csrf_field() ?>
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Tanggal Buyback *</label>
          <input type="date" name="tanggal" class="form-control" required value="<?= date('Y-m-d') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Pelanggan</label>
          <select name="pelanggan_id" class="form-control">
            <?php foreach ($pelangganList as $pl): ?>
              <option value="<?= (int)$pl['id'] ?>"><?= e($pl['nama_pelanggan']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Barang Emas *</label>
          <select name="barang_id" id="bbBarang" class="form-control" required onchange="onPilihBB()">
            <option value="">-- Pilih Barang Emas --</option>
            <?php foreach ($barangList as $b): ?>
              <option value="<?= (int)$b['id'] ?>" data-berat="<?= e($b['berat_gram']) ?>" data-beli="<?= e($b['harga_beli_per_gram']) ?>">
                <?= e($b['kode_barang'] . ' - ' . $b['nama_barang'] . ' (' . $b['kadar'] . ', ' . (float)$b['berat_gram'] . 'gr)') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Qty (Unit)</label>
          <input type="number" name="qty" id="bbQty" class="form-control" value="1" min="1" oninput="hitungBB()">
        </div>
        <div class="form-group">
          <label class="form-label">Harga Buyback / Gram (Rp)</label>
          <input type="number" name="harga_buyback_per_gram" id="bbHarga" class="form-control" value="0" step="1000" oninput="hitungBB()">
        </div>
        <div class="form-group">
          <label class="form-label">Potongan Uji Kadar / Kondisi (Rp)</label>
          <input type="number" name="potongan_uji" id="bbPot" class="form-control" value="0" step="1000" oninput="hitungBB()">
        </div>
        <div class="form-group">
          <label class="form-label">Metode Pembayaran ke Pelanggan</label>
          <select name="metode_pembayaran" class="form-control">
            <option value="Tunai">Tunai (Kas)</option>
            <option value="Transfer Bank">Transfer Bank</option>
          </select>
        </div>
      </div>

      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;background:var(--cream-bg);padding:14px;border-radius:10px;">
        <div>
          <input type="text" name="catatan" class="form-control" placeholder="Keterangan kondisi emas & surat..." style="min-width:260px;margin-bottom:6px;">
          <label style="font-size:13px;"><input type="checkbox" name="ajukan_approval" value="1"> Ajukan persetujuan Pemilik</label>
        </div>
        <div style="text-align:right;">
          <div style="font-size:12px;color:var(--ink-muted);">Total Bayar Buyback</div>
          <div id="lblTotalBB" style="font-size:20px;font-weight:700;color:var(--gold-700);margin-bottom:8px;">Rp 0</div>
          <button type="button" class="btn btn-neutral" onclick="closeModal('modalTambahBuyback')">Batal</button>
          <button type="submit" class="btn btn-gold">Simpan Buyback</button>
        </div>
      </div>
    </form>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
function onPilihBB() {
  const opt = document.getElementById('bbBarang').selectedOptions[0];
  const beli = parseFloat(opt?.dataset?.beli || 0);
  document.getElementById('bbHarga').value = Math.round(beli * 0.95);
  hitungBB();
}
function hitungBB() {
  const opt = document.getElementById('bbBarang').selectedOptions[0];
  const berat = parseFloat(opt?.dataset?.berat || 0);
  const qty = parseInt(document.getElementById('bbQty').value || 0, 10);
  const harga = parseFloat(document.getElementById('bbHarga').value || 0);
  const pot = parseFloat(document.getElementById('bbPot').value || 0);
  const tot = Math.max(0, (qty * berat * harga) - pot);
  document.getElementById('lblTotalBB').innerText = formatRupiah(tot);
}
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
