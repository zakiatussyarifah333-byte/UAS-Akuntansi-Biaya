<?php
declare(strict_types=1);

/**
 * Penyedia data terpusat untuk 12 Laporan TOKO EMAS KIA (dipakai oleh tampilan web, PDF/cetak, dan Ekspor Excel).
 */
function get_laporan_meta(): array
{
    return [
        'penjualan'        => 'Laporan Penjualan Emas',
        'pembelian'        => 'Laporan Pembelian Supplier',
        'persediaan'       => 'Laporan Persediaan Emas',
        'kartu_persediaan' => 'Laporan Kartu Persediaan',
        'hpp'              => 'Laporan Harga Pokok Penjualan (HPP)',
        'bahan_penolong'   => 'Laporan Biaya Bahan Penolong',
        'tenaga_kerja'     => 'Laporan Biaya Tenaga Kerja Tidak Langsung',
        'overhead'         => 'Laporan Biaya Overhead Lainnya',
        'laba_rugi'        => 'Laporan Laba Rugi',
        'posisi_keuangan'  => 'Laporan Posisi Keuangan (Neraca)',
        'arus_kas'         => 'Laporan Arus Kas',
        'keuntungan'       => 'Laporan Keuntungan Penjualan Emas',
    ];
}

function build_laporan_data(PDO $pdo, string $jenis, array $periode, int $barangId = 0): array
{
    $dari = $periode['dari'];
    $sampai = $periode['sampai'];

    switch ($jenis) {
        case 'penjualan':
            $st = $pdo->prepare("
                SELECT p.*, COALESCE(pl.nama_pelanggan,'Pelanggan Umum') AS nama_pelanggan
                FROM transaksi_penjualan p
                LEFT JOIN pelanggan pl ON pl.id = p.pelanggan_id
                WHERE p.status_approval = 'approved' AND p.tanggal BETWEEN ? AND ?
                ORDER BY p.tanggal ASC, p.id ASC
            ");
            $st->execute([$dari, $sampai]);
            return ['rows' => $st->fetchAll()];

        case 'pembelian':
            $st = $pdo->prepare("
                SELECT pb.*, s.nama_supplier
                FROM transaksi_pembelian pb
                JOIN supplier s ON s.id = pb.supplier_id
                WHERE pb.status_approval = 'approved' AND pb.tanggal BETWEEN ? AND ?
                ORDER BY pb.tanggal ASC, pb.id ASC
            ");
            $st->execute([$dari, $sampai]);
            return ['rows' => $st->fetchAll()];

        case 'persediaan':
            $rows = $pdo->query("
                SELECT b.*, k.nama_kategori,
                  (SELECT COALESCE(SUM(pl.qty_sisa * pl.harga_pokok_per_unit),0) FROM persediaan_layers pl WHERE pl.barang_id = b.id AND pl.qty_sisa > 0) AS nilai_buku
                FROM barang_emas b
                JOIN kategori_emas k ON k.id = b.kategori_id
                ORDER BY b.kode_barang ASC
            ")->fetchAll();
            return ['rows' => $rows];

        case 'kartu_persediaan':
            $sql = "
                SELECT m.*, b.kode_barang, b.nama_barang, b.kadar
                FROM mutasi_persediaan m
                JOIN barang_emas b ON b.id = m.barang_id
                WHERE m.tanggal BETWEEN ? AND ?
            ";
            $params = [$dari, $sampai];
            if ($barangId > 0) {
                $sql .= " AND m.barang_id = ?";
                $params[] = $barangId;
            }
            $sql .= " ORDER BY b.kode_barang ASC, m.tanggal ASC, m.id ASC";
            $st = $pdo->prepare($sql);
            $st->execute($params);
            return ['rows' => $st->fetchAll()];

        case 'hpp':
            return ['hpp' => hitung_analisis_hpp($pdo, $dari, $sampai)];

        case 'bahan_penolong':
            $st = $pdo->prepare("
                SELECT bp.*, COALESCE(kb.nama_klasifikasi,'-') AS nama_klasifikasi
                FROM biaya_bahan_penolong bp
                LEFT JOIN klasifikasi_biaya kb ON kb.id = bp.klasifikasi_id
                WHERE bp.tanggal BETWEEN ? AND ?
                ORDER BY bp.tanggal ASC, bp.id ASC
            ");
            $st->execute([$dari, $sampai]);
            return ['rows' => $st->fetchAll()];

        case 'tenaga_kerja':
            $st = $pdo->prepare("
                SELECT tkl.*, COALESCE(kb.nama_klasifikasi,'-') AS nama_klasifikasi
                FROM biaya_tenaga_kerja tkl
                LEFT JOIN klasifikasi_biaya kb ON kb.id = tkl.klasifikasi_id
                WHERE tkl.tanggal BETWEEN ? AND ?
                ORDER BY tkl.tanggal ASC, tkl.id ASC
            ");
            $st->execute([$dari, $sampai]);
            return ['rows' => $st->fetchAll()];

        case 'overhead':
            $st = $pdo->prepare("
                SELECT ov.*, COALESCE(kb.nama_klasifikasi,'-') AS nama_klasifikasi
                FROM biaya_overhead ov
                LEFT JOIN klasifikasi_biaya kb ON kb.id = ov.klasifikasi_id
                WHERE ov.tanggal BETWEEN ? AND ?
                ORDER BY ov.tanggal ASC, ov.id ASC
            ");
            $st->execute([$dari, $sampai]);
            return ['rows' => $st->fetchAll()];

        case 'laba_rugi':
            $saldo = get_saldo_akun_periode($pdo, $dari, $sampai);
            $pendapatan = [];
            $kontraPendapatan = [];
            $hpp = [];
            $beban = [];
            $totPendapatan = 0.0;
            $totKontra = 0.0;
            $totHpp = 0.0;
            $totBeban = 0.0;

            foreach ($saldo as $s) {
                if ($s['tipe_akun'] === 'Pendapatan') {
                    if ($s['saldo_normal'] === 'Kredit') {
                        $pendapatan[] = $s;
                        $totPendapatan += $s['mutasi_periode'];
                    } else {
                        $kontraPendapatan[] = $s;
                        $totKontra += $s['mutasi_periode'];
                    }
                } elseif ($s['tipe_akun'] === 'HPP') {
                    $hpp[] = $s;
                    $totHpp += $s['mutasi_periode'];
                } elseif ($s['tipe_akun'] === 'Beban') {
                    $beban[] = $s;
                    $totBeban += $s['mutasi_periode'];
                }
            }
            $penjualanBersih = $totPendapatan - $totKontra;
            $labaKotor = $penjualanBersih - $totHpp;
            $labaBersih = $labaKotor - $totBeban;
            return compact('pendapatan', 'kontraPendapatan', 'hpp', 'beban', 'totPendapatan', 'totKontra', 'penjualanBersih', 'totHpp', 'labaKotor', 'totBeban', 'labaBersih');

        case 'posisi_keuangan':
            // Posisi kumulatif dari awal s.d. $sampai
            $saldo = get_saldo_akun_periode($pdo, '2000-01-01', $sampai);
            $aset = [];
            $liabilitas = [];
            $ekuitas = [];
            $totAset = 0.0;
            $totLiabilitas = 0.0;
            $totEkuitas = 0.0;
            $labaBerjalan = 0.0;

            foreach ($saldo as $s) {
                if ($s['tipe_akun'] === 'Aset') {
                    $nilai = $s['saldo_normal'] === 'Debit' ? $s['saldo_akhir'] : -$s['saldo_akhir'];
                    $s['nilai_neraca'] = $nilai;
                    $aset[] = $s;
                    $totAset += $nilai;
                } elseif ($s['tipe_akun'] === 'Liabilitas') {
                    $s['nilai_neraca'] = $s['saldo_akhir'];
                    $liabilitas[] = $s;
                    $totLiabilitas += $s['saldo_akhir'];
                } elseif ($s['tipe_akun'] === 'Ekuitas') {
                    $s['nilai_neraca'] = $s['saldo_akhir'];
                    $ekuitas[] = $s;
                    $totEkuitas += $s['saldo_akhir'];
                } elseif ($s['tipe_akun'] === 'Pendapatan') {
                    $labaBerjalan += ($s['saldo_normal'] === 'Kredit' ? $s['saldo_akhir'] : -$s['saldo_akhir']);
                } elseif ($s['tipe_akun'] === 'HPP' || $s['tipe_akun'] === 'Beban') {
                    $labaBerjalan -= $s['saldo_akhir'];
                }
            }
            $totEkuitas += $labaBerjalan;
            return compact('aset', 'liabilitas', 'ekuitas', 'totAset', 'totLiabilitas', 'totEkuitas', 'labaBerjalan');

        case 'arus_kas':
            // Saldo kas & bank awal periode (1101 & 1102)
            $saldo = get_saldo_akun_periode($pdo, $dari, $sampai);
            $kasAwal = 0.0;
            $kasAkhir = 0.0;
            foreach ($saldo as $s) {
                if (in_array($s['kode_akun'], ['1101', '1102'], true)) {
                    $kasAwal += $s['awal_periode'];
                    $kasAkhir += $s['saldo_akhir'];
                }
            }

            // Ambil mutasi kas dari jurnal yang menyentuh akun 1101/1102
            $st = $pdo->prepare("
                SELECT jh.tanggal, jh.no_jurnal, jh.jenis_jurnal, jh.referensi_tipe, jh.keterangan,
                       SUM(CASE WHEN a.kode_akun IN ('1101','1102') THEN jd.debit ELSE 0 END) AS kas_masuk,
                       SUM(CASE WHEN a.kode_akun IN ('1101','1102') THEN jd.kredit ELSE 0 END) AS kas_keluar,
                       GROUP_CONCAT(DISTINCT CASE WHEN a.kode_akun NOT IN ('1101','1102') THEN a.kode_akun END) AS kode_lawan
                FROM jurnal_header jh
                JOIN jurnal_detail jd ON jd.jurnal_id = jh.id
                JOIN akun_akuntansi a ON a.id = jd.akun_id
                WHERE jh.tanggal BETWEEN ? AND ?
                GROUP BY jh.id
                HAVING kas_masuk > 0 OR kas_keluar > 0
                ORDER BY jh.tanggal ASC, jh.id ASC
            ");
            $st->execute([$dari, $sampai]);
            $rows = $st->fetchAll();

            $operasiMasuk = 0.0;
            $operasiKeluar = 0.0;
            $investasiNet = 0.0;
            $pendanaanNet = 0.0;

            foreach ($rows as $r) {
                $net = (float)$r['kas_masuk'] - (float)$r['kas_keluar'];
                $lawan = (string)($r['kode_lawan'] ?? '');
                if (str_contains($lawan, '1201')) {
                    $investasiNet += $net;
                } elseif (str_contains($lawan, '3101')) {
                    $pendanaanNet += $net;
                } else {
                    $operasiMasuk += (float)$r['kas_masuk'];
                    $operasiKeluar += (float)$r['kas_keluar'];
                }
            }
            $operasiNet = $operasiMasuk - $operasiKeluar;
            $kenaikanBersih = $operasiNet + $investasiNet + $pendanaanNet;

            return compact('kasAwal', 'kasAkhir', 'operasiMasuk', 'operasiKeluar', 'operasiNet', 'investasiNet', 'pendanaanNet', 'kenaikanBersih', 'rows');

        case 'keuntungan':
            $st = $pdo->prepare("
                SELECT p.no_faktur, p.tanggal, COALESCE(pl.nama_pelanggan,'Pelanggan Umum') AS nama_pelanggan,
                       b.kode_barang, b.nama_barang, b.kadar, d.qty, (d.qty * d.berat_gram) AS total_gram,
                       d.subtotal_emas, d.ongkos_pembuatan, p.diskon,
                       (d.subtotal_emas + d.ongkos_pembuatan) AS nilai_jual_item,
                       d.hpp_total,
                       ((d.subtotal_emas + d.ongkos_pembuatan) - d.hpp_total) AS laba_kotor_item
                FROM transaksi_penjualan_detail d
                JOIN transaksi_penjualan p ON p.id = d.penjualan_id
                JOIN barang_emas b ON b.id = d.barang_id
                LEFT JOIN pelanggan pl ON pl.id = p.pelanggan_id
                WHERE p.status_approval = 'approved' AND p.tanggal BETWEEN ? AND ?
                ORDER BY p.tanggal ASC, p.id ASC
            ");
            $st->execute([$dari, $sampai]);
            return ['rows' => $st->fetchAll()];
    }

    return ['rows' => []];
}
