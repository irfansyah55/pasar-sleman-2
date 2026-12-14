<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (current_admin() !== null) {
    redirect('verifikasi.php');
}

redirect('login.php');
