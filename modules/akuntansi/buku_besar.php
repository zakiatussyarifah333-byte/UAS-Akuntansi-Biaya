<?php
require_login();
$pageTitle = 'Buku Besar (General Ledger)';
$pdo = db();

$akunList = $pdo->query("SELECT * FROM akun_akuntansi WHERE is_active = 1 ORDER BY kode_akun ASC")->fetchAll();
$akunId = (int)($_GET['akun_id'] ?? ($akunList[0]['id'] ?? 0));
$dari = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');

$akunDipilih = null;
foreach ($akunList as $a) {
    if ((int)$a['id'] === $akunId) $akunDipilih = $a;
}

$saldoAwalPeriode = 0.0;
$mutasi = [];
if ($akunDipilih) {
    $pre = $pdo->prepare("
        SELECT COALESCE(SUM(jd.debit),0) AS d, COALESCE(SUM(jd.kredit),0) AS k
        FROM jurnal_detail jd
        JOIN jurnal_header jh ON jh.id = jd.jurnal_id
        WHERE jd.akun_id = ? AND jh.tanggal < ?
    ");
    $pre->execute([$akunId, $dari]);
    $pr = $pre->fetch();
    $sa = (float)$akunDipilih['saldo_awal'];
    $saldoAwalPeriode = $akunDipilih['saldo_normal'] === 'Debit'
        ? ($sa + (float)$pr['d'] - (float)$pr['k'])
        : ($sa + (float)$pr['k'] - (float)$pr['d']);

    $ms = $pdo->prepare("
        SELECT jh.tanggal, jh.no_jurnal, jh.referensi_no, jh.keterangan, jd.debit, jd.kredit, jd.keterangan_baris
        FROM jurnal_detail jd
        JOIN jurnal_header jh ON jh.id = jd.jurnal_id
        WHERE jd.akun_id = ? AND jh.tanggal BETWEEN ? AND ?
        ORDER BY jh.tanggal ASC, jh.id ASC, jd.id ASC
    ");
    $ms->execute([$akunId, $dari, $sampai]);
    $mutasi = $ms->fetchAll();
}

require __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <div class="card-header">
    <h2 class="card-title">Buku Besar Akuntansi</h2>
    <button type="button" class="btn btn-outline btn-sm no-print" onclick="window.print()">Cetak Buku Besar</button>
  </div>
  <div class="card-body">
    <form method="get" class="filter-bar">
      <input type="hidden" name="page" value="akuntansi/buku_besar">
      <div>
        <label class="form-label">Pilih Akun</label>
        <select name="akun_id" class="form-control" style="min-width:260px;">
          <?php foreach ($akunList as $a): ?>
            <option value="<?= (int)$a['id'] ?>" <?= (int)$a['id'] === $akunId ? 'selected' : '' ?>>
              <?= e($a['kode_akun'] . ' - ' . $a['nama_akun'] . ' (' . $a['saldo_normal'] . ')') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div><label class="form-label">Dari</label><input type="date" name="dari" class="form-control" value="<?= e($dari) ?>"></div>
      <div><label class="form-label">Sampai</label><input type="date" name="sampai" class="form-control" value="<?= e($sampai) ?>"></div>
      <button type="submit" class="btn btn-gold">Tampilkan</button>
    </form>

    <?php if ($akunDipilih): ?>
      <div style="margin-bottom:14px;padding:12px 16px;background:var(--gold-50);border:1px solid var(--gold-200);border-radius:10px;display:flex;justify-content:space-between;flex-wrap:wrap;">
        <div><strong>Akun:</strong> <?= e($akunDipilih['kode_akun'] . ' - ' . $akunDipilih['nama_akun']) ?> (<?= e($akunDipilih['tipe_akun']) ?>)</div>
        <div><strong>Saldo Normal:</strong> <?= e($akunDipilih['saldo_normal']) ?> | <strong>Saldo Awal Periode:</strong> <?= rupiah($saldoAwalPeriode) ?></div>
      </div>
    <?php endif; ?>

    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>Tanggal</th><th>No. Jurnal</th><th>Keterangan</th><th class="text-right">Debit</th><th class="text-right">Kredit</th><th class="text-right">Saldo</th></tr></thead>
        <tbody>
          <tr style="background:#FAF4E6;">
            <td><?= e(tgl_indo($dari)) ?></td>
            <td class="font-mono">-</td>
            <td><strong>Saldo Awal Periode</strong></td>
            <td class="text-right">-</td>
            <td class="text-right">-</td>
            <td class="text-right"><strong><?= rupiah($saldoAwalPeriode) ?></strong></td>
          </tr>
          <?php
            $running = $saldoAwalPeriode;
            $totD = 0; $totK = 0;
            foreach ($mutasi as $m):
              $totD += (float)$m['debit'];
              $totK += (float)$m['kredit'];
              if (($akunDipilih['saldo_normal'] ?? 'Debit') === 'Debit') {
                  $running += (float)$m['debit'] - (float)$m['kredit'];
              } else {
                  $running += (float)$m['kredit'] - (float)$m['debit'];
              }
          ?>
            <tr>
              <td><?= e(tgl_indo($m['tanggal'])) ?></td>
              <td class="font-mono"><?= e($m['no_jurnal']) ?></td>
              <td><?= e($m['keterangan']) ?> <?= $m['keterangan_baris'] ? '<div style="font-size:12px;color:var(--ink-muted);">' . e($m['keterangan_baris']) . '</div>' : '' ?></td>
              <td class="text-right"><?= $m['debit'] > 0 ? rupiah($m['debit']) : '-' ?></td>
              <td class="text-right"><?= $m['kredit'] > 0 ? rupiah($m['kredit']) : '-' ?></td>
              <td class="text-right"><strong><?= rupiah($running) ?></strong></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="3" class="text-right">TOTAL MUTASI &amp; SALDO AKHIR</th>
            <th class="text-right"><?= rupiah($totD) ?></th>
            <th class="text-right"><?= rupiah($totK) ?></th>
            <th class="text-right" style="color:var(--gold-700);"><?= rupiah($running) ?></th>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
