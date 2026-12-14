<?php
declare(strict_types=1);

/**
 * Mengambil data admin yang sedang login dari session, atau null bila belum login.
 */
function current_admin(): ?array
{
    if (empty($_SESSION['admin']) || !is_array($_SESSION['admin'])) {
        return null;
    }
    return $_SESSION['admin'];
}

/**
 * Memastikan request berasal dari admin terautentikasi.
 */
function require_admin(): array
{
    $admin = current_admin();
    if ($admin === null) {
        set_flash('warning', 'Silakan masuk terlebih dahulu untuk mengakses Dashboard Admin.');
        redirect('login.php');
    }
    return $admin;
}

/**
 * Autentikasi admin menggunakan email dan password_verify.
 */
function login_admin(PDO $pdo, string $email, string $password): ?array
{
    $stmt = $pdo->prepare('SELECT id, nama, email, password_hash, nomor_hp, peran, wilayah FROM admin WHERE email = ? LIMIT 1');
    $stmt->execute([trim($email)]);
    $admin = $stmt->fetch();

    if (!$admin || !password_verify($password, $admin['password_hash'])) {
        return null;
    }

    unset($admin['password_hash']);
    session_regenerate_id(true);
    $_SESSION['admin'] = $admin;
    return $admin;
}

/**
 * Keluar dari sesi admin dengan aman.
 */
function logout_admin(): void
{
    unset($_SESSION['admin']);
    session_regenerate_id(true);
}
