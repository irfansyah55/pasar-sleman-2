<?php
declare(strict_types=1);

/**
 * Escape HTML untuk mencegah XSS.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect aman ke path aplikasi dan hentikan eksekusi.
 */
function redirect(string $path): never
{
    $target = str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')
        ? $path
        : base_url($path);
    header('Location: ' . $target);
    exit;
}

/**
 * Mengelola CSRF Token berbasis PHP Session.
 */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token): bool
{
    if (empty($_SESSION['_csrf_token']) || $token === null || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['_csrf_token'], $token);
}

/**
 * Flash message satu kali tampil (sukses / error / warning / info).
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['_flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['_flash'])) {
        return null;
    }
    $flash = $_SESSION['_flash'];
    unset($_SESSION['_flash']);
    return $flash;
}

/**
 * Format angka ke Rupiah Indonesia.
 */
function format_rupiah(int|float|string $amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

/**
 * Format periode YYYY-MM ke nama bulan Indonesia.
 */
function format_periode(string $ym): string
{
    static $bulan = [
        '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
        '04' => 'April',   '05' => 'Mei',      '06' => 'Juni',
        '07' => 'Juli',    '08' => 'Agustus',  '09' => 'September',
        '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
    ];
    if (preg_match('/^(\d{4})-(\d{2})$/', $ym, $m)) {
        return ($bulan[$m[2]] ?? $m[2]) . ' ' . $m[1];
    }
    return $ym;
}

/**
 * Format tanggal YYYY-MM-DD ke format singkat Indonesia.
 */
function format_tanggal_id(?string $dateStr, bool $withTime = false): string
{
    if (!$dateStr) {
        return '-';
    }
    static $bulanSingkat = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $ts = strtotime($dateStr);
    if ($ts === false) {
        return $dateStr;
    }
    $day   = date('d', $ts);
    $month = $bulanSingkat[(int) date('n', $ts)] ?? date('M', $ts);
    $year  = date('Y', $ts);
    $formatted = "{$day} {$month} {$year}";
    if ($withTime) {
        $formatted .= ' • ' . date('H.i', $ts) . ' WIB';
    }
    return $formatted;
}

/**
 * Validasi nomor HP format E.164 Indonesia (+62 diikuti 8-13 digit).
 */
function validate_e164(string $phone): bool
{
    return (bool) preg_match('/^\+62[0-9]{8,13}$/', trim($phone));
}

/**
 * Normalisasi input nomor HP dari form simulasi kontak pedagang.
 */
function normalize_phone_input(string $phone): string
{
    $clean = preg_replace('/[^0-9+]/', '', trim($phone)) ?? '';
    if (str_starts_with($clean, '0')) {
        $clean = '+62' . substr($clean, 1);
    } elseif (str_starts_with($clean, '62')) {
        $clean = '+' . $clean;
    }
    return $clean;
}

/**
 * Metadata StatusBadge sesuai Design Brief (selalu warna + ikon + teks eksplisit).
 */
function status_badge_meta(string $status): array
{
    return match ($status) {
        'lunas', 'disetujui', 'terhubung', 'selesai', 'terjawab' => [
            'label' => match ($status) {
                'lunas'     => 'Lunas',
                'disetujui' => 'Disetujui',
                'terhubung' => 'Terhubung',
                'selesai'   => 'Selesai',
                default     => 'Terjawab',
            },
            'icon'  => 'check_circle',
            'bg'    => 'bg-success-container',
            'text'  => 'text-on-success-container',
        ],
        'menunggu_verifikasi', 'menunggu' => [
            'label' => $status === 'menunggu_verifikasi' ? 'Menunggu Verifikasi' : 'Menunggu',
            'icon'  => 'schedule',
            'bg'    => 'bg-warning-container',
            'text'  => 'text-on-warning-container',
        ],
        'ditolak', 'eskalasi' => [
            'label' => $status === 'ditolak' ? 'Ditolak' : 'Perlu Tinjauan',
            'icon'  => 'error',
            'bg'    => 'bg-light-error-container',
            'text'  => 'text-light-on-error-container',
        ],
        default => [
            'label' => 'Belum Bayar',
            'icon'  => 'pending_actions',
            'bg'    => 'bg-light-surface-container',
            'text'  => 'text-light-on-surface-variant',
        ],
    };
}
