<?php
require_login();
$pageTitle = 'Jurnal Akuntansi & Buku Pembantu';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_admin()) {
    verify_csrf();
    try {
        $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
        $jenis = $_POST['jenis_jurnal'] ?? 'umum';
        $ket = trim($_POST['keterangan'] ?? '');
        $akunIds = $_POST['akun_id'] ?? [];
        $debits = $_POST['debit'] ?? [];
        $kredits = $_POST['kredit'] ?? [];
        $ketLines = $_POST['ket_baris'] ?? [];

        $lines = [];
        foreach ($akunIds as $i => $aidRaw) {
            $aid = (int)$aidRaw;
            $d = (float)($debits[$i] ?? 0);
            $k = (float)($kredits[$i] ?? 0);
            if ($aid > 0 && ($d > 0 || $k > 0)) {
                $lines[] = ['akun_id' => $aid, 'debit' => $d, 'kredit' => $k, 'keterangan_baris' => trim($ketLines[$i] ?? '')];
            }
        }
        if ($ket === '' || count($lines) < 2) {
            throw new RuntimeException('Keterangan dan minimal 2 baris jurnal valid wajib diisi.');
        }

        $pdo->beginTransaction();
        buat_jurnal($pdo, [
            'tanggal' => $tanggal,
            'jenis_jurnal' => $jenis,
            'referensi_tipe' => 'manual',
            'keterangan' => $ket,
            'user_id' => current_user()['id'],
        ], $lines);
        $pdo->commit();
        set_flash('success', 'Jurnal manual berhasil diposting dan seimbang.');
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('error', 'Gagal memposting jurnal: ' . $ex->getMessage());
    }
    redirect_to(page_url('akuntansi/jurnal', ['tab' => $_GET['tab'] ?? 'semua']));
}

$tab = $_GET['tab'] ?? 'semua';
$dari = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');

$tabs = [
    'semua'           => 'Semua Jurnal (Jurnal Umum)',
    'penjualan'       => 'Jurnal Penjualan',
    'pembelian'       => 'Jurnal Pembelian',
    'penerimaan_kas'  => 'Jurnal Penerimaan Kas',
    'pengeluaran_kas' => 'Jurnal Pengeluaran Kas',
    'umum'            => 'Jurnal Penyesuaian / Umum',
];

$sql = "SELECT * FROM jurnal_header WHERE tanggal BETWEEN ? AND ?";
$params = [$dari, $sampai];
if ($tab !== 'semua' && isset($tabs[$tab])) {
    $sql .= " AND jenis_jurnal = ?";
    $params[] = $tab;
}
$sql .= " ORDER BY tanggal DESC, id DESC";
$st = $pdo->prepare($sql);
$st->execute($params);
$headers = $st->fetchAll();

$detailsByJurnal = [];
if (!empty($headers)) {
    $ids = array_column($headers, 'id');
    $in = implode(',', array_fill(0, count($ids), '?'));
    $ds = $pdo->prepare("
        SELECT jd.*, a.kode_akun, a.nama_akun
        FROM jurnal_detail jd
        JOIN akun_akuntansi a ON a.id = jd.akun_id
        WHERE jd.jurnal_id IN ($in)
        ORDER BY jd.id ASC
    ");
    $ds->execute($ids);
    foreach ($ds->fetchAll() as $row) {
        $detailsByJurnal[$row['jurnal_id']][] = $row;
    }
}

$akunAll = $pdo->query("SELECT * FROM akun_akuntansi WHERE is_active = 1 ORDER BY kode_akun ASC")->fetchAll();
$sumDebit = array_sum(array_column($headers, 'total_debit'));
$sumKredit = array_sum(array_column($headers, 'total_kredit'));

require __DIR__ . '/../../includes/header.php';
?>

<div class="card">
  <div class="card-header">
    <h2 class="card-title"><?= e($tabs[$tab] ?? 'Jurnal Akuntansi') ?></h2>
    <div style="display:flex;gap:8px;align-items:center;">
      <span class="badge <?= abs($sumDebit - $sumKredit) < 0.01 ? 'badge-success' : 'badge-danger' ?>">
        <?= abs($sumDebit - $sumKredit) < 0.01 ? 'SEIMBANG (Debit = Kredit)' : 'TIDAK SEIMBANG' ?>
      </span>
      <?php if (is_admin()): ?>
        <button type="button" class="btn btn-gold btn-sm" onclick="openModal('modalJurnalManual')">+ Input Jurnal Manual</button>
      <?php endif; ?>
    </div>
  </div>
  <div class="card-body">
    <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:14px;">
      <?php foreach ($tabs as $k => $lbl): ?>
        <a href="<?= e(page_url('akuntansi/jurnal', ['tab' => $k, 'dari' => $dari, 'sampai' => $sampai])) ?>"
           class="btn btn-sm <?= $tab === $k ? 'btn-gold' : 'btn-outline' ?>"><?= e($lbl) ?></a>
      <?php endforeach; ?>
    </div>

    <form method="get" class="filter-bar">
      <input type="hidden" name="page" value="akuntansi/jurnal">
      <input type="hidden" name="tab" value="<?= e($tab) ?>">
      <div><label class="form-label">Dari Tanggal</label><input type="date" name="dari" class="form-control" value="<?= e($dari) ?>"></div>
      <div><label class="form-label">Sampai Tanggal</label><input type="date" name="sampai" class="form-control" value="<?= e($sampai) ?>"></div>
      <button type="submit" class="btn btn-gold">Filter</button>
    </form>

    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr><th>Tanggal</th><th>No. Jurnal &amp; Ref</th><th>Akun &amp; Keterangan</th><th class="text-right">Debit</th><th class="text-right">Kredit</th></tr>
        </thead>
        <tbody>
          <?php if (empty($headers)): ?>
            <tr><td colspan="5" class="text-center">Belum ada entri jurnal pada periode ini.</td></tr>
          <?php else: foreach ($headers as $jh): $lines = $detailsByJurnal[$jh['id']] ?? []; ?>
            <tr style="background:#FAF4E6;">
              <td><strong><?= e(tgl_indo($jh['tanggal'])) ?></strong></td>
              <td class="font-mono"><strong><?= e($jh['no_jurnal']) ?></strong> <?= $jh['referensi_no'] ? '<span class="badge badge-neutral">' . e($jh['referensi_no']) . '</span>' : '' ?></td>
              <td colspan="3"><strong><?= e($jh['keterangan']) ?></strong> <span class="badge badge-gold"><?= e(str_replace('_', ' ', $jh['jenis_jurnal'])) ?></span></td>
            </tr>
            <?php foreach ($lines as $ln): ?>
              <tr>
                <td></td>
                <td class="font-mono"><?= e($ln['kode_akun']) ?></td>
                <td style="<?= $ln['kredit'] > 0 ? 'padding-left:34px;' : '' ?>">
                  <?= e($ln['nama_akun']) ?>
                  <?php if ($ln['keterangan_baris']): ?><span style="color:var(--ink-muted);font-size:12px;">— <?= e($ln['keterangan_baris']) ?></span><?php endif; ?>
                </td>
                <td class="text-right"><?= $ln['debit'] > 0 ? rupiah($ln['debit']) : '-' ?></td>
                <td class="text-right"><?= $ln['kredit'] > 0 ? rupiah($ln['kredit']) : '-' ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endforeach; endif; ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="3" class="text-right">TOTAL JURNAL PERIODE INI</th>
            <th class="text-right"><?= rupiah($sumDebit) ?></th>
            <th class="text-right"><?= rupiah($sumKredit) ?></th>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</div>

<?php if (is_admin()): ?>
<div class="modal-backdrop" id="modalJurnalManual">
  <div class="modal-box" style="max-width:780px;">
    <div class="modal-header">
      <h3 class="card-title">Input Jurnal Umum / Penyesuaian Manual</h3>
      <button type="button" class="btn btn-neutral btn-sm" onclick="closeModal('modalJurnalManual')">✕</button>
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
            <label class="form-label">Jenis Jurnal</label>
            <select name="jenis_jurnal" class="form-control">
              <option value="umum">Jurnal Umum / Penyesuaian</option>
              <option value="penerimaan_kas">Jurnal Penerimaan Kas</option>
              <option value="pengeluaran_kas">Jurnal Pengeluaran Kas</option>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Keterangan Jurnal *</label>
          <input type="text" name="keterangan" class="form-control" required placeholder="Contoh: Jurnal penyesuaian klasifikasi biaya">
        </div>
        <table class="table">
          <thead><tr><th>Akun</th><th>Debit (Rp)</th><th>Kredit (Rp)</th><th>Catatan Baris</th></tr></thead>
          <tbody id="tbodyJrnManual">
            <?php for ($r = 0; $r < 2; $r++): ?>
            <tr class="jrn-row">
              <td>
                <select name="akun_id[]" class="form-control" required>
                  <option value="">-- Pilih Akun --</option>
                  <?php foreach ($akunAll as $a): ?>
                    <option value="<?= (int)$a['id'] ?>"><?= e($a['kode_akun'] . ' - ' . $a['nama_akun']) ?></option>
                  <?php endforeach; ?>
                </select>
              </td>
              <td><input type="number" name="debit[]" class="form-control text-right jrn-d" value="0" min="0" step="100" oninput="cekBalanceManual()"></td>
              <td><input type="number" name="kredit[]" class="form-control text-right jrn-k" value="0" min="0" step="100" oninput="cekBalanceManual()"></td>
              <td><input type="text" name="ket_baris[]" class="form-control"></td>
            </tr>
            <?php endfor; ?>
          </tbody>
        </table>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:12px;">
          <button type="button" class="btn btn-outline btn-sm" onclick="tambahBarisJrn()">+ Baris</button>
          <div id="lblBalanceManual" style="font-weight:700;">Debit: Rp 0 | Kredit: Rp 0</div>
          <button type="submit" class="btn btn-gold">Posting Jurnal</button>
        </div>
      </form>
    </div>
  </div>
</div>
<script>
const jrnTpl = document.querySelector('#tbodyJrnManual .jrn-row')?.outerHTML || '';
function tambahBarisJrn() {
  document.getElementById('tbodyJrnManual').insertAdjacentHTML('beforeend', jrnTpl);
}
function cekBalanceManual() {
  let d = 0, k = 0;
  document.querySelectorAll('.jrn-d').forEach(el => d += parseFloat(el.value || 0));
  document.querySelectorAll('.jrn-k').forEach(el => k += parseFloat(el.value || 0));
  const ok = Math.abs(d - k) < 0.01 && d > 0;
  document.getElementById('lblBalanceManual').innerHTML = `Debit: ${formatRupiah(d)} | Kredit: ${formatRupiah(k)} ` + (ok ? '<span class="badge badge-success">Seimbang</span>' : '<span class="badge badge-danger">Belum Seimbang</span>');
}
</script>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
