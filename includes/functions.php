<?php
declare(strict_types=1);

/**
 * Helper umum: formatting rupiah, gram, tanggal Indonesia, sanitasi, flash message, kode otomatis.
 */

function e(?string $str): string
{
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function rupiah(float|int|string|null $angka, bool $withPrefix = true): string
{
    $val = (float)($angka ?? 0);
    $neg = $val < 0;
    $formatted = number_format(abs($val), 0, ',', '.');
    $prefix = $withPrefix ? 'Rp ' : '';
    return ($neg ? '-' : '') . $prefix . $formatted;
}

function gram(float|int|string|null $berat): string
{
    return number_format((float)($berat ?? 0), 3, ',', '.') . ' gr';
}

function tgl_indo(?string $tanggal): string
{
    if (!$tanggal) {
        return '-';
    }
    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];
    $ts = strtotime($tanggal);
    if (!$ts) {
        return e($tanggal);
    }
    $d = (int)date('d', $ts);
    $m = (int)date('n', $ts);
    $y = date('Y', $ts);
    return sprintf('%02d %s %s', $d, $bulan[$m] ?? '', $y);
}

function nama_bulan(int $bulan): string
{
    $list = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    return $list[$bulan] ?? '-';
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function redirect_to(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function page_url(string $page, array $params = []): string
{
    $query = array_merge(['page' => $page], $params);
    return 'index.php?' . http_build_query($query);
}

function generate_kode_transaksi(PDO $pdo, string $table, string $column, string $prefix, string $tanggal = null): string
{
    $ym = $tanggal ? date('Ym', strtotime($tanggal)) : date('Ym');
    $like = $prefix . '-' . $ym . '-%';
    $stmt = $pdo->prepare("SELECT `$column` FROM `$table` WHERE `$column` LIKE ? ORDER BY `$column` DESC LIMIT 1");
    $stmt->execute([$like]);
    $last = $stmt->fetchColumn();
    $next = 1;
    if ($last) {
        $parts = explode('-', (string)$last);
        $num = (int)end($parts);
        $next = $num + 1;
    }
    return sprintf('%s-%s-%03d', $prefix, $ym, $next);
}

function generate_kode_master(PDO $pdo, string $table, string $column, string $prefix, int $pad = 3): string
{
    $like = $prefix . '-%';
    $stmt = $pdo->prepare("SELECT `$column` FROM `$table` WHERE `$column` LIKE ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$like]);
    $last = $stmt->fetchColumn();
    $next = 1;
    if ($last && preg_match('/(\d+)$/', (string)$last, $m)) {
        $next = ((int)$m[1]) + 1;
    }
    return sprintf('%s-%0' . $pad . 'd', $prefix, $next);
}

function badge_approval(string $status): string
{
    return match ($status) {
        'approved' => '<span class="badge badge-success">Disetujui</span>',
        'pending'  => '<span class="badge badge-warning">Menunggu Persetujuan</span>',
        'rejected' => '<span class="badge badge-danger">Ditolak</span>',
        default    => '<span class="badge badge-neutral">' . e($status) . '</span>',
    };
}

function parse_periode_filter(): array
{
    $mode  = $_GET['filter_mode'] ?? 'bulan';
    $dari  = $_GET['dari'] ?? date('Y-m-01');
    $sampai = $_GET['sampai'] ?? date('Y-m-d');
    $bulan = (int)($_GET['bulan'] ?? date('n'));
    $tahun = (int)($_GET['tahun'] ?? date('Y'));

    if ($mode === 'bulan') {
        $dari = sprintf('%04d-%02d-01', $tahun, $bulan);
        $sampai = date('Y-m-t', strtotime($dari));
    } elseif ($mode === 'tahun') {
        $dari = sprintf('%04d-01-01', $tahun);
        $sampai = sprintf('%04d-12-31', $tahun);
    }

    return [
        'mode'   => $mode,
        'dari'   => $dari,
        'sampai' => $sampai,
        'bulan'  => $bulan,
        'tahun'  => $tahun,
        'label'  => $mode === 'bulan'
            ? nama_bulan($bulan) . ' ' . $tahun
            : ($mode === 'tahun' ? 'Tahun ' . $tahun : tgl_indo($dari) . ' s.d. ' . tgl_indo($sampai)),
    ];
}
