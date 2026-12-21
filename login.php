<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (current_admin() !== null) {
    redirect('verifikasi.php');
}

// Uji koneksi database lebih awal agar menampilkan panduan setup jika DB belum dibuat
get_db();

$flash     = get_flash();
$pageTitle = 'Masuk Dashboard Admin';
require __DIR__ . '/views/components/head.php';
?>

<main class="min-h-screen flex items-center justify-center p-gutter-lg lg:p-gutter-xl bg-light-surface">
  <div class="w-full max-w-[1024px] grid grid-cols-1 lg:grid-cols-12 bg-light-surface-container-lowest border border-light-outline-variant rounded-lg overflow-hidden">

    <!-- Panel Informasi Layanan (Kiri) -->
    <section class="lg:col-span-6 bg-light-primary text-light-on-primary p-gutter-xl lg:p-section flex flex-col justify-between gap-gutter-xl">
      <div class="flex flex-col gap-gutter-lg">
        <div class="flex items-center gap-gutter-md">
          <div class="w-12 h-12 rounded-md bg-light-primary-container border border-light-on-primary/20 flex items-center justify-center">
            <span class="material-symbols-outlined text-[28px]" aria-hidden="true">storefront</span>
          </div>
          <div>
            <span class="font-mono text-label-sm uppercase tracking-wider text-light-on-primary/80">Pasar Sleman Unit 2</span>
            <h1 class="font-headline text-headline-lg text-light-on-primary">Asisten Pasar Sleman</h1>
          </div>
        </div>

        <p class="font-body text-body-lg text-light-on-primary/90">
          Dashboard Web Admin berorientasi landscape untuk verifikasi bukti bayar iuran lapak, sinkronisasi tagihan CSV/Sheet, dan pengelolaan basis pengetahuan Telegram Bot.
        </p>

        <div class="bg-light-primary-container/70 border border-light-on-primary/20 rounded-md p-gutter-lg flex flex-col gap-gutter-sm">
          <p class="font-headline text-label-lg text-light-on-primary flex items-center gap-gutter-xs">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">key</span>
            Akun Demo Pengujian Lokal (XAMPP)
          </p>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-sm font-mono text-label-sm">
            <div class="bg-black/15 rounded p-gutter-sm">
              <div class="text-light-on-primary/80">Pengurus Paguyuban</div>
              <div class="font-semibold">dedi@pasarsleman.id</div>
              <div>Sandi: password123</div>
            </div>
            <div class="bg-black/15 rounded p-gutter-sm">
              <div class="text-light-on-primary/80">Staf UPTD Wilayah II</div>
              <div class="font-semibold">rina@uptdsleman.go.id</div>
              <div>Sandi: password123</div>
            </div>
          </div>
        </div>
      </div>

      <div class="pt-gutter-lg border-t border-light-on-primary/20 flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
        <div>
          <p class="font-headline text-body-md text-light-on-primary">Ingin menguji sisi Pedagang (Bu Sri)?</p>
          <p class="font-body text-label-sm text-light-on-primary/80">Buka simulator percakapan Telegram Bot yang terhubung langsung ke database.</p>
        </div>
        <a href="https://t.me/AsistenPasarSleman_bot" target="_blank" rel="noopener noreferrer" class="min-h-[44px] px-gutter-lg py-gutter-sm rounded-md bg-light-surface-container-lowest text-light-primary font-headline text-label-lg inline-flex items-center justify-center gap-gutter-xs hover:bg-light-surface-container-low shrink-0 transition-colors">
          <span class="material-symbols-outlined text-[20px]" aria-hidden="true">smart_toy</span>
          <span>Buka Bot Pedagang</span>
        </a>
      </div>
    </section>

    <!-- Panel Form Masuk Admin (Kanan) -->
    <section class="lg:col-span-6 p-gutter-xl lg:p-section flex flex-col justify-center gap-gutter-xl">
      <div>
        <span class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-xs rounded-full bg-info-container text-on-info-container font-label text-label-sm mb-gutter-sm">
          <span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified_user</span>
          <span>Akses Pengurus &amp; Staf UPTD</span>
        </span>
        <h2 class="font-headline text-headline-lg text-light-on-surface">Masuk ke Dashboard Admin</h2>
        <p class="font-body text-body-md text-light-on-surface-variant mt-gutter-xs">
          Masukkan email dan kata sandi resmi pengelola Pasar Sleman Unit 2.
        </p>
      </div>

      <?php if ($flash): ?>
        <div role="alert" class="px-gutter-lg py-gutter-md rounded-md border <?= $flash['type'] === 'error' ? 'bg-light-error-container text-light-on-error-container border-light-error/40' : 'bg-success-container text-on-success-container border-success/40' ?> flex items-center gap-gutter-sm">
          <span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true"><?= $flash['type'] === 'error' ? 'error' : 'check_circle' ?></span>
          <span class="font-body text-body-md"><?= e($flash['message']) ?></span>
        </div>
      <?php endif; ?>

      <form action="<?= e(base_url('controllers/auth_action.php')) ?>" method="POST" class="flex flex-col gap-gutter-lg">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="login">

        <div class="flex flex-col gap-gutter-xs">
          <label for="email" class="font-headline text-body-md text-light-on-surface">Email Resmi</label>
          <input id="email" name="email" type="email" required autocomplete="email" value="dedi@pasarsleman.id"
                 placeholder="nama@pasarsleman.id"
                 class="min-h-[46px] px-gutter-lg rounded-md border border-light-outline-variant bg-light-surface-container-lowest text-body-lg text-light-on-surface focus:border-light-primary focus:ring-1 focus:ring-light-primary">
        </div>

        <div class="flex flex-col gap-gutter-xs">
          <label for="password" class="font-headline text-body-md text-light-on-surface">Kata Sandi</label>
          <input id="password" name="password" type="password" required autocomplete="current-password" value="password123"
                 placeholder="Masukkan kata sandi"
                 class="min-h-[46px] px-gutter-lg rounded-md border border-light-outline-variant bg-light-surface-container-lowest text-body-lg text-light-on-surface focus:border-light-primary focus:ring-1 focus:ring-light-primary">
        </div>

        <button type="submit" class="min-h-[48px] px-gutter-xl rounded-md bg-light-primary hover:bg-light-primary-container text-light-on-primary font-headline text-label-lg inline-flex items-center justify-center gap-gutter-sm transition-colors">
          <span class="material-symbols-outlined text-[20px]" aria-hidden="true">login</span>
          <span>Masuk Dashboard Landscape</span>
        </button>
      </form>

      <div class="flex flex-wrap gap-gutter-sm pt-gutter-md border-t border-light-outline-variant">
        <button type="button" onclick="document.getElementById('email').value='dedi@pasarsleman.id';document.getElementById('password').value='password123';"
                class="min-h-[36px] px-gutter-md rounded-full border border-light-outline-variant bg-light-surface-container-low hover:bg-light-surface-container text-body-md text-light-on-surface-variant">
          Isi Akun Pak Dedi (Paguyuban)
        </button>
        <button type="button" onclick="document.getElementById('email').value='rina@uptdsleman.go.id';document.getElementById('password').value='password123';"
                class="min-h-[36px] px-gutter-md rounded-full border border-light-outline-variant bg-light-surface-container-low hover:bg-light-surface-container text-body-md text-light-on-surface-variant">
          Isi Akun Ibu Rina (UPTD)
        </button>
      </div>
    </section>

  </div>
</main>

</body>
</html>
