<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    $savePath = session_save_path();
    $canWriteDefault = false;
    if ($savePath !== '' && is_dir($savePath)) {
        $probe = @tempnam($savePath, 'sps');
        if ($probe !== false && str_starts_with(strtolower($probe), strtolower(rtrim($savePath, '\\/')))) {
            $canWriteDefault = true;
            @unlink($probe);
        } elseif ($probe !== false) {
            @unlink($probe);
        }
    }
    if (!$canWriteDefault) {
        $fallbackSessDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'sessions';
        if (!is_dir($fallbackSessDir)) {
            @mkdir($fallbackSessDir, 0775, true);
        }
        if (is_dir($fallbackSessDir)) {
            session_save_path($fallbackSessDir);
        }
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

define('APP_NAME', 'Asisten Pasar Sleman');
define('APP_UNIT', 'Pasar Sleman Unit 2');
define('APP_ROOT', dirname(__DIR__));
define('UPLOAD_BUKTI_DIR', APP_ROOT . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'bukti');
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024); // 5 MB sesuai FR-4.1

// Opsional: isi token Bot Telegram asli jika ingin mengirim notifikasi HTTP nyata via Bot API.
define('TELEGRAM_BOT_TOKEN', getenv('TELEGRAM_BOT_TOKEN') ?: '');

// Periode default (bulan berjalan sistem atau 2026-11 sesuai data seed)
define('DEFAULT_PERIODE', date('Y-m'));

/**
 * Menghitung base URL relatif agar aplikasi aman dijalankan di subdirektori XAMPP mana pun
 * (misal: http://localhost/bbbb atau http://localhost/pasar-sleman).
 */
function base_url(string $path = ''): string
{
    static $base = null;
    if ($base === null) {
        $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
        $appRoot = str_replace('\\', '/', realpath(APP_ROOT) ?: '');

        if ($docRoot !== '' && str_starts_with(strtolower($appRoot), strtolower($docRoot))) {
            $rel = substr($appRoot, strlen($docRoot));
            $base = '/' . trim($rel, '/');
            if ($base === '/') {
                $base = '';
            }
        } else {
            $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
            $base = rtrim($scriptDir, '/');
        }
    }

    $cleanPath = ltrim($path, '/');
    return $cleanPath === '' ? ($base === '' ? '/' : $base . '/') : $base . '/' . $cleanPath;
}
