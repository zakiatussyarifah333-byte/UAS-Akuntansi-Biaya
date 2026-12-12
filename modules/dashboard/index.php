<?php
require_login();
$pageTitle = 'Dashboard';
$pageDesc = 'Ringkasan informasi keuangan, grafik penjualan & pengeluaran, kondisi stok emas, dan transaksi terbaru TOKO EMAS KIA.';
$breadcrumbs = [['label' => 'Dashboard']];
$pdo = db();

$bulanIni = (int)date('n');
$tahunIni = (int)date('Y');
$awalBulan = date('Y-m-01');
$akhirBulan = date('Y-m-t');

// Total Penjualan (approved)
$totPenjualan = (float)$pdo->query("SELECT COALESCE(SUM(total_pembayaran), 0) FROM transaksi_penjualan WHERE status_approval = 'approved'")->fetchColumn();
$totHpp = (float)$pdo->query("SELECT COALESCE(SUM(total_hpp), 0) FROM transaksi_penjualan WHERE status_approval = 'approved'")->fetchColumn();
$totReturJual = (float)$pdo->query("SELECT COALESCE(SUM(nilai_retur), 0) FROM transaksi_retur WHERE jenis_retur = 'penjualan' AND status_approval = 'approved'")->fetchColumn();
$totHppRetur = (float)$pdo->query("SELECT COALESCE(SUM(hpp_retur), 0) FROM transaksi_retur WHERE jenis_retur = 'penjualan' AND status_approval = 'approved'")->fetchColumn();

// Total Pembelian (Pembelian Supplier + Buyback approved)
$totPembelian = (float)$pdo->query("SELECT COALESCE(SUM(total_pembelian), 0) FROM transaksi_pembelian WHERE status_approval = 'approved'")->fetchColumn();
$totBuyback = (float)$pdo->query("SELECT COALESCE(SUM(total_bayar), 0) FROM transaksi_buyback WHERE status_approval = 'approved'")->fetchColumn();

// Total Biaya Operasional (Akuntansi Biaya: Bahan Penolong + TKL Tidak Langsung + Overhead)
$biayaBP = (float)$pdo->query("SELECT COALESCE(SUM(total_biaya), 0) FROM biaya_bahan_penolong")->fetchColumn();
$biayaTKL = (float)$pdo->query("SELECT COALESCE(SUM(total_biaya), 0) FROM biaya_tenaga_kerja")->fetchColumn();
$biayaOVH = (float)$pdo->query("SELECT COALESCE(SUM(jumlah), 0) FROM biaya_overhead")->fetchColumn();
$totBiayaOps = $biayaBP + $biayaTKL + $biayaOVH;

// Keuntungan Bersih
$labaKotor = ($totPenjualan - $totReturJual) - ($totHpp - $totHppRetur);
$totKeuntungan = $labaKotor - $totBiayaOps;

// Persediaan Emas (Unit, Gram, Nilai)
$stokSummary = $pdo->query("SELECT COALESCE(SUM(stok),0) AS total_unit, COALESCE(SUM(stok * berat_gram),0) AS total_gram FROM barang_emas WHERE status_barang != 'nonaktif'")->fetch();
$nilaiPersediaan = (float)$pdo->query("SELECT COALESCE(SUM(qty_sisa * harga_pokok_per_unit),0) FROM persediaan_layers WHERE qty_sisa > 0")->fetchColumn();
$stokMinCount = (int)$pdo->query("SELECT COUNT(*) FROM barang_emas WHERE stok <= stok_minimum AND status_barang != 'nonaktif'")->fetchColumn();

// Saldo Kas & Bank dari Buku Besar
$saldoAkun = get_saldo_akun_periode($pdo, '2000-01-01', date('Y-m-d'));
$saldoKas = 0.0;
$saldoBank = 0.0;
$totalUtang = 0.0;
foreach ($saldoAkun as $sa) {
    if ($sa['kode_akun'] === '1101') $saldoKas = $sa['saldo_akhir'];
    if ($sa['kode_akun'] === '1102') $saldoBank = $sa['saldo_akhir'];
    if ($sa['kode_akun'] === '2101') $totalUtang = $sa['saldo_akhir'];
}

// Data Grafik Penjualan & Pengeluaran 6 Bulan Terakhir (atau harian bulan berjalan jika lebih informatif -> tampilkan bulanan 6 bulan terakhir + harian bulan ini)
$salesDaily = $pdo->prepare("
    SELECT tanggal, COALESCE(SUM(total_pembayaran),0) AS total
    FROM transaksi_penjualan
    WHERE status_approval = 'approved' AND tanggal BETWEEN ? AND ?
    GROUP BY tanggal ORDER BY tanggal ASC
");
$salesDaily->execute([$awalBulan, $akhirBulan]);
$salesRows = $salesDaily->fetchAll();
$chartSalesLabels = array_map(fn($r) => tgl_indo($r['tanggal']), $salesRows);
$chartSalesValues = array_map(fn($r) => (float)$r['total'], $salesRows);

// Grafik Pengeluaran berdasarkan kategori
$chartExpLabels = ['Pembelian Supplier', 'Buyback Emas', 'Bahan Penolong', 'TKL Tidak Langsung', 'Overhead Toko'];
$chartExpValues = [$totPembelian, $totBuyback, $biayaBP, $biayaTKL, $biayaOVH];

// Transaksi Terbaru (gabungan Penjualan, Pembelian, Buyback, Biaya)
$recentTx = $pdo->query("
    SELECT 'Penjualan' AS jenis, no_faktur AS nomor, tanggal, total_pembayaran AS nominal, metode_pembayaran AS metode, status_approval AS status, id, 'penjualan' AS tipe
    FROM transaksi_penjualan
    UNION ALL
    SELECT 'Pembelian' AS jenis, no_pembelian AS nomor, tanggal, total_pembelian AS nominal, metode_pembayaran AS metode, status_approval AS status, id, 'pembelian' AS tipe
    FROM transaksi_pembelian
    UNION ALL
    SELECT 'Buyback' AS jenis, no_buyback AS nomor, tanggal, total_bayar AS nominal, metode_pembayaran AS metode, status_approval AS status, id, 'buyback' AS tipe
    FROM transaksi_buyback
    ORDER BY tanggal DESC, id DESC
    LIMIT 10
")->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>

<div class="kpi-grid">
  <div class="kpi-card">
    <div class="kpi-label">Total Penjualan</div>
    <div class="kpi-value"><?= rupiah($totPenjualan) ?></div>
    <div class="kpi-sub">Laba Kotor: <?= rupiah($labaKotor) ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Total Pembelian &amp; Buyback</div>
    <div class="kpi-value"><?= rupiah($totPembelian + $totBuyback) ?></div>
    <div class="kpi-sub">Supplier: <?= rupiah($totPembelian) ?> | Buyback: <?= rupiah($totBuyback) ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Keuntungan Bersih</div>
    <div class="kpi-value" style="color:<?= $totKeuntungan >= 0 ? 'var(--success)' : 'var(--danger)' ?>;"><?= rupiah($totKeuntungan) ?></div>
    <div class="kpi-sub">Setelah HPP &amp; Biaya Operasional</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Persediaan Emas</div>
    <div class="kpi-value"><?= (int)$stokSummary['total_unit'] ?> Unit <span style="font-size:14px;color:var(--gold-600);">(<?= gram($stokSummary['total_gram']) ?>)</span></div>
    <div class="kpi-sub">Nilai Buku: <?= rupiah($nilaiPersediaan) ?> <?php if ($stokMinCount > 0): ?>• <span style="color:var(--danger);"><?= $stokMinCount ?> stok minimum</span><?php endif; ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Biaya Operasional</div>
    <div class="kpi-value"><?= rupiah($totBiayaOps) ?></div>
    <div class="kpi-sub">BP: <?= rupiah($biayaBP) ?> | TKL: <?= rupiah($biayaTKL) ?> | OVH: <?= rupiah($biayaOVH) ?></div>
  </div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-header">
      <h2 class="card-title">Grafik Penjualan Emas (<?= e(nama_bulan($bulanIni) . ' ' . $tahunIni) ?>)</h2>
      <a href="<?= e(page_url('transaksi/penjualan')) ?>" class="btn btn-outline btn-sm">Input Penjualan</a>
    </div>
    <div class="card-body">
      <canvas id="salesChart" height="145"></canvas>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <h2 class="card-title">Komposisi Pengeluaran &amp; Akuntansi Biaya</h2>
      <a href="<?= e(page_url('laporan/index', ['jenis' => 'laba_rugi'])) ?>" class="btn btn-outline btn-sm">Lihat Laba Rugi</a>
    </div>
    <div class="card-body">
      <canvas id="expenseChart" height="145"></canvas>
    </div>
  </div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-header">
      <h2 class="card-title">Transaksi Terbaru</h2>
      <a href="<?= e(page_url('transaksi/persetujuan')) ?>" class="btn btn-gold btn-sm">Antrean Persetujuan</a>
    </div>
    <div class="card-body" style="padding:0;">
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Tanggal</th>
              <th>Nomor</th>
              <th>Jenis</th>
              <th class="text-right">Nominal</th>
              <th>Status</th>
              <th class="text-center">Detail</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($recentTx)): ?>
              <tr><td colspan="6" class="text-center">Belum ada transaksi.</td></tr>
            <?php else: foreach ($recentTx as $tx): ?>
              <tr>
                <td><?= e(tgl_indo($tx['tanggal'])) ?></td>
                <td class="font-mono"><?= e($tx['nomor']) ?></td>
                <td><span class="badge badge-gold"><?= e($tx['jenis']) ?></span></td>
                <td class="text-right"><strong><?= rupiah($tx['nominal']) ?></strong></td>
                <td><?= badge_approval($tx['status']) ?></td>
                <td class="text-center">
                  <a href="<?= e(page_url('transaksi/detail', ['tipe' => $tx['tipe'], 'id' => $tx['id']])) ?>" class="btn btn-outline btn-sm">Detail</a>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <h2 class="card-title">Ringkasan Keuangan Toko Emas KIA</h2>
      <a href="<?= e(page_url('akuntansi/neraca_saldo')) ?>" class="btn btn-outline btn-sm">Neraca Saldo</a>
    </div>
    <div class="card-body">
      <table class="table">
        <tbody>
          <tr><td>Kas Tunai Toko (1101)</td><td class="text-right"><strong><?= rupiah($saldoKas) ?></strong></td></tr>
          <tr><td>Saldo Bank &amp; QRIS (1102)</td><td class="text-right"><strong><?= rupiah($saldoBank) ?></strong></td></tr>
          <tr><td>Nilai Persediaan Barang Emas (1104)</td><td class="text-right"><strong><?= rupiah($nilaiPersediaan) ?></strong></td></tr>
          <tr><td>Utang Usaha Supplier (2101)</td><td class="text-right" style="color:var(--warning);"><strong><?= rupiah($totalUtang) ?></strong></td></tr>
          <tr><td>Biaya Bahan Penolong (5201)</td><td class="text-right"><?= rupiah($biayaBP) ?></td></tr>
          <tr><td>Biaya Tenaga Kerja Tidak Langsung (5301)</td><td class="text-right"><?= rupiah($biayaTKL) ?></td></tr>
          <tr><td>Biaya Overhead Lainnya (5401-5407)</td><td class="text-right"><?= rupiah($biayaOVH) ?></td></tr>
        </tbody>
        <tfoot>
          <tr>
            <th>Total Kas &amp; Bank Tersedia</th>
            <th class="text-right" style="color:var(--gold-700);"><?= rupiah($saldoKas + $saldoBank) ?></th>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  if (typeof Chart === 'undefined') return;

  const salesCtx = document.getElementById('salesChart');
  if (salesCtx) {
    new Chart(salesCtx, {
      type: 'line',
      data: {
        labels: <?= json_encode($chartSalesLabels ?: ['Belum ada data']) ?>,
        datasets: [{
          label: 'Penjualan (Rp)',
          data: <?= json_encode($chartSalesValues ?: [0]) ?>,
          borderColor: '#B3861B',
          backgroundColor: 'rgba(212, 175, 55, 0.18)',
          borderWidth: 2.5,
          fill: true,
          tension: 0.35,
          pointBackgroundColor: '#9E7412'
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
      }
    });
  }

  const expCtx = document.getElementById('expenseChart');
  if (expCtx) {
    new Chart(expCtx, {
      type: 'bar',
      data: {
        labels: <?= json_encode($chartExpLabels) ?>,
        datasets: [{
          label: 'Pengeluaran (Rp)',
          data: <?= json_encode($chartExpValues) ?>,
          backgroundColor: ['#C29622', '#D4AF37', '#8F6B1E', '#B4690E', '#6E614B'],
          borderRadius: 8
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
      }
    });
  }
});
</script>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
