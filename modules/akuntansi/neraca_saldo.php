<?php
require_login();
$pageTitle = 'Neraca Saldo (Trial Balance)';
$pdo = db();

$periode = parse_periode_filter();
$rows = get_saldo_akun_periode($pdo, $periode['dari'], $periode['sampai']);

$totAwalD = 0; $totAwalK = 0;
$totMutD = 0; $totMutK = 0;
$totAkhirD = 0; $totAkhirK = 0;

foreach ($rows as $r) {
    if ($r['saldo_normal'] === 'Debit') $totAwalD += $r['saldo_awal']; else $totAwalK += $r['saldo_awal'];
    $totMutD += $r['periode_debit'];
    $totMutK += $r['periode_kredit'];
    $totAkhirD += $r['neraca_debit'];
    $totAkhirK += $r['neraca_kredit'];
}
$seimbang = abs($totAkhirD - $totAkhirK) < 0.01;

require __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <div class="card-header">
    <h2 class="card-title">Neraca Saldo s.d. <?= e(tgl_indo($periode['sampai'])) ?></h2>
    <div style="display:flex;gap:8px;align-items:center;">
      <span class="badge <?= $seimbang ? 'badge-success' : 'badge-danger' ?>">
        <?= $seimbang ? 'NERACA SALDO SEIMBANG' : 'SELISIH: ' . rupiah($totAkhirD - $totAkhirK) ?>
      </span>
      <button type="button" class="btn btn-outline btn-sm no-print" onclick="window.print()">Cetak</button>
    </div>
  </div>
  <div class="card-body">
    <form method="get" class="filter-bar">
      <input type="hidden" name="page" value="akuntansi/neraca_saldo">
      <input type="hidden" name="filter_mode" value="tanggal">
      <div><label class="form-label">Dari</label><input type="date" name="dari" class="form-control" value="<?= e($periode['dari']) ?>"></div>
      <div><label class="form-label">Sampai</label><input type="date" name="sampai" class="form-control" value="<?= e($periode['sampai']) ?>"></div>
      <button type="submit" class="btn btn-gold">Perbarui Neraca Saldo</button>
    </form>

    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Kode</th><th>Nama Akun</th><th>Tipe</th>
            <th class="text-right">Mutasi Debit</th><th class="text-right">Mutasi Kredit</th>
            <th class="text-right">Saldo Akhir Debit</th><th class="text-right">Saldo Akhir Kredit</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td class="font-mono"><strong><?= e($r['kode_akun']) ?></strong></td>
              <td><a href="<?= e(page_url('akuntansi/buku_besar', ['akun_id' => $r['id'], 'dari' => $periode['dari'], 'sampai' => $periode['sampai']])) ?>"><?= e($r['nama_akun']) ?></a></td>
              <td><?= e($r['tipe_akun']) ?></td>
              <td class="text-right"><?= $r['periode_debit'] > 0 ? rupiah($r['periode_debit']) : '-' ?></td>
              <td class="text-right"><?= $r['periode_kredit'] > 0 ? rupiah($r['periode_kredit']) : '-' ?></td>
              <td class="text-right"><?= $r['neraca_debit'] > 0 ? rupiah($r['neraca_debit']) : '-' ?></td>
              <td class="text-right"><?= $r['neraca_kredit'] > 0 ? rupiah($r['neraca_kredit']) : '-' ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="3" class="text-right">TOTAL</th>
            <th class="text-right"><?= rupiah($totMutD) ?></th>
            <th class="text-right"><?= rupiah($totMutK) ?></th>
            <th class="text-right" style="color:var(--gold-700);"><?= rupiah($totAkhirD) ?></th>
            <th class="text-right" style="color:var(--gold-700);"><?= rupiah($totAkhirK) ?></th>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
