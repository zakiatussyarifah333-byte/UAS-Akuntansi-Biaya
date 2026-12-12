<?php
require_login();
$pageTitle = 'Transaksi Penjualan';
$pageDesc = 'Catat penjualan perhiasan & logam mulia dengan perhitungan otomatis ongkos, diskon, kembalian, HPP, dan cetak nota.';
$breadcrumbs = [['label' => 'Dashboard', 'url' => page_url('dashboard')], ['label' => 'Transaksi'], ['label' => 'Transaksi Penjualan']];
$pdo = db();
$batasApproval = (float)get_setting($pdo, 'batas_approval', '25000000');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_admin()) {
    verify_csrf();
    try {
        $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
        $pelangganId = !empty($_POST['pelanggan_id']) ? (int)$_POST['pelanggan_id'] : null;
        $metode = $_POST['metode_pembayaran'] ?? 'Tunai';
        $diskon = max(0, (float)($_POST['diskon'] ?? 0));
        $uangDiterima = max(0, (float)($_POST['uang_diterima'] ?? 0));
        $catatan = trim($_POST['catatan'] ?? '');
        $ajukanApproval = !empty($_POST['ajukan_approval']);

        $barangIds = $_POST['barang_id'] ?? [];
        $qtys = $_POST['qty'] ?? [];
        $hargaJuals = $_POST['harga_jual_per_gram'] ?? [];
        $ongkoss = $_POST['ongkos_pembuatan'] ?? [];

        if (empty($barangIds)) {
            throw new RuntimeException('Pilih minimal 1 barang emas.');
        }

        $pdo->beginTransaction();

        $subtotalEmas = 0.0;
        $totalOngkos = 0.0;
        $itemsData = [];

        $bStmt = $pdo->prepare("SELECT * FROM barang_emas WHERE id = ? FOR UPDATE");
        foreach ($barangIds as $idx => $bidRaw) {
            $bid = (int)$bidRaw;
            $qty = max(1, (int)($qtys[$idx] ?? 1));
            if ($bid <= 0) continue;

            $bStmt->execute([$bid]);
            $brg = $bStmt->fetch();
            if (!$brg) throw new RuntimeException('Barang emas tidak ditemukan.');
            if ((int)$brg['stok'] < $qty) {
                throw new RuntimeException("Stok {$brg['nama_barang']} tidak mencukupi (tersedia: {$brg['stok']}).");
            }

            $berat = (float)$brg['berat_gram'];
            $hJual = isset($hargaJuals[$idx]) ? (float)$hargaJuals[$idx] : (float)$brg['harga_jual_per_gram'];
            $ongkosUnit = isset($ongkoss[$idx]) ? (float)$ongkoss[$idx] : (float)$brg['ongkos_pembuatan'];

            $lineEmas = round($qty * $berat * $hJual, 2);
            $lineOngkos = round($qty * $ongkosUnit, 2);

            $subtotalEmas += $lineEmas;
            $totalOngkos += $lineOngkos;

            $itemsData[] = [
                'barang_id' => $bid,
                'qty' => $qty,
                'berat_gram' => $berat,
                'harga_jual_per_gram' => $hJual,
                'ongkos_pembuatan' => $lineOngkos,
                'subtotal_emas' => $lineEmas,
            ];
        }

        if (empty($itemsData)) throw new RuntimeException('Daftar item penjualan kosong.');

        $totalBayar = max(0, round($subtotalEmas + $totalOngkos - $diskon, 2));
        if ($metode !== 'Tunai') {
            $uangDiterima = $totalBayar;
            $kembalian = 0.0;
        } else {
            if ($uangDiterima < $totalBayar) {
                throw new RuntimeException('Uang diterima tunai kurang dari total pembayaran.');
            }
            $kembalian = round($uangDiterima - $totalBayar, 2);
        }

        $perluApproval = $ajukanApproval || ($totalBayar >= $batasApproval);
        $statusApproval = $perluApproval ? 'pending' : 'approved';
        $noFaktur = generate_kode_transaksi($pdo, 'transaksi_penjualan', 'no_faktur', 'PJ', $tanggal);

        $ins = $pdo->prepare("
            INSERT INTO transaksi_penjualan (
                no_faktur, tanggal, pelanggan_id, user_id, subtotal, total_ongkos, diskon,
                total_pembayaran, total_hpp, metode_pembayaran, uang_diterima, kembalian, status_approval, catatan
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?)
        ");
        $ins->execute([
            $noFaktur, $tanggal, $pelangganId, current_user()['id'],
            $subtotalEmas, $totalOngkos, $diskon, $totalBayar,
            $metode, $uangDiterima, $kembalian, $statusApproval, $catatan,
        ]);
        $penjualanId = (int)$pdo->lastInsertId();

        $insDet = $pdo->prepare("
            INSERT INTO transaksi_penjualan_detail (penjualan_id, barang_id, qty, berat_gram, harga_jual_per_gram, ongkos_pembuatan, subtotal_emas, hpp_total)
            VALUES (?, ?, ?, ?, ?, ?, ?, 0)
        ");
        foreach ($itemsData as $it) {
            $insDet->execute([
                $penjualanId, $it['barang_id'], $it['qty'], $it['berat_gram'],
                $it['harga_jual_per_gram'], $it['ongkos_pembuatan'], $it['subtotal_emas'],
            ]);
        }

        if ($statusApproval === 'approved') {
            eksekusi_penjualan($pdo, $penjualanId, current_user()['id']);
            $pdo->commit();
            set_flash('success', "Penjualan {$noFaktur} berhasil disimpan, stok & jurnal otomatis tercatat.");
            redirect_to(page_url('transaksi/nota', ['id' => $penjualanId]));
        } else {
            $pdo->commit();
            set_flash('warning', "Penjualan {$noFaktur} menunggu persetujuan Pemilik sebelum stok & jurnal diposting.");
            redirect_to(page_url('transaksi/penjualan'));
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('error', 'Gagal menyimpan penjualan: ' . $ex->getMessage());
        redirect_to(page_url('transaksi/penjualan'));
    }
}

$barangTersedia = $pdo->query("SELECT b.*, k.nama_kategori FROM barang_emas b JOIN kategori_emas k ON k.id = b.kategori_id WHERE b.status_barang = 'tersedia' AND b.stok > 0 ORDER BY b.nama_barang ASC")->fetchAll();
$pelangganList = $pdo->query("SELECT * FROM pelanggan ORDER BY id ASC")->fetchAll();
$nextNoFaktur = generate_kode_transaksi($pdo, 'transaksi_penjualan', 'no_faktur', 'PJ', date('Y-m-d'));
$lastSaleId = (int)$pdo->query("SELECT id FROM transaksi_penjualan ORDER BY id DESC LIMIT 1")->fetchColumn();

$q = trim($_GET['q'] ?? '');
$listStmt = $pdo->prepare("
    SELECT p.*, COALESCE(pl.nama_pelanggan, 'Pelanggan Umum') AS nama_pelanggan
    FROM transaksi_penjualan p
    LEFT JOIN pelanggan pl ON pl.id = p.pelanggan_id
    WHERE p.no_faktur LIKE ? OR COALESCE(pl.nama_pelanggan,'') LIKE ?
    ORDER BY p.tanggal DESC, p.id DESC
    LIMIT 100
");
$listStmt->execute(["%{$q}%", "%{$q}%"]);
$riwayat = $listStmt->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>

<?php if (is_admin()): ?>
<div class="card">
  <div class="card-header">
    <h2 class="card-title">Form Transaksi Penjualan Emas</h2>
    <span class="badge badge-gold">Auto-Approval &lt; <?= rupiah($batasApproval) ?></span>
  </div>
  <div class="card-body">
    <form method="post" id="formPenjualan" onreset="setTimeout(resetPenjualanForm, 10)">
      <?= csrf_field() ?>
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Nomor Transaksi (Otomatis)</label>
          <input type="text" class="form-control font-mono" value="<?= e($nextNoFaktur) ?>" readonly style="background:var(--cream-soft);font-weight:700;">
        </div>
        <div class="form-group">
          <label class="form-label">Tanggal Transaksi *</label>
          <input type="date" name="tanggal" class="form-control" required value="<?= date('Y-m-d') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Nama Pelanggan</label>
          <select name="pelanggan_id" class="form-control">
            <?php foreach ($pelangganList as $pl): ?>
              <option value="<?= (int)$pl['id'] ?>"><?= e($pl['kode_pelanggan'] . ' - ' . $pl['nama_pelanggan']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Metode Pembayaran *</label>
          <select name="metode_pembayaran" id="pjMetode" class="form-control" onchange="hitungPenjualan()">
            <option value="Tunai">Tunai (Kas)</option>
            <option value="Transfer Bank">Transfer Bank</option>
            <option value="QRIS">QRIS</option>
          </select>
        </div>
      </div>

      <div class="table-responsive" style="margin-bottom:14px;">
        <table class="table" id="tblItemJual">
          <thead>
            <tr>
              <th style="min-width:230px;">Pilihan Barang Emas</th>
              <th>Kode &amp; Nama Barang</th>
              <th>Kategori &amp; Kadar</th>
              <th style="width:78px;">Qty</th>
              <th class="text-right">Berat (gr)</th>
              <th class="text-right">Harga/Gram</th>
              <th class="text-right">Ongkos/Unit</th>
              <th class="text-right">Subtotal</th>
              <th class="text-center">Aksi</th>
            </tr>
          </thead>
          <tbody id="tbodyJual">
            <tr class="jual-row">
              <td>
                <select name="barang_id[]" class="form-control sel-barang" required onchange="onPilihBarang(this)">
                  <option value="">-- Pilih Barang Emas --</option>
                  <?php foreach ($barangTersedia as $b): ?>
                    <option value="<?= (int)$b['id'] ?>"
                      data-kode="<?= e($b['kode_barang']) ?>"
                      data-nama="<?= e($b['nama_barang']) ?>"
                      data-kategori="<?= e($b['nama_kategori']) ?>"
                      data-kadar="<?= e($b['kadar']) ?>"
                      data-berat="<?= e($b['berat_gram']) ?>"
                      data-harga="<?= e($b['harga_jual_per_gram']) ?>"
                      data-ongkos="<?= e($b['ongkos_pembuatan']) ?>"
                      data-stok="<?= (int)$b['stok'] ?>">
                      <?= e($b['kode_barang'] . ' - ' . $b['nama_barang'] . ' (Stok: ' . $b['stok'] . ')') ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </td>
              <td class="cell-kodenama"><span style="color:var(--ink-muted);">-</span></td>
              <td class="cell-katkadar"><span style="color:var(--ink-muted);">-</span></td>
              <td><input type="number" name="qty[]" class="form-control inp-qty" value="1" min="1" oninput="hitungPenjualan()"></td>
              <td class="text-right cell-berat">0,000 gr</td>
              <td><input type="number" name="harga_jual_per_gram[]" class="form-control text-right inp-harga" value="0" step="100" oninput="hitungPenjualan()"></td>
              <td><input type="number" name="ongkos_pembuatan[]" class="form-control text-right inp-ongkos" value="0" step="100" oninput="hitungPenjualan()"></td>
              <td class="text-right cell-line-total"><strong>Rp 0</strong></td>
              <td class="text-center"><button type="button" class="btn btn-danger btn-sm" onclick="hapusBarisJual(this)">✕</button></td>
            </tr>
          </tbody>
        </table>
      </div>

      <button type="button" class="btn btn-outline btn-sm" onclick="tambahBarisJual()" style="margin-bottom:16px;">+ Tambah Item Barang</button>

      <div class="grid-2" style="background:var(--cream-bg);padding:16px;border-radius:12px;border:1px solid var(--border);">
        <div>
          <div class="form-group">
            <label class="form-label">Catatan Transaksi</label>
            <textarea name="catatan" class="form-control" rows="2" placeholder="Opsional: nomor sertifikat, request ukir nama..."></textarea>
          </div>
          <label style="display:flex;align-items:center;gap:8px;font-size:13px;">
            <input type="checkbox" name="ajukan_approval" value="1">
            Ajukan ke antrean persetujuan Pemilik (otomatis jika total &ge; <?= rupiah($batasApproval) ?>)
          </label>
        </div>
        <div>
          <table class="table" style="margin-bottom:12px;">
            <tr><td>Subtotal Harga Emas</td><td class="text-right" id="lblSubtotal">Rp 0</td></tr>
            <tr><td>Ongkos Pembuatan</td><td class="text-right" id="lblOngkos">Rp 0</td></tr>
            <tr>
              <td>Diskon (Rp)</td>
              <td class="text-right"><input type="number" name="diskon" id="pjDiskon" class="form-control text-right" value="0" min="0" step="1000" style="max-width:170px;display:inline-block;" oninput="hitungPenjualan()"></td>
            </tr>
            <tr><th>Total Pembayaran</th><th class="text-right" style="font-size:18px;color:var(--gold-700);" id="lblTotalBayar">Rp 0</th></tr>
            <tr>
              <td>Uang Diterima (Rp)</td>
              <td class="text-right"><input type="number" name="uang_diterima" id="pjUang" class="form-control text-right" value="0" min="0" step="1000" style="max-width:170px;display:inline-block;" oninput="hitungKembalian()"></td>
            </tr>
            <tr><td>Kembalian</td><td class="text-right" style="font-weight:700;color:var(--success);" id="lblKembalian">Rp 0</td></tr>
          </table>
          <div style="display:flex;justify-content:flex-end;gap:8px;flex-wrap:wrap;">
            <button type="reset" class="btn btn-neutral">Reset</button>
            <?php if ($lastSaleId > 0): ?>
              <a href="<?= e(page_url('transaksi/nota', ['id' => $lastSaleId])) ?>" target="_blank" class="btn btn-outline">Cetak Nota Terakhir</a>
            <?php endif; ?>
            <button type="submit" class="btn btn-gold">Simpan Transaksi</button>
          </div>
        </div>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <h2 class="card-title">Riwayat Penjualan</h2>
    <form method="get" style="display:flex;gap:6px;">
      <input type="hidden" name="page" value="transaksi/penjualan">
      <input type="text" name="q" class="form-control" placeholder="Cari faktur / pelanggan..." value="<?= e($q) ?>">
      <button class="btn btn-outline btn-sm">Cari</button>
    </form>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>No. Transaksi</th>
            <th>Tanggal</th>
            <th>Pelanggan</th>
            <th>Metode</th>
            <th class="text-right">Total Bayar</th>
            <th class="text-right">HPP</th>
            <th class="text-right">Laba Kotor</th>
            <th>Status</th>
            <th class="text-center">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($riwayat)): ?>
            <tr><td colspan="9" class="text-center">Belum ada transaksi penjualan.</td></tr>
          <?php else: foreach ($riwayat as $r):
            $laba = (float)$r['total_pembayaran'] - (float)$r['total_hpp'];
          ?>
            <tr>
              <td class="font-mono"><strong><?= e($r['no_faktur']) ?></strong></td>
              <td><?= e(tgl_indo($r['tanggal'])) ?></td>
              <td><?= e($r['nama_pelanggan']) ?></td>
              <td><span class="badge badge-info"><?= e($r['metode_pembayaran']) ?></span></td>
              <td class="text-right"><strong><?= rupiah($r['total_pembayaran']) ?></strong></td>
              <td class="text-right"><?= $r['status_approval'] === 'approved' ? rupiah($r['total_hpp']) : '-' ?></td>
              <td class="text-right" style="color:var(--success);"><?= $r['status_approval'] === 'approved' ? rupiah($laba) : '-' ?></td>
              <td><?= badge_approval($r['status_approval']) ?></td>
              <td class="text-center">
                <a href="<?= e(page_url('transaksi/detail', ['tipe' => 'penjualan', 'id' => $r['id']])) ?>" class="btn btn-outline btn-sm">Detail</a>
                <a href="<?= e(page_url('transaksi/nota', ['id' => $r['id']])) ?>" target="_blank" class="btn btn-gold btn-sm">Cetak Nota</a>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
const rowTemplate = document.querySelector('#tbodyJual .jual-row')?.outerHTML || '';

function tambahBarisJual() {
  if (!rowTemplate) return;
  document.getElementById('tbodyJual').insertAdjacentHTML('beforeend', rowTemplate);
  hitungPenjualan();
}

function hapusBarisJual(btn) {
  const rows = document.querySelectorAll('#tbodyJual .jual-row');
  if (rows.length <= 1) return;
  btn.closest('tr').remove();
  hitungPenjualan();
}

function onPilihBarang(sel) {
  const opt = sel.options[sel.selectedIndex];
  const tr = sel.closest('tr');
  const kode = opt.dataset.kode || '';
  const nama = opt.dataset.nama || '';
  const kat = opt.dataset.kategori || '';
  const kadar = opt.dataset.kadar || '';
  const berat = parseFloat(opt.dataset.berat || 0);
  const harga = parseFloat(opt.dataset.harga || 0);
  const ongkos = parseFloat(opt.dataset.ongkos || 0);
  const stok = parseInt(opt.dataset.stok || 1, 10);

  tr.querySelector('.cell-kodenama').innerHTML = kode ? `<strong>${kode}</strong><div style="font-size:12px;">${nama}</div>` : '-';
  tr.querySelector('.cell-katkadar').innerHTML = kat ? `${kat}<div><span class="badge badge-gold">${kadar}</span></div>` : '-';
  tr.querySelector('.cell-berat').innerText = berat.toFixed(3).replace('.', ',') + ' gr';
  tr.querySelector('.inp-harga').value = harga;
  tr.querySelector('.inp-ongkos').value = ongkos;
  tr.querySelector('.inp-qty').max = stok;
  hitungPenjualan();
}

let totalPembayaranGlobal = 0;

function hitungPenjualan() {
  let subtotal = 0;
  let ongkos = 0;
  document.querySelectorAll('#tbodyJual .jual-row').forEach((tr) => {
    const sel = tr.querySelector('.sel-barang');
    const opt = sel.options[sel.selectedIndex];
    const berat = parseFloat(opt?.dataset?.berat || 0);
    const qty = Math.max(0, parseInt(tr.querySelector('.inp-qty').value || 0, 10));
    const harga = Math.max(0, parseFloat(tr.querySelector('.inp-harga').value || 0));
    const ongk = Math.max(0, parseFloat(tr.querySelector('.inp-ongkos').value || 0));

    const lineEmas = qty * berat * harga;
    const lineOngkos = qty * ongk;
    subtotal += lineEmas;
    ongkos += lineOngkos;
    tr.querySelector('.cell-berat').innerText = (qty * berat).toFixed(3).replace('.', ',') + ' gr';
    tr.querySelector('.cell-line-total').innerHTML = '<strong>' + formatRupiah(lineEmas + lineOngkos) + '</strong>';
  });

  const diskon = Math.max(0, parseFloat(document.getElementById('pjDiskon')?.value || 0));
  totalPembayaranGlobal = Math.max(0, subtotal + ongkos - diskon);

  document.getElementById('lblSubtotal').innerText = formatRupiah(subtotal);
  document.getElementById('lblOngkos').innerText = formatRupiah(ongkos);
  document.getElementById('lblTotalBayar').innerText = formatRupiah(totalPembayaranGlobal);

  const metode = document.getElementById('pjMetode').value;
  const inpUang = document.getElementById('pjUang');
  if (metode !== 'Tunai') {
    inpUang.value = Math.round(totalPembayaranGlobal);
  }
  hitungKembalian();
}

function hitungKembalian() {
  const uang = parseFloat(document.getElementById('pjUang')?.value || 0);
  const kembali = Math.max(0, uang - totalPembayaranGlobal);
  document.getElementById('lblKembalian').innerText = formatRupiah(kembali);
}

function resetPenjualanForm() {
  const tbody = document.getElementById('tbodyJual');
  if (tbody && rowTemplate) tbody.innerHTML = rowTemplate;
  hitungPenjualan();
}
</script>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
