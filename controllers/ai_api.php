<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');

$admin = current_admin();
if ($admin === null) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => ['userMessage' => 'Sesi admin berakhir. Silakan masuk ulang.']]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => ['userMessage' => 'Method harus POST.']]);
    exit;
}

$csrf = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
if (!verify_csrf(is_string($csrf) ? $csrf : null)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => ['userMessage' => 'Token CSRF tidak valid.']]);
    exit;
}

$action = (string) ($_POST['action'] ?? '');
$pdo    = get_db();

if ($action === 'analyze_receipt') {
    $buktiId = (int) ($_POST['bukti_id'] ?? 0);
    $stmt = $pdo->prepare(
        'SELECT b.file_url, b.kode_referensi, t.nominal, p.nama, p.nomor_lapak
         FROM bukti_bayar b
         INNER JOIN tagihan t ON t.id = b.tagihan_id
         INNER JOIN pedagang p ON p.id = t.pedagang_id
         WHERE b.id = ? LIMIT 1'
    );
    $stmt->execute([$buktiId]);
    $row = $stmt->fetch();

    if (!$row) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => ['userMessage' => 'Bukti bayar tidak ditemukan.']]);
        exit;
    }

    $absPath = APP_ROOT . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $row['file_url']);
    $ext     = strtolower(pathinfo($absPath, PATHINFO_EXTENSION));

    if (!is_file($absPath)) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => ['userMessage' => 'File gambar bukti bayar tidak ditemukan di server.']]);
        exit;
    }

    // Jika file contoh SVG, kirim konteks teks dari SVG; jika JPG/PNG, kirim sebagai Vision multimodal
    if ($ext === 'svg') {
        $svgText = strip_tags((string) file_get_contents($absPath));
        $res = ai_smart_search(
            "Analisis teks struk bukti bayar {$row['kode_referensi']} untuk {$row['nama']} (Lapak {$row['nomor_lapak']}, Tagihan sistem Rp {$row['nominal']}): {$svgText}",
            [$row],
            'summarize_report'
        );
        echo json_encode([
            'ok'     => $res['ok'],
            'source' => $res['source'],
            'text'   => $res['data']['summary'] ?? ($res['error']['userMessage'] ?? ''),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $res = ai_analyze_image(
        $absPath,
        'bukti_bayar',
        "Tagihan sistem untuk {$row['nama']} (Lapak {$row['nomor_lapak']}) adalah Rp {$row['nominal']}."
    );
    echo json_encode([
        'ok'     => $res['ok'],
        'source' => $res['source'],
        'text'   => $res['data']['analysis'] ?? ($res['error']['userMessage'] ?? ''),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'summarize_tagihan') {
    $periode = preg_replace('/[^0-9\-]/', '', (string) ($_POST['periode'] ?? DEFAULT_PERIODE)) ?: DEFAULT_PERIODE;
    $query   = trim((string) ($_POST['query'] ?? 'Ringkas status iuran periode ini dan berikan rekomendasi tindak lanjut.'));

    $stmt = $pdo->prepare(
        'SELECT p.nama, p.nomor_lapak, p.blok, p.komoditas, t.nominal, t.status, t.jatuh_tempo
         FROM tagihan t
         INNER JOIN pedagang p ON p.id = t.pedagang_id
         WHERE t.periode = ?
         ORDER BY p.blok, p.nomor_lapak'
    );
    $stmt->execute([$periode]);
    $records = $stmt->fetchAll();

    $res = ai_smart_search($query, $records, 'summarize_report');
    echo json_encode([
        'ok'     => $res['ok'],
        'source' => $res['source'],
        'text'   => $res['data']['summary'] ?? ($res['error']['userMessage'] ?? ''),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'extract_laporan') {
    $rawText = trim((string) ($_POST['raw_text'] ?? ''));
    if ($rawText === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => ['userMessage' => 'Teks laporan tidak boleh kosong.']]);
        exit;
    }

    $res = ai_extract_structured($rawText);
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => ['userMessage' => 'Aksi AI tidak dikenali.']]);
