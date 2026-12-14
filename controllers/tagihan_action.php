<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$admin = require_admin();

// Unduh template CSV
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'export_sample_csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="template_tagihan_pasar_sleman.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['nama', 'nomor_hp', 'nomor_lapak', 'blok', 'komoditas', 'periode', 'nominal', 'jatuh_tempo']);
    fputcsv($out, ['Bu Sri', '+6281227004511', 'A-14', 'Blok A', 'Sayur Mayur', DEFAULT_PERIODE, '150000', date('Y-m-d', strtotime('+3 days'))]);
    fputcsv($out, ['Pak Karman', '+6281328001234', 'B-22', 'Blok B', 'Kopi & Minuman', DEFAULT_PERIODE, '160000', date('Y-m-d', strtotime('+3 days'))]);
    fclose($out);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('tagihan.php');
}

$periode = preg_replace('/[^0-9\-]/', '', (string) ($_POST['periode'] ?? DEFAULT_PERIODE)) ?: DEFAULT_PERIODE;

if (!verify_csrf($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'Token keamanan tidak valid. Silakan muat ulang halaman.');
    redirect('tagihan.php?periode=' . urlencode($periode));
}

$action = (string) ($_POST['action'] ?? '');
$pdo    = get_db();

/**
 * Helper upsert pedagang & tagihan dari baris data tervalidasi.
 */
function upsert_pedagang_dan_tagihan(PDO $pdo, array $row): void
{
    $stmtFind = $pdo->prepare('SELECT id FROM pedagang WHERE nomor_lapak = ? LIMIT 1');
    $stmtFind->execute([$row['nomor_lapak']]);
    $existing = $stmtFind->fetch();

    if ($existing) {
        $pedagangId = (int) $existing['id'];
        $updPed = $pdo->prepare(
            'UPDATE pedagang SET nama = ?, nomor_hp = ?, blok = ?, komoditas = ?, status_aktif = 1 WHERE id = ?'
        );
        $updPed->execute([$row['nama'], $row['nomor_hp'], $row['blok'], $row['komoditas'], $pedagangId]);
    } else {
        // Cek apakah nomor_hp sudah punya telegram_chat_id agar otomatis terhubung untuk lapak ke-2
        $chkChat = $pdo->prepare('SELECT telegram_chat_id, telegram_username, tanggal_consent FROM pedagang WHERE nomor_hp = ? AND telegram_chat_id IS NOT NULL LIMIT 1');
        $chkChat->execute([$row['nomor_hp']]);
        $linked = $chkChat->fetch();

        $insPed = $pdo->prepare(
            'INSERT INTO pedagang (nama, nomor_hp, telegram_chat_id, telegram_username, nomor_lapak, blok, komoditas, status_aktif, tanggal_consent)
             VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?)'
        );
        $insPed->execute([
            $row['nama'],
            $row['nomor_hp'],
            $linked['telegram_chat_id'] ?? null,
            $linked['telegram_username'] ?? null,
            $row['nomor_lapak'],
            $row['blok'],
            $row['komoditas'],
            $linked['tanggal_consent'] ?? null,
        ]);
        $pedagangId = (int) $pdo->lastInsertId();
    }

    $stmtTag = $pdo->prepare(
        'INSERT INTO tagihan (pedagang_id, periode, nominal, jatuh_tempo, status)
         VALUES (?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
           nominal = VALUES(nominal),
           jatuh_tempo = VALUES(jatuh_tempo),
           updated_at = NOW()'
    );
    $stmtTag->execute([
        $pedagangId,
        $row['periode'],
        $row['nominal'],
        $row['jatuh_tempo'],
        $row['status'] ?? 'belum_bayar',
    ]);
}

if ($action === 'import_csv') {
    $rows = [];
    if (!empty($_FILES['csv_file']['tmp_name']) && is_uploaded_file($_FILES['csv_file']['tmp_name'])) {
        $handle = fopen($_FILES['csv_file']['tmp_name'], 'r');
        if ($handle !== false) {
            while (($data = fgetcsv($handle, 2000, ',')) !== false) {
                $rows[] = $data;
            }
            fclose($handle);
        }
    } elseif (trim((string) ($_POST['csv_text'] ?? '')) !== '') {
        $lines = preg_split('/\r\n|\r|\n/', trim((string) $_POST['csv_text']));
        foreach ($lines as $line) {
            if (trim($line) !== '') {
                $rows[] = str_getcsv($line, ',');
            }
        }
    }

    if (empty($rows)) {
        set_flash('error', 'Tidak ada file CSV atau data teks yang diunggah.');
        redirect('tagihan.php?periode=' . urlencode($periode));
    }

    $errors   = [];
    $total    = 0;
    $berhasil = 0;

    foreach ($rows as $idx => $cols) {
        $lineNum = $idx + 1;
        // Lewati header jika kolom pertama mengandung "nama"
        if ($idx === 0 && isset($cols[0]) && stripos(trim((string) $cols[0]), 'nama') !== false) {
            continue;
        }
        $total++;

        if (count($cols) < 7) {
            $errors[] = "Baris {$lineNum}: Jumlah kolom kurang (wajib: nama, nomor_hp, nomor_lapak, blok, komoditas, periode, nominal, jatuh_tempo).";
            continue;
        }

        $nama       = trim((string) $cols[0]);
        $nomorHp    = trim((string) $cols[1]);
        $nomorLapak = strtoupper(trim((string) $cols[2]));
        $blok       = trim((string) $cols[3]);
        $komoditas  = trim((string) ($cols[4] ?? ''));
        $rowPeriode = trim((string) ($cols[5] ?? $periode));
        $nominalRaw = preg_replace('/[^0-9]/', '', (string) ($cols[6] ?? '0'));
        $nominal    = (int) $nominalRaw;
        $jatuhTempo = trim((string) ($cols[7] ?? date('Y-m-d', strtotime('+3 days'))));

        if ($nama === '' || $nomorLapak === '' || $blok === '') {
            $errors[] = "Baris {$lineNum}: Nama, nomor lapak, dan blok wajib diisi.";
            continue;
        }
        if (!validate_e164($nomorHp)) {
            $errors[] = "Baris {$lineNum} ({$nama} / {$nomorLapak}): Nomor HP '{$nomorHp}' bukan format E.164 valid (harus diawali +62, contoh: +6281227004511).";
            continue;
        }
        if (!preg_match('/^\d{4}-\d{2}$/', $rowPeriode)) {
            $errors[] = "Baris {$lineNum} ({$nama}): Periode '{$rowPeriode}' harus berformat YYYY-MM.";
            continue;
        }
        if ($nominal <= 0) {
            $errors[] = "Baris {$lineNum} ({$nama}): Nominal tagihan harus lebih besar dari 0.";
            continue;
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $jatuhTempo)) {
            $errors[] = "Baris {$lineNum} ({$nama}): Tanggal jatuh tempo '{$jatuhTempo}' harus berformat YYYY-MM-DD.";
            continue;
        }

        try {
            upsert_pedagang_dan_tagihan($pdo, [
                'nama'        => $nama,
                'nomor_hp'    => $nomorHp,
                'nomor_lapak' => $nomorLapak,
                'blok'        => $blok,
                'komoditas'   => $komoditas ?: 'Umum',
                'periode'     => $rowPeriode,
                'nominal'     => $nominal,
                'jatuh_tempo' => $jatuhTempo,
            ]);
            $berhasil++;
        } catch (Throwable $e) {
            $errors[] = "Baris {$lineNum} ({$nomorLapak}): " . $e->getMessage();
        }
    }

    $gagal = count($errors);
    $logSync = $pdo->prepare(
        'INSERT INTO sinkronisasi_log (admin_id, sumber_sync, periode, total_baris, berhasil, gagal)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $logSync->execute([$admin['id'], 'Upload CSV Tagihan', $periode, $total, $berhasil, $gagal]);

    if ($gagal > 0) {
        $_SESSION['_csv_errors'] = $errors;
        set_flash('warning', "Impor CSV selesai sebagian: {$berhasil} baris berhasil diperbarui, {$gagal} baris gagal validasi.");
    } else {
        unset($_SESSION['_csv_errors']);
        set_flash('success', "{$berhasil} tagihan berhasil diperbarui dari CSV (0 error).");
    }

    redirect('tagihan.php?periode=' . urlencode($periode));
}

if ($action === 'sync_sheet_demo') {
    $pedagangList = $pdo->query('SELECT id, nomor_lapak, blok FROM pedagang WHERE status_aktif = 1')->fetchAll();
    $berhasil = 0;
    $dueDefault = $periode . '-03';
    if (strtotime($dueDefault) < strtotime('today')) {
        $dueDefault = date('Y-m-d', strtotime('+3 days'));
    }

    foreach ($pedagangList as $p) {
        $defaultNominal = str_contains($p['blok'], 'B') ? 175000 : (str_contains($p['blok'], 'C') ? 125000 : 150000);
        $stmt = $pdo->prepare(
            'INSERT IGNORE INTO tagihan (pedagang_id, periode, nominal, jatuh_tempo, status)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$p['id'], $periode, $defaultNominal, $dueDefault, 'belum_bayar']);
        $berhasil++;
    }

    $logSync = $pdo->prepare(
        'INSERT INTO sinkronisasi_log (admin_id, sumber_sync, periode, total_baris, berhasil, gagal)
         VALUES (?, ?, ?, ?, ?, 0)'
    );
    $logSync->execute([$admin['id'], 'Google Sheets Sync (UPTD)', $periode, $berhasil, $berhasil]);

    set_flash('success', "Sinkronisasi Google Sheets periode " . format_periode($periode) . " selesai ({$berhasil} pedagang aktif tersinkron).");
    redirect('tagihan.php?periode=' . urlencode($periode));
}

if ($action === 'create_tagihan') {
    $nama       = trim((string) ($_POST['nama'] ?? ''));
    $nomorHp    = trim((string) ($_POST['nomor_hp'] ?? ''));
    $nomorLapak = strtoupper(trim((string) ($_POST['nomor_lapak'] ?? '')));
    $blok       = trim((string) ($_POST['blok'] ?? 'Blok A'));
    $komoditas  = trim((string) ($_POST['komoditas'] ?? ''));
    $nominal    = (int) preg_replace('/[^0-9]/', '', (string) ($_POST['nominal'] ?? '0'));
    $jatuhTempo = trim((string) ($_POST['jatuh_tempo'] ?? ''));

    if ($nama === '' || $nomorLapak === '' || $nominal <= 0 || $jatuhTempo === '') {
        set_flash('error', 'Semua kolom wajib diisi dengan nominal dan tanggal yang valid.');
        redirect('tagihan.php?periode=' . urlencode($periode));
    }
    if (!validate_e164($nomorHp)) {
        set_flash('error', 'Nomor HP harus berformat E.164 Indonesia (contoh: +6281227004511).');
        redirect('tagihan.php?periode=' . urlencode($periode));
    }

    try {
        upsert_pedagang_dan_tagihan($pdo, [
            'nama'        => $nama,
            'nomor_hp'    => $nomorHp,
            'nomor_lapak' => $nomorLapak,
            'blok'        => $blok,
            'komoditas'   => $komoditas ?: 'Umum',
            'periode'     => $periode,
            'nominal'     => $nominal,
            'jatuh_tempo' => $jatuhTempo,
        ]);
        set_flash('success', "Tagihan Lapak {$nomorLapak} ({$nama}) berhasil ditambahkan/diperbarui.");
    } catch (Throwable $e) {
        set_flash('error', 'Gagal menyimpan tagihan: ' . $e->getMessage());
    }
    redirect('tagihan.php?periode=' . urlencode($periode));
}

if ($action === 'update_tagihan') {
    $tagihanId  = (int) ($_POST['tagihan_id'] ?? 0);
    $nominal    = (int) preg_replace('/[^0-9]/', '', (string) ($_POST['nominal'] ?? '0'));
    $jatuhTempo = trim((string) ($_POST['jatuh_tempo'] ?? ''));
    $status     = trim((string) ($_POST['status'] ?? 'belum_bayar'));
    $nomorHp    = trim((string) ($_POST['nomor_hp'] ?? ''));

    if ($tagihanId <= 0 || $nominal <= 0 || !in_array($status, ['belum_bayar', 'menunggu_verifikasi', 'lunas', 'ditolak'], true)) {
        set_flash('error', 'Data pembaruan tagihan tidak valid.');
        redirect('tagihan.php?periode=' . urlencode($periode));
    }
    if ($nomorHp !== '' && !validate_e164($nomorHp)) {
        set_flash('error', 'Nomor HP wajib menggunakan format E.164 (+62...).');
        redirect('tagihan.php?periode=' . urlencode($periode));
    }

    $stmt = $pdo->prepare('SELECT pedagang_id FROM tagihan WHERE id = ? LIMIT 1');
    $stmt->execute([$tagihanId]);
    $row = $stmt->fetch();
    if (!$row) {
        set_flash('error', 'Tagihan tidak ditemukan.');
        redirect('tagihan.php?periode=' . urlencode($periode));
    }

    $upd = $pdo->prepare('UPDATE tagihan SET nominal = ?, jatuh_tempo = ?, status = ?, updated_at = NOW() WHERE id = ?');
    $upd->execute([$nominal, $jatuhTempo, $status, $tagihanId]);

    if ($nomorHp !== '') {
        $updPed = $pdo->prepare('UPDATE pedagang SET nomor_hp = ? WHERE id = ?');
        $updPed->execute([$nomorHp, $row['pedagang_id']]);
    }

    set_flash('success', 'Data tagihan berhasil diperbarui.');
    redirect('tagihan.php?periode=' . urlencode($periode));
}

if ($action === 'mark_tunai') {
    $tagihanId = (int) ($_POST['tagihan_id'] ?? 0);
    $stmt = $pdo->prepare(
        'SELECT t.id, t.periode, t.nominal, p.id AS pedagang_id, p.nama, p.nomor_lapak, p.telegram_chat_id
         FROM tagihan t
         INNER JOIN pedagang p ON p.id = t.pedagang_id
         WHERE t.id = ? LIMIT 1'
    );
    $stmt->execute([$tagihanId]);
    $t = $stmt->fetch();

    if (!$t) {
        set_flash('error', 'Tagihan tidak ditemukan.');
        redirect('tagihan.php?periode=' . urlencode($periode));
    }

    $upd = $pdo->prepare("UPDATE tagihan SET status = 'lunas', metode_bayar = 'tunai', updated_at = NOW() WHERE id = ?");
    $upd->execute([$tagihanId]);

    if (!empty($t['telegram_chat_id'])) {
        $msg = "Pembayaran <strong>TUNAI</strong> di Kantor Paguyuban untuk Lapak <strong>{$t['nomor_lapak']}</strong> periode <strong>" . format_periode($t['periode']) . "</strong> sebesar <strong>" . format_rupiah($t['nominal']) . "</strong> telah dicatat <strong>LUNAS</strong> oleh {$admin['nama']}. Terima kasih!";
        log_pesan_bot($pdo, (string) $t['telegram_chat_id'], (int) $t['pedagang_id'], 'keluar', 'notifikasi', $msg, null, null, 'pembayaran_tunai', 'terjawab');
    }

    set_flash('success', "Lapak {$t['nomor_lapak']} ({$t['nama']}) ditandai Lunas (Tunai).");
    redirect('tagihan.php?periode=' . urlencode($periode));
}

if ($action === 'delete_tagihan') {
    $tagihanId = (int) ($_POST['tagihan_id'] ?? 0);
    $del = $pdo->prepare('DELETE FROM tagihan WHERE id = ?');
    $del->execute([$tagihanId]);
    set_flash('success', 'Tagihan berhasil dihapus.');
    redirect('tagihan.php?periode=' . urlencode($periode));
}

if ($action === 'trigger_pengingat') {
    $today = date('Y-m-d');
    $stmt = $pdo->prepare(
        "SELECT t.id AS tagihan_id, t.periode, t.nominal, t.jatuh_tempo,
                p.id AS pedagang_id, p.nama, p.nomor_lapak, p.blok, p.telegram_chat_id
         FROM tagihan t
         INNER JOIN pedagang p ON p.id = t.pedagang_id
         WHERE t.periode = ?
           AND t.status = 'belum_bayar'
           AND p.status_aktif = 1
           AND p.status_stop_pengingat = 0
           AND p.telegram_chat_id IS NOT NULL
           AND NOT EXISTS (
             SELECT 1 FROM pengingat pg
             WHERE pg.tagihan_id = t.id AND pg.jadwal_kirim = ? AND pg.status_kirim = 'terkirim'
           )"
    );
    $stmt->execute([$periode, $today]);
    $targets = $stmt->fetchAll();

    $sent = 0;
    foreach ($targets as $item) {
        $insPg = $pdo->prepare(
            "INSERT INTO pengingat (tagihan_id, jadwal_kirim, status_kirim, timestamp_kirim)
             VALUES (?, ?, 'terkirim', NOW())
             ON DUPLICATE KEY UPDATE status_kirim = 'terkirim', timestamp_kirim = NOW()"
        );
        $insPg->execute([$item['tagihan_id'], $today]);

        $msg = "Pengingat iuran lapak periode <strong>" . format_periode($item['periode']) . "</strong> untuk Lapak <strong>{$item['nomor_lapak']} ({$item['blok']})</strong> sebesar <strong>" . format_rupiah($item['nominal']) . "</strong> jatuh tempo pada <strong>" . format_tanggal_id($item['jatuh_tempo']) . "</strong>. Ketuk <strong>Kirim Bukti</strong> setelah transfer.";
        log_pesan_bot($pdo, (string) $item['telegram_chat_id'], (int) $item['pedagang_id'], 'keluar', 'notifikasi', $msg, null, null, 'pengingat_h3', 'terjawab');
        $sent++;
    }

    if ($sent > 0) {
        set_flash('success', "{$sent} pengingat tagihan otomatis berhasil dikirim ke Telegram pedagang aktif.");
    } else {
        set_flash('info', 'Tidak ada tagihan baru yang memenuhi syarat pengingat hari ini (sudah terkirim atau pedagang memilih Hentikan Pengingat).');
    }
    redirect('tagihan.php?periode=' . urlencode($periode));
}

redirect('tagihan.php?periode=' . urlencode($periode));
