<?php
require_login();
require_once __DIR__ . '/data_laporan.php';

$pdo = db();
$meta = get_laporan_meta();
$jenis = $_GET['jenis'] ?? 'penjualan';
if (!isset($meta[$jenis])) {
    $jenis = 'penjualan';
}
$pageTitle = $meta[$jenis];
$periode = parse_periode_filter();
$barangId = (int)($_GET['barang_id'] ?? 0);

$data = build_laporan_data($pdo, $jenis, $periode, $barangId);
$barangList = $pdo->query("SELECT id, kode_barang, nama_barang FROM barang_emas ORDER BY kode_barang")->fetchAll();
$namaToko = get_setting($pdo, 'nama_toko', 'TOKO EMAS KIA');
$alamatToko = get_setting($pdo, 'alamat_toko', '');

$exportParams = array_merge($_GET, ['page' => 'laporan/export_excel']);
unset($exportParams['submit']);
$excelUrl = 'index.php?' . http_build_query($exportParams);

require __DIR__ . '/../../includes/header.php';
?>

<div class="card no-print">
  <div class="card-header"><h2 class="card-title">Pilih Jenis Laporan Keuangan &amp; Biaya (12 Laporan)</h2></div>
  <div class="card-body">
    <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:14px;">
      <?php foreach ($meta as $key => $title): ?>
        <a href="<?= e(page_url('laporan/index', ['jenis' => $key, 'filter_mode' => $periode['mode'], 'bulan' => $periode['bulan'], 'tahun' => $periode['tahun'], 'dari' => $periode['dari'], 'sampai' => $periode['sampai']])) ?>"
           class="btn btn-sm <?= $jenis === $key ? 'btn-gold' : 'btn-outline' ?>"><?= e($title) ?></a>
      <?php endforeach; ?>
    </div>

    <form method="get" class="filter-bar">
      <input type="hidden" name="page" value="laporan/index">
      <input type="hidden" name="jenis" value="<?= e($jenis) ?>">
      <div>
        <label class="form-label">Filter Periode</label>
        <select name="filter_mode" class="form-control">
          <option value="bulan" <?= $periode['mode'] === 'bulan' ? 'selected' : '' ?>>Per Bulan</option>
          <option value="tahun" <?= $periode['mode'] === 'tahun' ? 'selected' : '' ?>>Per Tahun</option>
          <option value="tanggal" <?= $periode['mode'] === 'tanggal' ? 'selected' : '' ?>>Rentang Tanggal</option>
        </select>
      </div>
      <div>
        <label class="form-label">Bulan &amp; Tahun</label>
        <div style="display:flex;gap:6px;">
          <select name="bulan" class="form-control">
            <?php for ($m = 1; $m <= 12; $m++): ?><option value="<?= $m ?>" <?= $periode['bulan'] === $m ? 'selected' : '' ?>><?= e(nama_bulan($m)) ?></option><?php endfor; ?>
          </select>
          <input type="number" name="tahun" class="form-control" value="<?= $periode['tahun'] ?>" style="width:90px;">
        </div>
      </div>
      <div>
        <label class="form-label">Atau Tanggal (Dari - Sampai)</label>
        <div style="display:flex;gap:6px;">
          <input type="date" name="dari" class="form-control" value="<?= e($periode['dari']) ?>">
          <input type="date" name="sampai" class="form-control" value="<?= e($periode['sampai']) ?>">
        </div>
      </div>
      <?php if ($jenis === 'kartu_persediaan'): ?>
      <div>
        <label class="form-label">Barang</label>
        <select name="barang_id" class="form-control">
          <option value="0">Semua Barang</option>
          <?php foreach ($barangList as $b): ?>
            <option value="<?= (int)$b['id'] ?>" <?= $barangId === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['kode_barang'] . ' - ' . $b['nama_barang']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>
      <button type="submit" class="btn btn-gold">Terapkan Filter</button>
    </form>
  </div>
</div>

<div class="card" id="areaLaporan">
  <div class="card-header">
    <div>
      <h2 class="card-title"><?= e($meta[$jenis]) ?></h2>
      <div style="font-size:12.5px;color:var(--ink-muted);">Periode: <?= e($periode['label']) ?></div>
    </div>
    <div style="display:flex;gap:8px;" class="no-print">
      <button type="button" class="btn btn-outline btn-sm" onclick="window.print()">Cetak</button>
      <button type="button" class="btn btn-gold btn-sm" onclick="exportReportPDF('areaLaporan', '<?= e($jenis . '-' . date('Ymd')) ?>.pdf')">Ekspor PDF</button>
      <a href="<?= e($excelUrl) ?>" class="btn btn-success btn-sm">Ekspor Excel (.xls)</a>
    </div>
  </div>
  <div class="card-body">
    <div class="print-letterhead">
      <h2 style="margin:0;color:#9E7412;"><?= e($namaToko) ?></h2>
      <div style="font-size:12px;color:#555;"><?= e($alamatToko) ?></div>
      <h3 style="margin:8px 0 2px;"><?= e(strtoupper($meta[$jenis])) ?></h3>
      <div style="font-size:12px;">Periode: <?= e($periode['label']) ?></div>
    </div>

    <?php if ($jenis === 'penjualan'): $rows = $data['rows']; $tot = 0; $totH = 0; ?>
      <div class="table-responsive"><table class="table">
        <thead><tr><th>No. Faktur</th><th>Tanggal</th><th>Pelanggan</th><th>Metode</th><th class="text-right">Subtotal</th><th class="text-right">Ongkos</th><th class="text-right">Diskon</th><th class="text-right">Total Bayar</th><th class="text-right">HPP</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): $tot += $r['total_pembayaran']; $totH += $r['total_hpp']; ?>
            <tr><td class="font-mono"><?= e($r['no_faktur']) ?></td><td><?= e(tgl_indo($r['tanggal'])) ?></td><td><?= e($r['nama_pelanggan']) ?></td><td><?= e($r['metode_pembayaran']) ?></td><td class="text-right"><?= rupiah($r['subtotal']) ?></td><td class="text-right"><?= rupiah($r['total_ongkos']) ?></td><td class="text-right"><?= rupiah($r['diskon']) ?></td><td class="text-right"><strong><?= rupiah($r['total_pembayaran']) ?></strong></td><td class="text-right"><?= rupiah($r['total_hpp']) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th colspan="7" class="text-right">TOTAL</th><th class="text-right"><?= rupiah($tot) ?></th><th class="text-right"><?= rupiah($totH) ?></th></tr></tfoot>
      </table></div>

    <?php elseif ($jenis === 'pembelian'): $rows = $data['rows']; $tot = 0; ?>
      <div class="table-responsive"><table class="table">
        <thead><tr><th>No. Pembelian</th><th>Tanggal</th><th>Supplier</th><th>Faktur Supp</th><th>Metode</th><th class="text-right">Total Pembelian</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): $tot += $r['total_pembelian']; ?>
            <tr><td class="font-mono"><?= e($r['no_pembelian']) ?></td><td><?= e(tgl_indo($r['tanggal'])) ?></td><td><?= e($r['nama_supplier']) ?></td><td><?= e($r['no_faktur_supplier'] ?: '-') ?></td><td><?= e($r['metode_pembayaran']) ?></td><td class="text-right"><strong><?= rupiah($r['total_pembelian']) ?></strong></td></tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th colspan="5" class="text-right">TOTAL PEMBELIAN</th><th class="text-right"><?= rupiah($tot) ?></th></tr></tfoot>
      </table></div>

    <?php elseif ($jenis === 'persediaan'): $rows = $data['rows']; $tU = 0; $tG = 0; $tN = 0; ?>
      <div class="table-responsive"><table class="table">
        <thead><tr><th>Kode</th><th>Nama Barang</th><th>Kategori</th><th>Kadar</th><th class="text-right">Berat/Unit</th><th class="text-center">Stok</th><th class="text-right">Total Gram</th><th class="text-right">Nilai Buku</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): $g = $r['stok'] * $r['berat_gram']; $tU += $r['stok']; $tG += $g; $tN += $r['nilai_buku']; ?>
            <tr><td class="font-mono"><?= e($r['kode_barang']) ?></td><td><?= e($r['nama_barang']) ?></td><td><?= e($r['nama_kategori']) ?></td><td><?= e($r['kadar']) ?></td><td class="text-right"><?= gram($r['berat_gram']) ?></td><td class="text-center"><?= (int)$r['stok'] ?></td><td class="text-right"><?= gram($g) ?></td><td class="text-right"><strong><?= rupiah($r['nilai_buku']) ?></strong></td></tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th colspan="5" class="text-right">TOTAL PERSEDIAAN</th><th class="text-center"><?= $tU ?></th><th class="text-right"><?= gram($tG) ?></th><th class="text-right"><?= rupiah($tN) ?></th></tr></tfoot>
      </table></div>

    <?php elseif ($jenis === 'kartu_persediaan'): $rows = $data['rows']; ?>
      <div class="table-responsive"><table class="table">
        <thead><tr><th>Tanggal</th><th>Kode</th><th>Barang</th><th>Ref</th><th>Mutasi</th><th class="text-center">Masuk</th><th class="text-center">Keluar</th><th class="text-center">Saldo Qty</th><th class="text-right">Saldo Gram</th><th class="text-right">Saldo Nilai</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr><td><?= e(tgl_indo($r['tanggal'])) ?></td><td class="font-mono"><?= e($r['kode_barang']) ?></td><td><?= e($r['nama_barang']) ?></td><td class="font-mono"><?= e($r['referensi_no']) ?></td><td><?= e($r['jenis_mutasi']) ?></td><td class="text-center"><?= $r['qty_masuk'] ?: '-' ?></td><td class="text-center"><?= $r['qty_keluar'] ?: '-' ?></td><td class="text-center"><strong><?= (int)$r['saldo_qty'] ?></strong></td><td class="text-right"><?= gram($r['saldo_gram']) ?></td><td class="text-right"><?= rupiah($r['saldo_nilai']) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>

    <?php elseif ($jenis === 'hpp'): $h = $data['hpp']; ?>
      <p><strong>Metode Aktif:</strong> <?= e($h['metode']) ?> | <strong>Persediaan Awal:</strong> <?= rupiah($h['persediaan_awal']) ?> | <strong>Pembelian Bersih:</strong> <?= rupiah($h['pembelian_bersih']) ?> | <strong>Persediaan Akhir:</strong> <?= rupiah($h['persediaan_akhir']) ?> | <strong>HPP:</strong> <?= rupiah($h['total_hpp']) ?></p>
      <div class="table-responsive"><table class="table">
        <thead><tr><th>Kode</th><th>Barang Emas</th><th>Kategori</th><th class="text-right">Pers. Awal</th><th class="text-right">Pembelian Bersih</th><th class="text-right">Pers. Akhir</th><th class="text-right">Berat Terjual</th><th class="text-right">HPP</th></tr></thead>
        <tbody>
          <?php foreach ($h['items'] as $it): ?>
            <tr><td class="font-mono"><?= e($it['kode_barang']) ?></td><td><?= e($it['nama_barang']) ?></td><td><?= e($it['nama_kategori']) ?></td><td class="text-right"><?= rupiah($it['awal_nilai']) ?></td><td class="text-right"><?= rupiah($it['beli_bersih_nilai']) ?></td><td class="text-right"><?= rupiah($it['akhir_nilai']) ?></td><td class="text-right"><?= gram($it['terjual_gram']) ?></td><td class="text-right"><strong><?= rupiah($it['hpp']) ?></strong></td></tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th colspan="3" class="text-right">TOTAL</th><th class="text-right"><?= rupiah($h['persediaan_awal']) ?></th><th class="text-right"><?= rupiah($h['pembelian_bersih']) ?></th><th class="text-right"><?= rupiah($h['persediaan_akhir']) ?></th><th class="text-right"><?= gram($h['total_gram_terjual']) ?></th><th class="text-right"><?= rupiah($h['total_hpp']) ?></th></tr></tfoot>
      </table></div>

    <?php elseif ($jenis === 'bahan_penolong'): $rows = $data['rows']; $tot = 0; ?>
      <div class="table-responsive"><table class="table">
        <thead><tr><th>Kode</th><th>Tanggal</th><th>Nama Bahan</th><th>Klasifikasi</th><th class="text-right">Jumlah</th><th class="text-right">Harga Satuan</th><th class="text-right">Total Biaya</th><th>Keterangan</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): $tot += $r['total_biaya']; ?>
            <tr><td class="font-mono"><?= e($r['kode_biaya']) ?></td><td><?= e(tgl_indo($r['tanggal'])) ?></td><td><?= e($r['nama_bahan']) ?></td><td><?= e($r['nama_klasifikasi']) ?></td><td class="text-right"><?= number_format((float)$r['jumlah'],2,',','.') . ' ' . e($r['satuan']) ?></td><td class="text-right"><?= rupiah($r['harga_satuan']) ?></td><td class="text-right"><strong><?= rupiah($r['total_biaya']) ?></strong></td><td><?= e($r['keterangan']) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th colspan="6" class="text-right">TOTAL BIAYA BAHAN PENOLONG</th><th class="text-right"><?= rupiah($tot) ?></th><th></th></tr></tfoot>
      </table></div>

    <?php elseif ($jenis === 'tenaga_kerja'): $rows = $data['rows']; $tot = 0; ?>
      <div class="table-responsive"><table class="table">
        <thead><tr><th>Kode</th><th>Tanggal</th><th>Nama Karyawan</th><th>Jabatan</th><th>Periode</th><th class="text-right">Gaji Pokok</th><th class="text-right">Tunjangan</th><th class="text-right">Total Biaya</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): $tot += $r['total_biaya']; ?>
            <tr><td class="font-mono"><?= e($r['kode_biaya']) ?></td><td><?= e(tgl_indo($r['tanggal'])) ?></td><td><?= e($r['nama_karyawan']) ?></td><td><?= e($r['jabatan']) ?></td><td><?= e(nama_bulan((int)$r['periode_bulan']) . ' ' . $r['periode_tahun']) ?></td><td class="text-right"><?= rupiah($r['gaji_pokok']) ?></td><td class="text-right"><?= rupiah($r['tunjangan']) ?></td><td class="text-right"><strong><?= rupiah($r['total_biaya']) ?></strong></td></tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th colspan="7" class="text-right">TOTAL BIAYA TKL TIDAK LANGSUNG</th><th class="text-right"><?= rupiah($tot) ?></th></tr></tfoot>
      </table></div>

    <?php elseif ($jenis === 'overhead'): $rows = $data['rows']; $tot = 0; ?>
      <div class="table-responsive"><table class="table">
        <thead><tr><th>Kode</th><th>Tanggal</th><th>Kategori Overhead</th><th>Klasifikasi</th><th>Metode</th><th>Keterangan</th><th class="text-right">Jumlah</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): $tot += $r['jumlah']; ?>
            <tr><td class="font-mono"><?= e($r['kode_biaya']) ?></td><td><?= e(tgl_indo($r['tanggal'])) ?></td><td><?= e($r['kategori_overhead']) ?></td><td><?= e($r['nama_klasifikasi']) ?></td><td><?= e($r['metode_pembayaran']) ?></td><td><?= e($r['keterangan']) ?></td><td class="text-right"><strong><?= rupiah($r['jumlah']) ?></strong></td></tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th colspan="6" class="text-right">TOTAL BIAYA OVERHEAD LAINNYA</th><th class="text-right"><?= rupiah($tot) ?></th></tr></tfoot>
      </table></div>

    <?php elseif ($jenis === 'laba_rugi'): ?>
      <table class="table">
        <thead><tr><th>Kode</th><th>Uraian Akun Laba Rugi</th><th class="text-right">Jumlah (Rp)</th></tr></thead>
        <tbody>
          <tr style="background:#FAF4E6;"><th colspan="3">PENDAPATAN USAHA</th></tr>
          <?php foreach ($data['pendapatan'] as $p): ?>
            <tr><td class="font-mono"><?= e($p['kode_akun']) ?></td><td><?= e($p['nama_akun']) ?></td><td class="text-right"><?= rupiah($p['mutasi_periode']) ?></td></tr>
          <?php endforeach; ?>
          <?php foreach ($data['kontraPendapatan'] as $kp): ?>
            <tr><td class="font-mono"><?= e($kp['kode_akun']) ?></td><td>(-) <?= e($kp['nama_akun']) ?></td><td class="text-right" style="color:var(--danger);">-<?= rupiah($kp['mutasi_periode']) ?></td></tr>
          <?php endforeach; ?>
          <tr><th colspan="2" class="text-right">Penjualan Bersih</th><th class="text-right"><?= rupiah($data['penjualanBersih']) ?></th></tr>

          <tr style="background:#FAF4E6;"><th colspan="3">HARGA POKOK PENJUALAN (HPP)</th></tr>
          <?php foreach ($data['hpp'] as $hp): ?>
            <tr><td class="font-mono"><?= e($hp['kode_akun']) ?></td><td><?= e($hp['nama_akun']) ?></td><td class="text-right"><?= rupiah($hp['mutasi_periode']) ?></td></tr>
          <?php endforeach; ?>
          <tr><th colspan="2" class="text-right">Laba Kotor (Gross Profit)</th><th class="text-right" style="color:var(--gold-700);"><?= rupiah($data['labaKotor']) ?></th></tr>

          <tr style="background:#FAF4E6;"><th colspan="3">BEBAN OPERASIONAL &amp; AKUNTANSI BIAYA</th></tr>
          <?php foreach ($data['beban'] as $bb): if ($bb['mutasi_periode'] == 0) continue; ?>
            <tr><td class="font-mono"><?= e($bb['kode_akun']) ?></td><td><?= e($bb['nama_akun']) ?></td><td class="text-right"><?= rupiah($bb['mutasi_periode']) ?></td></tr>
          <?php endforeach; ?>
          <tr><th colspan="2" class="text-right">Total Beban Operasional &amp; Biaya</th><th class="text-right"><?= rupiah($data['totBeban']) ?></th></tr>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="2" class="text-right" style="font-size:16px;">LABA (RUGI) BERSIH PERIODE BERJALAN</th>
            <th class="text-right" style="font-size:16px;color:<?= $data['labaBersih'] >= 0 ? 'var(--success)' : 'var(--danger)' ?>;"><?= rupiah($data['labaBersih']) ?></th>
          </tr>
        </tfoot>
      </table>

    <?php elseif ($jenis === 'posisi_keuangan'): $seimbang = abs($data['totAset'] - ($data['totLiabilitas'] + $data['totEkuitas'])) < 0.01; ?>
      <div style="margin-bottom:10px;"><span class="badge <?= $seimbang ? 'badge-success' : 'badge-danger' ?>"><?= $seimbang ? 'NERACA SEIMBANG (Aset = Liabilitas + Ekuitas)' : 'TIDAK SEIMBANG' ?></span></div>
      <div class="grid-2">
        <div>
          <table class="table">
            <thead><tr><th colspan="3">ASET (AKTIVA)</th></tr></thead>
            <tbody>
              <?php foreach ($data['aset'] as $a): ?>
                <tr><td class="font-mono"><?= e($a['kode_akun']) ?></td><td><?= e($a['nama_akun']) ?></td><td class="text-right"><?= rupiah($a['nilai_neraca']) ?></td></tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th colspan="2">TOTAL ASET</th><th class="text-right" style="color:var(--gold-700);"><?= rupiah($data['totAset']) ?></th></tr></tfoot>
          </table>
        </div>
        <div>
          <table class="table">
            <thead><tr><th colspan="3">LIABILITAS &amp; EKUITAS</th></tr></thead>
            <tbody>
              <tr style="background:#FAF4E6;"><th colspan="3">Liabilitas</th></tr>
              <?php foreach ($data['liabilitas'] as $l): ?>
                <tr><td class="font-mono"><?= e($l['kode_akun']) ?></td><td><?= e($l['nama_akun']) ?></td><td class="text-right"><?= rupiah($l['nilai_neraca']) ?></td></tr>
              <?php endforeach; ?>
              <tr><th colspan="2" class="text-right">Total Liabilitas</th><th class="text-right"><?= rupiah($data['totLiabilitas']) ?></th></tr>

              <tr style="background:#FAF4E6;"><th colspan="3">Ekuitas</th></tr>
              <?php foreach ($data['ekuitas'] as $eq): ?>
                <tr><td class="font-mono"><?= e($eq['kode_akun']) ?></td><td><?= e($eq['nama_akun']) ?></td><td class="text-right"><?= rupiah($eq['nilai_neraca']) ?></td></tr>
              <?php endforeach; ?>
              <tr><td class="font-mono">-</td><td>Laba (Rugi) Periode Berjalan</td><td class="text-right"><?= rupiah($data['labaBerjalan']) ?></td></tr>
              <tr><th colspan="2" class="text-right">Total Ekuitas</th><th class="text-right"><?= rupiah($data['totEkuitas']) ?></th></tr>
            </tbody>
            <tfoot><tr><th colspan="2">TOTAL LIABILITAS + EKUITAS</th><th class="text-right" style="color:var(--gold-700);"><?= rupiah($data['totLiabilitas'] + $data['totEkuitas']) ?></th></tr></tfoot>
          </table>
        </div>
      </div>

    <?php elseif ($jenis === 'arus_kas'): ?>
      <table class="table" style="margin-bottom:18px;">
        <tbody>
          <tr style="background:#FAF4E6;"><th colspan="2">RINGKASAN ARUS KAS (METODE LANGSUNG)</th></tr>
          <tr><td>Arus Kas Masuk dari Aktivitas Operasi (Penjualan &amp; Lainnya)</td><td class="text-right" style="color:var(--success);"><?= rupiah($data['operasiMasuk']) ?></td></tr>
          <tr><td>Arus Kas Keluar untuk Aktivitas Operasi (Pembelian, Buyback, Biaya)</td><td class="text-right" style="color:var(--danger);">-<?= rupiah($data['operasiKeluar']) ?></td></tr>
          <tr><th>Arus Kas Bersih dari Aktivitas Operasi</th><th class="text-right"><?= rupiah($data['operasiNet']) ?></th></tr>
          <tr><td>Arus Kas Bersih dari Aktivitas Investasi (Peralatan Toko)</td><td class="text-right"><?= rupiah($data['investasiNet']) ?></td></tr>
          <tr><td>Arus Kas Bersih dari Aktivitas Pendanaan (Modal Pemilik)</td><td class="text-right"><?= rupiah($data['pendanaanNet']) ?></td></tr>
          <tr><th>Kenaikan (Penurunan) Bersih Kas &amp; Bank</th><th class="text-right"><?= rupiah($data['kenaikanBersih']) ?></th></tr>
          <tr><td>Saldo Kas &amp; Bank Awal Periode</td><td class="text-right"><?= rupiah($data['kasAwal']) ?></td></tr>
        </tbody>
        <tfoot><tr><th>SALDO KAS &amp; BANK AKHIR PERIODE</th><th class="text-right" style="color:var(--gold-700);"><?= rupiah($data['kasAkhir']) ?></th></tr></tfoot>
      </table>
      <div class="table-responsive"><table class="table">
        <thead><tr><th>Tanggal</th><th>No. Jurnal</th><th>Keterangan</th><th class="text-right">Kas Masuk</th><th class="text-right">Kas Keluar</th></tr></thead>
        <tbody>
          <?php foreach ($data['rows'] as $r): ?>
            <tr><td><?= e(tgl_indo($r['tanggal'])) ?></td><td class="font-mono"><?= e($r['no_jurnal']) ?></td><td><?= e($r['keterangan']) ?></td><td class="text-right" style="color:var(--success);"><?= $r['kas_masuk'] > 0 ? rupiah($r['kas_masuk']) : '-' ?></td><td class="text-right" style="color:var(--danger);"><?= $r['kas_keluar'] > 0 ? rupiah($r['kas_keluar']) : '-' ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>

    <?php elseif ($jenis === 'keuntungan'): $rows = $data['rows']; $totJ = 0; $totH = 0; $totL = 0; ?>
      <div class="table-responsive"><table class="table">
        <thead><tr><th>Faktur</th><th>Tanggal</th><th>Barang Emas</th><th>Kadar</th><th class="text-center">Qty</th><th class="text-right">Berat</th><th class="text-right">Nilai Jual</th><th class="text-right">HPP</th><th class="text-right">Keuntungan</th><th class="text-right">Margin</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r):
            $totJ += $r['nilai_jual_item']; $totH += $r['hpp_total']; $totL += $r['laba_kotor_item'];
            $margin = $r['nilai_jual_item'] > 0 ? ($r['laba_kotor_item'] / $r['nilai_jual_item']) * 100 : 0;
          ?>
            <tr>
              <td class="font-mono"><?= e($r['no_faktur']) ?></td>
              <td><?= e(tgl_indo($r['tanggal'])) ?></td>
              <td><?= e($r['kode_barang'] . ' - ' . $r['nama_barang']) ?></td>
              <td><?= e($r['kadar']) ?></td>
              <td class="text-center"><?= (int)$r['qty'] ?></td>
              <td class="text-right"><?= gram($r['total_gram']) ?></td>
              <td class="text-right"><?= rupiah($r['nilai_jual_item']) ?></td>
              <td class="text-right"><?= rupiah($r['hpp_total']) ?></td>
              <td class="text-right" style="color:var(--success);"><strong><?= rupiah($r['laba_kotor_item']) ?></strong></td>
              <td class="text-right"><?= number_format($margin, 2, ',', '.') ?>%</td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="6" class="text-right">TOTAL KEUNTUNGAN KOTOR PENJUALAN EMAS</th>
            <th class="text-right"><?= rupiah($totJ) ?></th>
            <th class="text-right"><?= rupiah($totH) ?></th>
            <th class="text-right" style="color:var(--success);"><?= rupiah($totL) ?></th>
            <th class="text-right"><?= $totJ > 0 ? number_format(($totL / $totJ) * 100, 2, ',', '.') : '0,00' ?>%</th>
          </tr>
        </tfoot>
      </table></div>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
