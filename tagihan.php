<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$admin = require_admin();
$pdo   = get_db();

$periodesStmt = $pdo->query('SELECT DISTINCT periode FROM tagihan ORDER BY periode DESC');
$periodes     = array_column($periodesStmt->fetchAll(), 'periode');
if (!in_array(DEFAULT_PERIODE, $periodes, true)) {
    array_unshift($periodes, DEFAULT_PERIODE);
}
$periode = preg_replace('/[^0-9\-]/', '', (string) ($_GET['periode'] ?? ($periodes[0] ?? DEFAULT_PERIODE)));
if (!in_array($periode, $periodes, true) && !empty($periodes)) {
    $periode = $periodes[0];
}

$q          = trim((string) ($_GET['q'] ?? ''));
$blokFilter = trim((string) ($_GET['blok'] ?? ''));
$statFilter = trim((string) ($_GET['status'] ?? ''));

$sql = "SELECT t.id AS tagihan_id, t.periode, t.nominal, t.jatuh_tempo, t.status, t.metode_bayar, t.updated_at,
               p.id AS pedagang_id, p.nama, p.nomor_hp, p.telegram_chat_id, p.telegram_username, p.nomor_lapak, p.blok, p.komoditas, p.status_stop_pengingat
        FROM tagihan t
        INNER JOIN pedagang p ON p.id = t.pedagang_id
        WHERE t.periode = ?";
$params = [$periode];

if ($q !== '') {
    $sql .= ' AND (p.nama LIKE ? OR p.nomor_lapak LIKE ? OR p.nomor_hp LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($blokFilter !== '') {
    $sql .= ' AND p.blok = ?';
    $params[] = $blokFilter;
}
if ($statFilter !== '') {
    $sql .= ' AND t.status = ?';
    $params[] = $statFilter;
}

$sql .= ' ORDER BY p.blok ASC, p.nomor_lapak ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Log sinkronisasi terakhir
$syncLogs = $pdo->query(
    'SELECT s.*, a.nama AS admin_nama FROM sinkronisasi_log s LEFT JOIN admin a ON a.id = s.admin_id ORDER BY s.id DESC LIMIT 3'
)->fetchAll();

$csvErrors = $_SESSION['_csv_errors'] ?? [];
unset($_SESSION['_csv_errors']);

$pendingCount  = count_pending_verifikasi($pdo);
$eskalasiCount = (int) ($pdo->query("SELECT COUNT(*) AS c FROM pesan_log WHERE status_jawaban = 'eskalasi'")->fetch()['c'] ?? 0);

$pageTitle = 'Data Tagihan & Sinkronisasi Sheet';
$activeNav = 'tagihan';
require __DIR__ . '/views/components/head.php';
require __DIR__ . '/views/components/admin_shell_start.php';
?>

<main class="flex-1 p-gutter-lg lg:p-gutter-xl flex flex-col gap-gutter-xl">

  <!-- Header -->
  <header class="flex flex-col md:flex-row md:items-center justify-between gap-gutter-md">
    <div>
      <h1 class="font-headline text-headline-lg text-light-on-surface">Data Tagihan &amp; Sinkronisasi Sheet</h1>
      <p class="font-body text-body-md text-light-on-surface-variant">
        Kelola tagihan bulanan pedagang, impor CSV dengan validasi nomor HP E.164, catat pembayaran tunai, dan kirim pengingat H-3.
      </p>
    </div>

    <form method="GET" action="<?= e(base_url('tagihan.php')) ?>" class="flex items-center gap-gutter-sm">
      <label for="periode-select-s3" class="font-headline text-body-md text-light-on-surface-variant">Periode:</label>
      <select id="periode-select-s3" name="periode" onchange="this.form.submit()"
              class="min-h-[42px] px-gutter-md rounded-md border border-light-outline-variant bg-light-surface-container-lowest font-headline text-body-md text-light-on-surface">
        <?php foreach ($periodes as $pOpt): ?>
          <option value="<?= e($pOpt) ?>" <?= $pOpt === $periode ? 'selected' : '' ?>>
            <?= e(format_periode($pOpt)) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </form>
  </header>

  <!-- Banner Sinkronisasi CSV / Google Sheets & Pengingat H-3 -->
  <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col lg:flex-row lg:items-center justify-between gap-gutter-lg">
    <div class="flex flex-col gap-gutter-xs">
      <h2 class="font-headline text-headline-md text-light-on-surface flex items-center gap-gutter-xs">
        <span class="material-symbols-outlined text-[22px] text-light-primary" aria-hidden="true">cloud_sync</span>
        <span>Sinkronisasi Tagihan &amp; Pengingat Otomatis</span>
      </h2>
      <p class="font-body text-body-md text-light-on-surface-variant">
        <?php if (!empty($syncLogs)): ?>
          Terakhir disinkronkan: <strong><?= e($syncLogs[0]['sumber_sync']) ?></strong> (<?= (int) $syncLogs[0]['berhasil'] ?> berhasil, <?= (int) $syncLogs[0]['gagal'] ?> error) pada <?= e(format_tanggal_id($syncLogs[0]['created_at'], true)) ?>.
        <?php else: ?>
          Unggah file CSV tagihan bulanan atau sinkronkan langsung dari daftar pedagang aktif.
        <?php endif; ?>
      </p>
    </div>

    <div class="flex flex-wrap items-center gap-gutter-sm">
      <button type="button" onclick="document.getElementById('csv-modal').classList.remove('hidden')"
              class="min-h-[44px] px-gutter-lg rounded-md bg-light-primary hover:bg-light-primary-container text-light-on-primary font-headline text-label-lg inline-flex items-center gap-gutter-xs transition-colors">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">upload_file</span>
        <span>Unggah CSV / Paste Sheet</span>
      </button>

      <form action="<?= e(base_url('controllers/tagihan_action.php')) ?>" method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="sync_sheet_demo">
        <input type="hidden" name="periode" value="<?= e($periode) ?>">
        <button type="submit" class="min-h-[44px] px-gutter-lg rounded-md border border-light-outline-variant bg-light-surface-container-low hover:bg-light-surface-container text-light-on-surface font-headline text-label-lg inline-flex items-center gap-gutter-xs transition-colors">
          <span class="material-symbols-outlined text-[20px] text-light-primary" aria-hidden="true">sync</span>
          <span>Sinkronkan Sheet UPTD</span>
        </button>
      </form>

      <form action="<?= e(base_url('controllers/tagihan_action.php')) ?>" method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="trigger_pengingat">
        <input type="hidden" name="periode" value="<?= e($periode) ?>">
        <button type="submit" class="min-h-[44px] px-gutter-lg rounded-md border border-light-secondary/40 bg-warning-container/45 hover:bg-warning-container text-on-warning-container font-headline text-label-lg inline-flex items-center gap-gutter-xs transition-colors">
          <span class="material-symbols-outlined text-[20px]" aria-hidden="true">notifications_active</span>
          <span>Kirim Pengingat H-3</span>
        </button>
      </form>

      <button type="button" onclick="document.getElementById('add-modal').classList.remove('hidden')"
              class="min-h-[44px] px-gutter-lg rounded-md border border-light-outline-variant bg-light-surface-container-lowest hover:bg-light-surface-container-low text-light-primary font-headline text-label-lg inline-flex items-center gap-gutter-xs transition-colors">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">add</span>
        <span>Tambah Tagihan</span>
      </button>

      <button type="button" id="ai-summarize-btn"
              class="min-h-[44px] px-gutter-lg rounded-md bg-info text-on-info hover:opacity-90 font-headline text-label-lg inline-flex items-center gap-gutter-xs transition-opacity">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">auto_awesome</span>
        <span>Ringkasan AI</span>
      </button>
    </div>
  </section>

  <!-- Panel Ringkasan Cerdas AI -->
  <section id="ai-summary-card" class="hidden bg-info-container/45 border border-info/35 rounded-lg p-gutter-lg flex flex-col gap-gutter-sm">
    <div class="flex items-center justify-between">
      <h2 class="font-headline text-headline-md text-on-info-container inline-flex items-center gap-gutter-xs">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">auto_awesome</span>
        <span>Ringkasan &amp; Rekomendasi AI (<?= e(format_periode($periode)) ?>)</span>
      </h2>
      <button type="button" onclick="document.getElementById('ai-summary-card').classList.add('hidden')" class="min-w-[32px] min-h-[32px] rounded-full hover:bg-black/5 inline-flex items-center justify-center">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
      </button>
    </div>
    <div id="ai-summary-content" class="font-body text-body-md text-light-on-surface bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-md whitespace-pre-line"></div>
  </section>

  <!-- Panel Error Validasi CSV (FR-5.5) -->
  <?php if (!empty($csvErrors)): ?>
    <section role="alert" class="bg-light-error-container text-light-on-error-container border border-light-error/40 rounded-lg p-gutter-lg flex flex-col gap-gutter-sm">
      <div class="flex items-center gap-gutter-xs font-headline text-headline-md">
        <span class="material-symbols-outlined text-[22px]" aria-hidden="true">error</span>
        <span>Daftar Baris CSV Bermasalah (Perbaiki &amp; Unggah Ulang)</span>
      </div>
      <ul class="list-disc pl-5 font-body text-body-md space-y-1">
        <?php foreach ($csvErrors as $err): ?>
          <li><?= e($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>

  <!-- Filter & Pencarian -->
  <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-lg">
    <form method="GET" action="<?= e(base_url('tagihan.php')) ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-gutter-md items-end">
      <input type="hidden" name="periode" value="<?= e($periode) ?>">

      <div class="lg:col-span-5 flex flex-col gap-gutter-xs">
        <label for="search-q" class="font-headline text-label-sm text-light-on-surface-variant">Cari Pedagang / Lapak / No. HP</label>
        <input id="search-q" name="q" type="search" value="<?= e($q) ?>" placeholder="Contoh: Bu Sri, A-14, atau +62812..."
               class="min-h-[42px] px-gutter-md rounded-md border border-light-outline-variant bg-light-surface-container-lowest text-body-md">
      </div>

      <div class="lg:col-span-3 flex flex-col gap-gutter-xs">
        <label for="filter-blok" class="font-headline text-label-sm text-light-on-surface-variant">Blok Pasar</label>
        <select id="filter-blok" name="blok" class="min-h-[42px] px-gutter-md rounded-md border border-light-outline-variant bg-light-surface-container-lowest text-body-md">
          <option value="">Semua Blok</option>
          <?php foreach (['Blok A', 'Blok B', 'Blok C'] as $bOpt): ?>
            <option value="<?= e($bOpt) ?>" <?= $blokFilter === $bOpt ? 'selected' : '' ?>><?= e($bOpt) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="lg:col-span-2 flex flex-col gap-gutter-xs">
        <label for="filter-status" class="font-headline text-label-sm text-light-on-surface-variant">Status</label>
        <select id="filter-status" name="status" class="min-h-[42px] px-gutter-md rounded-md border border-light-outline-variant bg-light-surface-container-lowest text-body-md">
          <option value="">Semua Status</option>
          <option value="belum_bayar" <?= $statFilter === 'belum_bayar' ? 'selected' : '' ?>>Belum Bayar</option>
          <option value="menunggu_verifikasi" <?= $statFilter === 'menunggu_verifikasi' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
          <option value="lunas" <?= $statFilter === 'lunas' ? 'selected' : '' ?>>Lunas</option>
          <option value="ditolak" <?= $statFilter === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
        </select>
      </div>

      <div class="lg:col-span-2 flex gap-gutter-xs">
        <button type="submit" class="flex-1 min-h-[42px] px-gutter-md rounded-md bg-light-primary hover:bg-light-primary-container text-light-on-primary font-headline text-body-md">
          Terapkan
        </button>
        <?php if ($q !== '' || $blokFilter !== '' || $statFilter !== ''): ?>
          <a href="<?= e(base_url('tagihan.php?periode=' . urlencode($periode))) ?>" class="min-h-[42px] px-gutter-md rounded-md border border-light-outline-variant bg-light-surface-container-low inline-flex items-center justify-center text-body-md">
            Reset
          </a>
        <?php endif; ?>
      </div>
    </form>

    <!-- Tabel Data Penuh -->
    <?php if (empty($rows)): ?>
      <div class="py-section text-center flex flex-col items-center gap-gutter-sm border-t border-light-outline-variant">
        <span class="material-symbols-outlined text-[40px] text-light-outline" aria-hidden="true">table_rows</span>
        <p class="font-headline text-headline-md text-light-on-surface">Belum ada data tagihan yang cocok</p>
        <p class="font-body text-body-md text-light-on-surface-variant">Unggah file CSV, klik Sinkronkan Sheet UPTD, atau ubah filter pencarian.</p>
      </div>
    <?php else: ?>
      <div class="overflow-x-auto border-t border-light-outline-variant pt-gutter-md">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="border-b border-light-outline-variant text-label-sm font-headline text-light-on-surface-variant">
              <th class="py-3 pr-4">Pedagang &amp; Komoditas</th>
              <th class="py-3 pr-4">Lapak</th>
              <th class="py-3 pr-4">No. HP (E.164)</th>
              <th class="py-3 pr-4">Telegram Bot</th>
              <th class="py-3 pr-4">Nominal &amp; Tempo</th>
              <th class="py-3 pr-4">Status Tagihan</th>
              <th class="py-3 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-light-outline-variant/60 text-body-md">
            <?php foreach ($rows as $r):
                $badge = status_badge_meta($r['status']);
            ?>
              <tr class="hover:bg-light-surface-container-low/60">
                <td class="py-3 pr-4">
                  <div class="font-headline text-light-on-surface"><?= e($r['nama']) ?></div>
                  <div class="text-label-sm text-light-on-surface-variant"><?= e($r['komoditas'] ?: 'Umum') ?></div>
                </td>
                <td class="py-3 pr-4">
                  <span class="font-mono font-semibold text-light-primary"><?= e($r['nomor_lapak']) ?></span>
                  <div class="text-label-sm text-light-on-surface-variant"><?= e($r['blok']) ?></div>
                </td>
                <td class="py-3 pr-4 font-mono text-label-sm tabular-nums"><?= e($r['nomor_hp']) ?></td>
                <td class="py-3 pr-4">
                  <?php if (!empty($r['telegram_chat_id'])): ?>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-success-container text-on-success-container text-label-sm">
                      <span class="material-symbols-outlined text-[14px]" aria-hidden="true">check_circle</span>
                      Terhubung
                    </span>
                    <?php if ((int) $r['status_stop_pengingat'] === 1): ?>
                      <div class="text-label-sm text-light-on-surface-variant mt-0.5">Pengingat: STOP</div>
                    <?php endif; ?>
                  <?php else: ?>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-light-surface-container text-light-on-surface-variant text-label-sm">
                      Belum Tautkan HP
                    </span>
                  <?php endif; ?>
                </td>
                <td class="py-3 pr-4">
                  <div class="font-mono font-semibold tabular-nums text-light-on-surface"><?= e(format_rupiah($r['nominal'])) ?></div>
                  <div class="font-mono text-label-sm text-light-on-surface-variant">Tempo: <?= e(format_tanggal_id($r['jatuh_tempo'])) ?></div>
                </td>
                <td class="py-3 pr-4">
                  <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full <?= e($badge['bg']) ?> <?= e($badge['text']) ?> text-label-sm">
                    <span class="material-symbols-outlined text-[14px]" aria-hidden="true"><?= e($badge['icon']) ?></span>
                    <?= e($badge['label']) ?><?= ($r['status'] === 'lunas' && $r['metode_bayar'] === 'tunai') ? ' (Tunai)' : '' ?>
                  </span>
                </td>
                <td class="py-3 text-right">
                  <div class="inline-flex items-center justify-end gap-gutter-xs">
                    <?php if ($r['status'] !== 'lunas'): ?>
                      <form action="<?= e(base_url('controllers/tagihan_action.php')) ?>" method="POST" class="inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="mark_tunai">
                        <input type="hidden" name="periode" value="<?= e($periode) ?>">
                        <input type="hidden" name="tagihan_id" value="<?= (int) $r['tagihan_id'] ?>">
                        <button type="submit" title="Tandai bayar tunai di kantor"
                                class="min-h-[34px] px-2.5 rounded-md bg-success-container text-on-success-container hover:opacity-90 font-label text-label-sm">
                          Lunas Tunai
                        </button>
                      </form>
                    <?php endif; ?>

                    <button type="button"
                            onclick='openEditModal(<?= json_encode($r, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>)'
                            class="min-h-[34px] px-2.5 rounded-md border border-light-outline-variant bg-light-surface-container-lowest hover:bg-light-surface-container text-light-on-surface font-label text-label-sm">
                      Edit
                    </button>

                    <form action="<?= e(base_url('controllers/tagihan_action.php')) ?>" method="POST" class="inline"
                          onsubmit="return confirm('Hapus tagihan Lapak <?= e($r['nomor_lapak']) ?> periode <?= e($periode) ?>?');">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete_tagihan">
                      <input type="hidden" name="periode" value="<?= e($periode) ?>">
                      <input type="hidden" name="tagihan_id" value="<?= (int) $r['tagihan_id'] ?>">
                      <button type="submit" class="min-h-[34px] px-2.5 rounded-md border border-light-outline-variant bg-light-surface-container-lowest hover:bg-light-error-container text-light-error font-label text-label-sm">
                        Hapus
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

</main>

<!-- Modal Unggah CSV / Paste Data Sheet -->
<div id="csv-modal" role="dialog" aria-modal="true" aria-labelledby="csv-modal-title"
     class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-gutter-lg">
  <div class="w-full max-w-[640px] bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-xl flex flex-col gap-gutter-lg">
    <div class="flex items-start justify-between">
      <div>
        <h3 id="csv-modal-title" class="font-headline text-headline-md text-light-on-surface">Impor CSV / Paste Data Google Sheets</h3>
        <p class="font-body text-body-md text-light-on-surface-variant mt-1">
          Format kolom: <code class="font-mono text-label-sm">nama,nomor_hp,nomor_lapak,blok,komoditas,periode,nominal,jatuh_tempo</code>
        </p>
      </div>
      <button type="button" onclick="document.getElementById('csv-modal').classList.add('hidden')" aria-label="Tutup modal CSV" class="min-w-[36px] min-h-[36px] rounded-full hover:bg-light-surface-container inline-flex items-center justify-center">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
      </button>
    </div>

    <div class="flex items-center justify-between p-gutter-md rounded-md bg-info-container/60 text-on-info-container border border-info/25">
      <span class="font-body text-body-md">Butuh contoh format CSV yang valid (+62 E.164)?</span>
      <a href="<?= e(base_url('controllers/tagihan_action.php?action=export_sample_csv')) ?>" class="font-headline text-body-md underline">Unduh Template CSV</a>
    </div>

    <form action="<?= e(base_url('controllers/tagihan_action.php')) ?>" method="POST" enctype="multipart/form-data" class="flex flex-col gap-gutter-md">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="import_csv">
      <input type="hidden" name="periode" value="<?= e($periode) ?>">

      <div class="flex flex-col gap-gutter-xs">
        <label for="csv-file" class="font-headline text-body-md text-light-on-surface">Pilih File CSV</label>
        <input id="csv-file" name="csv_file" type="file" accept=".csv,text/csv"
               class="block w-full text-body-md border border-light-outline-variant rounded-md p-2 bg-light-surface-container-low">
      </div>

      <div class="flex flex-col gap-gutter-xs">
        <label for="csv-text" class="font-headline text-body-md text-light-on-surface">Atau Tempel Baris CSV Langsung (untuk uji cepat)</label>
        <textarea id="csv-text" name="csv_text" rows="5"
                  placeholder="nama,nomor_hp,nomor_lapak,blok,komoditas,periode,nominal,jatuh_tempo&#10;Bu Tari,+6281322445566,A-25,Blok A,Kue Basah,<?= e($periode) ?>,150000,<?= e(date('Y-m-d', strtotime('+3 days'))) ?>"
                  class="rounded-md border border-light-outline-variant p-gutter-md font-mono text-label-sm"></textarea>
      </div>

      <div class="flex justify-end gap-gutter-md pt-gutter-sm border-t border-light-outline-variant">
        <button type="button" onclick="document.getElementById('csv-modal').classList.add('hidden')" class="min-h-[44px] px-gutter-lg rounded-md border border-light-outline-variant font-headline text-label-lg">Batal</button>
        <button type="submit" class="min-h-[44px] px-gutter-xl rounded-md bg-light-primary text-light-on-primary font-headline text-label-lg">Proses &amp; Validasi CSV</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Tambah Tagihan Baru -->
<div id="add-modal" role="dialog" aria-modal="true" aria-labelledby="add-modal-title"
     class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-gutter-lg">
  <div class="w-full max-w-[540px] bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-xl flex flex-col gap-gutter-lg">
    <div class="flex items-center justify-between">
      <h3 id="add-modal-title" class="font-headline text-headline-md text-light-on-surface">Tambah Tagihan Pedagang</h3>
      <button type="button" onclick="document.getElementById('add-modal').classList.add('hidden')" class="min-w-[36px] min-h-[36px] rounded-full hover:bg-light-surface-container inline-flex items-center justify-center">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
      </button>
    </div>

    <form action="<?= e(base_url('controllers/tagihan_action.php')) ?>" method="POST" class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-md">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_tagihan">
      <input type="hidden" name="periode" value="<?= e($periode) ?>">

      <div class="sm:col-span-2 flex flex-col gap-1">
        <label class="font-headline text-label-sm">Nama Pedagang</label>
        <input name="nama" type="text" required placeholder="Contoh: Bu Ratna" class="min-h-[42px] px-3 rounded-md border border-light-outline-variant">
      </div>
      <div class="flex flex-col gap-1">
        <label class="font-headline text-label-sm">Nomor HP (E.164)</label>
        <input name="nomor_hp" type="text" required pattern="^\+62[0-9]{8,13}$" placeholder="+6281234567890" class="min-h-[42px] px-3 rounded-md border border-light-outline-variant font-mono">
      </div>
      <div class="flex flex-col gap-1">
        <label class="font-headline text-label-sm">Nomor Lapak</label>
        <input name="nomor_lapak" type="text" required placeholder="A-30" class="min-h-[42px] px-3 rounded-md border border-light-outline-variant font-mono">
      </div>
      <div class="flex flex-col gap-1">
        <label class="font-headline text-label-sm">Blok</label>
        <select name="blok" class="min-h-[42px] px-3 rounded-md border border-light-outline-variant">
          <option value="Blok A">Blok A</option>
          <option value="Blok B">Blok B</option>
          <option value="Blok C">Blok C</option>
        </select>
      </div>
      <div class="flex flex-col gap-1">
        <label class="font-headline text-label-sm">Komoditas</label>
        <input name="komoditas" type="text" placeholder="Sayur / Sembako" class="min-h-[42px] px-3 rounded-md border border-light-outline-variant">
      </div>
      <div class="flex flex-col gap-1">
        <label class="font-headline text-label-sm">Nominal (Rp)</label>
        <input name="nominal" type="number" min="1000" step="1000" required value="150000" class="min-h-[42px] px-3 rounded-md border border-light-outline-variant font-mono">
      </div>
      <div class="flex flex-col gap-1">
        <label class="font-headline text-label-sm">Jatuh Tempo</label>
        <input name="jatuh_tempo" type="date" required value="<?= e(date('Y-m-d', strtotime('+3 days'))) ?>" class="min-h-[42px] px-3 rounded-md border border-light-outline-variant font-mono">
      </div>

      <div class="sm:col-span-2 flex justify-end gap-gutter-md pt-gutter-sm border-t border-light-outline-variant">
        <button type="button" onclick="document.getElementById('add-modal').classList.add('hidden')" class="min-h-[44px] px-gutter-lg rounded-md border border-light-outline-variant font-headline text-label-lg">Batal</button>
        <button type="submit" class="min-h-[44px] px-gutter-xl rounded-md bg-light-primary text-light-on-primary font-headline text-label-lg">Simpan Tagihan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Edit Tagihan -->
<div id="edit-modal" role="dialog" aria-modal="true" aria-labelledby="edit-modal-title"
     class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-gutter-lg">
  <div class="w-full max-w-[480px] bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-xl flex flex-col gap-gutter-lg">
    <div class="flex items-center justify-between">
      <h3 id="edit-modal-title" class="font-headline text-headline-md text-light-on-surface">Edit Tagihan</h3>
      <button type="button" onclick="document.getElementById('edit-modal').classList.add('hidden')" class="min-w-[36px] min-h-[36px] rounded-full hover:bg-light-surface-container inline-flex items-center justify-center">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
      </button>
    </div>

    <form action="<?= e(base_url('controllers/tagihan_action.php')) ?>" method="POST" class="flex flex-col gap-gutter-md">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_tagihan">
      <input type="hidden" name="periode" value="<?= e($periode) ?>">
      <input type="hidden" name="tagihan_id" id="edit-tagihan-id">

      <div class="flex flex-col gap-1">
        <label class="font-headline text-label-sm">Nomor HP (E.164)</label>
        <input name="nomor_hp" id="edit-nomor-hp" type="text" required pattern="^\+62[0-9]{8,13}$" class="min-h-[42px] px-3 rounded-md border border-light-outline-variant font-mono">
      </div>
      <div class="flex flex-col gap-1">
        <label class="font-headline text-label-sm">Nominal (Rp)</label>
        <input name="nominal" id="edit-nominal" type="number" min="1000" required class="min-h-[42px] px-3 rounded-md border border-light-outline-variant font-mono">
      </div>
      <div class="flex flex-col gap-1">
        <label class="font-headline text-label-sm">Jatuh Tempo</label>
        <input name="jatuh_tempo" id="edit-jatuh-tempo" type="date" required class="min-h-[42px] px-3 rounded-md border border-light-outline-variant font-mono">
      </div>
      <div class="flex flex-col gap-1">
        <label class="font-headline text-label-sm">Status Tagihan</label>
        <select name="status" id="edit-status" class="min-h-[42px] px-3 rounded-md border border-light-outline-variant">
          <option value="belum_bayar">Belum Bayar</option>
          <option value="menunggu_verifikasi">Menunggu Verifikasi</option>
          <option value="lunas">Lunas</option>
          <option value="ditolak">Ditolak</option>
        </select>
      </div>

      <div class="flex justify-end gap-gutter-md pt-gutter-sm border-t border-light-outline-variant">
        <button type="button" onclick="document.getElementById('edit-modal').classList.add('hidden')" class="min-h-[44px] px-gutter-lg rounded-md border border-light-outline-variant font-headline text-label-lg">Batal</button>
        <button type="submit" class="min-h-[44px] px-gutter-xl rounded-md bg-light-primary text-light-on-primary font-headline text-label-lg">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<script>
  function openEditModal(row) {
    document.getElementById('edit-modal-title').textContent = 'Edit Tagihan • ' + row.nama + ' (' + row.nomor_lapak + ')';
    document.getElementById('edit-tagihan-id').value = row.tagihan_id;
    document.getElementById('edit-nomor-hp').value = row.nomor_hp;
    document.getElementById('edit-nominal').value = row.nominal;
    document.getElementById('edit-jatuh-tempo').value = row.jatuh_tempo;
    document.getElementById('edit-status').value = row.status;
    document.getElementById('edit-modal').classList.remove('hidden');
  }

  document.getElementById('ai-summarize-btn')?.addEventListener('click', async function () {
    const btn = this;
    const card = document.getElementById('ai-summary-card');
    const content = document.getElementById('ai-summary-content');
    btn.disabled = true;
    card.classList.remove('hidden');
    content.textContent = 'Menyusun ringkasan tagihan & rekomendasi dengan Gemini AI...';
    try {
      const fd = new FormData();
      fd.append('action', 'summarize_tagihan');
      fd.append('periode', <?= json_encode($periode) ?>);
      fd.append('csrf_token', <?= json_encode(csrf_token()) ?>);
      const res = await fetch(<?= json_encode(base_url('controllers/ai_api.php')) ?>, { method: 'POST', body: fd });
      const data = await res.json();
      content.textContent = data.text || data.error?.userMessage || 'Ringkasan selesai.';
    } catch (e) {
      content.textContent = 'Gagal menghubungi layanan AI.';
    } finally {
      btn.disabled = false;
    }
  });
</script>

<?php require __DIR__ . '/views/components/admin_shell_end.php'; ?>
