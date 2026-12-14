<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.php');
}

if (!verify_csrf($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'Sesi formulir tidak valid (CSRF). Silakan muat ulang halaman.');
    redirect('login.php');
}

$action = (string) ($_POST['action'] ?? '');

if ($action === 'logout') {
    logout_admin();
    set_flash('success', 'Anda telah keluar dari Dashboard Admin.');
    redirect('login.php');
}

if ($action === 'login') {
    $email    = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        set_flash('error', 'Email dan kata sandi wajib diisi.');
        redirect('login.php');
    }

    $pdo   = get_db();
    $admin = login_admin($pdo, $email, $password);

    if ($admin === null) {
        set_flash('error', 'Email atau kata sandi salah. Periksa kembali kredensial Anda.');
        redirect('login.php');
    }

    set_flash('success', 'Selamat datang, ' . $admin['nama'] . ' (' . $admin['peran'] . ').');
    redirect('verifikasi.php');
}

redirect('login.php');
