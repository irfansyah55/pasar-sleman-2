<?php
declare(strict_types=1);

/**
 * Mesin Bisnis Telegram Bot & Notifikasi Asisten Pasar Sleman
 * Menangani RAG FAQ terbatas dokumen Publik/Pedagang, deteksi darurat,
 * penolakan data rahasia/pedagang lain, kode bukti unik, dan log pesan.
 */

/**
 * Mencatat pesan ke tabel pesan_log (dan opsional mengirim ke Telegram Bot API nyata bila token diisi).
 */
function log_pesan_bot(
    PDO $pdo,
    string $chatId,
    ?int $pedagangId,
    string $arah,
    string $jenis,
    string $isiPesan,
    ?string $lampiranUrl = null,
    ?string $sumberFaq = null,
    ?string $intent = null,
    string $statusJawaban = 'terjawab'
): int {
    $stmt = $pdo->prepare(
        'INSERT INTO pesan_log (telegram_chat_id, pedagang_id, arah, jenis, isi_pesan, lampiran_url, sumber_faq, intent, status_jawaban, timestamp)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
    );
    $stmt->execute([
        $chatId,
        $pedagangId,
        $arah,
        $jenis,
        $isiPesan,
        $lampiranUrl,
        $sumberFaq,
        $intent,
        $statusJawaban,
    ]);

    $id = (int) $pdo->lastInsertId();

    // Integrasi opsional ke Telegram Bot API nyata jika TELEGRAM_BOT_TOKEN dikonfigurasi & chat_id numerik
    if ($arah === 'keluar' && TELEGRAM_BOT_TOKEN !== '' && ctype_digit($chatId)) {
        dispatch_telegram_api($chatId, strip_tags($isiPesan));
    }

    return $id;
}

/**
 * Pengiriman opsional ke Telegram Bot API resmi menggunakan cURL / stream context.
 */
function dispatch_telegram_api(string $chatId, string $plainText): void
{
    $url = 'https://api.telegram.org/bot' . TELEGRAM_BOT_TOKEN . '/sendMessage';
    $payload = http_build_query([
        'chat_id' => $chatId,
        'text'    => $plainText,
    ]);
    $ctx = stream_context_create([
        'http' => [
            'method'  => 'POST',
            'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => $payload,
            'timeout' => 3,
        ],
    ]);
    @file_get_contents($url, false, $ctx);
}

/**
 * Normalisasi singkatan bahasa Indonesia informal sebelum pencocokan FAQ.
 */
function normalize_informal_query(string $text): string
{
    $text = mb_strtolower(trim($text), 'UTF-8');
    $replacements = [
        '/\bjam\s+brp\b/'=> 'jam buka',
        '/\bbrp\b/'      => 'berapa',
        '/\bbrapa\b/'    => 'berapa',
        '/\bjg\b/'       => 'juga',
        '/\byg\b/'       => 'yang',
        '/\bbyr\b/'      => 'bayar',
        '/\bbayarny\b/'  => 'bayar',
        '/\brek\b/'      => 'rekening',
        '/\bnorek\b/'    => 'rekening',
        '/\btrf\b/'      => 'transfer',
        '/\bsampe\b/'    => 'sampai',
        '/\bsmp\b/'      => 'sampai',
        '/\bdtg\b/'      => 'datang',
        '/\bkmrn\b/'     => 'kemarin',
        '/\bktp\b/'      => 'ktp',
        '/\btlg\b/'      => 'tolong',
        '/\bgmn\b/'      => 'bagaimana',
        '/\bgimana\b/'   => 'bagaimana',
        '/\bdimn\b/'     => 'dimana',
        '/\bklw\b/'      => 'kalau',
        '/\bkl\b/'       => 'kalau',
        '/\bhr\b/'       => 'hari',
        '/\btgl\b/'      => 'tanggal',
        '/\bsy\b/'       => 'saya',
        '/\baku\b/'      => 'saya',
        '/\bsyr\b/'      => 'sayur',
    ];
    foreach ($replacements as $pattern => $rep) {
        $text = preg_replace($pattern, $rep, $text) ?? $text;
    }
    $text = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $text) ?? $text;
    $text = preg_replace('/\s+/', ' ', $text) ?? $text;
    return trim($text);
}

/**
 * Deteksi kata kunci darurat (FR-6.3).
 */
function is_emergency_query(string $query): bool
{
    $norm = mb_strtolower($query, 'UTF-8');
    $keywords = ['kebakaran', 'api besar', 'kebakar', 'keamanan', 'keributan', 'berkelahi', 'maling', 'pencurian', 'darurat', 'korsleting', 'kebanjiran', 'pingsan'];
    foreach ($keywords as $kw) {
        if (str_contains($norm, $kw)) {
            return true;
        }
    }
    return false;
}

/**
 * Deteksi permintaan data pedagang lain atau dokumen rahasia/internal UPTD (FR-1.5).
 */
function is_restricted_query(string $query): bool
{
    $norm = mb_strtolower($query, 'UTF-8');
    $restricted = [
        'tagihan bu ', 'tagihan pak ', 'tagihan mbak ', 'data pedagang lain',
        'gaji uptd', 'keuangan internal', 'rahasia', 'password admin', 'rekening pribadi',
        'berapa tunggakan tetangga', 'siapa saja yang belum bayar', 'daftar penunggak',
    ];
    foreach ($restricted as $pattern) {
        if (str_contains($norm, $pattern)) {
            return true;
        }
    }
    return false;
}

/**
 * Retrieval FAQ dari basis pengetahuan yang HANYA berstatus akses 'publik' atau 'pedagang'.
 */
function match_faq_rag(PDO $pdo, string $query): ?array
{
    $normQuery = normalize_informal_query($query);
    if ($normQuery === '') {
        return null;
    }

    $stopwords = ['ya', 'yang', 'di', 'ke', 'dari', 'dan', 'untuk', 'buat', 'apa', 'apakah', 'bisa', 'boleh', 'ada', 'itu', 'ini', 'saya', 'mau', 'tanya', 'dong', 'kak', 'min', 'pak', 'bu', 'mas', 'mbak', 'nya'];
    $rawTokens = explode(' ', $normQuery);
    $tokens = array_values(array_filter($rawTokens, static function (string $t) use ($stopwords): bool {
        return mb_strlen($t, 'UTF-8') >= 3 && !in_array($t, $stopwords, true);
    }));

    if (empty($tokens)) {
        return null;
    }

    $stmt = $pdo->query(
        "SELECT id, judul, kategori, sumber, status_akses, versi, tanggal_berlaku, kata_kunci, isi_chunk
         FROM dokumen_faq
         WHERE status_akses IN ('publik', 'pedagang')"
    );
    $docs = $stmt->fetchAll();

    $bestDoc   = null;
    $bestScore = 0;

    foreach ($docs as $doc) {
        $score = 0;
        $haystackJudul   = mb_strtolower($doc['judul'], 'UTF-8');
        $haystackKeyword = mb_strtolower($doc['kata_kunci'], 'UTF-8');
        $haystackBody    = mb_strtolower($doc['isi_chunk'], 'UTF-8');

        foreach ($tokens as $tok) {
            if (str_contains($haystackKeyword, $tok)) {
                $score += 4;
            }
            if (str_contains($haystackJudul, $tok)) {
                $score += 3;
            }
            if (str_contains($haystackBody, $tok)) {
                $score += 1;
            }
        }

        if ($score > $bestScore) {
            $bestScore = $score;
            $bestDoc   = $doc;
        }
    }

    // Ambang batas keyakinan minimum (minimal 4 poin = 1 kata kunci inti + 1 kecocokan konteks, atau 2 kecocokan judul/kata kunci)
    if ($bestDoc !== null && $bestScore >= 4) {
        return $bestDoc;
    }

    return null;
}

/**
 * Membuat kode referensi BuktiBayar berurutan, misal BB-046.
 */
function generate_next_bukti_kode(PDO $pdo): string
{
    $stmt = $pdo->query('SELECT MAX(id) AS max_id FROM bukti_bayar');
    $maxId = (int) ($stmt->fetch()['max_id'] ?? 0);
    $nextNum = max(46, $maxId + 41);
    // Pastikan unik
    while (true) {
        $kode = sprintf('BB-%03d', $nextNum);
        $chk = $pdo->prepare('SELECT 1 FROM bukti_bayar WHERE kode_referensi = ? LIMIT 1');
        $chk->execute([$kode]);
        if (!$chk->fetch()) {
            return $kode;
        }
        $nextNum++;
    }
}

/**
 * Mengambil jumlah antrean menunggu verifikasi untuk badge sidebar.
 */
function count_pending_verifikasi(PDO $pdo, ?string $periode = null): int
{
    if ($periode !== null && $periode !== '') {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) AS cnt
             FROM bukti_bayar b
             INNER JOIN tagihan t ON t.id = b.tagihan_id
             WHERE b.status = 'menunggu' AND t.periode = ?"
        );
        $stmt->execute([$periode]);
    } else {
        $stmt = $pdo->query("SELECT COUNT(*) AS cnt FROM bukti_bayar WHERE status = 'menunggu'");
    }
    return (int) ($stmt->fetch()['cnt'] ?? 0);
}
