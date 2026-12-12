<?php
require_login();
$pageTitle = 'Transaksi Pembelian';
$pageDesc = 'Catat pengadaan stok emas dari supplier beserta pencatatan layer persediaan dan jurnal otomatis.';
$breadcrumbs = [['label' => 'Dashboard', 'url' => page_url('dashboard')], ['label' => 'Transaksi'], ['label' => 'Transaksi Pembelian']];
$pdo = db();
$batasApproval = (float)get_setting($pdo, 'batas_approval', '25000000');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_admin()) {
    verify_csrf();
    try {
        $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
        $supplierId = (int)($_POST['supplier_id'] ?? 0);
        $noFakturSupp = trim($_POST['no_faktur_supplier'] ?? '');
        $metode = $_POST['metode_pembayaran'] ?? 'Transfer Bank';
        $catatan = trim($_POST['catatan'] ?? '');
        $ajukanApproval = !empty($_POST['ajukan_approval']);

        $barangIds = $_POST['barang_id'] ?? [];
        $qtys = $_POST['qty'] ?? [];
        $hargaBelis = $_POST['harga_beli_per_gram'] ?? [];

        if ($supplierId <= 0 || empty($barangIds)) {
            throw new RuntimeException('Supplier dan minimal 1 barang emas wajib dipilih.');
        }

        $pdo->beginTransaction();
        $bStmt = $pdo->prepare("SELECT * FROM barang_emas WHERE id = ? FOR UPDATE");
        $total = 0.0;
        $itemsData = [];

        foreach ($barangIds as $idx => $bidRaw) {
            $bid = (int)$bidRaw;
            $qty = max(1, (int)($qtys[$idx] ?? 1));
            if ($bid <= 0) continue;

            $bStmt->execute([$bid]);
            $brg = $bStmt->fetch();
            if (!$brg) throw new RuntimeException('Barang tidak ditemukan.');

            $berat = (float)$brg['berat_gram'];
            $hBeli = max(0, (float)($hargaBelis[$idx] ?? $brg['harga_beli_per_gram']));
            $sub = round($qty * $berat * $hBeli, 2);
            $total += $sub;

            $itemsData[] = [
                'barang_id' => $bid,
                'qty' => $qty,
                'berat_gram' => $berat,
                'harga_beli_per_gram' => $hBeli,
                'subtotal' => $sub,
            ];
        }

        if (empty($itemsData)) throw new RuntimeException('Daftar item pembelian kosong.');

        $perluApproval = $ajukanApproval || ($total >= $batasApproval);
        $statusApproval = $perluApproval ? 'pending' : 'approved';
        $noPembelian = generate_kode_transaksi($pdo, 'transaksi_pembelian', 'no_pembelian', 'PB', $tanggal);

        $ins = $pdo->prepare("
            INSERT INTO transaksi_pembelian (no_pembelian, no_faktur_supplier, tanggal, supplier_id, user_id, total_pembelian, metode_pembayaran, status_approval, catatan)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $ins->execute([$noPembelian, $noFakturSupp, $tanggal, $supplierId, current_user()['id'], $total, $metode, $statusApproval, $catatan]);
        $pembelianId = (int)$pdo->lastInsertId();

        $insDet = $pdo->prepare("INSERT INTO transaksi_pembelian_detail (pembelian_id, barang_id, qty, berat_gram, harga_beli_per_gram, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($itemsData as $it) {
            $insDet->execute([$pembelianId, $it['barang_id'], $it['qty'], $it['berat_gram'], $it['harga_beli_per_gram'], $it['subtotal']]);
        }

        if ($statusApproval === 'approved') {
            eksekusi_pembelian($pdo, $pembelianId, current_user()['id']);
            set_flash('success', "Pembelian {$noPembelian} berhasil disimpan, stok & jurnal otomatis diperbarui.");
        } else {
            set_flash('warning', "Pembelian {$noPembelian} menunggu persetujuan Pemilik sebelum stok & jurnal diposting.");
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('error', 'Gagal menyimpan pembelian: ' . $ex->getMessage());
    }
    redirect_to(page_url('transaksi/pembelian'));
}

$barangList = $pdo->query("SELECT * FROM barang_emas WHERE status_barang != 'nonaktif' ORDER BY nama_barang ASC")->fetchAll();
$supplierList = $pdo->query("SELECT * FROM supplier ORDER BY nama_supplier ASC")->fetchAll();
$riwayat = $pdo->query("
    SELECT pb.*, s.nama_supplier
    FROM transaksi_pembelian pb
    JOIN supplier s ON s.id = pb.supplier_id
    ORDER BY pb.tanggal DESC, pb.id DESC LIMIT 100
")->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>

<div class="card">
  <div class="card-header">
    <h2 class="card-title">Riwayat Pembelian Supplier</h2>
    <?php if (is_admin()): ?>
      <button type="button" class="btn btn-gold" onclick="openModal('modalTambahPembelian')">+ Tambah Pembelian</button>
    <?php endif; ?>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>No. Pembelian</th><th>Tanggal</th><th>Supplier</th><th>Faktur Supp</th><th>Metode</th><th class="text-right">Total</th><th>Status</th><th class="text-center">Aksi</th></tr></thead>
        <tbody>
          <?php if (empty($riwayat)): ?>
            <tr><td colspan="8" class="text-center">Belum ada transaksi pembelian.</td></tr>
          <?php else: foreach ($riwayat as $r): ?>
            <tr>
              <td class="font-mono"><strong><?= e($r['no_pembelian']) ?></strong></td>
              <td><?= e(tgl_indo($r['tanggal'])) ?></td>
              <td><?= e($r['nama_supplier']) ?></td>
              <td><?= e($r['no_faktur_supplier'] ?: '-') ?></td>
              <td><span class="badge badge-info"><?= e($r['metode_pembayaran']) ?></span></td>
              <td class="text-right"><strong><?= rupiah($r['total_pembelian']) ?></strong></td>
              <td><?= badge_approval($r['status_approval']) ?></td>
              <td class="text-center"><a href="<?= e(page_url('transaksi/detail', ['tipe' => 'pembelian', 'id' => $r['id']])) ?>" class="btn btn-outline btn-sm">Detail</a></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php if (is_admin()): ?>
<div class="modal-backdrop" id="modalTambahPembelian">
  <div class="modal-box" style="max-width:860px;">
    <div class="modal-header">
      <h3 class="card-title">Form Pembelian Emas dari Supplier</h3>
      <button type="button" class="btn btn-neutral btn-sm" onclick="closeModal('modalTambahPembelian')">✕</button>
    </div>
    <div class="modal-body">
    <form method="post">
      <?= csrf_field() ?>
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Tanggal Pembelian *</label>
          <input type="date" name="tanggal" class="form-control" required value="<?= date('Y-m-d') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Supplier *</label>
          <select name="supplier_id" class="form-control" required>
            <?php foreach ($supplierList as $s): ?>
              <option value="<?= (int)$s['id'] ?>"><?= e($s['kode_supplier'] . ' - ' . $s['nama_supplier']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">No. Faktur Supplier</label>
          <input type="text" name="no_faktur_supplier" class="form-control" placeholder="Nomor invoice dari supplier">
        </div>
        <div class="form-group">
          <label class="form-label">Metode Pembayaran</label>
          <select name="metode_pembayaran" class="form-control">
            <option value="Transfer Bank">Transfer Bank</option>
            <option value="Tunai">Tunai (Kas)</option>
            <option value="Kredit">Kredit (Utang Usaha)</option>
          </select>
        </div>
      </div>

      <div class="table-responsive" style="margin-bottom:12px;">
        <table class="table">
          <thead>
            <tr>
              <th>Barang Emas</th>
              <th style="width:90px;">Qty</th>
              <th class="text-right">Berat/Unit</th>
              <th class="text-right">Harga Beli/Gram (Rp)</th>
              <th class="text-right">Subtotal</th>
              <th class="text-center">Aksi</th>
            </tr>
          </thead>
          <tbody id="tbodyBeli">
            <tr class="beli-row">
              <td>
                <select name="barang_id[]" class="form-control sel-b-barang" required onchange="onPilihBeli(this)">
                  <option value="">-- Pilih Barang --</option>
                  <?php foreach ($barangList as $b): ?>
                    <option value="<?= (int)$b['id'] ?>" data-berat="<?= e($b['berat_gram']) ?>" data-harga="<?= e($b['harga_beli_per_gram']) ?>">
                      <?= e($b['kode_barang'] . ' - ' . $b['nama_barang'] . ' (' . (float)$b['berat_gram'] . 'gr)') ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </td>
              <td><input type="number" name="qty[]" class="form-control inp-b-qty" value="1" min="1" oninput="hitungBeli()"></td>
              <td class="text-right cell-b-berat">0 gr</td>
              <td><input type="number" name="harga_beli_per_gram[]" class="form-control text-right inp-b-harga" value="0" step="100" oninput="hitungBeli()"></td>
              <td class="text-right cell-b-sub"><strong>Rp 0</strong></td>
              <td class="text-center"><button type="button" class="btn btn-danger btn-sm" onclick="hapusBarisBeli(this)">✕</button></td>
            </tr>
          </tbody>
        </table>
      </div>
      <button type="button" class="btn btn-outline btn-sm" onclick="tambahBarisBeli()">+ Tambah Item</button>

      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-top:16px;padding:14px;background:var(--cream-bg);border-radius:10px;">
        <div>
          <input type="text" name="catatan" class="form-control" placeholder="Catatan pembelian..." style="min-width:260px;margin-bottom:6px;">
          <label style="font-size:13px;"><input type="checkbox" name="ajukan_approval" value="1"> Ajukan persetujuan Pemilik</label>
        </div>
        <div style="text-align:right;">
          <div style="font-size:12px;color:var(--ink-muted);">Total Pembelian</div>
          <div id="lblTotalBeli" style="font-size:20px;font-weight:700;color:var(--gold-700);margin-bottom:8px;">Rp 0</div>
          <button type="button" class="btn btn-neutral" onclick="closeModal('modalTambahPembelian')">Batal</button>
          <button type="submit" class="btn btn-gold">Simpan Pembelian</button>
        </div>
      </div>
    </form>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
const rowBeliTpl = document.querySelector('#tbodyBeli .beli-row')?.outerHTML || '';
function tambahBarisBeli() {
  document.getElementById('tbodyBeli').insertAdjacentHTML('beforeend', rowBeliTpl);
  hitungBeli();
}
function hapusBarisBeli(btn) {
  if (document.querySelectorAll('#tbodyBeli .beli-row').length <= 1) return;
  btn.closest('tr').remove();
  hitungBeli();
}
function onPilihBeli(sel) {
  const opt = sel.options[sel.selectedIndex];
  const tr = sel.closest('tr');
  tr.querySelector('.cell-b-berat').innerText = parseFloat(opt.dataset.berat || 0).toFixed(3).replace('.', ',') + ' gr';
  tr.querySelector('.inp-b-harga').value = parseFloat(opt.dataset.harga || 0);
  hitungBeli();
}
function hitungBeli() {
  let tot = 0;
  document.querySelectorAll('#tbodyBeli .beli-row').forEach((tr) => {
    const opt = tr.querySelector('.sel-b-barang').selectedOptions[0];
    const berat = parseFloat(opt?.dataset?.berat || 0);
    const qty = parseInt(tr.querySelector('.inp-b-qty').value || 0, 10);
    const harga = parseFloat(tr.querySelector('.inp-b-harga').value || 0);
    const sub = qty * berat * harga;
    tot += sub;
    tr.querySelector('.cell-b-sub').innerHTML = '<strong>' + formatRupiah(sub) + '</strong>';
  });
  document.getElementById('lblTotalBeli').innerText = formatRupiah(tot);
}
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
