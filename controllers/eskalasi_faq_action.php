<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$admin = require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('eskalasi_faq.php');
}

$tab = trim((string) ($_POST['tab'] ?? 'eskalasi'));

if (!verify_csrf($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'Token keamanan tidak valid. Silakan coba lagi.');
    redirect('eskalasi_faq.php?tab=' . urlencode($tab));
}

$action = (string) ($_POST['action'] ?? '');
$pdo    = get_db();

/**
 * Validasi keamanan basis pengetahuan: DOKUMEN RAHASIA DILARANG MASUK (FR-1.5 & FR-5.6).
 */
function validate_faq_payload(array $post): array
{
    $judul       = trim((string) ($post['judul'] ?? ''));
    $kategori    = trim((string) ($post['kategori'] ?? 'Aturan Pasar'));
    $sumber      = trim((string) ($post['sumber'] ?? ''));
    $statusAkses = strtolower(trim((string) ($post['status_akses'] ?? 'publik')));
    $versi       = trim((string) ($post['versi'] ?? 'v1.0'));
    $tglBerlaku  = trim((string) ($post['tanggal_berlaku'] ?? date('Y-m-d')));
    $kataKunci   = trim((string) ($post['kata_kunci'] ?? ''));
    $isiChunk    = trim((string) ($post['isi_chunk'] ?? ''));

    if ($statusAkses === 'rahasia' || stripos($judul, '[RAHASIA]') !== false || stripos($isiChunk, '[RAHASIA]') !== false) {
        throw new InvalidArgumentException('DITOLAK OTOMATIS: Dokumen berkategori "Rahasia" dilarang keras masuk basis pengetahuan Telegram Bot (FR-1.5). Hanya status Publik atau Pedagang yang diizinkan.');
    }

    if (!in_array($statusAkses, ['publik', 'pedagang'], true)) {
        throw new InvalidArgumentException('Status akses dokumen hanya boleh "publik" atau "pedagang".');
    }

    if ($judul === '' || $sumber === '' || $kataKunci === '' || $isiChunk === '') {
        throw new InvalidArgumentException('Judul, sumber resmi, kata kunci, dan isi ringkas FAQ wajib diisi.');
    }

    return [
        'judul'           => $judul,
        'kategori'        => $kategori !== '' ? $kategori : 'Aturan Pasar',
        'sumber'          => $sumber,
        'status_akses'    => $statusAkses,
        'versi'           => $versi !== '' ? $versi : 'v1.0',
        'tanggal_berlaku' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglBerlaku) ? $tglBerlaku : date('Y-m-d'),
        'kata_kunci'      => $kataKunci,
        'isi_chunk'       => $isiChunk,
    ];
}

if ($action === 'resolve_eskalasi') {
    $logId        = (int) ($_POST['log_id'] ?? 0);
    $catatanAdmin = trim((string) ($_POST['catatan_admin'] ?? ''));
    $kirimBalasan = isset($_POST['kirim_balasan']) && $_POST['kirim_balasan'] === '1';

    $stmt = $pdo->prepare('SELECT id, telegram_chat_id, pedagang_id, isi_pesan FROM pesan_log WHERE id = ? LIMIT 1');
    $stmt->execute([$logId]);
    $log = $stmt->fetch();

    if (!$log) {
        set_flash('error', 'Item eskalasi tidak ditemukan.');
        redirect('eskalasi_faq.php?tab=eskalasi');
    }

    $upd = $pdo->prepare(
        "UPDATE pesan_log
         SET status_jawaban = 'selesai', ditinjau_oleh = ?, catatan_admin = ?
         WHERE id = ?"
    );
    $upd->execute([$admin['id'], $catatanAdmin !== '' ? $catatanAdmin : 'Ditinjau oleh ' . $admin['nama'], $logId]);

    if ($kirimBalasan && $catatanAdmin !== '' && !empty($log['telegram_chat_id'])) {
        $reply = "Tanggapan Resmi Pengurus ({$admin['nama']}): " . e($catatanAdmin);
        log_pesan_bot($pdo, (string) $log['telegram_chat_id'], $log['pedagang_id'] ? (int) $log['pedagang_id'] : null, 'keluar', 'notifikasi', $reply, null, 'Tanggapan Resmi Pengurus', 'balasan_eskalasi', 'terjawab');
    }

    set_flash('success', 'Pertanyaan eskalasi telah ditandai selesai ditinjau.');
    redirect('eskalasi_faq.php?tab=eskalasi');
}

if ($action === 'create_faq') {
    try {
        $data = validate_faq_payload($_POST);
        $stmt = $pdo->prepare(
            'INSERT INTO dokumen_faq (judul, kategori, sumber, status_akses, versi, tanggal_berlaku, kata_kunci, isi_chunk)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['judul'],
            $data['kategori'],
            $data['sumber'],
            $data['status_akses'],
            $data['versi'],
            $data['tanggal_berlaku'],
            $data['kata_kunci'],
            $data['isi_chunk'],
        ]);

        // Jika dibuat dari log eskalasi, tandai log tersebut selesai sekalian
        $fromLogId = (int) ($_POST['from_log_id'] ?? 0);
        if ($fromLogId > 0) {
            $updLog = $pdo->prepare(
                "UPDATE pesan_log SET status_jawaban = 'selesai', ditinjau_oleh = ?, catatan_admin = ? WHERE id = ?"
            );
            $updLog->execute([$admin['id'], 'Ditambahkan ke FAQ: ' . $data['judul'], $fromLogId]);
        }

        set_flash('success', 'Dokumen FAQ "' . $data['judul'] . '" diperbarui dan langsung aktif dijawab oleh Telegram Bot.');
    } catch (Throwable $e) {
        set_flash('error', $e->getMessage());
    }
    redirect('eskalasi_faq.php?tab=faq');
}

if ($action === 'update_faq') {
    $faqId = (int) ($_POST['faq_id'] ?? 0);
    try {
        $data = validate_faq_payload($_POST);
        $stmt = $pdo->prepare(
            'UPDATE dokumen_faq
             SET judul = ?, kategori = ?, sumber = ?, status_akses = ?, versi = ?, tanggal_berlaku = ?, kata_kunci = ?, isi_chunk = ?, updated_at = NOW()
             WHERE id = ?'
        );
        $stmt->execute([
            $data['judul'],
            $data['kategori'],
            $data['sumber'],
            $data['status_akses'],
            $data['versi'],
            $data['tanggal_berlaku'],
            $data['kata_kunci'],
            $data['isi_chunk'],
            $faqId,
        ]);
        set_flash('success', 'Dokumen FAQ berhasil diperbarui.');
    } catch (Throwable $e) {
        set_flash('error', $e->getMessage());
    }
    redirect('eskalasi_faq.php?tab=faq');
}

if ($action === 'delete_faq') {
    $faqId = (int) ($_POST['faq_id'] ?? 0);
    $del = $pdo->prepare('DELETE FROM dokumen_faq WHERE id = ?');
    $del->execute([$faqId]);
    set_flash('success', 'Dokumen FAQ berhasil dihapus dari basis pengetahuan.');
    redirect('eskalasi_faq.php?tab=faq');
}

redirect('eskalasi_faq.php?tab=' . urlencode($tab));
