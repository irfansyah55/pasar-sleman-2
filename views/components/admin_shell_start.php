<?php
declare(strict_types=1);
/**
 * @var array $admin
 * @var string $activeNav ('verifikasi' | 'tagihan' | 'eskalasi')
 * @var int $pendingCount
 * @var int $eskalasiCount
 */
$pendingCount  = $pendingCount ?? 0;
$eskalasiCount = $eskalasiCount ?? 0;
$flash         = get_flash();
?>
<div class="min-h-screen flex bg-light-surface text-light-on-surface">
  <!-- Sidebar Kiri Landscape (240px di Desktop, Icon Rail 72px di Tablet, Drawer di Mobile) -->
  <aside id="admin-sidebar" class="hidden md:flex md:w-[76px] lg:w-[248px] shrink-0 flex-col justify-between bg-light-surface-container-lowest border-r border-light-outline-variant sticky top-0 h-screen z-30">
    <div class="flex flex-col gap-gutter-lg p-gutter-md lg:p-gutter-lg">
      <!-- Brand Pasar Sleman -->
      <a href="<?= e(base_url('verifikasi.php')) ?>" class="flex items-center gap-gutter-md px-gutter-xs py-gutter-xs rounded-md hover:bg-light-surface-container-low transition-colors">
        <div class="w-10 h-10 rounded-md bg-light-primary text-light-on-primary flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-[22px]" aria-hidden="true">storefront</span>
        </div>
        <div class="hidden lg:block min-w-0">
          <p class="font-headline text-label-lg text-light-on-surface truncate">Asisten Pasar</p>
          <p class="font-mono text-label-sm text-light-on-surface-variant truncate">Sleman Unit 2</p>
        </div>
      </a>

      <!-- Navigasi Utama -->
      <nav aria-label="Menu utama Dashboard Admin" class="flex flex-col gap-gutter-xs">
        <a href="<?= e(base_url('verifikasi.php')) ?>"
           class="min-h-[44px] px-gutter-md py-gutter-sm rounded-md flex items-center justify-center lg:justify-between gap-gutter-sm transition-colors duration-state-change <?= $activeNav === 'verifikasi' ? 'bg-light-primary text-light-on-primary font-headline' : 'text-light-on-surface hover:bg-light-surface-container-low font-body' ?>">
          <span class="flex items-center gap-gutter-md min-w-0">
            <span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true">fact_check</span>
            <span class="hidden lg:inline text-body-md truncate">Verifikasi Bukti</span>
          </span>
          <?php if ($pendingCount > 0): ?>
            <span class="hidden lg:inline-flex items-center justify-center min-w-[24px] h-6 px-2 rounded-full font-mono text-label-sm <?= $activeNav === 'verifikasi' ? 'bg-light-primary-container text-light-on-primary border border-light-on-primary/25' : 'bg-warning-container text-on-warning-container' ?>">
              <?= (int) $pendingCount ?>
            </span>
          <?php endif; ?>
        </a>

        <a href="<?= e(base_url('tagihan.php')) ?>"
           class="min-h-[44px] px-gutter-md py-gutter-sm rounded-md flex items-center justify-center lg:justify-start gap-gutter-md transition-colors duration-state-change <?= $activeNav === 'tagihan' ? 'bg-light-primary text-light-on-primary font-headline' : 'text-light-on-surface hover:bg-light-surface-container-low font-body' ?>">
          <span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true">table_view</span>
          <span class="hidden lg:inline text-body-md truncate">Data Tagihan &amp; Sheet</span>
        </a>

        <a href="<?= e(base_url('eskalasi_faq.php')) ?>"
           class="min-h-[44px] px-gutter-md py-gutter-sm rounded-md flex items-center justify-center lg:justify-between gap-gutter-sm transition-colors duration-state-change <?= $activeNav === 'eskalasi' ? 'bg-light-primary text-light-on-primary font-headline' : 'text-light-on-surface hover:bg-light-surface-container-low font-body' ?>">
          <span class="flex items-center gap-gutter-md min-w-0">
            <span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true">menu_book</span>
            <span class="hidden lg:inline text-body-md truncate">Log Eskalasi &amp; FAQ</span>
          </span>
          <?php if ($eskalasiCount > 0): ?>
            <span class="hidden lg:inline-flex items-center justify-center min-w-[24px] h-6 px-2 rounded-full font-mono text-label-sm <?= $activeNav === 'eskalasi' ? 'bg-light-primary-container text-light-on-primary border border-light-on-primary/25' : 'bg-light-error-container text-light-on-error-container' ?>">
              <?= (int) $eskalasiCount ?>
            </span>
          <?php endif; ?>
        </a>

        <div class="my-gutter-sm border-t border-light-outline-variant"></div>

        <a href="https://t.me/AsistenPasarSleman_bot" target="_blank" rel="noopener noreferrer"
           class="min-h-[44px] px-gutter-md py-gutter-sm rounded-md flex items-center justify-center lg:justify-between gap-gutter-sm text-info bg-info-container/40 hover:bg-info-container transition-colors duration-state-change border border-light-outline-variant">
          <span class="flex items-center gap-gutter-md min-w-0">
            <span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true">smart_toy</span>
            <span class="hidden lg:inline font-label text-body-md truncate">Simulasi Bot Pedagang</span>
          </span>
          <span class="hidden lg:inline material-symbols-outlined text-[16px]" aria-hidden="true">open_in_new</span>
        </a>
      </nav>
    </div>

    <!-- Profil Admin & Keluar -->
    <div class="p-gutter-md lg:p-gutter-lg border-t border-light-outline-variant flex flex-col gap-gutter-sm">
      <div class="flex items-center gap-gutter-sm">
        <div class="w-9 h-9 rounded-full bg-light-surface-container border border-light-outline-variant flex items-center justify-center shrink-0 text-light-primary font-headline text-label-lg">
          <?= e(mb_substr($admin['nama'], 0, 1)) ?>
        </div>
        <div class="hidden lg:block min-w-0">
          <p class="font-headline text-body-md text-light-on-surface truncate"><?= e($admin['nama']) ?></p>
          <p class="font-mono text-label-sm text-light-on-surface-variant truncate"><?= e(ucfirst($admin['peran'])) ?></p>
        </div>
      </div>

      <form action="<?= e(base_url('controllers/auth_action.php')) ?>" method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="logout">
        <button type="submit" class="w-full min-h-[40px] px-gutter-md py-gutter-xs rounded-md border border-light-outline-variant bg-light-surface-container-low hover:bg-light-error-container hover:text-light-on-error-container text-light-on-surface-variant font-label text-body-md inline-flex items-center justify-center gap-gutter-xs transition-colors">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">logout</span>
          <span class="hidden lg:inline">Keluar</span>
        </button>
      </form>
    </div>
  </aside>

  <!-- Konten Utama Landscape -->
  <div class="flex-1 min-w-0 flex flex-col max-w-[1440px]">
    <!-- Mobile Nav Header (< md) + Anjuran Landscape -->
    <div class="md:hidden bg-light-primary text-light-on-primary px-gutter-lg py-gutter-md flex items-center justify-between gap-gutter-sm">
      <div class="flex items-center gap-gutter-sm">
        <span class="material-symbols-outlined text-[22px]" aria-hidden="true">storefront</span>
        <span class="font-headline text-label-lg">Admin Pasar Sleman</span>
      </div>
      <div class="flex items-center gap-gutter-xs">
        <a href="<?= e(base_url('verifikasi.php')) ?>" class="px-2 py-1 rounded text-label-sm <?= $activeNav === 'verifikasi' ? 'bg-light-primary-container' : '' ?>">Verifikasi</a>
        <a href="<?= e(base_url('tagihan.php')) ?>" class="px-2 py-1 rounded text-label-sm <?= $activeNav === 'tagihan' ? 'bg-light-primary-container' : '' ?>">Tagihan</a>
        <a href="<?= e(base_url('eskalasi_faq.php')) ?>" class="px-2 py-1 rounded text-label-sm <?= $activeNav === 'eskalasi' ? 'bg-light-primary-container' : '' ?>">FAQ</a>
      </div>
    </div>
    <div class="sm:hidden bg-warning-container text-on-warning-container px-gutter-lg py-gutter-sm text-label-sm border-b border-light-outline-variant flex items-center gap-gutter-xs">
      <span class="material-symbols-outlined text-[18px] shrink-0" aria-hidden="true">tablet_android</span>
      <span>Gunakan laptop atau tablet posisi landscape untuk inspeksi foto struk yang lebih lega.</span>
    </div>

    <?php if ($flash): ?>
      <?php
        $flashClasses = match ($flash['type']) {
            'success' => 'bg-success-container text-on-success-container border-success/40',
            'error'   => 'bg-light-error-container text-light-on-error-container border-light-error/40',
            'warning' => 'bg-warning-container text-on-warning-container border-warning/40',
            default   => 'bg-info-container text-on-info-container border-info/40',
        };
        $flashIcon = match ($flash['type']) {
            'success' => 'check_circle',
            'error'   => 'error',
            'warning' => 'warning',
            default   => 'info',
        };
      ?>
      <div role="alert" aria-live="polite" class="mx-gutter-lg lg:mx-gutter-xl mt-gutter-lg px-gutter-lg py-gutter-md rounded-md border <?= $flashClasses ?> flex items-center justify-between gap-gutter-md">
        <div class="flex items-center gap-gutter-sm">
          <span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true"><?= $flashIcon ?></span>
          <span class="font-body text-body-md"><?= e($flash['message']) ?></span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup pemberitahuan" class="min-w-[32px] min-h-[32px] inline-flex items-center justify-center rounded-full hover:bg-black/5">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
        </button>
      </div>
    <?php endif; ?>
