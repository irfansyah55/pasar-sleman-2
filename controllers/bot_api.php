<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');

$pdo = get_db();

// Sesi simulator Telegram default di browser
if (empty($_SESSION['sim_chat_id'])) {
    $_SESSION['sim_chat_id'] = 'tg_1001'; // Default: Bu Sri (Pasar Sleman Unit 2)
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function get_linked_stalls(PDO $pdo, string $chatId): array
{
    $stmt = $pdo->prepare(
        'SELECT id, nama, nomor_hp, telegram_chat_id, telegram_username, nomor_lapak, blok, komoditas, status_aktif, status_stop_pengingat
         FROM pedagang
         WHERE telegram_chat_id = ? AND status_aktif = 1
         ORDER BY nomor_lapak ASC'
    );
    $stmt->execute([$chatId]);
    return $stmt->fetchAll();
}

function get_merchant_bills(PDO $pdo, string $chatId): array
{
    $stmt = $pdo->prepare(
        'SELECT t.id AS tagihan_id, t.periode, t.nominal, t.jatuh_tempo, t.status, t.metode_bayar,
                p.id AS pedagang_id, p.nama, p.nomor_lapak, p.blok,
                (SELECT b.kode_referensi FROM bukti_bayar b WHERE b.tagihan_id = t.id ORDER BY b.id DESC LIMIT 1) AS kode_referensi
         FROM tagihan t
         INNER JOIN pedagang p ON p.id = t.pedagang_id
         WHERE p.telegram_chat_id = ? AND p.status_aktif = 1
         ORDER BY t.periode DESC, p.nomor_lapak ASC'
    );
    $stmt->execute([$chatId]);
    return $stmt->fetchAll();
}

function get_chat_messages(PDO $pdo, string $chatId): array
{
    $stmt = $pdo->prepare(
        "SELECT id, arah, jenis, isi_pesan, lampiran_url, sumber_faq, intent, status_jawaban,
                DATE_FORMAT(timestamp, '%H.%i') AS jam_kirim, timestamp
         FROM pesan_log
         WHERE telegram_chat_id = ?
         ORDER BY id ASC
         LIMIT 80"
    );
    $stmt->execute([$chatId]);
    return $stmt->fetchAll();
}

$method = $_SERVER['REQUEST_METHOD'];
$action = (string) ($_REQUEST['action'] ?? 'state');

if ($method === 'GET' && $action === 'state') {
    $chatId   = (string) $_SESSION['sim_chat_id'];
    $stalls   = get_linked_stalls($pdo, $chatId);
    $bills    = get_merchant_bills($pdo, $chatId);
    $messages = get_chat_messages($pdo, $chatId);

    json_response([
        'ok'         => true,
        'chat_id'    => $chatId,
        'csrf_token' => csrf_token(),
        'verified'   => count($stalls) > 0,
        'stalls'     => $stalls,
        'bills'      => $bills,
        'messages'   => $messages,
    ]);
}

if ($method !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method tidak didukung.'], 405);
}

$csrf = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
if (!verify_csrf(is_string($csrf) ? $csrf : null)) {
    json_response(['ok' => false, 'error' => 'Token keamanan tidak valid. Muat ulang halaman.'], 403);
}

if ($action === 'switch_session') {
    $target = trim((string) ($_POST['chat_id'] ?? ''));
    if ($target === '') {
        $target = 'tg_guest_' . substr(session_id(), 0, 8);
    }
    $_SESSION['sim_chat_id'] = $target;

    // Jika sesi tamu baru belum ada pesan sama sekali, beri pesan sambutan /start
    $messages = get_chat_messages($pdo, $target);
    $stalls   = get_linked_stalls($pdo, $target);
    if (empty($messages) && empty($stalls)) {
        log_pesan_bot(
            $pdo,
            $target,
            null,
            'keluar',
            'kontak',
            'Selamat datang di <strong>Asisten Pasar Sleman Unit 2</strong>. Untuk mengecek tagihan atau mengirim bukti bayar, silakan ketuk tombol <strong>Bagikan Nomor HP Saya</strong> di bawah.',
            null,
            null,
            'start_onboarding',
            'terjawab'
        );
    }

    json_response([
        'ok'       => true,
        'chat_id'  => $target,
        'verified' => count($stalls) > 0,
        'stalls'   => $stalls,
        'bills'    => get_merchant_bills($pdo, $target),
        'messages' => get_chat_messages($pdo, $target),
    ]);
}

$chatId = (string) $_SESSION['sim_chat_id'];
$stalls = get_linked_stalls($pdo, $chatId);
$primaryPedagangId = $stalls[0]['id'] ?? null;

if ($action === 'start') {
    log_pesan_bot($pdo, $chatId, $primaryPedagangId ? (int) $primaryPedagangId : null, 'masuk', 'teks', '/start', null, null, 'start', 'terjawab');
    if (empty($stalls)) {
        log_pesan_bot(
            $pdo,
            $chatId,
            null,
            'keluar',
            'kontak',
            'Halo! Untuk menghubungkan akun Telegram dengan data lapak Anda di Pasar Sleman Unit 2, silakan tekan tombol <strong>Bagikan Nomor HP Saya</strong>.',
            null,
            null,
            'request_contact',
            'terjawab'
        );
    } else {
        $lapakText = implode(', ', array_map(static fn(array $s): string => $s['nomor_lapak'] . ' (' . $s['blok'] . ')', $stalls));
        log_pesan_bot(
            $pdo,
            $chatId,
            (int) $stalls[0]['id'],
            'keluar',
            'kontak',
            'Halo <strong>' . e($stalls[0]['nama']) . '</strong> (Lapak ' . e($lapakText) . '). Akun Telegram Anda sudah terhubung. Pilih menu di bawah untuk mulai.',
            null,
            null,
            'onboarding_verified',
            'terjawab'
        );
    }
    json_response(['ok' => true, 'verified' => count($stalls) > 0, 'stalls' => $stalls, 'bills' => get_merchant_bills($pdo, $chatId), 'messages' => get_chat_messages($pdo, $chatId)]);
}

if ($action === 'share_contact') {
    $rawPhone = (string) ($_POST['nomor_hp'] ?? '');
    $phone    = normalize_phone_input($rawPhone);

    log_pesan_bot($pdo, $chatId, $primaryPedagangId ? (int) $primaryPedagangId : null, 'masuk', 'kontak', 'Bagikan Kontak: ' . e($phone !== '' ? $phone : $rawPhone), null, null, 'share_contact', 'terjawab');

    if (!validate_e164($phone)) {
        log_pesan_bot(
            $pdo,
            $chatId,
            null,
            'keluar',
            'teks',
            'Format nomor HP belum sesuai (gunakan awalan 08... atau +628...). Silakan coba lagi atau hubungi Pengurus Paguyuban.',
            null,
            null,
            'invalid_phone',
            'terjawab'
        );
        json_response(['ok' => true, 'verified' => false, 'stalls' => [], 'bills' => [], 'messages' => get_chat_messages($pdo, $chatId)]);
    }

    $stmt = $pdo->prepare('SELECT id, nama, nomor_lapak, blok FROM pedagang WHERE nomor_hp = ? AND status_aktif = 1');
    $stmt->execute([$phone]);
    $matched = $stmt->fetchAll();

    if (empty($matched)) {
        log_pesan_bot(
            $pdo,
            $chatId,
            null,
            'keluar',
            'teks',
            'Maaf, nomor <code>' . e($phone) . '</code> belum terdaftar di data pedagang aktif Pasar Sleman Unit 2. Untuk menjaga keamanan data, tidak ada info tagihan yang ditampilkan. Silakan daftarkan nomor Anda ke Pengurus Paguyuban (Pak Dedi: 0812-2700-4511).',
            null,
            null,
            'unregistered_phone',
            'terjawab'
        );
        json_response(['ok' => true, 'verified' => false, 'stalls' => [], 'bills' => [], 'messages' => get_chat_messages($pdo, $chatId)]);
    }

    $upd = $pdo->prepare('UPDATE pedagang SET telegram_chat_id = ?, tanggal_consent = COALESCE(tanggal_consent, NOW()) WHERE nomor_hp = ? AND status_aktif = 1');
    $upd->execute([$chatId, $phone]);

    $stalls    = get_linked_stalls($pdo, $chatId);
    $lapakList = implode(', ', array_map(static fn(array $s): string => $s['nomor_lapak'] . ' (' . $s['blok'] . ')', $stalls));
    log_pesan_bot(
        $pdo,
        $chatId,
        (int) $stalls[0]['id'],
        'keluar',
        'kontak',
        'Halo <strong>' . e($stalls[0]['nama']) . '</strong> (Lapak ' . e($lapakList) . '). Nomor HP Anda berhasil diverifikasi dan terhubung! Silakan gunakan menu 2x2 di bawah.',
        null,
        null,
        'onboarding_verified',
        'terjawab'
    );

    json_response(['ok' => true, 'verified' => true, 'stalls' => $stalls, 'bills' => get_merchant_bills($pdo, $chatId), 'messages' => get_chat_messages($pdo, $chatId)]);
}

if ($action === 'cek_tagihan') {
    log_pesan_bot($pdo, $chatId, $primaryPedagangId ? (int) $primaryPedagangId : null, 'masuk', 'callback', 'Cek Tagihan', null, null, 'cek_tagihan', 'terjawab');

    if (empty($stalls)) {
        log_pesan_bot(
            $pdo,
            $chatId,
            null,
            'keluar',
            'kontak',
            'Akun Telegram Anda belum terverifikasi. Ketuk <strong>Bagikan Nomor HP Saya</strong> terlebih dahulu untuk melihat tagihan.',
            null,
            null,
            'need_verification',
            'terjawab'
        );
        json_response(['ok' => true, 'verified' => false, 'stalls' => [], 'bills' => [], 'messages' => get_chat_messages($pdo, $chatId)]);
    }

    $bills = get_merchant_bills($pdo, $chatId);
    // Ambil tagihan periode terbaru per lapak
    $latestPerLapak = [];
    foreach ($bills as $b) {
        if (!isset($latestPerLapak[$b['nomor_lapak']])) {
            $latestPerLapak[$b['nomor_lapak']] = $b;
        }
    }

    if (empty($latestPerLapak)) {
        log_pesan_bot(
            $pdo,
            $chatId,
            (int) $stalls[0]['id'],
            'keluar',
            'teks',
            'Data tagihan bulan berjalan untuk lapak Anda belum diperbarui oleh pengurus. Silakan cek kembali nanti atau hubungi kantor pasar.',
            null,
            null,
            'tagihan_kosong',
            'terjawab'
        );
    } else {
        $lines = [];
        foreach ($latestPerLapak as $b) {
            $badge = status_badge_meta($b['status']);
            $lines[] = "<strong>Lapak {$b['nomor_lapak']} ({$b['blok']})</strong> • " . format_periode($b['periode']) . "<br>Nominal: <strong>" . format_rupiah($b['nominal']) . "</strong> • Jatuh Tempo: " . format_tanggal_id($b['jatuh_tempo']) . "<br>Status: <strong>{$badge['label']}</strong>" . ($b['kode_referensi'] ? " (<code>{$b['kode_referensi']}</code>)" : '');
        }
        $msg = implode('<hr class="my-2 border-light-outline-variant">', $lines);
        log_pesan_bot($pdo, $chatId, (int) $stalls[0]['id'], 'keluar', 'notifikasi', $msg, null, null, 'info_tagihan', 'terjawab');
    }

    json_response(['ok' => true, 'verified' => true, 'stalls' => $stalls, 'bills' => $bills, 'messages' => get_chat_messages($pdo, $chatId)]);
}

if ($action === 'stop_pengingat') {
    log_pesan_bot($pdo, $chatId, $primaryPedagangId ? (int) $primaryPedagangId : null, 'masuk', 'callback', 'Hentikan Pengingat', null, null, 'stop_pengingat', 'terjawab');

    if (!empty($stalls)) {
        $upd = $pdo->prepare('UPDATE pedagang SET status_stop_pengingat = 1 WHERE telegram_chat_id = ?');
        $upd->execute([$chatId]);
        $lapakList = implode(', ', array_column($stalls, 'nomor_lapak'));
        log_pesan_bot(
            $pdo,
            $chatId,
            (int) $stalls[0]['id'],
            'keluar',
            'teks',
            "Pengingat otomatis untuk Lapak <strong>{$lapakList}</strong> sudah dihentikan. Anda tetap bisa mengecek tagihan kapan saja lewat tombol <strong>Cek Tagihan</strong>.",
            null,
            null,
            'stop_pengingat_done',
            'terjawab'
        );
    }

    json_response(['ok' => true, 'verified' => count($stalls) > 0, 'stalls' => get_linked_stalls($pdo, $chatId), 'bills' => get_merchant_bills($pdo, $chatId), 'messages' => get_chat_messages($pdo, $chatId)]);
}

if ($action === 'hubungi_pengurus') {
    log_pesan_bot($pdo, $chatId, $primaryPedagangId ? (int) $primaryPedagangId : null, 'masuk', 'callback', 'Hubungi Pengurus', null, null, 'hubungi_pengurus', 'terjawab');
    log_pesan_bot(
        $pdo,
        $chatId,
        $primaryPedagangId ? (int) $primaryPedagangId : null,
        'keluar',
        'teks',
        'Untuk bantuan langsung atau pengaduan khusus, silakan hubungi Pengurus Paguyuban Pasar Sleman Unit 2:<br><strong>Pak Dedi (Paguyuban)</strong> • <code>0812-2700-4511</code> (t.me/pakdedi_sleman)<br><strong>Kantor UPTD Wilayah II</strong> • <code>0274-868911</code>',
        null,
        null,
        'kontak_pengurus',
        'terjawab'
    );
    json_response(['ok' => true, 'verified' => count($stalls) > 0, 'stalls' => $stalls, 'bills' => get_merchant_bills($pdo, $chatId), 'messages' => get_chat_messages($pdo, $chatId)]);
}

if ($action === 'tanya') {
    $text = trim((string) ($_POST['pesan'] ?? ''));
    if ($text === '') {
        json_response(['ok' => false, 'error' => 'Pesan tidak boleh kosong.'], 400);
    }

    // Cek apakah pedagang mengetik STOP untuk menghentikan pengingat (FR-3.3)
    if (strtoupper($text) === 'STOP' && !empty($stalls)) {
        log_pesan_bot($pdo, $chatId, (int) $stalls[0]['id'], 'masuk', 'teks', 'STOP', null, null, 'stop_pengingat', 'terjawab');
        $pdo->prepare('UPDATE pedagang SET status_stop_pengingat = 1 WHERE telegram_chat_id = ?')->execute([$chatId]);
        log_pesan_bot($pdo, $chatId, (int) $stalls[0]['id'], 'keluar', 'teks', 'Pengingat otomatis telah dihentikan. Anda tetap bisa cek tagihan lewat tombol <strong>Cek Tagihan</strong>.', null, null, 'stop_pengingat_done', 'terjawab');
        json_response(['ok' => true, 'verified' => true, 'stalls' => get_linked_stalls($pdo, $chatId), 'bills' => get_merchant_bills($pdo, $chatId), 'messages' => get_chat_messages($pdo, $chatId)]);
    }

    // 1. Cek kata kunci darurat (FR-6.3)
    if (is_emergency_query($text)) {
        log_pesan_bot($pdo, $chatId, $primaryPedagangId ? (int) $primaryPedagangId : null, 'masuk', 'teks', e($text), null, null, 'darurat', 'terjawab');
        log_pesan_bot(
            $pdo,
            $chatId,
            $primaryPedagangId ? (int) $primaryPedagangId : null,
            'keluar',
            'teks',
            '<strong>KONTAK DARURAT PASAR SLEMAN UNIT 2 (24 JAM):</strong><br>Posko Keamanan & Kebakaran Pasar: <code>0274-868911</code> / <code>0811-2650-911</code>.<br>Pemadam Kebakaran Sleman: <code>113</code>. Segera menuju titik kumpul atau hubungi petugas terdekat!',
            null,
            'Panduan Tanggap Darurat Pasar Sleman, 2026',
            'darurat',
            'terjawab'
        );
        json_response(['ok' => true, 'verified' => count($stalls) > 0, 'stalls' => $stalls, 'bills' => get_merchant_bills($pdo, $chatId), 'messages' => get_chat_messages($pdo, $chatId)]);
    }

    // 2. Tolak permintaan data rahasia / pedagang lain (FR-1.5)
    if (is_restricted_query($text)) {
        log_pesan_bot($pdo, $chatId, $primaryPedagangId ? (int) $primaryPedagangId : null, 'masuk', 'teks', e($text), null, null, 'ditolak_akses', 'terjawab');
        log_pesan_bot(
            $pdo,
            $chatId,
            $primaryPedagangId ? (int) $primaryPedagangId : null,
            'keluar',
            'teks',
            'Maaf, asisten hanya dapat menampilkan informasi aturan resmi pasar dan data tagihan milik Anda sendiri. Data pedagang lain serta dokumen internal UPTD bersifat rahasia.',
            null,
            null,
            'ditolak_akses',
            'terjawab'
        );
        json_response(['ok' => true, 'verified' => count($stalls) > 0, 'stalls' => $stalls, 'bills' => get_merchant_bills($pdo, $chatId), 'messages' => get_chat_messages($pdo, $chatId)]);
    }

    // 3. Cek intent cek tagihan via teks bebas
    $norm = normalize_informal_query($text);
    if (str_contains($norm, 'tagihan') && (str_contains($norm, 'cek') || str_contains($norm, 'berapa') || str_contains($norm, 'saya'))) {
        log_pesan_bot($pdo, $chatId, $primaryPedagangId ? (int) $primaryPedagangId : null, 'masuk', 'teks', e($text), null, null, 'cek_tagihan', 'terjawab');
        if (empty($stalls)) {
            log_pesan_bot($pdo, $chatId, null, 'keluar', 'kontak', 'Untuk melihat tagihan Anda, silakan tekan tombol <strong>Bagikan Nomor HP Saya</strong> terlebih dahulu.', null, null, 'need_verification', 'terjawab');
        } else {
            $bills = get_merchant_bills($pdo, $chatId);
            $latest = $bills[0] ?? null;
            if ($latest) {
                $badge = status_badge_meta($latest['status']);
                $msg = "Tagihan terbaru <strong>Lapak {$latest['nomor_lapak']}</strong> (" . format_periode($latest['periode']) . "): <strong>" . format_rupiah($latest['nominal']) . "</strong>, jatuh tempo " . format_tanggal_id($latest['jatuh_tempo']) . ". Status: <strong>{$badge['label']}</strong>.";
            } else {
                $msg = 'Data tagihan bulan berjalan belum tersedia di sistem.';
            }
            log_pesan_bot($pdo, $chatId, (int) $stalls[0]['id'], 'keluar', 'notifikasi', $msg, null, null, 'cek_tagihan', 'terjawab');
        }
        json_response(['ok' => true, 'verified' => count($stalls) > 0, 'stalls' => $stalls, 'bills' => get_merchant_bills($pdo, $chatId), 'messages' => get_chat_messages($pdo, $chatId)]);
    }

    // 4. Retrieval RAG dari dokumen_faq (Publik / Pedagang) + Gemini AI Conversational Polish
    $faq = match_faq_rag($pdo, $text);
    if ($faq !== null) {
        $aiRes = ai_chat_asisten($text, [$faq], $stalls[0] ?? null, 'pedagang');
        $replyText = ($aiRes['ok'] && ($aiRes['source'] ?? '') === 'gemini' && !empty($aiRes['data']['reply']))
            ? e($aiRes['data']['reply'])
            : e($faq['isi_chunk']);

        log_pesan_bot($pdo, $chatId, $primaryPedagangId ? (int) $primaryPedagangId : null, 'masuk', 'teks', e($text), null, null, 'tanya_aturan', 'terjawab');
        log_pesan_bot(
            $pdo,
            $chatId,
            $primaryPedagangId ? (int) $primaryPedagangId : null,
            'keluar',
            'teks',
            $replyText,
            null,
            $faq['sumber'],
            'tanya_aturan',
            'terjawab'
        );
    } else {
        // 5. Eskalasi ke Log Eskalasi Dashboard Admin S4 (FR-6.2) + Bantuan Umum Gemini AI
        log_pesan_bot($pdo, $chatId, $primaryPedagangId ? (int) $primaryPedagangId : null, 'masuk', 'teks', e($text), null, null, 'eskalasi_faq', 'eskalasi');

        $allFaqStmt = $pdo->query("SELECT judul, sumber, isi_chunk FROM dokumen_faq WHERE status_akses IN ('publik', 'pedagang') LIMIT 10");
        $allFaqs    = $allFaqStmt ? $allFaqStmt->fetchAll() : [];
        $aiRes      = ai_chat_asisten($text, $allFaqs, $stalls[0] ?? null, 'pedagang');

        $namaSapaan = !empty($stalls) ? e($stalls[0]['nama']) : 'Bapak/Ibu';
        if ($aiRes['ok'] && ($aiRes['source'] ?? '') === 'gemini' && !empty($aiRes['data']['reply'])) {
            $replyMsg = e($aiRes['data']['reply']) . '<br><br><span class="text-label-sm text-light-on-surface-variant">Pertanyaan ini juga diteruskan ke Log Eskalasi Pengurus untuk verifikasi resmi.</span>';
            $sumberTag = 'Asisten AI Pasar Sleman 2';
        } else {
            $replyMsg = "Maaf {$namaSapaan}, info tersebut belum tersedia di dokumen FAQ resmi. Pertanyaan Anda sudah dicatat ke <strong>Log Eskalasi Dashboard Admin</strong> agar segera ditinjau pengurus.<br>Kontak cepat Pengurus: <strong>Pak Dedi</strong> (<code>0812-2700-4511</code>).";
            $sumberTag = null;
        }

        log_pesan_bot(
            $pdo,
            $chatId,
            $primaryPedagangId ? (int) $primaryPedagangId : null,
            'keluar',
            'teks',
            $replyMsg,
            null,
            $sumberTag,
            'eskalasi_faq',
            'terjawab'
        );
    }

    json_response(['ok' => true, 'verified' => count($stalls) > 0, 'stalls' => $stalls, 'bills' => get_merchant_bills($pdo, $chatId), 'messages' => get_chat_messages($pdo, $chatId)]);
}

if ($action === 'analyze_komoditas') {
    if (empty($_FILES['foto_komoditas']) || $_FILES['foto_komoditas']['error'] !== UPLOAD_ERR_OK) {
        json_response(['ok' => false, 'error' => 'Pilih file foto komoditas (JPG/PNG) terlebih dahulu.'], 400);
    }

    $fileTmp = $_FILES['foto_komoditas']['tmp_name'];
    $finfo   = new finfo(FILEINFO_MIME_TYPE);
    $mime    = $finfo->file($fileTmp);
    $extMap  = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
    if (!isset($extMap[$mime])) {
        json_response(['ok' => false, 'error' => 'Format foto harus JPG atau PNG.'], 400);
    }

    if (!is_dir(UPLOAD_BUKTI_DIR)) {
        mkdir(UPLOAD_BUKTI_DIR, 0775, true);
    }
    $newName  = 'komoditas_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $extMap[$mime];
    $destPath = UPLOAD_BUKTI_DIR . DIRECTORY_SEPARATOR . $newName;
    $relUrl   = 'uploads/bukti/' . $newName;

    if (!move_uploaded_file($fileTmp, $destPath)) {
        json_response(['ok' => false, 'error' => 'Gagal menyimpan foto komoditas.'], 500);
    }

    log_pesan_bot($pdo, $chatId, $primaryPedagangId ? (int) $primaryPedagangId : null, 'masuk', 'foto', 'Analisis Foto Komoditas (AI Vision)', $relUrl, null, 'vision_komoditas', 'terjawab');

    $aiRes = ai_analyze_image($destPath, 'komoditas');
    $analysis = $aiRes['data']['analysis'] ?? ($aiRes['error']['userMessage'] ?? 'Analisis gambar belum tersedia.');

    log_pesan_bot(
        $pdo,
        $chatId,
        $primaryPedagangId ? (int) $primaryPedagangId : null,
        'keluar',
        'teks',
        nl2br(e($analysis)),
        null,
        $aiRes['source'] === 'gemini' ? 'Gemini Vision AI • Pasar Sleman 2' : 'Fallback Sistem',
        'vision_komoditas',
        'terjawab'
    );

    json_response(['ok' => true, 'verified' => count($stalls) > 0, 'stalls' => $stalls, 'bills' => get_merchant_bills($pdo, $chatId), 'messages' => get_chat_messages($pdo, $chatId)]);
}

if ($action === 'upload_bukti') {
    if (empty($stalls)) {
        log_pesan_bot($pdo, $chatId, null, 'keluar', 'kontak', 'Silakan bagikan nomor HP Anda terlebih dahulu sebelum mengirim foto bukti bayar.', null, null, 'need_verification', 'terjawab');
        json_response(['ok' => true, 'verified' => false, 'stalls' => [], 'bills' => [], 'messages' => get_chat_messages($pdo, $chatId)]);
    }

    // Ambil tagihan terbuka (belum_bayar atau ditolak)
    $stmtOpen = $pdo->prepare(
        "SELECT t.id AS tagihan_id, t.periode, t.nominal, t.jatuh_tempo, t.status, p.id AS pedagang_id, p.nama, p.nomor_lapak, p.blok
         FROM tagihan t
         INNER JOIN pedagang p ON p.id = t.pedagang_id
         WHERE p.telegram_chat_id = ? AND t.status IN ('belum_bayar', 'ditolak')
         ORDER BY t.periode DESC, p.nomor_lapak ASC"
    );
    $stmtOpen->execute([$chatId]);
    $openBills = $stmtOpen->fetchAll();

    $selectedTagihanId = (int) ($_POST['tagihan_id'] ?? 0);

    // Jika pedagang punya >1 lapak terbuka dan belum memilih tagihan_id, minta pilih lewat Inline Keyboard (FR-4.2)
    if ($selectedTagihanId === 0 && count($openBills) > 1) {
        log_pesan_bot(
            $pdo,
            $chatId,
            (int) $stalls[0]['id'],
            'keluar',
            'callback',
            'Anda memiliki lebih dari satu tagihan lapak terbuka. Ketuk salah satu lapak di bawah untuk mengirim bukti bayar:',
            null,
            null,
            'pilih_lapak',
            'terjawab'
        );
        json_response([
            'ok'                => true,
            'need_lapak_choice' => true,
            'open_bills'        => $openBills,
            'verified'          => true,
            'stalls'            => $stalls,
            'bills'             => get_merchant_bills($pdo, $chatId),
            'messages'          => get_chat_messages($pdo, $chatId),
        ]);
    }

    if ($selectedTagihanId === 0) {
        if (count($openBills) === 1) {
            $selectedTagihanId = (int) $openBills[0]['tagihan_id'];
        } else {
            // Cek apakah semua tagihan sudah lunas atau menunggu verifikasi
            log_pesan_bot($pdo, $chatId, (int) $stalls[0]['id'], 'keluar', 'teks', 'Saat ini tidak ada tagihan yang menunggu pembayaran (semua tagihan sudah lunas atau sedang dalam antrean verifikasi).', null, null, 'no_open_bill', 'terjawab');
            json_response(['ok' => true, 'verified' => true, 'stalls' => $stalls, 'bills' => get_merchant_bills($pdo, $chatId), 'messages' => get_chat_messages($pdo, $chatId)]);
        }
    }

    // Validasi kepemilikan tagihan
    $stmtTarget = $pdo->prepare(
        'SELECT t.id AS tagihan_id, t.periode, t.nominal, p.id AS pedagang_id, p.nama, p.nomor_lapak
         FROM tagihan t
         INNER JOIN pedagang p ON p.id = t.pedagang_id
         WHERE t.id = ? AND p.telegram_chat_id = ? LIMIT 1'
    );
    $stmtTarget->execute([$selectedTagihanId, $chatId]);
    $targetBill = $stmtTarget->fetch();
    if (!$targetBill) {
        json_response(['ok' => false, 'error' => 'Tagihan lapak tidak valid untuk akun ini.'], 403);
    }

    // Validasi file upload JPG/PNG <= 5 MB (FR-4.1)
    if (empty($_FILES['foto_bukti']) || $_FILES['foto_bukti']['error'] !== UPLOAD_ERR_OK) {
        log_pesan_bot($pdo, $chatId, (int) $targetBill['pedagang_id'], 'keluar', 'teks', 'Gagal menerima file foto bukti bayar. Pastikan ukuran file maksimal 5 MB berformat JPG atau PNG.', null, null, 'upload_error', 'terjawab');
        json_response(['ok' => true, 'verified' => true, 'stalls' => $stalls, 'bills' => get_merchant_bills($pdo, $chatId), 'messages' => get_chat_messages($pdo, $chatId)]);
    }

    $fileTmp  = $_FILES['foto_bukti']['tmp_name'];
    $fileSize = (int) $_FILES['foto_bukti']['size'];
    $origName = basename((string) $_FILES['foto_bukti']['name']);

    if ($fileSize <= 0 || $fileSize > MAX_UPLOAD_BYTES) {
        log_pesan_bot($pdo, $chatId, (int) $targetBill['pedagang_id'], 'masuk', 'foto', 'Mengirim file: ' . e($origName), null, null, 'upload_bukti', 'terjawab');
        log_pesan_bot($pdo, $chatId, (int) $targetBill['pedagang_id'], 'keluar', 'teks', 'Ukuran foto melebihi batas maksimal <strong>5 MB</strong>. Silakan kompres atau foto ulang struk Anda.', null, null, 'upload_too_large', 'terjawab');
        json_response(['ok' => true, 'verified' => true, 'stalls' => $stalls, 'bills' => get_merchant_bills($pdo, $chatId), 'messages' => get_chat_messages($pdo, $chatId)]);
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($fileTmp);
    $extMap = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
    ];
    if (!isset($extMap[$mime])) {
        log_pesan_bot($pdo, $chatId, (int) $targetBill['pedagang_id'], 'masuk', 'foto', 'Mengirim file: ' . e($origName) . ' (' . e((string) $mime) . ')', null, null, 'upload_bukti', 'terjawab');
        log_pesan_bot($pdo, $chatId, (int) $targetBill['pedagang_id'], 'keluar', 'teks', 'Format file <code>' . e((string) $mime) . '</code> belum didukung di MVP. Harap kirim ulang bukti pembayaran sebagai <strong>foto JPG atau PNG</strong> (bukan PDF/video/dokumen).', null, null, 'invalid_file_type', 'terjawab');
        json_response(['ok' => true, 'verified' => true, 'stalls' => $stalls, 'bills' => get_merchant_bills($pdo, $chatId), 'messages' => get_chat_messages($pdo, $chatId)]);
    }

    $fileHash = hash_file('sha256', $fileTmp);

    // Cek duplikasi file_hash (FR-4.3 & Section 8)
    $dupStmt = $pdo->prepare("SELECT kode_referensi, status FROM bukti_bayar WHERE file_hash = ? AND status IN ('menunggu', 'disetujui') LIMIT 1");
    $dupStmt->execute([$fileHash]);
    $dup = $dupStmt->fetch();

    if ($dup) {
        log_pesan_bot($pdo, $chatId, (int) $targetBill['pedagang_id'], 'masuk', 'foto', 'Mengirim foto: ' . e($origName), null, null, 'upload_bukti', 'terjawab');
        log_pesan_bot(
            $pdo,
            $chatId,
            (int) $targetBill['pedagang_id'],
            'keluar',
            'teks',
            'Foto bukti yang sama sudah pernah diterima sistem dengan kode <code>' . e($dup['kode_referensi']) . '</code> (status: <strong>' . e($dup['status']) . '</strong>). Tidak perlu mengirim ulang foto yang sama.',
            null,
            null,
            'duplicate_hash',
            'terjawab'
        );
        json_response(['ok' => true, 'verified' => true, 'stalls' => $stalls, 'bills' => get_merchant_bills($pdo, $chatId), 'messages' => get_chat_messages($pdo, $chatId)]);
    }

    if (!is_dir(UPLOAD_BUKTI_DIR)) {
        mkdir(UPLOAD_BUKTI_DIR, 0775, true);
    }

    $ext      = $extMap[$mime];
    $newName  = 'bukti_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destPath = UPLOAD_BUKTI_DIR . DIRECTORY_SEPARATOR . $newName;
    $relUrl   = 'uploads/bukti/' . $newName;

    if (!move_uploaded_file($fileTmp, $destPath)) {
        json_response(['ok' => false, 'error' => 'Gagal menyimpan file gambar di server.'], 500);
    }

    $kodeRef = generate_next_bukti_kode($pdo);
    $nominalTerbaca = (int) ($_POST['nominal_terbaca'] ?? $targetBill['nominal']);
    if ($nominalTerbaca <= 0) {
        $nominalTerbaca = (int) $targetBill['nominal'];
    }

    try {
        $pdo->beginTransaction();

        $insBukti = $pdo->prepare(
            "INSERT INTO bukti_bayar (kode_referensi, tagihan_id, telegram_file_id, file_url, file_hash, nominal_terbaca, uploaded_at, status)
             VALUES (?, ?, ?, ?, ?, ?, NOW(), 'menunggu')"
        );
        $insBukti->execute([
            $kodeRef,
            $targetBill['tagihan_id'],
            'sim_' . bin2hex(random_bytes(6)),
            $relUrl,
            $fileHash,
            $nominalTerbaca,
        ]);

        $updTag = $pdo->prepare("UPDATE tagihan SET status = 'menunggu_verifikasi', metode_bayar = 'transfer', updated_at = NOW() WHERE id = ?");
        $updTag->execute([$targetBill['tagihan_id']]);

        log_pesan_bot(
            $pdo,
            $chatId,
            (int) $targetBill['pedagang_id'],
            'masuk',
            'foto',
            "Bukti bayar Lapak {$targetBill['nomor_lapak']} (" . format_periode($targetBill['periode']) . ')',
            $relUrl,
            null,
            'upload_bukti',
            'terjawab'
        );

        log_pesan_bot(
            $pdo,
            $chatId,
            (int) $targetBill['pedagang_id'],
            'keluar',
            'notifikasi',
            "Terima kasih, <strong>" . e($targetBill['nama']) . "</strong>. Foto untuk <strong>Lapak {$targetBill['nomor_lapak']}</strong> tersimpan dengan kode <code>{$kodeRef}</code> dan langsung masuk antrean <strong>Dashboard Admin</strong>.<br>Status: <strong>Menunggu Verifikasi Pengurus</strong>.",
            null,
            null,
            'bukti_diterima',
            'terjawab'
        );

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        json_response(['ok' => false, 'error' => 'Gagal mencatat bukti bayar: ' . $e->getMessage()], 500);
    }

    json_response([
        'ok'             => true,
        'kode_referensi' => $kodeRef,
        'verified'       => true,
        'stalls'         => $stalls,
        'bills'          => get_merchant_bills($pdo, $chatId),
        'messages'       => get_chat_messages($pdo, $chatId),
    ]);
}

json_response(['ok' => false, 'error' => 'Aksi tidak dikenali.'], 400);
