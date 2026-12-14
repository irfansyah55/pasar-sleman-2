<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$admin = require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('verifikasi.php');
}

$periode = preg_replace('/[^0-9\-]/', '', (string) ($_POST['periode'] ?? DEFAULT_PERIODE)) ?: DEFAULT_PERIODE;
$blok    = trim((string) ($_POST['blok'] ?? 'semua'));

if (!verify_csrf($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'Token keamanan tidak valid. Silakan coba lagi.');
    redirect('verifikasi.php?periode=' . urlencode($periode) . '&blok=' . urlencode($blok));
}

$buktiId = (int) ($_POST['bukti_id'] ?? 0);
$aksi    = trim((string) ($_POST['aksi'] ?? ''));
$catatan = trim((string) ($_POST['catatan'] ?? ''));

if ($buktiId <= 0 || !in_array($aksi, ['setujui', 'tolak'], true)) {
    set_flash('error', 'Permintaan verifikasi tidak valid.');
    redirect('verifikasi.php?periode=' . urlencode($periode));
}

if ($aksi === 'tolak' && $catatan === '') {
    set_flash('error', 'Alasan penolakan wajib dipilih atau diisi sebelum menolak bukti bayar.');
    redirect('verifikasi.php?periode=' . urlencode($periode) . '&blok=' . urlencode($blok) . '&id=' . $buktiId);
}

$pdo = get_db();

$stmt = $pdo->prepare(
    "SELECT b.id AS bukti_id, b.kode_referensi, b.status AS bukti_status,
            t.id AS tagihan_id, t.periode, t.nominal,
            p.id AS pedagang_id, p.nama AS pedagang_nama, p.nomor_lapak, p.blok, p.telegram_chat_id
     FROM bukti_bayar b
     INNER JOIN tagihan t ON t.id = b.tagihan_id
     INNER JOIN pedagang p ON p.id = t.pedagang_id
     WHERE b.id = ?
     LIMIT 1"
);
$stmt->execute([$buktiId]);
$item = $stmt->fetch();

if (!$item) {
    set_flash('error', 'Data bukti bayar tidak ditemukan.');
    redirect('verifikasi.php?periode=' . urlencode($periode));
}

if ($item['bukti_status'] !== 'menunggu') {
    set_flash('warning', 'Bukti ' . $item['kode_referensi'] . ' sudah diproses sebelumnya.');
    redirect('verifikasi.php?periode=' . urlencode($periode) . '&blok=' . urlencode($blok));
}

try {
    $pdo->beginTransaction();

    $newBuktiStatus   = $aksi === 'setujui' ? 'disetujui' : 'ditolak';
    $newTagihanStatus = $aksi === 'setujui' ? 'lunas' : 'ditolak';
    $finalCatatan     = $catatan !== '' ? $catatan : 'Nominal sesuai dan bukti pembayaran sah.';

    $updBukti = $pdo->prepare(
        'UPDATE bukti_bayar
         SET status = ?, verifikator_id = ?, catatan = ?, verified_at = NOW()
         WHERE id = ?'
    );
    $updBukti->execute([$newBuktiStatus, $admin['id'], $finalCatatan, $buktiId]);

    $updTagihan = $pdo->prepare(
        "UPDATE tagihan
         SET status = ?, metode_bayar = 'transfer', updated_at = NOW()
         WHERE id = ?"
    );
    $updTagihan->execute([$newTagihanStatus, $item['tagihan_id']]);

    // Kirim notifikasi otomatis ke Telegram Pedagang (FR-5.4)
    if (!empty($item['telegram_chat_id'])) {
        $nominalStr = format_rupiah($item['nominal']);
        $periodeStr = format_periode($item['periode']);

        if ($aksi === 'setujui') {
            $notif = "Pembayaran iuran Lapak <strong>{$item['nomor_lapak']}</strong> periode <strong>{$periodeStr}</strong> sebesar <strong>{$nominalStr}</strong> (Ref: <code>{$item['kode_referensi']}</code>) telah <strong>DISETUJUI LUNAS</strong> oleh {$admin['nama']}. Terima kasih!";
        } else {
            $safeReason = e($finalCatatan);
            $notif = "Bukti bayar Lapak <strong>{$item['nomor_lapak']}</strong> periode <strong>{$periodeStr}</strong> (Ref: <code>{$item['kode_referensi']}</code>) <strong>DITOLAK</strong> oleh {$admin['nama']}.<br>Alasan: <strong>{$safeReason}</strong>.<br>Silakan kirim ulang foto struk yang jelas melalui tombol <strong>Kirim Bukti</strong>.";
        }

        log_pesan_bot(
            $pdo,
            (string) $item['telegram_chat_id'],
            (int) $item['pedagang_id'],
            'keluar',
            'notifikasi',
            $notif,
            null,
            null,
            $aksi === 'setujui' ? 'verifikasi_disetujui' : 'verifikasi_ditolak',
            'terjawab'
        );
    }

    $pdo->commit();

    if ($aksi === 'setujui') {
        $tgInfo = !empty($item['telegram_chat_id']) ? ' Notifikasi Telegram terkirim ke ' . $item['pedagang_nama'] . '.' : '';
        set_flash('success', "Lapak {$item['nomor_lapak']} ({$item['kode_referensi']}) disetujui lunas.{$tgInfo}");
    } else {
        $tgInfo = !empty($item['telegram_chat_id']) ? ' Notifikasi penolakan terkirim ke Telegram pedagang.' : '';
        set_flash('warning', "Bukti {$item['kode_referensi']} (Lapak {$item['nomor_lapak']}) ditolak.{$tgInfo}");
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('error', 'Gagal memproses verifikasi: ' . $e->getMessage());
}

redirect('verifikasi.php?periode=' . urlencode($periode) . '&blok=' . urlencode($blok));
