<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$admin = require_admin();
$pdo   = get_db();

$tab        = ($_GET['tab'] ?? 'eskalasi') === 'faq' ? 'faq' : 'eskalasi';
$showAllLog = ($_GET['show'] ?? '') === 'all';
$faqQuery   = trim((string) ($_GET['fq'] ?? ''));
$faqAkses   = trim((string) ($_GET['akses'] ?? ''));

// Ambil log eskalasi
$logSql = "SELECT l.*, p.nama AS pedagang_nama, p.nomor_lapak, p.blok, p.nomor_hp, a.nama AS admin_nama
           FROM pesan_log l
           LEFT JOIN pedagang p ON p.id = l.pedagang_id
           LEFT JOIN admin a ON a.id = l.ditinjau_oleh
           WHERE " . ($showAllLog ? "l.status_jawaban IN ('eskalasi', 'selesai')" : "l.status_jawaban = 'eskalasi'") . "
           ORDER BY l.timestamp DESC";
$eskalasiList = $pdo->query($logSql)->fetchAll();

// Ambil katalog dokumen FAQ
$faqSql    = 'SELECT * FROM dokumen_faq WHERE 1=1';
$faqParams = [];
if ($faqQuery !== '') {
    $faqSql .= ' AND (judul LIKE ? OR kata_kunci LIKE ? OR isi_chunk LIKE ? OR sumber LIKE ?)';
    $like = '%' . $faqQuery . '%';
    $faqParams = [$like, $like, $like, $like];
}
if (in_array($faqAkses, ['publik', 'pedagang'], true)) {
    $faqSql .= ' AND status_akses = ?';
    $faqParams[] = $faqAkses;
}
$faqSql .= ' ORDER BY updated_at DESC, id DESC';
$faqStmt = $pdo->prepare($faqSql);
$faqStmt->execute($faqParams);
$faqList = $faqStmt->fetchAll();

$pendingCount  = count_pending_verifikasi($pdo);
$eskalasiCount = (int) ($pdo->query("SELECT COUNT(*) AS c FROM pesan_log WHERE status_jawaban = 'eskalasi'")->fetch()['c'] ?? 0);

$pageTitle = 'Log Eskalasi & Katalog FAQ';
$activeNav = 'eskalasi';
require __DIR__ . '/views/components/head.php';
require __DIR__ . '/views/components/admin_shell_start.php';
?>

<main class="flex-1 p-gutter-lg lg:p-gutter-xl flex flex-col gap-gutter-xl">

  <header class="flex flex-col md:flex-row md:items-center justify-between gap-gutter-md">
    <div>
      <h1 class="font-headline text-headline-lg text-light-on-surface">Log Eskalasi &amp; Katalog Dokumen FAQ</h1>
      <p class="font-body text-body-md text-light-on-surface-variant">
        Tinjau pertanyaan pedagang yang belum terjawab bot lalu ubah menjadi dokumen FAQ resmi Pasar Sleman Unit 2.
      </p>
    </div>

    <div class="inline-flex rounded-md border border-light-outline-variant bg-light-surface-container-lowest p-1">
      <a href="<?= e(base_url('eskalasi_faq.php?tab=eskalasi')) ?>"
         class="min-h-[40px] px-gutter-lg rounded-sm font-headline text-body-md inline-flex items-center gap-gutter-xs <?= $tab === 'eskalasi' ? 'bg-light-primary text-light-on-primary' : 'text-light-on-surface hover:bg-light-surface-container-low' ?>">
        <span>Pertanyaan Eskalasi</span>
        <span class="px-2 py-0.5 rounded-full font-mono text-label-sm <?= $tab === 'eskalasi' ? 'bg-light-primary-container text-light-on-primary' : 'bg-light-error-container text-light-on-error-container' ?>"><?= $eskalasiCount ?></span>
      </a>
      <a href="<?= e(base_url('eskalasi_faq.php?tab=faq')) ?>"
         class="min-h-[40px] px-gutter-lg rounded-sm font-headline text-body-md inline-flex items-center gap-gutter-xs <?= $tab === 'faq' ? 'bg-light-primary text-light-on-primary' : 'text-light-on-surface hover:bg-light-surface-container-low' ?>">
        <span>Katalog Dokumen FAQ</span>
        <span class="px-2 py-0.5 rounded-full font-mono text-label-sm <?= $tab === 'faq' ? 'bg-light-primary-container text-light-on-primary' : 'bg-light-surface-container text-light-on-surface-variant' ?>"><?= count($faqList) ?></span>
      </a>
    </div>
  </header>

  <?php if ($tab === 'eskalasi'): ?>
    <!-- TAB 1: LOG ESKALASI -->
    <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-lg">
      <div class="flex flex-wrap items-center justify-between gap-gutter-md border-b border-light-outline-variant pb-gutter-md">
        <h2 class="font-headline text-headline-md text-light-on-surface">Daftar Pertanyaan Belum Terjawab Bot</h2>
        <div class="flex items-center gap-gutter-sm">
          <a href="<?= e(base_url('eskalasi_faq.php?tab=eskalasi')) ?>" class="px-gutter-md py-1.5 rounded-full text-label-sm border <?= !$showAllLog ? 'bg-light-primary text-light-on-primary border-light-primary' : 'bg-light-surface-container-low border-light-outline-variant' ?>">
            Perlu Tinjauan (<?= $eskalasiCount ?>)
          </a>
          <a href="<?= e(base_url('eskalasi_faq.php?tab=eskalasi&show=all')) ?>" class="px-gutter-md py-1.5 rounded-full text-label-sm border <?= $showAllLog ? 'bg-light-primary text-light-on-primary border-light-primary' : 'bg-light-surface-container-low border-light-outline-variant' ?>">
            Semua Riwayat
          </a>
        </div>
      </div>

      <?php if (empty($eskalasiList)): ?>
        <div class="py-section text-center flex flex-col items-center gap-gutter-sm">
          <span class="material-symbols-outlined text-[40px] text-success" aria-hidden="true">forum</span>
          <p class="font-headline text-headline-md text-light-on-surface">Belum ada pertanyaan eskalasi baru</p>
          <p class="font-body text-body-md text-light-on-surface-variant">Semua pertanyaan pedagang di Telegram Bot berhasil dijawab oleh dokumen FAQ.</p>
        </div>
      <?php else: ?>
        <div class="flex flex-col gap-gutter-md">
          <?php foreach ($eskalasiList as $item):
              $badge = status_badge_meta($item['status_jawaban']);
          ?>
            <article class="border border-light-outline-variant rounded-md p-gutter-lg bg-light-surface-container-low/50 flex flex-col lg:flex-row lg:items-center justify-between gap-gutter-lg">
              <div class="flex flex-col gap-gutter-xs flex-1">
                <div class="flex flex-wrap items-center gap-gutter-sm">
                  <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full <?= e($badge['bg']) ?> <?= e($badge['text']) ?> text-label-sm">
                    <span class="material-symbols-outlined text-[14px]" aria-hidden="true"><?= e($badge['icon']) ?></span>
                    <?= e($badge['label']) ?>
                  </span>
                  <span class="font-headline text-body-md text-light-on-surface">
                    <?= e($item['pedagang_nama'] ?: 'Pengguna Telegram (' . $item['telegram_chat_id'] . ')') ?>
                    <?php if (!empty($item['nomor_lapak'])): ?>
                      <span class="font-mono text-light-primary">• Lapak <?= e($item['nomor_lapak']) ?></span>
                    <?php endif; ?>
                  </span>
                  <span class="font-mono text-label-sm text-light-on-surface-variant"><?= e(format_tanggal_id($item['timestamp'], true)) ?></span>
                </div>

                <p class="font-body text-body-lg text-light-on-surface bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-md mt-1">
                  "<?= e($item['isi_pesan']) ?>"
                </p>

                <?php if ($item['status_jawaban'] === 'selesai' && !empty($item['catatan_admin'])): ?>
                  <p class="font-body text-label-sm text-on-success-container">
                    Ditinjau oleh <?= e($item['admin_nama'] ?: 'Admin') ?>: <?= e($item['catatan_admin']) ?>
                  </p>
                <?php endif; ?>
              </div>

              <?php if ($item['status_jawaban'] === 'eskalasi'): ?>
                <div class="flex flex-wrap lg:flex-col gap-gutter-sm shrink-0">
                  <button type="button"
                          onclick='openFaqFromEscalation(<?= json_encode($item, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>)'
                          class="min-h-[42px] px-gutter-lg rounded-md bg-light-primary hover:bg-light-primary-container text-light-on-primary font-headline text-body-md inline-flex items-center justify-center gap-gutter-xs">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">library_add</span>
                    <span>Jawab &amp; Jadikan FAQ</span>
                  </button>
                  <button type="button"
                          onclick='openResolveModal(<?= (int) $item["id"] ?>, <?= json_encode($item["isi_pesan"], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>)'
                          class="min-h-[42px] px-gutter-lg rounded-md border border-light-outline-variant bg-light-surface-container-lowest hover:bg-light-surface-container text-light-on-surface font-headline text-body-md inline-flex items-center justify-center gap-gutter-xs">
                    <span class="material-symbols-outlined text-[18px] text-success" aria-hidden="true">done</span>
                    <span>Tandai Selesai Ditinjau</span>
                  </button>
                  <button type="button"
                          onclick='extractEscalationJson(<?= json_encode($item["isi_pesan"], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>)'
                          class="min-h-[42px] px-gutter-lg rounded-md bg-info text-on-info hover:opacity-90 font-headline text-body-md inline-flex items-center justify-center gap-gutter-xs">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">data_object</span>
                    <span>Ekstrak JSON AI</span>
                  </button>
                </div>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

  <?php else: ?>
    <!-- TAB 2: KATALOG DOKUMEN FAQ -->
    <div role="note" class="p-gutter-lg rounded-md bg-info-container text-on-info-container border border-info/30 flex items-start gap-gutter-md">
      <span class="material-symbols-outlined text-[24px] shrink-0 mt-0.5" aria-hidden="true">shield_lock</span>
      <div>
        <p class="font-headline text-body-md">Audit Keamanan Basis Pengetahuan Telegram Bot (FR-1.5 &amp; FR-5.6)</p>
        <p class="font-body text-body-md mt-0.5">
          Hanya dokumen berstatus <strong>Publik</strong> atau <strong>Pedagang</strong> yang diindeks dan dijawab oleh bot. Dokumen berkategori <strong>Rahasia</strong> ditolak otomatis oleh sistem.
        </p>
      </div>
    </div>

    <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-lg">
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-gutter-md">
        <form method="GET" action="<?= e(base_url('eskalasi_faq.php')) ?>" class="flex flex-wrap items-center gap-gutter-sm flex-1">
          <input type="hidden" name="tab" value="faq">
          <input name="fq" type="search" value="<?= e($faqQuery) ?>" placeholder="Cari judul, kata kunci, atau sumber dokumen..."
                 class="min-h-[42px] flex-1 min-w-[220px] px-gutter-md rounded-md border border-light-outline-variant text-body-md">
          <select name="akses" class="min-h-[42px] px-gutter-md rounded-md border border-light-outline-variant text-body-md">
            <option value="">Semua Akses</option>
            <option value="publik" <?= $faqAkses === 'publik' ? 'selected' : '' ?>>Publik</option>
            <option value="pedagang" <?= $faqAkses === 'pedagang' ? 'selected' : '' ?>>Pedagang</option>
          </select>
          <button type="submit" class="min-h-[42px] px-gutter-lg rounded-md border border-light-outline-variant bg-light-surface-container-low font-headline text-body-md">Cari</button>
        </form>

        <button type="button" onclick="openNewFaqModal()"
                class="min-h-[44px] px-gutter-xl rounded-md bg-light-primary hover:bg-light-primary-container text-light-on-primary font-headline text-label-lg inline-flex items-center justify-center gap-gutter-xs">
          <span class="material-symbols-outlined text-[20px]" aria-hidden="true">add_circle</span>
          <span>Tambah Dokumen FAQ</span>
        </button>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter-md">
        <?php foreach ($faqList as $faq): ?>
          <article class="border border-light-outline-variant rounded-md p-gutter-lg flex flex-col justify-between gap-gutter-md bg-light-surface-container-low/40">
            <div class="flex flex-col gap-gutter-sm">
              <div class="flex items-start justify-between gap-gutter-sm">
                <h3 class="font-headline text-headline-md text-light-on-surface"><?= e($faq['judul']) ?></h3>
                <span class="px-2.5 py-0.5 rounded-full text-label-sm font-label shrink-0 <?= $faq['status_akses'] === 'publik' ? 'bg-success-container text-on-success-container' : 'bg-info-container text-on-info-container' ?>">
                  <?= e(ucfirst($faq['status_akses'])) ?>
                </span>
              </div>

              <div class="flex flex-wrap gap-gutter-sm font-mono text-label-sm text-light-on-surface-variant">
                <span><?= e($faq['kategori']) ?></span> •
                <span><?= e($faq['versi']) ?></span> •
                <span>Berlaku <?= e(format_tanggal_id($faq['tanggal_berlaku'])) ?></span>
              </div>

              <p class="font-body text-body-md text-light-on-surface bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-md">
                <?= e($faq['isi_chunk']) ?>
              </p>

              <div class="bg-info-container/70 text-on-info-container rounded-sm px-gutter-md py-1.5 text-label-sm flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified</span>
                <span>Sumber: <?= e($faq['sumber']) ?></span>
              </div>

              <p class="font-mono text-label-sm text-light-on-surface-variant">Kata kunci: <?= e($faq['kata_kunci']) ?></p>
            </div>

            <div class="flex items-center justify-end gap-gutter-sm pt-gutter-sm border-t border-light-outline-variant">
              <button type="button" onclick='openEditFaqModal(<?= json_encode($faq, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>)'
                      class="min-h-[36px] px-gutter-md rounded-md border border-light-outline-variant bg-light-surface-container-lowest hover:bg-light-surface-container font-headline text-label-sm">
                Edit FAQ
              </button>
              <form action="<?= e(base_url('controllers/eskalasi_faq_action.php')) ?>" method="POST"
                    onsubmit="return confirm('Hapus dokumen FAQ ini dari basis pengetahuan bot?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete_faq">
                <input type="hidden" name="tab" value="faq">
                <input type="hidden" name="faq_id" value="<?= (int) $faq['id'] ?>">
                <button type="submit" class="min-h-[36px] px-gutter-md rounded-md border border-light-outline-variant bg-light-surface-container-lowest hover:bg-light-error-container text-light-error font-headline text-label-sm">
                  Hapus
                </button>
              </form>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

</main>

<!-- Modal Selesai Ditinjau (Eskalasi) -->
<div id="resolve-modal" role="dialog" aria-modal="true" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-gutter-lg">
  <div class="w-full max-w-[520px] bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-xl flex flex-col gap-gutter-md">
    <div class="flex items-center justify-between">
      <h3 class="font-headline text-headline-md text-light-on-surface">Tandai Pertanyaan Selesai Ditinjau</h3>
      <button type="button" onclick="document.getElementById('resolve-modal').classList.add('hidden')" class="min-w-[36px] min-h-[36px] rounded-full hover:bg-light-surface-container inline-flex items-center justify-center">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
      </button>
    </div>
    <p id="resolve-question-preview" class="p-gutter-md rounded-md bg-light-surface-container-low border border-light-outline-variant font-body text-body-md italic"></p>
    <form action="<?= e(base_url('controllers/eskalasi_faq_action.php')) ?>" method="POST" class="flex flex-col gap-gutter-md">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="resolve_eskalasi">
      <input type="hidden" name="tab" value="eskalasi">
      <input type="hidden" name="log_id" id="resolve-log-id">
      <div class="flex flex-col gap-1">
        <label class="font-headline text-label-sm">Catatan / Jawaban Pengurus</label>
        <textarea name="catatan_admin" rows="3" required placeholder="Tulis catatan tindak lanjut atau jawaban resmi untuk pedagang..." class="rounded-md border border-light-outline-variant p-gutter-md"></textarea>
      </div>
      <label class="inline-flex items-center gap-2 font-body text-body-md">
        <input type="checkbox" name="kirim_balasan" value="1" checked class="rounded border-light-outline-variant text-light-primary">
        <span>Kirim catatan ini sebagai notifikasi balasan ke Telegram pedagang</span>
      </label>
      <div class="flex justify-end gap-gutter-md pt-2 border-t border-light-outline-variant">
        <button type="button" onclick="document.getElementById('resolve-modal').classList.add('hidden')" class="min-h-[42px] px-gutter-lg rounded-md border border-light-outline-variant font-headline">Batal</button>
        <button type="submit" class="min-h-[42px] px-gutter-xl rounded-md bg-light-primary text-light-on-primary font-headline">Simpan &amp; Selesai</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Tambah / Edit Dokumen FAQ -->
<div id="faq-modal" role="dialog" aria-modal="true" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-gutter-lg">
  <div class="w-full max-w-[620px] bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-xl flex flex-col gap-gutter-md max-h-[92vh] overflow-y-auto">
    <div class="flex items-center justify-between">
      <h3 id="faq-modal-title" class="font-headline text-headline-md text-light-on-surface">Tambah Dokumen FAQ Resmi</h3>
      <button type="button" onclick="document.getElementById('faq-modal').classList.add('hidden')" class="min-w-[36px] min-h-[36px] rounded-full hover:bg-light-surface-container inline-flex items-center justify-center">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
      </button>
    </div>

    <form action="<?= e(base_url('controllers/eskalasi_faq_action.php')) ?>" method="POST" class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-md">
      <?= csrf_field() ?>
      <input type="hidden" name="action" id="faq-form-action" value="create_faq">
      <input type="hidden" name="tab" value="faq">
      <input type="hidden" name="faq_id" id="faq-id" value="">
      <input type="hidden" name="from_log_id" id="faq-from-log-id" value="">

      <div class="sm:col-span-2 flex flex-col gap-1">
        <label class="font-headline text-label-sm">Judul Dokumen / Topik Aturan</label>
        <input name="judul" id="faq-judul" type="text" required placeholder="Contoh: Pemasangan Tenda Tambahan Blok A" class="min-h-[42px] px-3 rounded-md border border-light-outline-variant">
      </div>
      <div class="flex flex-col gap-1">
        <label class="font-headline text-label-sm">Kategori</label>
        <input name="kategori" id="faq-kategori" type="text" required value="Aturan Pasar" class="min-h-[42px] px-3 rounded-md border border-light-outline-variant">
      </div>
      <div class="flex flex-col gap-1">
        <label class="font-headline text-label-sm">Status Akses Dokumen</label>
        <select name="status_akses" id="faq-akses" class="min-h-[42px] px-3 rounded-md border border-light-outline-variant">
          <option value="publik">Publik (Semua Pengguna)</option>
          <option value="pedagang">Pedagang Terdaftar</option>
          <option value="rahasia">Rahasia (Ditolak Sistem — Uji Guard)</option>
        </select>
      </div>
      <div class="sm:col-span-2 flex flex-col gap-1">
        <label class="font-headline text-label-sm">Sumber Resmi (Ditampilkan di Bubble Jawaban Bot)</label>
        <input name="sumber" id="faq-sumber" type="text" required placeholder="Contoh: Surat Edaran Pengelola Pasar, Nov 2026" class="min-h-[42px] px-3 rounded-md border border-light-outline-variant">
      </div>
      <div class="flex flex-col gap-1">
        <label class="font-headline text-label-sm">Versi</label>
        <input name="versi" id="faq-versi" type="text" value="v1.0" class="min-h-[42px] px-3 rounded-md border border-light-outline-variant font-mono">
      </div>
      <div class="flex flex-col gap-1">
        <label class="font-headline text-label-sm">Tanggal Berlaku</label>
        <input name="tanggal_berlaku" id="faq-tanggal" type="date" value="<?= e(date('Y-m-d')) ?>" class="min-h-[42px] px-3 rounded-md border border-light-outline-variant font-mono">
      </div>
      <div class="sm:col-span-2 flex flex-col gap-1">
        <label class="font-headline text-label-sm">Kata Kunci Pencarian Bot (pisahkan dengan spasi)</label>
        <input name="kata_kunci" id="faq-keywords" type="text" required placeholder="contoh: tenda kanopi hujan blok a tambahan" class="min-h-[42px] px-3 rounded-md border border-light-outline-variant">
      </div>
      <div class="sm:col-span-2 flex flex-col gap-1">
        <label class="font-headline text-label-sm">Isi Jawaban Ringkas (Maksimal ~5 kalimat)</label>
        <textarea name="isi_chunk" id="faq-isi" rows="4" required placeholder="Tulis jawaban jelas dan singkat untuk pedagang..." class="rounded-md border border-light-outline-variant p-3"></textarea>
      </div>

      <div class="sm:col-span-2 flex justify-end gap-gutter-md pt-2 border-t border-light-outline-variant">
        <button type="button" onclick="document.getElementById('faq-modal').classList.add('hidden')" class="min-h-[44px] px-gutter-lg rounded-md border border-light-outline-variant font-headline">Batal</button>
        <button type="submit" class="min-h-[44px] px-gutter-xl rounded-md bg-light-primary text-light-on-primary font-headline">Simpan Dokumen FAQ</button>
      </div>
    </form>
  </div>
</div>

<script>
  function openResolveModal(logId, questionText) {
    document.getElementById('resolve-log-id').value = logId;
    document.getElementById('resolve-question-preview').textContent = '"' + questionText + '"';
    document.getElementById('resolve-modal').classList.remove('hidden');
  }

  function openNewFaqModal() {
    document.getElementById('faq-modal-title').textContent = 'Tambah Dokumen FAQ Resmi';
    document.getElementById('faq-form-action').value = 'create_faq';
    document.getElementById('faq-id').value = '';
    document.getElementById('faq-from-log-id').value = '';
    document.getElementById('faq-judul').value = '';
    document.getElementById('faq-kategori').value = 'Aturan Pasar';
    document.getElementById('faq-akses').value = 'publik';
    document.getElementById('faq-sumber').value = 'Surat Edaran Pengelola Pasar, Nov 2026';
    document.getElementById('faq-versi').value = 'v1.0';
    document.getElementById('faq-keywords').value = '';
    document.getElementById('faq-isi').value = '';
    document.getElementById('faq-modal').classList.remove('hidden');
  }

  function openFaqFromEscalation(item) {
    openNewFaqModal();
    document.getElementById('faq-modal-title').textContent = 'Jawab Eskalasi & Tambah ke FAQ';
    document.getElementById('faq-from-log-id').value = item.id;
    document.getElementById('faq-judul').value = item.isi_pesan.slice(0, 120);
    document.getElementById('faq-keywords').value = item.isi_pesan.toLowerCase().replace(/[^a-z0-9\s]/g, ' ').trim();
  }

  function openEditFaqModal(faq) {
    document.getElementById('faq-modal-title').textContent = 'Edit Dokumen FAQ';
    document.getElementById('faq-form-action').value = 'update_faq';
    document.getElementById('faq-id').value = faq.id;
    document.getElementById('faq-from-log-id').value = '';
    document.getElementById('faq-judul').value = faq.judul;
    document.getElementById('faq-kategori').value = faq.kategori;
    document.getElementById('faq-akses').value = faq.status_akses;
    document.getElementById('faq-sumber').value = faq.sumber;
    document.getElementById('faq-versi').value = faq.versi;
    document.getElementById('faq-tanggal').value = faq.tanggal_berlaku;
    document.getElementById('faq-keywords').value = faq.kata_kunci;
    document.getElementById('faq-isi').value = faq.isi_chunk;
    document.getElementById('faq-modal').classList.remove('hidden');
  }

  async function extractEscalationJson(rawText) {
    const modal = document.getElementById('json-extract-modal');
    const pre = document.getElementById('json-extract-pre');
    modal.classList.remove('hidden');
    pre.textContent = 'Mengekstrak data terstruktur (JSON Schema) dengan Gemini AI...';
    try {
      const fd = new FormData();
      fd.append('action', 'extract_laporan');
      fd.append('raw_text', rawText);
      fd.append('csrf_token', <?= json_encode(csrf_token()) ?>);
      const res = await fetch(<?= json_encode(base_url('controllers/ai_api.php')) ?>, { method: 'POST', body: fd });
      const data = await res.json();
      pre.textContent = JSON.stringify(data.data || data, null, 2);
    } catch (e) {
      pre.textContent = 'Gagal mengekstrak JSON.';
    }
  }
</script>

<!-- Modal Hasil Ekstraksi JSON Terstruktur AI -->
<div id="json-extract-modal" role="dialog" aria-modal="true" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-gutter-lg">
  <div class="w-full max-w-[560px] bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-xl flex flex-col gap-gutter-md">
    <div class="flex items-center justify-between">
      <h3 class="font-headline text-headline-md text-light-on-surface">Hasil Ekstraksi JSON Terstruktur (AI)</h3>
      <button type="button" onclick="document.getElementById('json-extract-modal').classList.add('hidden')" class="min-w-[36px] min-h-[36px] rounded-full hover:bg-light-surface-container inline-flex items-center justify-center">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
      </button>
    </div>
    <pre id="json-extract-pre" class="bg-light-surface-container-low border border-light-outline-variant rounded-md p-gutter-md font-mono text-label-sm overflow-x-auto max-h-[380px]"></pre>
  </div>
</div>

<?php require __DIR__ . '/views/components/admin_shell_end.php'; ?>
