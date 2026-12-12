<?php
declare(strict_types=1);

/**
 * Mesin Akuntansi, Persediaan Perpetual, HPP (FIFO & Weighted Average), & Penjurnalan Otomatis.
 */

function get_setting(PDO $pdo, string $key, string $default = ''): string
{
    $stmt = $pdo->prepare("SELECT nilai FROM pengaturan WHERE kunci = ? LIMIT 1");
    $stmt->execute([$key]);
    $val = $stmt->fetchColumn();
    return $val !== false ? (string)$val : $default;
}

function set_setting(PDO $pdo, string $key, string $value): void
{
    $stmt = $pdo->prepare("INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)");
    $stmt->execute([$key, $value]);
}

function get_akun_id_by_kode(PDO $pdo, string $kode): int
{
    static $cache = [];
    if (isset($cache[$kode])) {
        return $cache[$kode];
    }
    $stmt = $pdo->prepare("SELECT id FROM akun_akuntansi WHERE kode_akun = ? LIMIT 1");
    $stmt->execute([$kode]);
    $id = $stmt->fetchColumn();
    if (!$id) {
        throw new RuntimeException("Akun akuntansi dengan kode {$kode} tidak ditemukan.");
    }
    $cache[$kode] = (int)$id;
    return (int)$id;
}

function get_akun_kas_bank_by_metode(PDO $pdo, string $metode): int
{
    return match ($metode) {
        'Tunai'         => get_akun_id_by_kode($pdo, '1101'),
        'Transfer Bank' => get_akun_id_by_kode($pdo, '1102'),
        'QRIS'          => get_akun_id_by_kode($pdo, '1102'),
        'Kredit'        => get_akun_id_by_kode($pdo, '2101'),
        'Kurangi Utang' => get_akun_id_by_kode($pdo, '2101'),
        default         => get_akun_id_by_kode($pdo, '1101'),
    };
}

/**
 * Mencatat jurnal double-entry dan memastikan total Debit == total Kredit.
 */
function buat_jurnal(PDO $pdo, array $header, array $lines): int
{
    if (count($lines) < 2) {
        throw new RuntimeException('Jurnal minimal memiliki 2 baris (debit dan kredit).');
    }

    $totalDebit = 0.0;
    $totalKredit = 0.0;
    foreach ($lines as $line) {
        $d = round((float)($line['debit'] ?? 0), 2);
        $k = round((float)($line['kredit'] ?? 0), 2);
        if ($d < 0 || $k < 0) {
            throw new RuntimeException('Nilai debit/kredit tidak boleh negatif.');
        }
        $totalDebit += $d;
        $totalKredit += $k;
    }

    $totalDebit = round($totalDebit, 2);
    $totalKredit = round($totalKredit, 2);

    if (abs($totalDebit - $totalKredit) >= 0.01 || $totalDebit <= 0) {
        throw new RuntimeException("Jurnal tidak seimbang! Total Debit ({$totalDebit}) != Total Kredit ({$totalKredit}).");
    }

    $noJurnal = generate_kode_transaksi($pdo, 'jurnal_header', 'no_jurnal', 'JRN', $header['tanggal']);
    $stmt = $pdo->prepare("
        INSERT INTO jurnal_header (no_jurnal, tanggal, jenis_jurnal, referensi_tipe, referensi_id, referensi_no, keterangan, total_debit, total_kredit, user_id)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $noJurnal,
        $header['tanggal'],
        $header['jenis_jurnal'] ?? 'umum',
        $header['referensi_tipe'] ?? null,
        $header['referensi_id'] ?? null,
        $header['referensi_no'] ?? null,
        $header['keterangan'],
        $totalDebit,
        $totalKredit,
        $header['user_id'],
    ]);
    $jurnalId = (int)$pdo->lastInsertId();

    $stmtLine = $pdo->prepare("
        INSERT INTO jurnal_detail (jurnal_id, akun_id, debit, kredit, keterangan_baris)
        VALUES (?, ?, ?, ?, ?)
    ");
    foreach ($lines as $line) {
        $d = round((float)($line['debit'] ?? 0), 2);
        $k = round((float)($line['kredit'] ?? 0), 2);
        if ($d == 0.0 && $k == 0.0) {
            continue;
        }
        $stmtLine->execute([
            $jurnalId,
            (int)$line['akun_id'],
            $d,
            $k,
            $line['keterangan_baris'] ?? null,
        ]);
    }

    return $jurnalId;
}

function get_nilai_persediaan_barang(PDO $pdo, int $barangId): float
{
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(qty_sisa * harga_pokok_per_unit), 0) FROM persediaan_layers WHERE barang_id = ? AND qty_sisa > 0");
    $stmt->execute([$barangId]);
    return round((float)$stmt->fetchColumn(), 2);
}

function tambah_layer_persediaan(
    PDO $pdo,
    int $barangId,
    string $tanggal,
    string $sumberTipe,
    ?int $sumberId,
    int $qty,
    float $beratPerUnit,
    float $hargaPokokPerUnit
): void {
    if ($qty <= 0) {
        return;
    }
    $stmt = $pdo->prepare("
        INSERT INTO persediaan_layers (barang_id, tanggal, sumber_tipe, sumber_id, qty_awal, qty_sisa, berat_gram_per_unit, harga_pokok_per_unit)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$barangId, $tanggal, $sumberTipe, $sumberId, $qty, $qty, $beratPerUnit, round($hargaPokokPerUnit, 2)]);
}

/**
 * Menghitung HPP dan mengurangi layer persediaan sesuai metode aktif (FIFO atau AVERAGE).
 */
function hitung_dan_keluarkan_hpp(PDO $pdo, int $barangId, int $qtyKeluar, ?string $metode = null): float
{
    if ($qtyKeluar <= 0) {
        return 0.0;
    }
    $metode = $metode ?: get_setting($pdo, 'metode_hpp', 'FIFO');

    $stmt = $pdo->prepare("SELECT * FROM persediaan_layers WHERE barang_id = ? AND qty_sisa > 0 ORDER BY tanggal ASC, id ASC FOR UPDATE");
    $stmt->execute([$barangId]);
    $layers = $stmt->fetchAll();

    $totalQty = 0;
    $totalNilai = 0.0;
    foreach ($layers as $l) {
        $totalQty += (int)$l['qty_sisa'];
        $totalNilai += ((int)$l['qty_sisa']) * (float)$l['harga_pokok_per_unit'];
    }

    if ($totalQty < $qtyKeluar) {
        // Fallback jika ada barang lama tanpa layer, ambil harga_beli_per_gram * berat
        $bStmt = $pdo->prepare("SELECT nama_barang, stok, berat_gram, harga_beli_per_gram FROM barang_emas WHERE id = ? FOR UPDATE");
        $bStmt->execute([$barangId]);
        $brg = $bStmt->fetch();
        if (!$brg || (int)$brg['stok'] < $qtyKeluar) {
            throw new RuntimeException("Stok barang tidak mencukupi untuk pengeluaran {$qtyKeluar} unit.");
        }
        $selisihQty = (int)$brg['stok'] - $totalQty;
        if ($selisihQty > 0) {
            $unitCost = (float)$brg['berat_gram'] * (float)$brg['harga_beli_per_gram'];
            tambah_layer_persediaan($pdo, $barangId, date('Y-m-d'), 'saldo_awal', null, $selisihQty, (float)$brg['berat_gram'], $unitCost);
            return hitung_dan_keluarkan_hpp($pdo, $barangId, $qtyKeluar, $metode);
        }
        throw new RuntimeException("Layer persediaan barang {$brg['nama_barang']} tidak mencukupi.");
    }

    if ($metode === 'AVERAGE') {
        $avgUnitCost = $totalNilai / $totalQty;
        $hppTotal = round($avgUnitCost * $qtyKeluar, 2);

        $sisa = $qtyKeluar;
        $updQty = $pdo->prepare("UPDATE persediaan_layers SET qty_sisa = ? WHERE id = ?");
        $updCost = $pdo->prepare("UPDATE persediaan_layers SET harga_pokok_per_unit = ? WHERE id = ?");
        foreach ($layers as $l) {
            $avail = (int)$l['qty_sisa'];
            if ($sisa > 0) {
                $take = min($avail, $sisa);
                $newSisa = $avail - $take;
                $updQty->execute([$newSisa, $l['id']]);
                if ($newSisa > 0) {
                    $updCost->execute([round($avgUnitCost, 2), $l['id']]);
                }
                $sisa -= $take;
            } else {
                $updCost->execute([round($avgUnitCost, 2), $l['id']]);
            }
        }
        return $hppTotal;
    }

    // Default: FIFO
    $sisa = $qtyKeluar;
    $hppTotal = 0.0;
    $upd = $pdo->prepare("UPDATE persediaan_layers SET qty_sisa = ? WHERE id = ?");
    foreach ($layers as $l) {
        if ($sisa <= 0) {
            break;
        }
        $avail = (int)$l['qty_sisa'];
        $take = min($avail, $sisa);
        $hppTotal += $take * (float)$l['harga_pokok_per_unit'];
        $upd->execute([$avail - $take, $l['id']]);
        $sisa -= $take;
    }
    return round($hppTotal, 2);
}

/**
 * Memperbarui stok pada tabel barang_emas & menulis baris di mutasi_persediaan (Kartu Persediaan).
 */
function catat_mutasi_persediaan(
    PDO $pdo,
    int $barangId,
    string $tanggal,
    string $jenisMutasi,
    string $refNo,
    int $qtyMasuk,
    int $qtyKeluar,
    float $nilaiMasuk,
    float $nilaiKeluar,
    string $keterangan = ''
): void {
    $stmt = $pdo->prepare("SELECT stok, berat_gram, status_barang FROM barang_emas WHERE id = ? FOR UPDATE");
    $stmt->execute([$barangId]);
    $barang = $stmt->fetch();
    if (!$barang) {
        throw new RuntimeException('Barang emas tidak ditemukan.');
    }

    $stokBaru = (int)$barang['stok'] + $qtyMasuk - $qtyKeluar;
    if ($stokBaru < 0) {
        throw new RuntimeException('Stok barang tidak boleh menjadi negatif.');
    }

    $statusBaru = $barang['status_barang'];
    if ($statusBaru !== 'nonaktif') {
        $statusBaru = $stokBaru > 0 ? 'tersedia' : 'habis';
    }

    $upd = $pdo->prepare("UPDATE barang_emas SET stok = ?, status_barang = ? WHERE id = ?");
    $upd->execute([$stokBaru, $statusBaru, $barangId]);

    $berat = (float)$barang['berat_gram'];
    $gramMasuk = round($qtyMasuk * $berat, 3);
    $gramKeluar = round($qtyKeluar * $berat, 3);
    $saldoGram = round($stokBaru * $berat, 3);
    $saldoNilai = get_nilai_persediaan_barang($pdo, $barangId);

    $ins = $pdo->prepare("
        INSERT INTO mutasi_persediaan (
            tanggal, barang_id, jenis_mutasi, referensi_no,
            qty_masuk, qty_keluar, gram_masuk, gram_keluar,
            nilai_masuk, nilai_keluar, saldo_qty, saldo_gram, saldo_nilai, keterangan
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $ins->execute([
        $tanggal, $barangId, $jenisMutasi, $refNo,
        $qtyMasuk, $qtyKeluar, $gramMasuk, $gramKeluar,
        round($nilaiMasuk, 2), round($nilaiKeluar, 2),
        $stokBaru, $saldoGram, $saldoNilai, $keterangan,
    ]);
}

function eksekusi_penjualan(PDO $pdo, int $penjualanId, int $actorUserId): void
{
    $stmt = $pdo->prepare("SELECT p.*, pl.nama_pelanggan FROM transaksi_penjualan p LEFT JOIN pelanggan pl ON pl.id = p.pelanggan_id WHERE p.id = ? FOR UPDATE");
    $stmt->execute([$penjualanId]);
    $pj = $stmt->fetch();
    if (!$pj) {
        throw new RuntimeException('Transaksi penjualan tidak ditemukan.');
    }

    // Pastikan belum pernah dijurnal
    $chk = $pdo->prepare("SELECT id FROM jurnal_header WHERE referensi_tipe = 'penjualan' AND referensi_id = ? LIMIT 1");
    $chk->execute([$penjualanId]);
    if ($chk->fetchColumn()) {
        return;
    }

    $detStmt = $pdo->prepare("SELECT * FROM transaksi_penjualan_detail WHERE penjualan_id = ?");
    $detStmt->execute([$penjualanId]);
    $details = $detStmt->fetchAll();

    $totalHpp = 0.0;
    $updDet = $pdo->prepare("UPDATE transaksi_penjualan_detail SET hpp_total = ? WHERE id = ?");
    $pelangganNama = $pj['nama_pelanggan'] ?: 'Pelanggan Umum';

    foreach ($details as $d) {
        $hppItem = hitung_dan_keluarkan_hpp($pdo, (int)$d['barang_id'], (int)$d['qty']);
        $updDet->execute([$hppItem, $d['id']]);
        $totalHpp += $hppItem;

        catat_mutasi_persediaan(
            $pdo,
            (int)$d['barang_id'],
            $pj['tanggal'],
            'keluar_penjualan',
            $pj['no_faktur'],
            0,
            (int)$d['qty'],
            0.0,
            $hppItem,
            "Penjualan ke {$pelangganNama}"
        );
    }

    $totalHpp = round($totalHpp, 2);
    $updPj = $pdo->prepare("UPDATE transaksi_penjualan SET total_hpp = ? WHERE id = ?");
    $updPj->execute([$totalHpp, $penjualanId]);

    $akunKas = get_akun_kas_bank_by_metode($pdo, $pj['metode_pembayaran']);
    $akunPenjualan = get_akun_id_by_kode($pdo, '4101');
    $akunOngkos = get_akun_id_by_kode($pdo, '4102');
    $akunDiskon = get_akun_id_by_kode($pdo, '4104');
    $akunHpp = get_akun_id_by_kode($pdo, '5101');
    $akunPersediaan = get_akun_id_by_kode($pdo, '1104');

    $lines = [
        ['akun_id' => $akunKas, 'debit' => (float)$pj['total_pembayaran'], 'kredit' => 0, 'keterangan_baris' => "Penerimaan {$pj['metode_pembayaran']} {$pj['no_faktur']}"],
    ];
    if ((float)$pj['diskon'] > 0) {
        $lines[] = ['akun_id' => $akunDiskon, 'debit' => (float)$pj['diskon'], 'kredit' => 0, 'keterangan_baris' => "Potongan penjualan {$pj['no_faktur']}"];
    }
    $lines[] = ['akun_id' => $akunPenjualan, 'debit' => 0, 'kredit' => (float)$pj['subtotal'], 'keterangan_baris' => "Pendapatan penjualan emas {$pj['no_faktur']}"];
    if ((float)$pj['total_ongkos'] > 0) {
        $lines[] = ['akun_id' => $akunOngkos, 'debit' => 0, 'kredit' => (float)$pj['total_ongkos'], 'keterangan_baris' => "Pendapatan ongkos pembuatan {$pj['no_faktur']}"];
    }
    if ($totalHpp > 0) {
        $lines[] = ['akun_id' => $akunHpp, 'debit' => $totalHpp, 'kredit' => 0, 'keterangan_baris' => "Harga Pokok Penjualan {$pj['no_faktur']}"];
        $lines[] = ['akun_id' => $akunPersediaan, 'debit' => 0, 'kredit' => $totalHpp, 'keterangan_baris' => "Pengurangan Persediaan Emas {$pj['no_faktur']}"];
    }

    buat_jurnal($pdo, [
        'tanggal'        => $pj['tanggal'],
        'jenis_jurnal'   => 'penjualan',
        'referensi_tipe' => 'penjualan',
        'referensi_id'   => $penjualanId,
        'referensi_no'   => $pj['no_faktur'],
        'keterangan'     => "Penjualan Emas & HPP {$pj['no_faktur']} ({$pj['metode_pembayaran']})",
        'user_id'        => $actorUserId,
    ], $lines);
}

function eksekusi_pembelian(PDO $pdo, int $pembelianId, int $actorUserId): void
{
    $stmt = $pdo->prepare("SELECT pb.*, s.nama_supplier FROM transaksi_pembelian pb JOIN supplier s ON s.id = pb.supplier_id WHERE pb.id = ? FOR UPDATE");
    $stmt->execute([$pembelianId]);
    $pb = $stmt->fetch();
    if (!$pb) {
        throw new RuntimeException('Transaksi pembelian tidak ditemukan.');
    }

    $chk = $pdo->prepare("SELECT id FROM jurnal_header WHERE referensi_tipe = 'pembelian' AND referensi_id = ? LIMIT 1");
    $chk->execute([$pembelianId]);
    if ($chk->fetchColumn()) {
        return;
    }

    $detStmt = $pdo->prepare("SELECT * FROM transaksi_pembelian_detail WHERE pembelian_id = ?");
    $detStmt->execute([$pembelianId]);
    $details = $detStmt->fetchAll();

    $updHarga = $pdo->prepare("UPDATE barang_emas SET harga_beli_per_gram = ? WHERE id = ?");
    foreach ($details as $d) {
        $unitCost = (float)$d['subtotal'] / (int)$d['qty'];
        tambah_layer_persediaan($pdo, (int)$d['barang_id'], $pb['tanggal'], 'pembelian', $pembelianId, (int)$d['qty'], (float)$d['berat_gram'], $unitCost);
        $updHarga->execute([(float)$d['harga_beli_per_gram'], $d['barang_id']]);
        catat_mutasi_persediaan(
            $pdo,
            (int)$d['barang_id'],
            $pb['tanggal'],
            'masuk_pembelian',
            $pb['no_pembelian'],
            (int)$d['qty'],
            0,
            (float)$d['subtotal'],
            0.0,
            "Pembelian dari {$pb['nama_supplier']}"
        );
    }

    $akunPersediaan = get_akun_id_by_kode($pdo, '1104');
    $akunBayar = get_akun_kas_bank_by_metode($pdo, $pb['metode_pembayaran']);

    buat_jurnal($pdo, [
        'tanggal'        => $pb['tanggal'],
        'jenis_jurnal'   => 'pembelian',
        'referensi_tipe' => 'pembelian',
        'referensi_id'   => $pembelianId,
        'referensi_no'   => $pb['no_pembelian'],
        'keterangan'     => "Pembelian emas dari {$pb['nama_supplier']} ({$pb['metode_pembayaran']})",
        'user_id'        => $actorUserId,
    ], [
        ['akun_id' => $akunPersediaan, 'debit' => (float)$pb['total_pembelian'], 'kredit' => 0, 'keterangan_baris' => "Persediaan Barang Emas masuk {$pb['no_pembelian']}"],
        ['akun_id' => $akunBayar, 'debit' => 0, 'kredit' => (float)$pb['total_pembelian'], 'keterangan_baris' => "Pembayaran {$pb['metode_pembayaran']} ke {$pb['nama_supplier']}"],
    ]);
}

function eksekusi_buyback(PDO $pdo, int $buybackId, int $actorUserId): void
{
    $stmt = $pdo->prepare("SELECT bb.*, b.nama_barang FROM transaksi_buyback bb JOIN barang_emas b ON b.id = bb.barang_id WHERE bb.id = ? FOR UPDATE");
    $stmt->execute([$buybackId]);
    $bb = $stmt->fetch();
    if (!$bb) {
        throw new RuntimeException('Transaksi buyback tidak ditemukan.');
    }

    $chk = $pdo->prepare("SELECT id FROM jurnal_header WHERE referensi_tipe = 'buyback' AND referensi_id = ? LIMIT 1");
    $chk->execute([$buybackId]);
    if ($chk->fetchColumn()) {
        return;
    }

    $qty = (int)$bb['qty'];
    $unitCost = (float)$bb['total_bayar'] / $qty;
    tambah_layer_persediaan($pdo, (int)$bb['barang_id'], $bb['tanggal'], 'buyback', $buybackId, $qty, (float)$bb['berat_gram'], $unitCost);
    catat_mutasi_persediaan(
        $pdo,
        (int)$bb['barang_id'],
        $bb['tanggal'],
        'masuk_buyback',
        $bb['no_buyback'],
        $qty,
        0,
        (float)$bb['total_bayar'],
        0.0,
        "Buyback emas {$bb['nama_barang']}"
    );

    $akunPersediaan = get_akun_id_by_kode($pdo, '1104');
    $akunBayar = get_akun_kas_bank_by_metode($pdo, $bb['metode_pembayaran']);

    buat_jurnal($pdo, [
        'tanggal'        => $bb['tanggal'],
        'jenis_jurnal'   => 'pembelian',
        'referensi_tipe' => 'buyback',
        'referensi_id'   => $buybackId,
        'referensi_no'   => $bb['no_buyback'],
        'keterangan'     => "Buyback emas {$bb['nama_barang']} ({$bb['metode_pembayaran']})",
        'user_id'        => $actorUserId,
    ], [
        ['akun_id' => $akunPersediaan, 'debit' => (float)$bb['total_bayar'], 'kredit' => 0, 'keterangan_baris' => "Penerimaan emas buyback {$bb['no_buyback']}"],
        ['akun_id' => $akunBayar, 'debit' => 0, 'kredit' => (float)$bb['total_bayar'], 'keterangan_baris' => "Pembayaran buyback {$bb['metode_pembayaran']}"],
    ]);
}

function eksekusi_retur(PDO $pdo, int $returId, int $actorUserId): void
{
    $stmt = $pdo->prepare("SELECT r.*, b.nama_barang, b.berat_gram AS unit_gram, b.harga_beli_per_gram FROM transaksi_retur r JOIN barang_emas b ON b.id = r.barang_id WHERE r.id = ? FOR UPDATE");
    $stmt->execute([$returId]);
    $r = $stmt->fetch();
    if (!$r) {
        throw new RuntimeException('Transaksi retur tidak ditemukan.');
    }

    $chk = $pdo->prepare("SELECT id FROM jurnal_header WHERE referensi_tipe = 'retur' AND referensi_id = ? LIMIT 1");
    $chk->execute([$returId]);
    if ($chk->fetchColumn()) {
        return;
    }

    $akunPersediaan = get_akun_id_by_kode($pdo, '1104');
    $akunKas = get_akun_kas_bank_by_metode($pdo, $r['metode_pembayaran']);

    if ($r['jenis_retur'] === 'penjualan') {
        $hppRetur = (float)$r['hpp_retur'];
        if ($hppRetur <= 0) {
            $hppRetur = round((float)$r['qty'] * (float)$r['unit_gram'] * (float)$r['harga_beli_per_gram'], 2);
            $pdo->prepare("UPDATE transaksi_retur SET hpp_retur = ? WHERE id = ?")->execute([$hppRetur, $returId]);
        }
        $unitCost = $hppRetur / (int)$r['qty'];
        tambah_layer_persediaan($pdo, (int)$r['barang_id'], $r['tanggal'], 'retur_penjualan', $returId, (int)$r['qty'], (float)$r['unit_gram'], $unitCost);
        catat_mutasi_persediaan(
            $pdo,
            (int)$r['barang_id'],
            $r['tanggal'],
            'masuk_retur_jual',
            $r['no_retur'],
            (int)$r['qty'],
            0,
            $hppRetur,
            0.0,
            "Retur penjualan {$r['referensi_no']}: {$r['alasan']}"
        );

        $akunReturJual = get_akun_id_by_kode($pdo, '4103');
        $akunHpp = get_akun_id_by_kode($pdo, '5101');
        buat_jurnal($pdo, [
            'tanggal'        => $r['tanggal'],
            'jenis_jurnal'   => 'penjualan',
            'referensi_tipe' => 'retur',
            'referensi_id'   => $returId,
            'referensi_no'   => $r['no_retur'],
            'keterangan'     => "Retur Penjualan {$r['no_retur']} (Ref: {$r['referensi_no']})",
            'user_id'        => $actorUserId,
        ], [
            ['akun_id' => $akunReturJual, 'debit' => (float)$r['nilai_retur'], 'kredit' => 0, 'keterangan_baris' => "Retur penjualan {$r['no_retur']}"],
            ['akun_id' => $akunKas, 'debit' => 0, 'kredit' => (float)$r['nilai_retur'], 'keterangan_baris' => "Pengembalian dana retur {$r['metode_pembayaran']}"],
            ['akun_id' => $akunPersediaan, 'debit' => $hppRetur, 'kredit' => 0, 'keterangan_baris' => "Pengembalian stok ke persediaan {$r['no_retur']}"],
            ['akun_id' => $akunHpp, 'debit' => 0, 'kredit' => $hppRetur, 'keterangan_baris' => "Pembalikan HPP retur penjualan {$r['no_retur']}"],
        ]);
    } else {
        // Retur pembelian
        $hppKeluar = hitung_dan_keluarkan_hpp($pdo, (int)$r['barang_id'], (int)$r['qty']);
        catat_mutasi_persediaan(
            $pdo,
            (int)$r['barang_id'],
            $r['tanggal'],
            'keluar_retur_beli',
            $r['no_retur'],
            0,
            (int)$r['qty'],
            0.0,
            (float)$r['nilai_retur'],
            "Retur pembelian {$r['referensi_no']}: {$r['alasan']}"
        );

        $lines = [
            ['akun_id' => $akunKas, 'debit' => (float)$r['nilai_retur'], 'kredit' => 0, 'keterangan_baris' => "Pengembalian dari supplier {$r['no_retur']}"],
            ['akun_id' => $akunPersediaan, 'debit' => 0, 'kredit' => (float)$r['nilai_retur'], 'keterangan_baris' => "Pengurangan persediaan retur pembelian {$r['no_retur']}"],
        ];
        // Jika nilai_retur berbeda dengan $hppKeluar, selisih disesuaikan ke HPP agar nilai buku = nilai layer
        $diff = round($hppKeluar - (float)$r['nilai_retur'], 2);
        if (abs($diff) >= 0.01) {
            $akunHpp = get_akun_id_by_kode($pdo, '5101');
            $lines[1]['kredit'] = $hppKeluar;
            if ($diff > 0) {
                $lines[] = ['akun_id' => $akunHpp, 'debit' => $diff, 'kredit' => 0, 'keterangan_baris' => 'Selisih nilai retur pembelian'];
            } else {
                $lines[] = ['akun_id' => $akunHpp, 'debit' => 0, 'kredit' => abs($diff), 'keterangan_baris' => 'Selisih nilai retur pembelian'];
            }
        }

        buat_jurnal($pdo, [
            'tanggal'        => $r['tanggal'],
            'jenis_jurnal'   => 'pembelian',
            'referensi_tipe' => 'retur',
            'referensi_id'   => $returId,
            'referensi_no'   => $r['no_retur'],
            'keterangan'     => "Retur Pembelian {$r['no_retur']} (Ref: {$r['referensi_no']})",
            'user_id'        => $actorUserId,
        ], $lines);
    }
}

function eksekusi_penyesuaian_stok(PDO $pdo, int $adjId, int $actorUserId): void
{
    $stmt = $pdo->prepare("SELECT ps.*, b.nama_barang, b.berat_gram, b.harga_beli_per_gram FROM penyesuaian_stok ps JOIN barang_emas b ON b.id = ps.barang_id WHERE ps.id = ? FOR UPDATE");
    $stmt->execute([$adjId]);
    $ps = $stmt->fetch();
    if (!$ps) {
        throw new RuntimeException('Data penyesuaian stok tidak ditemukan.');
    }

    $chk = $pdo->prepare("SELECT id FROM jurnal_header WHERE referensi_tipe = 'penyesuaian_stok' AND referensi_id = ? LIMIT 1");
    $chk->execute([$adjId]);
    if ($chk->fetchColumn()) {
        return;
    }

    $selisih = (int)$ps['selisih'];
    if ($selisih === 0) {
        return;
    }

    $akunPersediaan = get_akun_id_by_kode($pdo, '1104');
    $akunHpp = get_akun_id_by_kode($pdo, '5101');

    if ($selisih > 0) {
        $nilai = round((float)$ps['nilai_penyesuaian'], 2);
        $unitCost = $nilai / $selisih;
        tambah_layer_persediaan($pdo, (int)$ps['barang_id'], $ps['tanggal'], 'penyesuaian', $adjId, $selisih, (float)$ps['berat_gram'], $unitCost);
        catat_mutasi_persediaan($pdo, (int)$ps['barang_id'], $ps['tanggal'], 'penyesuaian_tambah', $ps['no_penyesuaian'], $selisih, 0, $nilai, 0.0, $ps['alasan']);

        buat_jurnal($pdo, [
            'tanggal'        => $ps['tanggal'],
            'jenis_jurnal'   => 'umum',
            'referensi_tipe' => 'penyesuaian_stok',
            'referensi_id'   => $adjId,
            'referensi_no'   => $ps['no_penyesuaian'],
            'keterangan'     => "Penyesuaian Stok Tambah {$ps['nama_barang']} ({$ps['no_penyesuaian']})",
            'user_id'        => $actorUserId,
        ], [
            ['akun_id' => $akunPersediaan, 'debit' => $nilai, 'kredit' => 0, 'keterangan_baris' => 'Penambahan persediaan hasil stock opname'],
            ['akun_id' => $akunHpp, 'debit' => 0, 'kredit' => $nilai, 'keterangan_baris' => 'Koreksi HPP selisih opname lebih'],
        ]);
    } else {
        $qtyKurang = abs($selisih);
        $nilai = hitung_dan_keluarkan_hpp($pdo, (int)$ps['barang_id'], $qtyKurang);
        $pdo->prepare("UPDATE penyesuaian_stok SET nilai_penyesuaian = ? WHERE id = ?")->execute([$nilai, $adjId]);
        catat_mutasi_persediaan($pdo, (int)$ps['barang_id'], $ps['tanggal'], 'penyesuaian_kurang', $ps['no_penyesuaian'], 0, $qtyKurang, 0.0, $nilai, $ps['alasan']);

        buat_jurnal($pdo, [
            'tanggal'        => $ps['tanggal'],
            'jenis_jurnal'   => 'umum',
            'referensi_tipe' => 'penyesuaian_stok',
            'referensi_id'   => $adjId,
            'referensi_no'   => $ps['no_penyesuaian'],
            'keterangan'     => "Penyesuaian Stok Kurang {$ps['nama_barang']} ({$ps['no_penyesuaian']})",
            'user_id'        => $actorUserId,
        ], [
            ['akun_id' => $akunHpp, 'debit' => $nilai, 'kredit' => 0, 'keterangan_baris' => 'Selisih kurang stock opname'],
            ['akun_id' => $akunPersediaan, 'debit' => 0, 'kredit' => $nilai, 'keterangan_baris' => 'Pengurangan persediaan hasil stock opname'],
        ]);
    }
}

function eksekusi_transaksi_kas(PDO $pdo, int $kasId, int $actorUserId): void
{
    $stmt = $pdo->prepare("SELECT * FROM transaksi_kas WHERE id = ? FOR UPDATE");
    $stmt->execute([$kasId]);
    $kas = $stmt->fetch();
    if (!$kas) {
        throw new RuntimeException('Transaksi kas tidak ditemukan.');
    }

    $chk = $pdo->prepare("SELECT id FROM jurnal_header WHERE referensi_tipe = 'transaksi_kas' AND referensi_id = ? LIMIT 1");
    $chk->execute([$kasId]);
    if ($chk->fetchColumn()) {
        return;
    }

    if ($kas['jenis'] === 'penerimaan') {
        $lines = [
            ['akun_id' => (int)$kas['akun_kas_id'], 'debit' => (float)$kas['jumlah'], 'kredit' => 0, 'keterangan_baris' => $kas['keterangan']],
            ['akun_id' => (int)$kas['akun_lawan_id'], 'debit' => 0, 'kredit' => (float)$kas['jumlah'], 'keterangan_baris' => $kas['keterangan']],
        ];
        $jenisJurnal = 'penerimaan_kas';
    } else {
        $lines = [
            ['akun_id' => (int)$kas['akun_lawan_id'], 'debit' => (float)$kas['jumlah'], 'kredit' => 0, 'keterangan_baris' => $kas['keterangan']],
            ['akun_id' => (int)$kas['akun_kas_id'], 'debit' => 0, 'kredit' => (float)$kas['jumlah'], 'keterangan_baris' => $kas['keterangan']],
        ];
        $jenisJurnal = 'pengeluaran_kas';
    }

    buat_jurnal($pdo, [
        'tanggal'        => $kas['tanggal'],
        'jenis_jurnal'   => $jenisJurnal,
        'referensi_tipe' => 'transaksi_kas',
        'referensi_id'   => $kasId,
        'referensi_no'   => $kas['no_transaksi'],
        'keterangan'     => ucfirst($kas['jenis']) . " Kas {$kas['no_transaksi']}: {$kas['keterangan']}",
        'user_id'        => $actorUserId,
    ], $lines);
}

/**
 * Menghitung ringkasan HPP periodik/perpetual (Persediaan Awal, Pembelian Bersih, Persediaan Akhir, HPP)
 * serta rincian per jenis barang dan berat emas.
 */
function hitung_analisis_hpp(PDO $pdo, string $dari, string $sampai, string $metode = null): array
{
    $metode = $metode ?: get_setting($pdo, 'metode_hpp', 'FIFO');

    // Ambil semua barang emas aktif
    $barangList = $pdo->query("
        SELECT b.*, k.nama_kategori
        FROM barang_emas b
        JOIN kategori_emas k ON k.id = b.kategori_id
        ORDER BY b.kode_barang ASC
    ")->fetchAll();

    $items = [];
    $totalPersediaanAwal = 0.0;
    $totalPembelianBersih = 0.0;
    $totalPersediaanAkhir = 0.0;
    $totalHpp = 0.0;
    $totalGramTerjual = 0.0;
    $totalQtyTerjual = 0;

    foreach ($barangList as $b) {
        $bid = (int)$b['id'];

        // Saldo awal sebelum $dari dari mutasi_persediaan
        $stAwal = $pdo->prepare("
            SELECT saldo_qty, saldo_gram, saldo_nilai
            FROM mutasi_persediaan
            WHERE barang_id = ? AND tanggal < ?
            ORDER BY tanggal DESC, id DESC LIMIT 1
        ");
        $stAwal->execute([$bid, $dari]);
        $awalRow = $stAwal->fetch();

        // Jika belum ada mutasi sebelum $dari, cek apakah ada mutasi 'saldo_awal' pada tanggal == $dari
        $awalQty = $awalRow ? (int)$awalRow['saldo_qty'] : 0;
        $awalGram = $awalRow ? (float)$awalRow['saldo_gram'] : 0.0;
        $awalNilai = $awalRow ? (float)$awalRow['saldo_nilai'] : 0.0;

        if (!$awalRow) {
            $saStmt = $pdo->prepare("
                SELECT qty_masuk, gram_masuk, nilai_masuk
                FROM mutasi_persediaan
                WHERE barang_id = ? AND tanggal = ? AND jenis_mutasi = 'saldo_awal'
                ORDER BY id ASC LIMIT 1
            ");
            $saStmt->execute([$bid, $dari]);
            if ($sa = $saStmt->fetch()) {
                $awalQty = (int)$sa['qty_masuk'];
                $awalGram = (float)$sa['gram_masuk'];
                $awalNilai = (float)$sa['nilai_masuk'];
            }
        }

        // Pembelian Bersih dalam periode (pembelian + buyback - retur pembelian)
        $mutStmt = $pdo->prepare("
            SELECT
                COALESCE(SUM(CASE WHEN jenis_mutasi IN ('masuk_pembelian','masuk_buyback','penyesuaian_tambah') THEN qty_masuk ELSE 0 END), 0) AS qty_beli,
                COALESCE(SUM(CASE WHEN jenis_mutasi IN ('masuk_pembelian','masuk_buyback','penyesuaian_tambah') THEN gram_masuk ELSE 0 END), 0) AS gram_beli,
                COALESCE(SUM(CASE WHEN jenis_mutasi IN ('masuk_pembelian','masuk_buyback','penyesuaian_tambah') THEN nilai_masuk ELSE 0 END), 0) AS nilai_beli,
                COALESCE(SUM(CASE WHEN jenis_mutasi IN ('keluar_retur_beli') THEN qty_keluar ELSE 0 END), 0) AS qty_ret_beli,
                COALESCE(SUM(CASE WHEN jenis_mutasi IN ('keluar_retur_beli') THEN gram_keluar ELSE 0 END), 0) AS gram_ret_beli,
                COALESCE(SUM(CASE WHEN jenis_mutasi IN ('keluar_retur_beli') THEN nilai_keluar ELSE 0 END), 0) AS nilai_ret_beli,
                COALESCE(SUM(CASE WHEN jenis_mutasi IN ('keluar_penjualan','penyesuaian_kurang') THEN qty_keluar ELSE 0 END), 0) AS qty_jual,
                COALESCE(SUM(CASE WHEN jenis_mutasi IN ('keluar_penjualan','penyesuaian_kurang') THEN gram_keluar ELSE 0 END), 0) AS gram_jual,
                COALESCE(SUM(CASE WHEN jenis_mutasi IN ('keluar_penjualan','penyesuaian_kurang') THEN nilai_keluar ELSE 0 END), 0) AS nilai_jual_hpp,
                COALESCE(SUM(CASE WHEN jenis_mutasi = 'masuk_retur_jual' THEN qty_masuk ELSE 0 END), 0) AS qty_ret_jual,
                COALESCE(SUM(CASE WHEN jenis_mutasi = 'masuk_retur_jual' THEN gram_masuk ELSE 0 END), 0) AS gram_ret_jual,
                COALESCE(SUM(CASE WHEN jenis_mutasi = 'masuk_retur_jual' THEN nilai_masuk ELSE 0 END), 0) AS nilai_ret_jual
            FROM mutasi_persediaan
            WHERE barang_id = ? AND tanggal BETWEEN ? AND ?
        ");
        $mutStmt->execute([$bid, $dari, $sampai]);
        $m = $mutStmt->fetch();

        $beliBersihQty = (int)$m['qty_beli'] - (int)$m['qty_ret_beli'];
        $beliBersihGram = (float)$m['gram_beli'] - (float)$m['gram_ret_beli'];
        $beliBersihNilai = (float)$m['nilai_beli'] - (float)$m['nilai_ret_beli'];

        $terjualBersihQty = (int)$m['qty_jual'] - (int)$m['qty_ret_jual'];
        $terjualBersihGram = (float)$m['gram_jual'] - (float)$m['gram_ret_jual'];
        $tersediaNilai = $awalNilai + $beliBersihNilai;
        $tersediaQty = $awalQty + $beliBersihQty;

        // Hitung HPP sesuai metode tampilan (FIFO aktual dari mutasi atau Simulasi Weighted Average periodik)
        if ($metode === 'AVERAGE') {
            $avgUnit = $tersediaQty > 0 ? ($tersediaNilai / $tersediaQty) : 0.0;
            $hppBarang = round($avgUnit * max(0, $terjualBersihQty), 2);
            $akhirNilai = round(max(0, $tersediaNilai - $hppBarang), 2);
            $akhirQty = max(0, $tersediaQty - $terjualBersihQty);
            $akhirGram = round($akhirQty * (float)$b['berat_gram'], 3);
        } else {
            // FIFO: menggunakan nilai keluar aktual yang tercatat per layer
            $hppBarang = round((float)$m['nilai_jual_hpp'] - (float)$m['nilai_ret_jual'], 2);
            $akhirQty = max(0, $tersediaQty - $terjualBersihQty);
            $akhirGram = round($akhirQty * (float)$b['berat_gram'], 3);
            $akhirNilai = round(max(0, $tersediaNilai - $hppBarang), 2);
        }

        $hppPerGram = $terjualBersihGram > 0 ? ($hppBarang / $terjualBersihGram) : 0.0;

        $totalPersediaanAwal += $awalNilai;
        $totalPembelianBersih += $beliBersihNilai;
        $totalPersediaanAkhir += $akhirNilai;
        $totalHpp += $hppBarang;
        $totalGramTerjual += max(0, $terjualBersihGram);
        $totalQtyTerjual += max(0, $terjualBersihQty);

        $items[] = [
            'barang_id'            => $bid,
            'kode_barang'          => $b['kode_barang'],
            'nama_barang'          => $b['nama_barang'],
            'nama_kategori'        => $b['nama_kategori'],
            'kadar'                => $b['kadar'],
            'berat_gram'           => (float)$b['berat_gram'],
            'awal_qty'             => $awalQty,
            'awal_gram'            => $awalGram,
            'awal_nilai'           => $awalNilai,
            'beli_bersih_qty'      => $beliBersihQty,
            'beli_bersih_gram'     => $beliBersihGram,
            'beli_bersih_nilai'    => $beliBersihNilai,
            'tersedia_nilai'       => $tersediaNilai,
            'terjual_qty'          => max(0, $terjualBersihQty),
            'terjual_gram'         => max(0, $terjualBersihGram),
            'akhir_qty'            => $akhirQty,
            'akhir_gram'           => $akhirGram,
            'akhir_nilai'          => $akhirNilai,
            'hpp'                  => $hppBarang,
            'hpp_per_gram'         => $hppPerGram,
        ];
    }

    return [
        'metode'                 => $metode,
        'persediaan_awal'        => round($totalPersediaanAwal, 2),
        'pembelian_bersih'       => round($totalPembelianBersih, 2),
        'barang_tersedia'        => round($totalPersediaanAwal + $totalPembelianBersih, 2),
        'persediaan_akhir'       => round($totalPersediaanAkhir, 2),
        'total_hpp'              => round($totalHpp, 2),
        'total_qty_terjual'      => $totalQtyTerjual,
        'total_gram_terjual'     => round($totalGramTerjual, 3),
        'items'                  => $items,
    ];
}

/**
 * Menghitung saldo akun untuk Neraca Saldo, Buku Besar, Laba Rugi, dan Posisi Keuangan.
 */
function get_saldo_akun_periode(PDO $pdo, string $dari, string $sampai): array
{
    $stmt = $pdo->prepare("
        SELECT
            a.id, a.kode_akun, a.nama_akun, a.tipe_akun, a.saldo_normal, a.kategori_laporan, a.saldo_awal,
            COALESCE(SUM(CASE WHEN jh.tanggal < ? THEN jd.debit ELSE 0 END), 0) AS mutasi_sebelum_debit,
            COALESCE(SUM(CASE WHEN jh.tanggal < ? THEN jd.kredit ELSE 0 END), 0) AS mutasi_sebelum_kredit,
            COALESCE(SUM(CASE WHEN jh.tanggal BETWEEN ? AND ? THEN jd.debit ELSE 0 END), 0) AS periode_debit,
            COALESCE(SUM(CASE WHEN jh.tanggal BETWEEN ? AND ? THEN jd.kredit ELSE 0 END), 0) AS periode_kredit
        FROM akun_akuntansi a
        LEFT JOIN jurnal_detail jd ON jd.akun_id = a.id
        LEFT JOIN jurnal_header jh ON jh.id = jd.jurnal_id
        WHERE a.is_active = 1
        GROUP BY a.id
        ORDER BY a.kode_akun ASC
    ");
    $stmt->execute([$dari, $dari, $dari, $sampai, $dari, $sampai]);
    $rows = $stmt->fetchAll();

    $result = [];
    foreach ($rows as $r) {
        $saldoAwal = (float)$r['saldo_awal'];
        $sdDebit = (float)$r['mutasi_sebelum_debit'];
        $sdKredit = (float)$r['mutasi_sebelum_kredit'];
        $pDebit = (float)$r['periode_debit'];
        $pKredit = (float)$r['periode_kredit'];

        if ($r['saldo_normal'] === 'Debit') {
            $awalPeriode = $saldoAwal + ($sdDebit - $sdKredit);
            $akhir = $awalPeriode + ($pDebit - $pKredit);
        } else {
            $awalPeriode = $saldoAwal + ($sdKredit - $sdDebit);
            $akhir = $awalPeriode + ($pKredit - $pDebit);
        }

        // Untuk Neraca Saldo kumulatif s.d. $sampai
        $totalDebitKumulatif = ($r['saldo_normal'] === 'Debit' ? $saldoAwal : 0) + $sdDebit + $pDebit;
        $totalKreditKumulatif = ($r['saldo_normal'] === 'Kredit' ? $saldoAwal : 0) + $sdKredit + $pKredit;
        $netDebit = max(0, $totalDebitKumulatif - $totalKreditKumulatif);
        $netKredit = max(0, $totalKreditKumulatif - $totalDebitKumulatif);

        // Mutasi khusus periode untuk Laba Rugi
        $mutasiPeriode = $r['saldo_normal'] === 'Debit' ? ($pDebit - $pKredit) : ($pKredit - $pDebit);

        $result[] = [
            'id'               => (int)$r['id'],
            'kode_akun'        => $r['kode_akun'],
            'nama_akun'        => $r['nama_akun'],
            'tipe_akun'        => $r['tipe_akun'],
            'saldo_normal'     => $r['saldo_normal'],
            'kategori_laporan' => $r['kategori_laporan'],
            'saldo_awal'       => $saldoAwal,
            'awal_periode'     => round($awalPeriode, 2),
            'periode_debit'    => round($pDebit, 2),
            'periode_kredit'   => round($pKredit, 2),
            'mutasi_periode'   => round($mutasiPeriode, 2),
            'saldo_akhir'      => round($akhir, 2),
            'neraca_debit'     => round($netDebit, 2),
            'neraca_kredit'    => round($netKredit, 2),
        ];
    }

    return $result;
}
