<?php
declare(strict_types=1);

/**
 * Konfigurasi Koneksi Database (PDO MySQL / MariaDB untuk XAMPP)
 * Sesuaikan kredensial di bawah jika MySQL XAMPP Anda menggunakan port atau password berbeda.
 */
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'pasar_sleman_db');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Mengembalikan instance PDO tunggal (singleton).
 */
function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        render_db_setup_error($e);
        exit;
    }
}

/**
 * Menampilkan panduan setup database yang informatif bila koneksi gagal.
 */
function render_db_setup_error(PDOException $e): void
{
    http_response_code(503);
    $errCode = (string) $e->getCode();
    $errMsg  = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    $dbName  = htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8');
    $dbHost  = htmlspecialchars(DB_HOST . ':' . DB_PORT, ENT_QUOTES, 'UTF-8');
    $dbUser  = htmlspecialchars(DB_USER, ENT_QUOTES, 'UTF-8');

    $hint = 'Pastikan service MySQL di XAMPP Control Panel sudah dijalankan (status hijau/Running).';
    if ($errCode === '1049' || stripos($e->getMessage(), 'Unknown database') !== false) {
        $hint = "Database <code>{$dbName}</code> belum dibuat. Impor file <code>database/schema.sql</code> dan <code>database/seed.sql</code> melalui phpMyAdmin.";
    } elseif ($errCode === '1045' || stripos($e->getMessage(), 'Access denied') !== false) {
        $hint = "Username atau password MySQL pada <code>config/database.php</code> tidak cocok dengan konfigurasi XAMPP Anda.";
    }

    echo <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Setup Database — Asisten Pasar Sleman</title>
  <style>
    body { font-family: system-ui, -apple-system, sans-serif; background: #F7FAF5; color: #181D19; margin: 0; padding: 32px 16px; }
    .card { max-width: 680px; margin: 0 auto; background: #FFFFFF; border: 1px solid #BEC9C0; border-radius: 14px; padding: 28px; }
    .badge { display: inline-block; background: #FFDAD6; color: #93000A; font-size: 13px; font-weight: 600; padding: 4px 12px; border-radius: 9999px; margin-bottom: 12px; }
    h1 { margin: 0 0 8px; font-size: 22px; color: #005133; }
    p { line-height: 1.6; color: #3F4942; }
    .box { background: #F1F5EF; border: 1px solid #BEC9C0; border-radius: 10px; padding: 16px; margin: 16px 0; font-size: 14px; }
    ol { padding-left: 20px; line-height: 1.7; color: #181D19; }
    code { background: #E5E9E4; padding: 2px 6px; border-radius: 5px; font-family: monospace; font-size: 13px; }
    .btn { display: inline-block; margin-top: 12px; background: #005133; color: #FFFFFF; text-decoration: none; padding: 10px 18px; border-radius: 10px; font-weight: 600; }
    .err { font-family: monospace; font-size: 12px; color: #93000A; word-break: break-word; }
  </style>
</head>
<body>
  <div class="card">
    <span class="badge">Koneksi Database Belum Siap</span>
    <h1>Setup Awal Database Asisten Pasar Sleman</h1>
    <p>{$hint}</p>
    <div class="box">
      <div><strong>Target Host:</strong> <code>{$dbHost}</code></div>
      <div><strong>Database:</strong> <code>{$dbName}</code></div>
      <div><strong>User:</strong> <code>{$dbUser}</code></div>
      <div class="err" style="margin-top:8px;">Detail: {$errMsg}</div>
    </div>
    <strong>Langkah Cepat Setup di XAMPP (phpMyAdmin):</strong>
    <ol>
      <li>Buka <strong>XAMPP Control Panel</strong> dan klik <strong>Start</strong> pada <strong>Apache</strong> dan <strong>MySQL</strong>.</li>
      <li>Buka <code>http://localhost/phpmyadmin</code> di browser.</li>
      <li>Klik tab <strong>Import</strong>, pilih file <code>database/schema.sql</code> lalu klik <strong>Go / Import</strong>.</li>
      <li>Ulangi tab <strong>Import</strong> untuk file <code>database/seed.sql</code> agar data contoh Pasar Sleman Unit 2 terisi.</li>
      <li>Sesuaikan <code>config/database.php</code> bila password root MySQL Anda tidak kosong, lalu muat ulang halaman ini.</li>
    </ol>
    <a class="btn" href="">Coba Hubungkan Ulang</a>
  </div>
</body>
</html>
HTML;
}
