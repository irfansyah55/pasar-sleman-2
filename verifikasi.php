<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$admin = require_admin();
$pdo   = get_db();

// Daftar periode tersedia dari tabel tagihan
$periodesStmt = $pdo->query('SELECT DISTINCT periode FROM tagihan ORDER BY periode DESC');
$periodes     = array_column($periodesStmt->fetchAll(), 'periode');
if (!in_array(DEFAULT_PERIODE, $periodes, true)) {
    array_unshift($periodes, DEFAULT_PERIODE);
}

$periode = preg_replace('/[^0-9\-]/', '', (string) ($_GET['periode'] ?? ($periodes[0] ?? DEFAULT_PERIODE)));
if (!in_array($periode, $periodes, true) && !empty($periodes)) {
    $periode = $periodes[0];
}

$blokFilter = trim((string) ($_GET['blok'] ?? 'semua'));
$selectedId = (int) ($_GET['id'] ?? 0);

// Hitung KPI periode berjalan (FR-5.2)
$kpiStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_tagihan,
        COALESCE(SUM(nominal), 0) AS total_nominal,
        SUM(CASE WHEN status = 'lunas' THEN 1 ELSE 0 END) AS total_lunas,
        COALESCE(SUM(CASE WHEN status = 'lunas' THEN nominal ELSE 0 END), 0) AS nominal_lunas,
        SUM(CASE WHEN status = 'menunggu_verifikasi' THEN 1 ELSE 0 END) AS total_menunggu,
        SUM(CASE WHEN status = 'belum_bayar' THEN 1 ELSE 0 END) AS total_belum_bayar,
        SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) AS total_ditolak
     FROM tagihan
     WHERE periode = ?"
);
$kpiStmt->execute([$periode]);
$kpi = $kpiStmt->fetch() ?: [
    'total_tagihan'     => 0,
    'total_nominal'     => 0,
    'total_lunas'       => 0,
    'nominal_lunas'     => 0,
    'total_menunggu'    => 0,
    'total_belum_bayar' => 0,
    'total_ditolak'     => 0,
];
$persenLunas = (int) $kpi['total_tagihan'] > 0
    ? (int) round(((int) $kpi['total_lunas'] / (int) $kpi['total_tagihan']) * 100)
    : 0;

// Sinkronisasi terakhir
$syncStmt = $pdo->query('SELECT sumber_sync, created_at FROM sinkronisasi_log ORDER BY id DESC LIMIT 1');
$lastSync = $syncStmt->fetch();

// Antrean bukti bayar menunggu verifikasi pada periode dipilih
$queueStmt = $pdo->prepare(
    "SELECT b.id AS bukti_id, b.kode_referensi, b.file_url, b.file_hash, b.nominal_terbaca, b.uploaded_at, b.status AS bukti_status,
            t.id AS tagihan_id, t.periode, t.nominal, t.jatuh_tempo, t.status AS tagihan_status,
            p.id AS pedagang_id, p.nama AS pedagang_nama, p.nomor_hp, p.nomor_lapak, p.blok, p.komoditas, p.telegram_chat_id,
            (SELECT COUNT(*) FROM bukti_bayar b2 WHERE b2.file_hash = b.file_hash) AS hash_count
     FROM bukti_bayar b
     INNER JOIN tagihan t ON t.id = b.tagihan_id
     INNER JOIN pedagang p ON p.id = t.pedagang_id
     WHERE b.status = 'menunggu' AND t.periode = ?
     ORDER BY b.uploaded_at ASC, b.id ASC"
);
$queueStmt->execute([$periode]);
$allQueue = $queueStmt->fetchAll();

// Terapkan filter chip antrean (FR-5.3)
$filteredQueue = array_values(array_filter($allQueue, static function (array $row) use ($blokFilter): bool {
    $isMismatch  = $row['nominal_terbaca'] !== null && (int) $row['nominal_terbaca'] !== (int) $row['nominal'];
    $isDuplicate = (int) $row['hash_count'] > 1;

    return match ($blokFilter) {
        'Blok A', 'Blok B', 'Blok C' => $row['blok'] === $blokFilter,
        'selisih'                    => $isMismatch,
        'duplikat'                   => $isDuplicate,
        default                      => true,
    };
}));

// Tentukan item terpilih di panel inspeksi kanan
$activeItem = null;
if (!empty($filteredQueue)) {
    foreach ($filteredQueue as $row) {
        if ((int) $row['bukti_id'] === $selectedId) {
            $activeItem = $row;
            break;
        }
    }
    if ($activeItem === null) {
        $activeItem = $filteredQueue[0];
    }
}

// Ambil info duplikat lain bila activeItem memiliki hash ganda
$duplicateRefs = [];
if ($activeItem !== null && (int) $activeItem['hash_count'] > 1) {
    $dupRefStmt = $pdo->prepare(
        'SELECT b.kode_referensi, p.nomor_lapak, p.nama, b.status
         FROM bukti_bayar b
         INNER JOIN tagihan t ON t.id = b.tagihan_id
         INNER JOIN pedagang p ON p.id = t.pedagang_id
         WHERE b.file_hash = ? AND b.id != ?'
    );
    $dupRefStmt->execute([$activeItem['file_hash'], $activeItem['bukti_id']]);
    $duplicateRefs = $dupRefStmt->fetchAll();
}

// Riwayat keputusan terbaru (5 terakhir) untuk audit cepat
$recentStmt = $pdo->prepare(
    "SELECT b.kode_referensi, b.status, b.catatan, b.verified_at, p.nama, p.nomor_lapak, t.nominal, a.nama AS verifikator
     FROM bukti_bayar b
     INNER JOIN tagihan t ON t.id = b.tagihan_id
     INNER JOIN pedagang p ON p.id = t.pedagang_id
     LEFT JOIN admin a ON a.id = b.verifikator_id
     WHERE b.status IN ('disetujui', 'ditolak') AND t.periode = ?
     ORDER BY b.verified_at DESC
     LIMIT 5"
);
$recentStmt->execute([$periode]);
$recentDecisions = $recentStmt->fetchAll();

// Hitung badge navigasi
$pendingCount  = count_pending_verifikasi($pdo);
$eskalasiCount = (int) ($pdo->query("SELECT COUNT(*) AS c FROM pesan_log WHERE status_jawaban = 'eskalasi'")->fetch()['c'] ?? 0);

$pageTitle = 'Verifikasi Bukti Bayar';
$activeNav = 'verifikasi';
require __DIR__ . '/views/components/head.php';
require __DIR__ . '/views/components/admin_shell_start.php';
?>

<main class="flex-1 p-gutter-lg lg:p-gutter-xl flex flex-col gap-gutter-xl">

  <!-- Header Bar: Judul, Periode & Status Sinkronisasi -->
  <header class="flex flex-col md:flex-row md:items-center justify-between gap-gutter-md">
    <div>
      <h1 class="font-headline text-headline-lg text-light-on-surface">Verifikasi Bukti Bayar</h1>
      <p class="font-body text-body-md text-light-on-surface-variant">
        Inspeksi foto struk berdampingan dengan data tagihan. Keputusan otomatis mengirim notifikasi Telegram.
      </p>
    </div>

    <div class="flex flex-wrap items-center gap-gutter-md">
      <?php if ($lastSync): ?>
        <span class="px-gutter-md py-gutter-xs rounded-full bg-light-surface-container-low border border-light-outline-variant font-body text-label-sm text-light-on-surface-variant inline-flex items-center gap-gutter-xs">
          <span class="material-symbols-outlined text-[16px] text-light-primary" aria-hidden="true">sync</span>
          <span>Sync terakhir: <?= e(format_tanggal_id($lastSync['created_at'], true)) ?></span>
        </span>
      <?php endif; ?>

      <form method="GET" action="<?= e(base_url('verifikasi.php')) ?>" class="flex items-center gap-gutter-sm">
        <label for="periode-select" class="font-headline text-body-md text-light-on-surface-variant">Periode:</label>
        <select id="periode-select" name="periode" onchange="this.form.submit()"
                class="min-h-[42px] px-gutter-md rounded-md border border-light-outline-variant bg-light-surface-container-lowest font-headline text-body-md text-light-on-surface focus:border-light-primary focus:ring-1 focus:ring-light-primary">
          <?php foreach ($periodes as $pOpt): ?>
            <option value="<?= e($pOpt) ?>" <?= $pOpt === $periode ? 'selected' : '' ?>>
              <?= e(format_periode($pOpt)) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>
  </header>

  <!-- KPI Strip (4 Kolom Sejajar) -->
  <section aria-label="Ringkasan Iuran Periode <?= e(format_periode($periode)) ?>" class="grid grid-cols-2 lg:grid-cols-4 gap-gutter-md">
    <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-xs">
      <div class="flex items-center justify-between text-light-on-surface-variant">
        <span class="font-body text-body-md">Total Tagihan</span>
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">receipt_long</span>
      </div>
      <div class="font-headline text-display-lg-mobile lg:text-display-lg text-light-on-surface tabular-nums"><?= (int) $kpi['total_tagihan'] ?></div>
      <div class="font-mono text-label-sm text-light-on-surface-variant tabular-nums">Target <?= e(format_rupiah($kpi['total_nominal'])) ?></div>
    </div>

    <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-xs">
      <div class="flex items-center justify-between text-success">
        <span class="font-body text-body-md">Lunas</span>
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">check_circle</span>
      </div>
      <div class="flex items-baseline gap-gutter-sm">
        <span class="font-headline text-display-lg-mobile lg:text-display-lg text-light-on-surface tabular-nums"><?= (int) $kpi['total_lunas'] ?></span>
        <span class="px-gutter-sm py-0.5 rounded-full bg-success-container text-on-success-container font-mono text-label-sm tabular-nums"><?= $persenLunas ?>%</span>
      </div>
      <div class="font-mono text-label-sm text-on-success-container tabular-nums">Masuk <?= e(format_rupiah($kpi['nominal_lunas'])) ?></div>
    </div>

    <div class="bg-warning-container/45 border border-warning/50 rounded-lg p-gutter-lg flex flex-col gap-gutter-xs">
      <div class="flex items-center justify-between text-on-warning-container">
        <span class="font-headline text-body-md">Menunggu Verifikasi</span>
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">schedule</span>
      </div>
      <div class="font-headline text-display-lg-mobile lg:text-display-lg text-on-warning-container tabular-nums"><?= (int) $kpi['total_menunggu'] ?></div>
      <div class="font-body text-label-sm text-on-warning-container">Perlu tindakan di antrean bawah</div>
    </div>

    <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-xs">
      <div class="flex items-center justify-between text-light-secondary">
        <span class="font-body text-body-md">Belum Bayar</span>
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">pending_actions</span>
      </div>
      <div class="font-headline text-display-lg-mobile lg:text-display-lg text-light-on-surface tabular-nums"><?= (int) $kpi['total_belum_bayar'] + (int) $kpi['total_ditolak'] ?></div>
      <div class="font-body text-label-sm text-light-on-surface-variant">
        <?= (int) $kpi['total_belum_bayar'] ?> belum bayar • <?= (int) $kpi['total_ditolak'] ?> ditolak
      </div>
    </div>
  </section>

  <!-- Split-View Workspace: Panel Antrean (Kiri) + Panel Inspeksi Struk (Kanan) -->
  <section class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-lg items-start">

    <!-- Panel Kiri: Filter & Daftar Antrean (380px / 4 kolom) -->
    <div class="lg:col-span-4 bg-light-surface-container-lowest border border-light-outline-variant rounded-lg overflow-hidden flex flex-col">
      <div class="p-gutter-lg border-b border-light-outline-variant flex flex-col gap-gutter-md">
        <div class="flex items-center justify-between">
          <h2 class="font-headline text-headline-md text-light-on-surface">Antrean Verifikasi</h2>
          <span class="font-mono text-label-sm px-gutter-sm py-0.5 rounded-full bg-light-surface-container text-light-on-surface-variant tabular-nums">
            <?= count($filteredQueue) ?> item
          </span>
        </div>

        <!-- Filter Pills -->
        <div class="flex flex-wrap gap-gutter-xs" role="navigation" aria-label="Filter antrean bukti bayar">
          <?php
            $filterOpts = [
                'semua'    => 'Semua',
                'Blok A'   => 'Blok A',
                'Blok B'   => 'Blok B',
                'Blok C'   => 'Blok C',
                'selisih'  => 'Selisih',
                'duplikat' => 'Duplikat',
            ];
            foreach ($filterOpts as $fKey => $fLabel):
                $isActive = $blokFilter === $fKey;
                $url = base_url('verifikasi.php?periode=' . urlencode($periode) . '&blok=' . urlencode($fKey));
          ?>
            <a href="<?= e($url) ?>"
               class="min-h-[34px] px-gutter-md py-gutter-xs rounded-full font-label text-label-sm inline-flex items-center border transition-colors <?= $isActive ? 'bg-light-primary text-light-on-primary border-light-primary' : 'bg-light-surface-container-low text-light-on-surface-variant border-light-outline-variant hover:bg-light-surface-container' ?>">
              <?= e($fLabel) ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Daftar Kartu Antrean -->
      <div id="queue-list" class="divide-y divide-light-outline-variant max-h-[640px] overflow-y-auto sleman-scroll">
        <?php if (empty($filteredQueue)): ?>
          <div class="p-gutter-xl text-center flex flex-col items-center gap-gutter-sm">
            <span class="material-symbols-outlined text-[40px] text-success" aria-hidden="true">task_alt</span>
            <p class="font-headline text-label-lg text-light-on-surface">Tidak ada antrean</p>
            <p class="font-body text-body-md text-light-on-surface-variant">
              <?= $blokFilter === 'semua' ? 'Semua bukti bayar periode ini sudah diverifikasi.' : 'Tidak ada bukti bayar untuk filter "' . e($blokFilter) . '".' ?>
            </p>
          </div>
        <?php else: ?>
          <?php foreach ($filteredQueue as $idx => $row):
              $isSelected  = $activeItem && (int) $row['bukti_id'] === (int) $activeItem['bukti_id'];
              $isMismatch  = $row['nominal_terbaca'] !== null && (int) $row['nominal_terbaca'] !== (int) $row['nominal'];
              $isDuplicate = (int) $row['hash_count'] > 1;
              $itemUrl     = base_url('verifikasi.php?periode=' . urlencode($periode) . '&blok=' . urlencode($blokFilter) . '&id=' . (int) $row['bukti_id']);
          ?>
            <a href="<?= e($itemUrl) ?>"
               data-queue-index="<?= $idx ?>"
               class="queue-item block p-gutter-md transition-colors hover:bg-light-surface-container-low <?= $isSelected ? 'bg-light-surface-container-low border-l-4 border-l-light-primary' : 'border-l-4 border-l-transparent' ?>">
              <div class="flex items-start gap-gutter-md">
                <img src="<?= e(base_url($row['file_url'])) ?>"
                     alt="Thumbnail <?= e($row['kode_referensi']) ?>"
                     class="w-14 h-16 object-cover rounded-sm border border-light-outline-variant bg-light-surface-container shrink-0">
                <div class="min-w-0 flex-1 flex flex-col gap-gutter-xs">
                  <div class="flex items-center justify-between gap-gutter-xs">
                    <span class="font-mono text-label-sm text-light-primary font-semibold"><?= e($row['kode_referensi']) ?> • <?= e($row['nomor_lapak']) ?></span>
                    <span class="font-mono text-label-sm text-light-on-surface-variant"><?= e(date('H.i', strtotime($row['uploaded_at']))) ?></span>
                  </div>
                  <p class="font-headline text-body-md text-light-on-surface truncate"><?= e($row['pedagang_nama']) ?></p>
                  <div class="flex items-center justify-between gap-gutter-xs">
                    <span class="font-mono text-mono-md text-light-on-surface tabular-nums"><?= e(format_rupiah($row['nominal'])) ?></span>
                    <span class="font-body text-label-sm text-light-on-surface-variant"><?= e($row['blok']) ?></span>
                  </div>
                  <?php if ($isMismatch || $isDuplicate): ?>
                    <div class="flex flex-wrap gap-gutter-xs pt-gutter-xs">
                      <?php if ($isMismatch): ?>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-sm bg-warning-container text-on-warning-container font-label text-label-sm">
                          <span class="material-symbols-outlined text-[14px]" aria-hidden="true">warning</span>
                          Selisih Nominal
                        </span>
                      <?php endif; ?>
                      <?php if ($isDuplicate): ?>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-sm bg-light-error-container text-light-on-error-container font-label text-label-sm">
                          <span class="material-symbols-outlined text-[14px]" aria-hidden="true">content_copy</span>
                          Duplikat Hash
                        </span>
                      <?php endif; ?>
                    </div>
                  <?php endif; ?>
                </div>
              </div>
            </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- Panel Kanan: Inspeksi Foto Struk & Keputusan (8 kolom) -->
    <div class="lg:col-span-8 bg-light-surface-container-lowest border border-light-outline-variant rounded-lg overflow-hidden">
      <?php if ($activeItem === null): ?>
        <div class="p-section text-center flex flex-col items-center justify-center min-h-[460px] gap-gutter-md">
          <div class="w-16 h-16 rounded-full bg-success-container text-on-success-container flex items-center justify-center">
            <span class="material-symbols-outlined text-[36px]" aria-hidden="true">verified</span>
          </div>
          <h2 class="font-headline text-headline-md text-light-on-surface">Semua Bukti Bayar Sudah Diverifikasi</h2>
          <p class="font-body text-body-lg text-light-on-surface-variant max-w-md">
            Tidak ada antrean bukti bayar yang menunggu pemeriksaan untuk periode <?= e(format_periode($periode)) ?>.
          </p>
          <a href="https://t.me/AsistenPasarSleman_bot?start=jadwal_iuran" target="_blank" rel="noopener noreferrer" class="min-h-[44px] px-gutter-lg rounded-md border border-light-outline-variant bg-light-surface-container-low hover:bg-light-surface-container text-light-primary font-headline text-label-lg inline-flex items-center gap-gutter-xs">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">smart_toy</span>
            <span>Uji Kirim Bukti Baru di Bot Pedagang</span>
          </a>
        </div>
      <?php else: ?>
        <?php
          $isMismatch  = $activeItem['nominal_terbaca'] !== null && (int) $activeItem['nominal_terbaca'] !== (int) $activeItem['nominal'];
          $isDuplicate = (int) $activeItem['hash_count'] > 1;
          $imgUrl      = base_url($activeItem['file_url']);
          $altText     = 'Foto bukti bayar dari ' . $activeItem['pedagang_nama'] . ' untuk Lapak ' . $activeItem['nomor_lapak'] . ' periode ' . format_periode($activeItem['periode']);
        ?>
        <!-- Header Inspektor -->
        <div class="p-gutter-lg border-b border-light-outline-variant flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
          <div>
            <div class="flex flex-wrap items-center gap-gutter-sm">
              <span class="px-gutter-sm py-0.5 rounded-sm bg-light-primary text-light-on-primary font-mono text-label-sm"><?= e($activeItem['kode_referensi']) ?></span>
              <h2 class="font-headline text-headline-md text-light-on-surface">
                <?= e($activeItem['pedagang_nama']) ?> • Lapak <?= e($activeItem['nomor_lapak']) ?> (<?= e($activeItem['blok']) ?>)
              </h2>
            </div>
            <p class="font-body text-body-md text-light-on-surface-variant mt-gutter-xs">
              Diunggah <?= e(format_tanggal_id($activeItem['uploaded_at'], true)) ?> • Komoditas: <?= e($activeItem['komoditas'] ?: '-') ?>
            </p>
          </div>

          <!-- Toolbar Zoom, Rotate & Unduh -->
          <div class="flex flex-wrap items-center gap-gutter-xs">
            <button type="button" id="zoom-out-btn" title="Perkecil foto" aria-label="Perkecil foto" class="min-h-[40px] min-w-[40px] px-gutter-sm rounded-md border border-light-outline-variant bg-light-surface-container-low hover:bg-light-surface-container inline-flex items-center justify-center">
              <span class="material-symbols-outlined text-[20px]" aria-hidden="true">zoom_out</span>
            </button>
            <button type="button" id="zoom-reset-btn" title="Ukuran normal (100%)" class="min-h-[40px] px-gutter-md rounded-md border border-light-outline-variant bg-light-surface-container-low hover:bg-light-surface-container font-mono text-label-sm">
              <span id="zoom-label">100%</span>
            </button>
            <button type="button" id="zoom-in-btn" title="Perbesar foto" aria-label="Perbesar foto" class="min-h-[40px] min-w-[40px] px-gutter-sm rounded-md border border-light-outline-variant bg-light-surface-container-low hover:bg-light-surface-container inline-flex items-center justify-center">
              <span class="material-symbols-outlined text-[20px]" aria-hidden="true">zoom_in</span>
            </button>
            <button type="button" id="rotate-btn" title="Putar 90 derajat" class="min-h-[40px] px-gutter-md rounded-md border border-light-outline-variant bg-light-surface-container-low hover:bg-light-surface-container font-label text-body-md inline-flex items-center gap-1">
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">rotate_90_degrees_cw</span>
              <span>Putar</span>
            </button>
            <a href="<?= e($imgUrl) ?>" download="<?= e($activeItem['kode_referensi']) ?>_<?= e($activeItem['nomor_lapak']) ?>"
               class="min-h-[40px] px-gutter-md rounded-md border border-light-outline-variant bg-light-surface-container-low hover:bg-light-surface-container font-label text-body-md inline-flex items-center gap-1">
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span>
              <span>Unduh</span>
            </a>
          </div>
        </div>

        <!-- Area Kerja Split: Foto Struk (Kiri) + Data Pencocokan (Kanan) -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-gutter-lg p-gutter-lg">
          <!-- Foto Struk Resolusi Penuh -->
          <div class="xl:col-span-7 flex flex-col gap-gutter-sm">
            <div class="receipt-stage border border-light-outline-variant rounded-md h-[420px] overflow-auto flex items-center justify-center p-gutter-md bg-light-surface-container-low relative">
              <img id="receipt-img"
                   src="<?= e($imgUrl) ?>"
                   alt="<?= e($altText) ?>"
                   class="max-h-[380px] w-auto object-contain transition-transform duration-150 origin-center rounded-sm border border-light-outline-variant bg-white"
                   onerror="this.classList.add('hidden'); document.getElementById('receipt-broken-fallback').classList.remove('hidden');">

              <div id="receipt-broken-fallback" class="hidden text-center flex flex-col items-center gap-gutter-sm p-gutter-lg">
                <span class="material-symbols-outlined text-[36px] text-light-error" aria-hidden="true">broken_image</span>
                <p class="font-headline text-body-md text-light-on-surface">Foto struk gagal dimuat</p>
                <button type="button" onclick="const i=document.getElementById('receipt-img'); i.classList.remove('hidden'); this.parentElement.classList.add('hidden'); i.src='<?= e($imgUrl) ?>?t='+Date.now();"
                        class="min-h-[40px] px-gutter-md rounded-md border border-light-outline-variant bg-light-surface-container-lowest font-label text-body-md">
                  Muat Ulang Foto
                </button>
              </div>
            </div>
            <p class="font-mono text-label-sm text-light-on-surface-variant truncate" title="<?= e($activeItem['file_hash']) ?>">
              SHA-256: <?= e(substr($activeItem['file_hash'], 0, 24)) ?>...
            </p>
          </div>

          <!-- Kartu Pencocokan Nominal & Data Tagihan -->
          <div class="xl:col-span-5 flex flex-col gap-gutter-md">
            <!-- Peringatan Duplikasi Hash / Selisih Nominal -->
            <?php if ($isDuplicate): ?>
              <div role="alert" class="p-gutter-md rounded-md bg-light-error-container text-light-on-error-container border border-light-error/40 flex flex-col gap-gutter-xs">
                <div class="flex items-center gap-gutter-xs font-headline text-body-md">
                  <span class="material-symbols-outlined text-[20px]" aria-hidden="true">error</span>
                  <span>Peringatan Duplikasi File Hash!</span>
                </div>
                <p class="font-body text-label-sm">
                  Gambar ini identik (hash SHA-256 sama) dengan bukti lain:
                  <?php foreach ($duplicateRefs as $dr): ?>
                    <strong class="font-mono"><?= e($dr['kode_referensi']) ?></strong> (<?= e($dr['nama']) ?> • Lapak <?= e($dr['nomor_lapak']) ?> [<?= e($dr['status']) ?>])
                  <?php endforeach; ?>
                </p>
              </div>
            <?php endif; ?>

            <?php if ($isMismatch): ?>
              <div role="alert" class="p-gutter-md rounded-md bg-warning-container text-on-warning-container border border-warning/40 flex flex-col gap-gutter-xs">
                <div class="flex items-center gap-gutter-xs font-headline text-body-md">
                  <span class="material-symbols-outlined text-[20px]" aria-hidden="true">warning</span>
                  <span>Selisih Nominal Terdeteksi</span>
                </div>
                <p class="font-body text-label-sm">
                  Nominal terbaca di struk (<strong><?= e(format_rupiah($activeItem['nominal_terbaca'])) ?></strong>) berbeda dengan tagihan sistem (<strong><?= e(format_rupiah($activeItem['nominal'])) ?></strong>).
                </p>
              </div>
            <?php endif; ?>

            <!-- Ringkasan Nominal -->
            <div class="bg-light-surface-container-low border border-light-outline-variant rounded-md p-gutter-lg flex flex-col gap-gutter-md">
              <div>
                <span class="font-body text-label-sm text-light-on-surface-variant">Nominal Tagihan Sistem</span>
                <div class="font-mono text-display-lg-mobile text-light-primary tabular-nums"><?= e(format_rupiah($activeItem['nominal'])) ?></div>
              </div>
              <div class="pt-gutter-sm border-t border-light-outline-variant flex items-center justify-between">
                <span class="font-body text-body-md text-light-on-surface-variant">Terbaca di Struk</span>
                <span class="font-mono text-headline-md tabular-nums <?= $isMismatch ? 'text-warning' : 'text-success' ?>">
                  <?= e(format_rupiah($activeItem['nominal_terbaca'] ?? $activeItem['nominal'])) ?>
                </span>
              </div>
            </div>

            <!-- Metadata Pedagang -->
            <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-lg flex flex-col gap-gutter-sm">
              <div class="flex justify-between gap-gutter-sm text-body-md">
                <span class="text-light-on-surface-variant">Periode Tagihan</span>
                <span class="font-headline text-light-on-surface"><?= e(format_periode($activeItem['periode'])) ?></span>
              </div>
              <div class="flex justify-between gap-gutter-sm text-body-md">
                <span class="text-light-on-surface-variant">Jatuh Tempo</span>
                <span class="font-mono text-light-on-surface tabular-nums"><?= e(format_tanggal_id($activeItem['jatuh_tempo'])) ?></span>
              </div>
              <div class="flex justify-between gap-gutter-sm text-body-md">
                <span class="text-light-on-surface-variant">Nomor HP</span>
                <span class="font-mono text-light-on-surface tabular-nums"><?= e($activeItem['nomor_hp']) ?></span>
              </div>
              <div class="flex justify-between gap-gutter-sm text-body-md items-center">
                <span class="text-light-on-surface-variant">Notifikasi Telegram</span>
                <?php if (!empty($activeItem['telegram_chat_id'])): ?>
                  <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-success-container text-on-success-container text-label-sm">
                    <span class="material-symbols-outlined text-[14px]" aria-hidden="true">check_circle</span>
                    Terhubung
                  </span>
                <?php else: ?>
                  <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-light-surface-container text-light-on-surface-variant text-label-sm">
                    Belum Terhubung
                  </span>
                <?php endif; ?>
              </div>
            </div>

            <!-- Analisis AI Struk (Multimodal Vision) -->
            <div class="bg-info-container/35 border border-info/30 rounded-md p-gutter-md flex flex-col gap-gutter-sm">
              <div class="flex items-center justify-between gap-gutter-sm">
                <span class="font-headline text-body-md text-on-info-container inline-flex items-center gap-1">
                  <span class="material-symbols-outlined text-[18px]" aria-hidden="true">auto_awesome</span>
                  Asisten Verifikasi AI
                </span>
                <button type="button" id="ai-analyze-receipt-btn" data-bukti-id="<?= (int) $activeItem['bukti_id'] ?>"
                        class="min-h-[34px] px-gutter-md rounded-md bg-info text-on-info font-headline text-label-sm hover:opacity-90">
                  Analisis Struk (AI)
                </button>
              </div>
              <div id="ai-receipt-result" class="hidden font-body text-label-sm text-light-on-surface bg-light-surface-container-lowest border border-light-outline-variant rounded-sm p-gutter-sm whitespace-pre-line"></div>
            </div>

            <!-- Pintasan Keyboard A11y -->
            <p class="font-mono text-label-sm text-light-on-surface-variant">
              Pintasan: <kbd class="px-1.5 py-0.5 bg-light-surface-container rounded border border-light-outline-variant">J</kbd>/<kbd class="px-1.5 py-0.5 bg-light-surface-container rounded border border-light-outline-variant">K</kbd> pilih antrean •
              <kbd class="px-1.5 py-0.5 bg-light-surface-container rounded border border-light-outline-variant">A</kbd> setujui •
              <kbd class="px-1.5 py-0.5 bg-light-surface-container rounded border border-light-outline-variant">R</kbd> tolak
            </p>
          </div>
        </div>

        <!-- Bar Keputusan Verifikasi -->
        <div class="px-gutter-lg py-gutter-md bg-light-surface-container-low border-t border-light-outline-variant flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-gutter-md">
          <button type="button" id="open-reject-btn"
                  class="min-h-[44px] px-gutter-xl rounded-md bg-light-surface-container-lowest text-light-error border border-light-error/50 hover:bg-light-error-container font-headline text-label-lg inline-flex items-center justify-center gap-gutter-xs transition-colors">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">cancel</span>
            <span>Tolak dengan Alasan (R)</span>
          </button>

          <form action="<?= e(base_url('controllers/verifikasi_action.php')) ?>" method="POST" class="flex-1 sm:flex-initial">
            <?= csrf_field() ?>
            <input type="hidden" name="bukti_id" value="<?= (int) $activeItem['bukti_id'] ?>">
            <input type="hidden" name="aksi" value="setujui">
            <input type="hidden" name="periode" value="<?= e($periode) ?>">
            <input type="hidden" name="blok" value="<?= e($blokFilter) ?>">
            <input type="hidden" name="catatan" value="Nominal sesuai dan bukti pembayaran sah.">
            <button type="submit" id="approve-btn"
                    class="w-full sm:w-auto min-h-[44px] px-gutter-xl rounded-md bg-light-primary hover:bg-light-primary-container text-light-on-primary font-headline text-label-lg inline-flex items-center justify-center gap-gutter-xs transition-colors">
              <span class="material-symbols-outlined text-[20px]" aria-hidden="true">check_circle</span>
              <span>Setujui Lunas (A)</span>
            </button>
          </form>
        </div>
      <?php endif; ?>
    </div>

  </section>

  <!-- Riwayat Verifikasi Terbaru -->
  <?php if (!empty($recentDecisions)): ?>
    <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md">
      <h2 class="font-headline text-headline-md text-light-on-surface">Keputusan Verifikasi Terbaru (<?= e(format_periode($periode)) ?>)</h2>
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="border-b border-light-outline-variant text-label-sm font-headline text-light-on-surface-variant">
              <th class="py-2 pr-4">Kode</th>
              <th class="py-2 pr-4">Pedagang &amp; Lapak</th>
              <th class="py-2 pr-4">Nominal</th>
              <th class="py-2 pr-4">Status</th>
              <th class="py-2 pr-4">Catatan</th>
              <th class="py-2">Verifikator &amp; Waktu</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-light-outline-variant/60 text-body-md">
            <?php foreach ($recentDecisions as $rd):
                $badge = status_badge_meta($rd['status']);
            ?>
              <tr>
                <td class="py-2.5 pr-4 font-mono text-light-primary"><?= e($rd['kode_referensi']) ?></td>
                <td class="py-2.5 pr-4"><?= e($rd['nama']) ?> <span class="font-mono text-label-sm text-light-on-surface-variant">(<?= e($rd['nomor_lapak']) ?>)</span></td>
                <td class="py-2.5 pr-4 font-mono tabular-nums"><?= e(format_rupiah($rd['nominal'])) ?></td>
                <td class="py-2.5 pr-4">
                  <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full <?= e($badge['bg']) ?> <?= e($badge['text']) ?> text-label-sm">
                    <span class="material-symbols-outlined text-[14px]" aria-hidden="true"><?= e($badge['icon']) ?></span>
                    <?= e($badge['label']) ?>
                  </span>
                </td>
                <td class="py-2.5 pr-4 text-light-on-surface-variant"><?= e($rd['catatan']) ?></td>
                <td class="py-2.5 text-label-sm text-light-on-surface-variant"><?= e($rd['verifikator'] ?: '-') ?> • <?= e(format_tanggal_id($rd['verified_at'], true)) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  <?php endif; ?>

</main>

<!-- Modal Alasan Penolakan (Wajib Pilih/Isi Alasan sesuai Design Brief 1.3) -->
<?php if ($activeItem !== null): ?>
<div id="reject-modal" role="dialog" aria-modal="true" aria-labelledby="reject-modal-title"
     class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-gutter-lg">
  <div class="w-full max-w-[520px] bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-xl flex flex-col gap-gutter-lg" style="box-shadow: 0 4px 12px rgba(24, 29, 25, 0.08);">
    <div class="flex items-start justify-between gap-gutter-md">
      <div>
        <h3 id="reject-modal-title" class="font-headline text-headline-md text-light-on-surface">
          Tolak Bukti <?= e($activeItem['kode_referensi']) ?> (Lapak <?= e($activeItem['nomor_lapak']) ?>)
        </h3>
        <p class="font-body text-body-md text-light-on-surface-variant mt-1">
          Alasan penolakan akan dikirim otomatis ke Telegram <strong><?= e($activeItem['pedagang_nama']) ?></strong> agar segera mengirim ulang bukti yang benar.
        </p>
      </div>
      <button type="button" id="close-reject-btn" aria-label="Tutup modal penolakan" class="min-w-[36px] min-h-[36px] rounded-full hover:bg-light-surface-container inline-flex items-center justify-center">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
      </button>
    </div>

    <form id="reject-form" action="<?= e(base_url('controllers/verifikasi_action.php')) ?>" method="POST" class="flex flex-col gap-gutter-md">
      <?= csrf_field() ?>
      <input type="hidden" name="bukti_id" value="<?= (int) $activeItem['bukti_id'] ?>">
      <input type="hidden" name="aksi" value="tolak">
      <input type="hidden" name="periode" value="<?= e($periode) ?>">
      <input type="hidden" name="blok" value="<?= e($blokFilter) ?>">

      <div class="flex flex-col gap-gutter-xs">
        <span class="font-headline text-body-md text-light-on-surface">Pilih Alasan Cepat:</span>
        <div class="flex flex-wrap gap-gutter-sm">
          <?php
            $quickReasons = [
                'Foto buram / tidak terbaca',
                'Nominal transfer kurang dari tagihan',
                'Bukan bukti transfer resmi',
                'Bukti duplikat dengan pembayaran lain',
            ];
            foreach ($quickReasons as $qr):
          ?>
            <button type="button" data-reason-chip="<?= e($qr) ?>"
                    class="reason-chip min-h-[36px] px-gutter-md py-1 rounded-full border border-light-outline-variant bg-light-surface-container-low hover:bg-light-surface-container font-body text-body-md text-light-on-surface transition-colors">
              <?= e($qr) ?>
            </button>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="flex flex-col gap-gutter-xs">
        <label for="reject-reason-input" class="font-headline text-body-md text-light-on-surface">Catatan Alasan (Wajib)</label>
        <textarea id="reject-reason-input" name="catatan" rows="3" required
                  aria-describedby="reject-reason-help" aria-invalid="true"
                  placeholder="Pilih alasan cepat di atas atau tulis penjelasan singkat untuk pedagang..."
                  class="rounded-md border border-light-outline-variant bg-light-surface-container-lowest p-gutter-md font-body text-body-lg text-light-on-surface focus:border-light-primary focus:ring-1 focus:ring-light-primary"></textarea>
        <p id="reject-reason-help" class="font-body text-label-sm text-light-error">
          Tombol kirim aktif setelah alasan penolakan diisi.
        </p>
      </div>

      <div class="flex items-center justify-end gap-gutter-md pt-gutter-sm border-t border-light-outline-variant">
        <button type="button" id="cancel-reject-btn" class="min-h-[44px] px-gutter-lg rounded-md border border-light-outline-variant bg-light-surface-container-lowest font-headline text-label-lg text-light-on-surface hover:bg-light-surface-container-low">
          Batal
        </button>
        <button type="submit" id="submit-reject-btn" disabled
                class="min-h-[44px] px-gutter-xl rounded-md bg-light-error text-light-on-error font-headline text-label-lg disabled:opacity-45 disabled:cursor-not-allowed hover:opacity-95 transition-opacity">
          Kirim Penolakan &amp; Notifikasi
        </button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<script>
  (function () {
    // Kontrol Zoom & Putar Foto Struk
    const img = document.getElementById('receipt-img');
    const zoomLabel = document.getElementById('zoom-label');
    let scale = 1;
    let rotation = 0;

    function applyTransform() {
      if (!img) return;
      img.style.transform = `scale(${scale}) rotate(${rotation}deg)`;
      if (zoomLabel) zoomLabel.textContent = Math.round(scale * 100) + '%';
    }

    document.getElementById('zoom-in-btn')?.addEventListener('click', () => {
      scale = Math.min(2.5, +(scale + 0.25).toFixed(2));
      applyTransform();
    });
    document.getElementById('zoom-out-btn')?.addEventListener('click', () => {
      scale = Math.max(0.5, +(scale - 0.25).toFixed(2));
      applyTransform();
    });
    document.getElementById('zoom-reset-btn')?.addEventListener('click', () => {
      scale = 1;
      rotation = 0;
      applyTransform();
    });
    document.getElementById('rotate-btn')?.addEventListener('click', () => {
      rotation = (rotation + 90) % 360;
      applyTransform();
    });

    // Modal Alasan Penolakan
    const modal = document.getElementById('reject-modal');
    const openBtn = document.getElementById('open-reject-btn');
    const closeBtn = document.getElementById('close-reject-btn');
    const cancelBtn = document.getElementById('cancel-reject-btn');
    const reasonInput = document.getElementById('reject-reason-input');
    const submitRejectBtn = document.getElementById('submit-reject-btn');
    const reasonHelp = document.getElementById('reject-reason-help');

    function syncRejectValidation() {
      if (!reasonInput || !submitRejectBtn) return;
      const valid = reasonInput.value.trim().length >= 3;
      submitRejectBtn.disabled = !valid;
      reasonInput.setAttribute('aria-invalid', valid ? 'false' : 'true');
      if (reasonHelp) {
        reasonHelp.classList.toggle('hidden', valid);
      }
    }

    function openModal() {
      if (!modal) return;
      modal.classList.remove('hidden');
      reasonInput?.focus();
      syncRejectValidation();
    }

    function closeModal() {
      if (!modal) return;
      modal.classList.add('hidden');
    }

    openBtn?.addEventListener('click', openModal);
    closeBtn?.addEventListener('click', closeModal);
    cancelBtn?.addEventListener('click', closeModal);

    document.querySelectorAll('.reason-chip').forEach((chip) => {
      chip.addEventListener('click', () => {
        if (!reasonInput) return;
        reasonInput.value = chip.getAttribute('data-reason-chip') || '';
        document.querySelectorAll('.reason-chip').forEach((c) => {
          c.classList.remove('bg-light-error-container', 'text-light-on-error-container', 'border-light-error');
        });
        chip.classList.add('bg-light-error-container', 'text-light-on-error-container', 'border-light-error');
        syncRejectValidation();
      });
    });

    reasonInput?.addEventListener('input', syncRejectValidation);

    // Pintasan Keyboard Verifikator (J/K atau ArrowUp/ArrowDown, A, R, Escape)
    const queueLinks = Array.from(document.querySelectorAll('.queue-item'));
    const activeIdx = queueLinks.findIndex((el) => el.classList.contains('border-l-light-primary'));

    document.addEventListener('keydown', (e) => {
      const tag = (e.target?.tagName || '').toLowerCase();
      if (tag === 'input' || tag === 'textarea' || tag === 'select') {
        if (e.key === 'Escape') closeModal();
        return;
      }
      if (e.key === 'Escape') {
        closeModal();
      } else if ((e.key === 'r' || e.key === 'R') && openBtn) {
        e.preventDefault();
        openModal();
      } else if ((e.key === 'a' || e.key === 'A')) {
        const appBtn = document.getElementById('approve-btn');
        if (appBtn) appBtn.focus();
      } else if ((e.key === 'j' || e.key === 'J' || e.key === 'ArrowDown') && queueLinks.length > 0) {
        e.preventDefault();
        const next = queueLinks[Math.min(queueLinks.length - 1, Math.max(0, activeIdx + 1))];
        if (next) window.location.href = next.href;
      } else if ((e.key === 'k' || e.key === 'K' || e.key === 'ArrowUp') && queueLinks.length > 0) {
        e.preventDefault();
        const prev = queueLinks[Math.max(0, activeIdx - 1)];
        if (prev) window.location.href = prev.href;
      }
    });

    // Analisis Struk dengan Gemini AI
    const aiReceiptBtn = document.getElementById('ai-analyze-receipt-btn');
    const aiReceiptResult = document.getElementById('ai-receipt-result');
    aiReceiptBtn?.addEventListener('click', async () => {
      if (!aiReceiptResult) return;
      aiReceiptBtn.disabled = true;
      aiReceiptBtn.textContent = 'Menganalisis...';
      aiReceiptResult.classList.remove('hidden');
      aiReceiptResult.textContent = 'Sedang membaca bukti bayar dengan Gemini AI...';
      try {
        const fd = new FormData();
        fd.append('action', 'analyze_receipt');
        fd.append('bukti_id', aiReceiptBtn.getAttribute('data-bukti-id') || '0');
        fd.append('csrf_token', <?= json_encode(csrf_token()) ?>);
        const res = await fetch(<?= json_encode(base_url('controllers/ai_api.php')) ?>, { method: 'POST', body: fd });
        const data = await res.json();
        aiReceiptResult.textContent = data.text || data.error?.userMessage || 'Analisis selesai.';
      } catch (err) {
        aiReceiptResult.textContent = 'Gagal menghubungi layanan AI.';
      } finally {
        aiReceiptBtn.disabled = false;
        aiReceiptBtn.textContent = 'Analisis Struk (AI)';
      }
    });
  })();
</script>

<?php require __DIR__ . '/views/components/admin_shell_end.php'; ?>
