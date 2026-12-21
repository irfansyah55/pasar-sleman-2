import './style.css';
import {
  TELEGRAM_BOT_URL,
  MOCK_ADMINS,
  PERIODES,
  INITIAL_TAGIHAN,
  INITIAL_BUKTI,
  INITIAL_ESKALASI,
  INITIAL_FAQ,
  INITIAL_BOT_CHATS,
} from './mockData.js';

const root = document.querySelector('#app');

const state = {
  route: location.hash.slice(1) || 'login',
  admin: null, // Default: login screen matching PDF page 1
  flash: { type: 'success', message: 'Silakan masuk terlebih dahulu untuk mengakses Dashboard Admin.' },
  periode: '2026-11',
  blokFilter: 'semua',
  selectedBuktiId: null,
  zoom: 1,
  rotation: 0,
  aiReceiptText: '',
  aiSummaryText: '',
  tagihanSearch: '',
  tagihanBlok: '',
  tagihanStatus: '',
  faqTab: 'eskalasi',
  faqShowAll: false,
  faqSearch: '',
  faqAkses: '',
  botPersona: 'sri',
  tagihan: structuredClone(INITIAL_TAGIHAN),
  bukti: structuredClone(INITIAL_BUKTI),
  eskalasi: structuredClone(INITIAL_ESKALASI),
  faqs: structuredClone(INITIAL_FAQ),
  botChats: structuredClone(INITIAL_BOT_CHATS),
  rejectModalOpen: false,
  rejectReason: '',
  jsonModalText: '',
  jsonModalOpen: false,
  csvModalOpen: false,
  addTagihanOpen: false,
  editTagihanItem: null,
  resolveItem: null,
  faqModalItem: null,
};

const esc = (v = '') =>
  String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

const rupiah = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');

const formatPeriode = (ym) => {
  const m = { '12': 'Desember', '11': 'November', '10': 'Oktober', '09': 'September', '08': 'Agustus' };
  const [y, mo] = String(ym).split('-');
  return `${m[mo] || mo} ${y}`;
};

const formatTempo = (iso) => {
  const m = { '12': 'Des', '11': 'Nov', '10': 'Okt' };
  const [y, mo, d] = String(iso).split('-');
  return `${d} ${m[mo] || mo} ${y}`;
};

const badgeMeta = (s) => {
  if (s === 'lunas' || s === 'disetujui' || s === 'selesai') {
    return { label: s === 'lunas' ? 'Lunas' : s === 'disetujui' ? 'Disetujui' : 'Selesai', icon: 'check_circle', cls: 'bg-success-container text-on-success-container' };
  }
  if (s === 'menunggu_verifikasi' || s === 'menunggu') {
    return { label: s === 'menunggu_verifikasi' ? 'Menunggu Verifikasi' : 'Menunggu', icon: 'schedule', cls: 'bg-warning-container text-on-warning-container' };
  }
  if (s === 'ditolak' || s === 'eskalasi') {
    return { label: s === 'ditolak' ? 'Ditolak' : 'Perlu Tinjauan', icon: 'error', cls: 'bg-light-error-container text-light-on-error-container' };
  }
  return { label: 'Belum Bayar', icon: 'pending_actions', cls: 'bg-light-surface-container text-light-on-surface-variant' };
};

const pendingCount = () => state.bukti.filter((b) => b.status === 'menunggu').length;
const eskalasiCount = () => state.eskalasi.filter((e) => e.status_jawaban === 'eskalasi').length;

function setFlash(type, message) {
  state.flash = { type, message };
}

function go(route) {
  state.route = route;
  if (location.hash.slice(1) !== route) history.replaceState(null, '', `#${route}`);
  render();
}

function renderFlash() {
  if (!state.flash) return '';
  const cls =
    state.flash.type === 'error'
      ? 'bg-light-error-container text-light-on-error-container border-light-error/40'
      : state.flash.type === 'warning'
        ? 'bg-warning-container text-on-warning-container border-warning/40'
        : state.flash.type === 'info'
          ? 'bg-info-container text-on-info-container border-info/40'
          : 'bg-success-container text-on-success-container border-success/40';
  const icon = state.flash.type === 'error' ? 'error' : state.flash.type === 'warning' ? 'warning' : state.flash.type === 'info' ? 'info' : 'check_circle';
  return `<div role="alert" aria-live="polite" class="mx-gutter-lg lg:mx-gutter-xl mt-gutter-lg px-gutter-lg py-gutter-md rounded-md border ${cls} flex items-center justify-between gap-gutter-md">
    <div class="flex items-center gap-gutter-sm">
      <span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true">${icon}</span>
      <span class="font-body text-body-md">${esc(state.flash.message)}</span>
    </div>
    <button type="button" data-act="clear-flash" aria-label="Tutup pemberitahuan" class="min-w-[32px] min-h-[32px] inline-flex items-center justify-center rounded-full hover:bg-black/5">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
    </button>
  </div>`;
}

// ======================= SCREEN 1: LOGIN (PDF PAGE 1) =======================
function renderLogin() {
  const f = state.flash;
  return `<main class="min-h-screen flex items-center justify-center p-gutter-lg lg:p-gutter-xl bg-light-surface">
    <div class="w-full max-w-[1024px] grid grid-cols-1 lg:grid-cols-12 bg-light-surface-container-lowest border border-light-outline-variant rounded-lg overflow-hidden">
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
            <p class="font-body text-label-sm text-light-on-primary/80">Buka simulator percakapan Telegram Bot atau langsung ke Telegram resmi.</p>
          </div>
          <a href="${TELEGRAM_BOT_URL}" target="_blank" rel="noopener noreferrer"
             class="min-h-[44px] px-gutter-lg py-gutter-sm rounded-md bg-light-surface-container-lowest text-light-primary font-headline text-label-lg inline-flex items-center justify-center gap-gutter-xs hover:bg-light-surface-container-low shrink-0 transition-colors">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">smart_toy</span>
            <span>Buka Bot Pedagang</span>
          </a>
        </div>
      </section>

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
        ${f ? `<div role="alert" class="px-gutter-lg py-gutter-md rounded-md border ${f.type === 'error' ? 'bg-light-error-container text-light-on-error-container border-light-error/40' : 'bg-success-container text-on-success-container border-success/40'} flex items-center gap-gutter-sm">
          <span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true">${f.type === 'error' ? 'error' : 'check_circle'}</span>
          <span class="font-body text-body-md">${esc(f.message)}</span>
        </div>` : ''}
        <form data-form="login" class="flex flex-col gap-gutter-lg">
          <div class="flex flex-col gap-gutter-xs">
            <label for="login-email" class="font-headline text-body-md text-light-on-surface">Email Resmi</label>
            <input id="login-email" name="email" type="email" required value="dedi@pasarsleman.id"
                   class="min-h-[46px] px-gutter-lg rounded-md border border-light-outline-variant bg-light-surface-container-lowest text-body-lg text-light-on-surface focus:border-light-primary focus:ring-1 focus:ring-light-primary">
          </div>
          <div class="flex flex-col gap-gutter-xs">
            <label for="login-password" class="font-headline text-body-md text-light-on-surface">Kata Sandi</label>
            <input id="login-password" name="password" type="password" required value="password123"
                   class="min-h-[46px] px-gutter-lg rounded-md border border-light-outline-variant bg-light-surface-container-lowest text-body-lg text-light-on-surface focus:border-light-primary focus:ring-1 focus:ring-light-primary">
          </div>
          <button type="submit" class="min-h-[48px] px-gutter-xl rounded-md bg-light-primary hover:bg-light-primary-container text-light-on-primary font-headline text-label-lg inline-flex items-center justify-center gap-gutter-sm transition-colors">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">login</span>
            <span>Masuk Dashboard Landscape</span>
          </button>
        </form>
        <div class="flex flex-wrap gap-gutter-sm pt-gutter-md border-t border-light-outline-variant">
          <button type="button" data-act="fill-dedi"
                  class="min-h-[36px] px-gutter-md rounded-full border border-light-outline-variant bg-light-surface-container-low hover:bg-light-surface-container text-body-md text-light-on-surface-variant">
            Isi Akun Pak Dedi (Paguyuban)
          </button>
          <button type="button" data-act="fill-rina"
                  class="min-h-[36px] px-gutter-md rounded-full border border-light-outline-variant bg-light-surface-container-low hover:bg-light-surface-container text-body-md text-light-on-surface-variant">
            Isi Akun Ibu Rina (UPTD)
          </button>
        </div>
      </section>
    </div>
  </main>`;
}

// ======================= SHELL LANDSCAPE ADMIN =======================
function renderAdminShell(activeNav, contentHtml) {
  const admin = state.admin || MOCK_ADMINS[0];
  const pCount = pendingCount();
  const eCount = eskalasiCount();

  return `<div class="min-h-screen flex bg-light-surface text-light-on-surface">
    <aside class="hidden md:flex md:w-[76px] lg:w-[248px] shrink-0 flex-col justify-between bg-light-surface-container-lowest border-r border-light-outline-variant sticky top-0 h-screen z-30">
      <div class="flex flex-col gap-gutter-lg p-gutter-md lg:p-gutter-lg">
        <a href="#verifikasi" data-nav="verifikasi" class="flex items-center gap-gutter-md px-gutter-xs py-gutter-xs rounded-md hover:bg-light-surface-container-low transition-colors">
          <div class="w-10 h-10 rounded-md bg-light-primary text-light-on-primary flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[22px]" aria-hidden="true">storefront</span>
          </div>
          <div class="hidden lg:block min-w-0">
            <p class="font-headline text-label-lg text-light-on-surface truncate">Asisten Pasar</p>
            <p class="font-mono text-label-sm text-light-on-surface-variant truncate">Sleman Unit 2</p>
          </div>
        </a>
        <nav aria-label="Menu utama Dashboard Admin" class="flex flex-col gap-gutter-xs">
          <a href="#verifikasi" data-nav="verifikasi"
             class="min-h-[44px] px-gutter-md py-gutter-sm rounded-md flex items-center justify-center lg:justify-between gap-gutter-sm transition-colors ${activeNav === 'verifikasi' ? 'bg-light-primary text-light-on-primary font-headline' : 'text-light-on-surface hover:bg-light-surface-container-low font-body'}">
            <span class="flex items-center gap-gutter-md min-w-0">
              <span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true">fact_check</span>
              <span class="hidden lg:inline text-body-md truncate">Verifikasi Bukti</span>
            </span>
            ${pCount > 0 ? `<span class="hidden lg:inline-flex items-center justify-center min-w-[24px] h-6 px-2 rounded-full font-mono text-label-sm ${activeNav === 'verifikasi' ? 'bg-light-primary-container text-light-on-primary border border-light-on-primary/25' : 'bg-warning-container text-on-warning-container'}">${pCount}</span>` : ''}
          </a>
          <a href="#tagihan" data-nav="tagihan"
             class="min-h-[44px] px-gutter-md py-gutter-sm rounded-md flex items-center justify-center lg:justify-start gap-gutter-md transition-colors ${activeNav === 'tagihan' ? 'bg-light-primary text-light-on-primary font-headline' : 'text-light-on-surface hover:bg-light-surface-container-low font-body'}">
            <span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true">table_view</span>
            <span class="hidden lg:inline text-body-md truncate">Data Tagihan &amp; Sheet</span>
          </a>
          <a href="#eskalasi_faq" data-nav="eskalasi_faq"
             class="min-h-[44px] px-gutter-md py-gutter-sm rounded-md flex items-center justify-center lg:justify-between gap-gutter-sm transition-colors ${activeNav === 'eskalasi_faq' ? 'bg-light-primary text-light-on-primary font-headline' : 'text-light-on-surface hover:bg-light-surface-container-low font-body'}">
            <span class="flex items-center gap-gutter-md min-w-0">
              <span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true">menu_book</span>
              <span class="hidden lg:inline text-body-md truncate">Log Eskalasi &amp; FAQ</span>
            </span>
            ${eCount > 0 ? `<span class="hidden lg:inline-flex items-center justify-center min-w-[24px] h-6 px-2 rounded-full font-mono text-label-sm ${activeNav === 'eskalasi_faq' ? 'bg-light-primary-container text-light-on-primary border border-light-on-primary/25' : 'bg-light-error-container text-light-on-error-container'}">${eCount}</span>` : ''}
          </a>
          <div class="my-gutter-sm border-t border-light-outline-variant"></div>
          <a href="${TELEGRAM_BOT_URL}" target="_blank" rel="noopener noreferrer"
             class="min-h-[44px] px-gutter-md py-gutter-sm rounded-md flex items-center justify-center lg:justify-between gap-gutter-sm text-info bg-info-container/40 hover:bg-info-container transition-colors border border-light-outline-variant">
            <span class="flex items-center gap-gutter-md min-w-0">
              <span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true">smart_toy</span>
              <span class="hidden lg:inline font-label text-body-md truncate">Simulasi Bot Pedagang</span>
            </span>
            <span class="hidden lg:inline material-symbols-outlined text-[16px]" aria-hidden="true">open_in_new</span>
          </a>
        </nav>
      </div>
      <div class="p-gutter-md lg:p-gutter-lg border-t border-light-outline-variant flex flex-col gap-gutter-sm">
        <div class="flex items-center gap-gutter-sm">
          <div class="w-9 h-9 rounded-full bg-light-surface-container border border-light-outline-variant flex items-center justify-center shrink-0 text-light-primary font-headline text-label-lg">${esc(admin.nama[0])}</div>
          <div class="hidden lg:block min-w-0">
            <p class="font-headline text-body-md text-light-on-surface truncate">${esc(admin.nama)}</p>
            <p class="font-mono text-label-sm text-light-on-surface-variant truncate">${esc(admin.peran === 'UPTD' ? 'UPTD' : 'Pengurus')}</p>
          </div>
        </div>
        <button type="button" data-act="logout" class="w-full min-h-[40px] px-gutter-md py-gutter-xs rounded-md border border-light-outline-variant bg-light-surface-container-low hover:bg-light-error-container hover:text-light-on-error-container text-light-on-surface-variant font-label text-body-md inline-flex items-center justify-center gap-gutter-xs transition-colors">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">logout</span>
          <span class="hidden lg:inline">Keluar</span>
        </button>
      </div>
    </aside>

    <div class="flex-1 min-w-0 flex flex-col max-w-[1440px]">
      ${renderFlash()}
      ${contentHtml}
    </div>
  </div>`;
}

// ======================= SCREEN 2: VERIFIKASI (PDF PAGES 1 & 3) =======================
function renderVerifikasi() {
  const billsInPeriode = state.tagihan.filter((t) => t.periode === state.periode);
  const totalTagihan = billsInPeriode.length;
  const totalNominal = billsInPeriode.reduce((s, t) => s + t.nominal, 0);
  const lunasBills = billsInPeriode.filter((t) => t.status === 'lunas');
  const nominalLunas = lunasBills.reduce((s, t) => s + t.nominal, 0);
  const persen = totalTagihan ? Math.round((lunasBills.length / totalTagihan) * 100) : 0;
  const menungguCount = billsInPeriode.filter((t) => t.status === 'menunggu_verifikasi').length;
  const belumCount = billsInPeriode.filter((t) => t.status === 'belum_bayar').length;
  const ditolakCount = billsInPeriode.filter((t) => t.status === 'ditolak').length;

  const billMap = new Map(state.tagihan.map((t) => [t.id, t]));
  const hashCounts = {};
  for (const b of state.bukti) {
    hashCounts[b.file_hash] = (hashCounts[b.file_hash] || 0) + 1;
  }

  const allQueue = state.bukti
    .filter((b) => b.status === 'menunggu' && b.periode === state.periode)
    .map((b) => {
      const t = billMap.get(b.tagihan_id);
      return {
        ...b,
        pedagang_nama: t?.nama || '-',
        nomor_lapak: t?.nomor_lapak || '-',
        blok: t?.blok || '-',
        komoditas: t?.komoditas || '-',
        nomor_hp: t?.nomor_hp || '-',
        jatuh_tempo: t?.jatuh_tempo || '-',
        nominal: t?.nominal || 0,
        telegram_chat_id: t?.telegram_chat_id || null,
        isMismatch: b.nominal_terbaca !== null && Number(b.nominal_terbaca) !== Number(t?.nominal || 0),
        isDuplicate: (hashCounts[b.file_hash] || 0) > 1,
      };
    });

  const filteredQueue = allQueue.filter((row) => {
    if (state.blokFilter === 'semua') return true;
    if (['Blok A', 'Blok B', 'Blok C'].includes(state.blokFilter)) return row.blok === state.blokFilter;
    if (state.blokFilter === 'selisih') return row.isMismatch;
    if (state.blokFilter === 'duplikat') return row.isDuplicate;
    return true;
  });

  const active = filteredQueue.find((r) => r.id === state.selectedBuktiId) || filteredQueue[0] || null;
  if (active) state.selectedBuktiId = active.id;

  const dupPeers = active
    ? state.bukti
        .filter((b) => b.file_hash === active.file_hash && b.id !== active.id)
        .map((b) => ({ ...b, t: billMap.get(b.tagihan_id) }))
    : [];

  const filterBtns = [
    ['semua', 'Semua'],
    ['Blok A', 'Blok A'],
    ['Blok B', 'Blok B'],
    ['Blok C', 'Blok C'],
    ['selisih', 'Selisih'],
    ['duplikat', 'Duplikat'],
  ]
    .map(
      ([k, lbl]) =>
        `<button type="button" data-act="set-blok" data-val="${k}" class="min-h-[34px] px-gutter-md py-gutter-xs rounded-full font-label text-label-sm inline-flex items-center border transition-colors ${state.blokFilter === k ? 'bg-light-primary text-light-on-primary border-light-primary' : 'bg-light-surface-container-low text-light-on-surface-variant border-light-outline-variant hover:bg-light-surface-container'}">${lbl}</button>`
    )
    .join('');

  const main = `<main class="flex-1 p-gutter-lg lg:p-gutter-xl flex flex-col gap-gutter-xl">
    <header class="flex flex-col md:flex-row md:items-center justify-between gap-gutter-md">
      <div>
        <h1 class="font-headline text-headline-lg text-light-on-surface">Verifikasi Bukti Bayar</h1>
        <p class="font-body text-body-md text-light-on-surface-variant">Inspeksi foto struk berdampingan dengan data tagihan. Keputusan otomatis mengirim notifikasi Telegram.</p>
      </div>
      <div class="flex flex-wrap items-center gap-gutter-md">
        <span class="px-gutter-md py-gutter-xs rounded-full bg-light-surface-container-low border border-light-outline-variant font-body text-label-sm text-light-on-surface-variant inline-flex items-center gap-gutter-xs">
          <span class="material-symbols-outlined text-[16px] text-light-primary" aria-hidden="true">sync</span>
          <span>Sync terakhir: 25 Nov 2026 • 09.00 WIB</span>
        </span>
        <div class="flex items-center gap-gutter-sm">
          <label for="periode-verif" class="font-headline text-body-md text-light-on-surface-variant">Periode:</label>
          <select id="periode-verif" data-change="periode" class="min-h-[42px] px-gutter-md rounded-md border border-light-outline-variant bg-light-surface-container-lowest font-headline text-body-md text-light-on-surface">
            ${PERIODES.map((p) => `<option value="${p}" ${p === state.periode ? 'selected' : ''}>${formatPeriode(p)}</option>`).join('')}
          </select>
        </div>
      </div>
    </header>

    <section class="grid grid-cols-2 lg:grid-cols-4 gap-gutter-md">
      <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-xs">
        <div class="flex items-center justify-between text-light-on-surface-variant"><span class="font-body text-body-md">Total Tagihan</span><span class="material-symbols-outlined text-[20px]">receipt_long</span></div>
        <div class="font-headline text-display-lg-mobile lg:text-display-lg text-light-on-surface tabular-nums">${totalTagihan}</div>
        <div class="font-mono text-label-sm text-light-on-surface-variant tabular-nums">Target ${rupiah(totalNominal)}</div>
      </div>
      <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-xs">
        <div class="flex items-center justify-between text-success"><span class="font-body text-body-md">Lunas</span><span class="material-symbols-outlined text-[20px]">check_circle</span></div>
        <div class="flex items-baseline gap-gutter-sm"><span class="font-headline text-display-lg-mobile lg:text-display-lg text-light-on-surface tabular-nums">${lunasBills.length}</span><span class="px-gutter-sm py-0.5 rounded-full bg-success-container text-on-success-container font-mono text-label-sm tabular-nums">${persen}%</span></div>
        <div class="font-mono text-label-sm text-on-success-container tabular-nums">Masuk ${rupiah(nominalLunas)}</div>
      </div>
      <div class="bg-warning-container/45 border border-warning/50 rounded-lg p-gutter-lg flex flex-col gap-gutter-xs">
        <div class="flex items-center justify-between text-on-warning-container"><span class="font-headline text-body-md">Menunggu Verifikasi</span><span class="material-symbols-outlined text-[20px]">schedule</span></div>
        <div class="font-headline text-display-lg-mobile lg:text-display-lg text-on-warning-container tabular-nums">${menungguCount}</div>
        <div class="font-body text-label-sm text-on-warning-container">Perlu tindakan di antrean bawah</div>
      </div>
      <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-xs">
        <div class="flex items-center justify-between text-light-secondary"><span class="font-body text-body-md">Belum Bayar</span><span class="material-symbols-outlined text-[20px]">pending_actions</span></div>
        <div class="font-headline text-display-lg-mobile lg:text-display-lg text-light-on-surface tabular-nums">${belumCount + ditolakCount}</div>
        <div class="font-body text-label-sm text-light-on-surface-variant">${belumCount} belum bayar • ${ditolakCount} ditolak</div>
      </div>
    </section>

    <section class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-lg items-start">
      <div class="lg:col-span-4 bg-light-surface-container-lowest border border-light-outline-variant rounded-lg overflow-hidden flex flex-col">
        <div class="p-gutter-lg border-b border-light-outline-variant flex flex-col gap-gutter-md">
          <div class="flex items-center justify-between">
            <h2 class="font-headline text-headline-md text-light-on-surface">Antrean Verifikasi</h2>
            <span class="font-mono text-label-sm px-gutter-sm py-0.5 rounded-full bg-light-surface-container text-light-on-surface-variant tabular-nums">${filteredQueue.length} item</span>
          </div>
          <div class="flex flex-wrap gap-gutter-xs">${filterBtns}</div>
        </div>
        <div class="divide-y divide-light-outline-variant max-h-[640px] overflow-y-auto sleman-scroll">
          ${filteredQueue.length === 0
            ? `<div class="p-gutter-xl text-center flex flex-col items-center gap-gutter-sm">
                <span class="material-symbols-outlined text-[40px] text-success">task_alt</span>
                <p class="font-headline text-label-lg text-light-on-surface">Tidak ada antrean</p>
                <p class="font-body text-body-md text-light-on-surface-variant">Semua bukti bayar periode ini sudah diverifikasi.</p>
              </div>`
            : filteredQueue
                .map(
                  (row) => `<button type="button" data-act="select-bukti" data-id="${row.id}"
                    class="w-full text-left block p-gutter-md transition-colors hover:bg-light-surface-container-low ${active && row.id === active.id ? 'bg-light-surface-container-low border-l-4 border-l-light-primary' : 'border-l-4 border-l-transparent'}">
                    <div class="flex items-start gap-gutter-md">
                      <img src="${row.file_url}" alt="Thumbnail ${row.kode_referensi}" class="w-14 h-16 object-cover rounded-sm border border-light-outline-variant bg-light-surface-container shrink-0">
                      <div class="min-w-0 flex-1 flex flex-col gap-gutter-xs">
                        <div class="flex items-center justify-between gap-gutter-xs">
                          <span class="font-mono text-label-sm text-light-primary font-semibold">${row.kode_referensi} • ${row.nomor_lapak}</span>
                          <span class="font-mono text-label-sm text-light-on-surface-variant">${row.jam}</span>
                        </div>
                        <p class="font-headline text-body-md text-light-on-surface truncate">${esc(row.pedagang_nama)}</p>
                        <div class="flex items-center justify-between gap-gutter-xs">
                          <span class="font-mono text-mono-md text-light-on-surface tabular-nums">${rupiah(row.nominal)}</span>
                          <span class="font-body text-label-sm text-light-on-surface-variant">${esc(row.blok)}</span>
                        </div>
                        ${row.isMismatch || row.isDuplicate
                          ? `<div class="flex flex-wrap gap-gutter-xs pt-gutter-xs">
                              ${row.isMismatch ? `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-sm bg-warning-container text-on-warning-container font-label text-label-sm"><span class="material-symbols-outlined text-[14px]">warning</span>Selisih Nominal</span>` : ''}
                              ${row.isDuplicate ? `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-sm bg-light-error-container text-light-on-error-container font-label text-label-sm"><span class="material-symbols-outlined text-[14px]">content_copy</span>Duplikat Hash</span>` : ''}
                            </div>`
                          : ''}
                      </div>
                    </div>
                  </button>`
                )
                .join('')}
        </div>
      </div>

      <div class="lg:col-span-8 bg-light-surface-container-lowest border border-light-outline-variant rounded-lg overflow-hidden">
        ${!active
          ? `<div class="p-section text-center flex flex-col items-center justify-center min-h-[460px] gap-gutter-md">
              <div class="w-16 h-16 rounded-full bg-success-container text-on-success-container flex items-center justify-center">
                <span class="material-symbols-outlined text-[36px]">verified</span>
              </div>
              <h2 class="font-headline text-headline-md text-light-on-surface">Semua Bukti Bayar Sudah Diverifikasi</h2>
              <p class="font-body text-body-lg text-light-on-surface-variant max-w-md">
                Tidak ada antrean bukti bayar yang menunggu pemeriksaan untuk periode ${formatPeriode(state.periode)}.
              </p>
              <a href="${TELEGRAM_BOT_URL}?start=jadwal_iuran" target="_blank" rel="noopener noreferrer"
                 class="min-h-[44px] px-gutter-lg rounded-md border border-light-outline-variant bg-light-surface-container-low hover:bg-light-surface-container text-light-primary font-headline text-label-lg inline-flex items-center gap-gutter-xs">
                <span class="material-symbols-outlined text-[20px]">smart_toy</span>
                <span>Uji Kirim Bukti Baru di Bot Pedagang</span>
              </a>
            </div>`
          : `<div class="p-gutter-lg border-b border-light-outline-variant flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
              <div>
                <div class="flex flex-wrap items-center gap-gutter-sm">
                  <span class="px-gutter-sm py-0.5 rounded-sm bg-light-primary text-light-on-primary font-mono text-label-sm">${active.kode_referensi}</span>
                  <h2 class="font-headline text-headline-md text-light-on-surface">${esc(active.pedagang_nama)} • Lapak ${active.nomor_lapak} (${active.blok})</h2>
                </div>
                <p class="font-body text-body-md text-light-on-surface-variant mt-gutter-xs">Diunggah 30 Nov 2026 • ${active.jam} WIB • Komoditas: ${esc(active.komoditas)}</p>
              </div>
              <div class="flex flex-wrap items-center gap-gutter-xs">
                <button type="button" data-act="zoom-out" class="min-h-[40px] min-w-[40px] px-gutter-sm rounded-md border border-light-outline-variant bg-light-surface-container-low hover:bg-light-surface-container inline-flex items-center justify-center"><span class="material-symbols-outlined text-[20px]">zoom_out</span></button>
                <button type="button" data-act="zoom-reset" class="min-h-[40px] px-gutter-md rounded-md border border-light-outline-variant bg-light-surface-container-low font-mono text-label-sm">${Math.round(state.zoom * 100)}%</button>
                <button type="button" data-act="zoom-in" class="min-h-[40px] min-w-[40px] px-gutter-sm rounded-md border border-light-outline-variant bg-light-surface-container-low hover:bg-light-surface-container inline-flex items-center justify-center"><span class="material-symbols-outlined text-[20px]">zoom_in</span></button>
                <button type="button" data-act="rotate" class="min-h-[40px] px-gutter-md rounded-md border border-light-outline-variant bg-light-surface-container-low hover:bg-light-surface-container font-label text-body-md inline-flex items-center gap-1"><span class="material-symbols-outlined text-[18px]">rotate_90_degrees_cw</span><span>Putar</span></button>
                <a href="${active.file_url}" download="${active.kode_referensi}_${active.nomor_lapak}.svg" class="min-h-[40px] px-gutter-md rounded-md border border-light-outline-variant bg-light-surface-container-low hover:bg-light-surface-container font-label text-body-md inline-flex items-center gap-1"><span class="material-symbols-outlined text-[18px]">download</span><span>Unduh</span></a>
              </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-12 gap-gutter-lg p-gutter-lg">
              <div class="xl:col-span-7 flex flex-col gap-gutter-sm">
                <div class="receipt-stage border border-light-outline-variant rounded-md h-[420px] overflow-auto flex items-center justify-center p-gutter-md bg-light-surface-container-low">
                  <img src="${active.file_url}" alt="Bukti bayar ${active.kode_referensi}" style="transform: scale(${state.zoom}) rotate(${state.rotation}deg);" class="max-h-[380px] w-auto object-contain transition-transform duration-150 origin-center rounded-sm border border-light-outline-variant bg-white">
                </div>
                <p class="font-mono text-label-sm text-light-on-surface-variant truncate">SHA-256: ${active.file_hash.slice(0, 24)}...</p>
              </div>
              <div class="xl:col-span-5 flex flex-col gap-gutter-md">
                ${active.isDuplicate ? `<div role="alert" class="p-gutter-md rounded-md bg-light-error-container text-light-on-error-container border border-light-error/40 flex flex-col gap-gutter-xs">
                  <div class="flex items-center gap-gutter-xs font-headline text-body-md"><span class="material-symbols-outlined text-[20px]">error</span><span>Peringatan Duplikasi File Hash!</span></div>
                  <p class="font-body text-label-sm">Identik dengan: ${dupPeers.map((d) => `<strong>${d.kode_referensi}</strong> (${esc(d.t?.nama)} • ${d.t?.nomor_lapak})`).join(', ')}</p>
                </div>` : ''}
                ${active.isMismatch ? `<div role="alert" class="p-gutter-md rounded-md bg-warning-container text-on-warning-container border border-warning/40 flex flex-col gap-gutter-xs">
                  <div class="flex items-center gap-gutter-xs font-headline text-body-md"><span class="material-symbols-outlined text-[20px]">warning</span><span>Selisih Nominal Terdeteksi</span></div>
                  <p class="font-body text-label-sm">Nominal terbaca di struk (<strong>${rupiah(active.nominal_terbaca)}</strong>) berbeda dengan tagihan sistem (<strong>${rupiah(active.nominal)}</strong>).</p>
                </div>` : ''}
                <div class="bg-light-surface-container-low border border-light-outline-variant rounded-md p-gutter-lg flex flex-col gap-gutter-md">
                  <div>
                    <span class="font-body text-label-sm text-light-on-surface-variant">Nominal Tagihan Sistem</span>
                    <div class="font-mono text-display-lg-mobile text-light-primary tabular-nums">${rupiah(active.nominal)}</div>
                  </div>
                  <div class="pt-gutter-sm border-t border-light-outline-variant flex items-center justify-between">
                    <span class="font-body text-body-md text-light-on-surface-variant">Terbaca di Struk</span>
                    <span class="font-mono text-headline-md tabular-nums ${active.isMismatch ? 'text-warning' : 'text-success'}">${rupiah(active.nominal_terbaca)}</span>
                  </div>
                </div>
                <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-lg flex flex-col gap-gutter-sm text-body-md">
                  <div class="flex justify-between"><span class="text-light-on-surface-variant">Periode Tagihan</span><span class="font-headline">${formatPeriode(active.periode)}</span></div>
                  <div class="flex justify-between"><span class="text-light-on-surface-variant">Jatuh Tempo</span><span class="font-mono tabular-nums">${formatTempo(active.jatuh_tempo)}</span></div>
                  <div class="flex justify-between"><span class="text-light-on-surface-variant">Nomor HP</span><span class="font-mono tabular-nums">${esc(active.nomor_hp)}</span></div>
                  <div class="flex justify-between items-center"><span class="text-light-on-surface-variant">Notifikasi Telegram</span><span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-success-container text-on-success-container text-label-sm"><span class="material-symbols-outlined text-[14px]">check_circle</span>Terhubung</span></div>
                </div>
                <div class="bg-info-container/35 border border-info/30 rounded-md p-gutter-md flex flex-col gap-gutter-sm">
                  <div class="flex items-center justify-between gap-gutter-sm">
                    <span class="font-headline text-body-md text-on-info-container inline-flex items-center gap-1"><span class="material-symbols-outlined text-[18px]">auto_awesome</span>Asisten Verifikasi AI</span>
                    <button type="button" data-act="ai-receipt" class="min-h-[34px] px-gutter-md rounded-md bg-info text-on-info font-headline text-label-sm hover:opacity-90">Analisis Struk (AI)</button>
                  </div>
                  ${state.aiReceiptText ? `<div class="font-body text-label-sm text-light-on-surface bg-light-surface-container-lowest border border-light-outline-variant rounded-sm p-gutter-sm whitespace-pre-line">${esc(state.aiReceiptText)}</div>` : ''}
                </div>
                <p class="font-mono text-label-sm text-light-on-surface-variant">Pintasan: <kbd class="px-1.5 py-0.5 bg-light-surface-container rounded border border-light-outline-variant">J</kbd>/<kbd class="px-1.5 py-0.5 bg-light-surface-container rounded border border-light-outline-variant">K</kbd> pilih antrean • <kbd class="px-1.5 py-0.5 bg-light-surface-container rounded border border-light-outline-variant">A</kbd> setujui • <kbd class="px-1.5 py-0.5 bg-light-surface-container rounded border border-light-outline-variant">R</kbd> tolak</p>
              </div>
            </div>

            <div class="px-gutter-lg py-gutter-md bg-light-surface-container-low border-t border-light-outline-variant flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-gutter-md">
              <button type="button" data-act="open-reject" class="min-h-[44px] px-gutter-xl rounded-md bg-light-surface-container-lowest text-light-error border border-light-error/50 hover:bg-light-error-container font-headline text-label-lg inline-flex items-center justify-center gap-gutter-xs">
                <span class="material-symbols-outlined text-[20px]">cancel</span><span>Tolak dengan Alasan (R)</span>
              </button>
              <button type="button" data-act="approve-bukti" data-id="${active.id}" class="min-h-[44px] px-gutter-xl rounded-md bg-light-primary hover:bg-light-primary-container text-light-on-primary font-headline text-label-lg inline-flex items-center justify-center gap-gutter-xs">
                <span class="material-symbols-outlined text-[20px]">check_circle</span><span>Setujui Lunas (A)</span>
              </button>
            </div>`}
      </div>
    </section>

    ${state.rejectModalOpen && active ? renderRejectModal(active) : ''}
  </main>`;

  return renderAdminShell('verifikasi', main);
}

function renderRejectModal(active) {
  const chips = [
    'Foto buram / tidak terbaca',
    'Nominal transfer kurang dari tagihan',
    'Bukan bukti transfer resmi',
    'Bukti duplikat dengan pembayaran lain',
  ];
  return `<div role="dialog" aria-modal="true" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-gutter-lg">
    <div class="w-full max-w-[520px] bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-xl flex flex-col gap-gutter-lg">
      <div class="flex items-start justify-between">
        <div>
          <h3 class="font-headline text-headline-md">Tolak Bukti ${active.kode_referensi} (Lapak ${active.nomor_lapak})</h3>
          <p class="font-body text-body-md text-light-on-surface-variant mt-1">Alasan penolakan akan dikirim ke Telegram <strong>${esc(active.pedagang_nama)}</strong>.</p>
        </div>
        <button type="button" data-act="close-reject" class="min-w-[36px] min-h-[36px] rounded-full hover:bg-light-surface-container"><span class="material-symbols-outlined text-[20px]">close</span></button>
      </div>
      <div class="flex flex-wrap gap-gutter-sm">
        ${chips.map((c) => `<button type="button" data-act="reason-chip" data-val="${esc(c)}" class="min-h-[36px] px-gutter-md py-1 rounded-full border border-light-outline-variant bg-light-surface-container-low hover:bg-light-surface-container text-body-md">${esc(c)}</button>`).join('')}
      </div>
      <textarea id="reject-reason-input" rows="3" placeholder="Pilih alasan cepat atau tulis penjelasan..." class="rounded-md border border-light-outline-variant p-gutter-md font-body text-body-lg">${esc(state.rejectReason)}</textarea>
      <div class="flex justify-end gap-gutter-md pt-gutter-sm border-t border-light-outline-variant">
        <button type="button" data-act="close-reject" class="min-h-[44px] px-gutter-lg rounded-md border border-light-outline-variant font-headline">Batal</button>
        <button type="button" data-act="confirm-reject" data-id="${active.id}" class="min-h-[44px] px-gutter-xl rounded-md bg-light-error text-light-on-error font-headline">Kirim Penolakan &amp; Notifikasi</button>
      </div>
    </div>
  </div>`;
}

// ======================= SCREEN 3: TAGIHAN (PDF PAGE 2) =======================
function renderTagihan() {
  const rows = state.tagihan.filter((t) => {
    if (t.periode !== state.periode) return false;
    if (state.tagihanBlok && t.blok !== state.tagihanBlok) return false;
    if (state.tagihanStatus && t.status !== state.tagihanStatus) return false;
    if (state.tagihanSearch) {
      const q = state.tagihanSearch.toLowerCase();
      return t.nama.toLowerCase().includes(q) || t.nomor_lapak.toLowerCase().includes(q) || t.nomor_hp.toLowerCase().includes(q);
    }
    return true;
  });

  const main = `<main class="flex-1 p-gutter-lg lg:p-gutter-xl flex flex-col gap-gutter-xl">
    <header class="flex flex-col md:flex-row md:items-center justify-between gap-gutter-md">
      <div>
        <h1 class="font-headline text-headline-lg text-light-on-surface">Data Tagihan &amp; Sinkronisasi Sheet</h1>
        <p class="font-body text-body-md text-light-on-surface-variant">Kelola tagihan bulanan pedagang, impor CSV dengan validasi nomor HP E.164, catat pembayaran tunai, dan kirim pengingat H-3.</p>
      </div>
      <div class="flex items-center gap-gutter-sm">
        <label for="periode-tagihan" class="font-headline text-body-md text-light-on-surface-variant">Periode:</label>
        <select id="periode-tagihan" data-change="periode" class="min-h-[42px] px-gutter-md rounded-md border border-light-outline-variant bg-light-surface-container-lowest font-headline text-body-md">
          ${PERIODES.map((p) => `<option value="${p}" ${p === state.periode ? 'selected' : ''}>${formatPeriode(p)}</option>`).join('')}
        </select>
      </div>
    </header>

    <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col lg:flex-row lg:items-center justify-between gap-gutter-lg">
      <div class="flex flex-col gap-gutter-xs">
        <h2 class="font-headline text-headline-md text-light-on-surface flex items-center gap-gutter-xs"><span class="material-symbols-outlined text-[22px] text-light-primary">cloud_sync</span><span>Sinkronisasi Tagihan &amp; Pengingat Otomatis</span></h2>
        <p class="font-body text-body-md text-light-on-surface-variant">Terakhir disinkronkan: <strong>Google Sheets Sync (UPTD Wilayah II)</strong> (12 berhasil, 0 error) pada 25 Nov 2026 • 09.00 WIB.</p>
      </div>
      <div class="flex flex-wrap items-center gap-gutter-sm">
        <button type="button" data-act="mock-toast" data-msg="Modal impor CSV siap digunakan (mode pratinjau lokal)." class="min-h-[44px] px-gutter-lg rounded-md bg-light-primary hover:bg-light-primary-container text-light-on-primary font-headline text-label-lg inline-flex items-center gap-gutter-xs"><span class="material-symbols-outlined text-[20px]">upload_file</span><span>Unggah CSV / Paste Sheet</span></button>
        <button type="button" data-act="sync-sheet" class="min-h-[44px] px-gutter-lg rounded-md border border-light-outline-variant bg-light-surface-container-low hover:bg-light-surface-container font-headline text-label-lg inline-flex items-center gap-gutter-xs"><span class="material-symbols-outlined text-[20px] text-light-primary">sync</span><span>Sinkronkan Sheet UPTD</span></button>
        <button type="button" data-act="trigger-reminder" class="min-h-[44px] px-gutter-lg rounded-md border border-light-secondary/40 bg-warning-container/45 hover:bg-warning-container text-on-warning-container font-headline text-label-lg inline-flex items-center gap-gutter-xs"><span class="material-symbols-outlined text-[20px]">notifications_active</span><span>Kirim Pengingat H-3</span></button>
        <button type="button" data-act="open-add-tagihan" class="min-h-[44px] px-gutter-lg rounded-md border border-light-outline-variant bg-light-surface-container-lowest hover:bg-light-surface-container-low text-light-primary font-headline text-label-lg inline-flex items-center gap-gutter-xs"><span class="material-symbols-outlined text-[20px]">add</span><span>Tambah Tagihan</span></button>
        <button type="button" data-act="ai-summary" class="min-h-[44px] px-gutter-lg rounded-md bg-info text-on-info hover:opacity-90 font-headline text-label-lg inline-flex items-center gap-gutter-xs"><span class="material-symbols-outlined text-[20px]">auto_awesome</span><span>Ringkasan AI</span></button>
      </div>
    </section>

    ${state.aiSummaryText ? `<section class="bg-info-container/45 border border-info/35 rounded-lg p-gutter-lg flex flex-col gap-gutter-sm">
      <div class="flex items-center justify-between"><h2 class="font-headline text-headline-md text-on-info-container inline-flex items-center gap-1"><span class="material-symbols-outlined text-[20px]">auto_awesome</span>Ringkasan &amp; Rekomendasi AI (${formatPeriode(state.periode)})</h2><button type="button" data-act="close-summary" class="min-w-[32px] min-h-[32px] rounded-full hover:bg-black/5"><span class="material-symbols-outlined text-[18px]">close</span></button></div>
      <div class="font-body text-body-md text-light-on-surface bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-md whitespace-pre-line">${esc(state.aiSummaryText)}</div>
    </section>` : ''}

    <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-lg">
      <form data-form="filter-tagihan" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-gutter-md items-end">
        <div class="lg:col-span-5 flex flex-col gap-gutter-xs">
          <label class="font-headline text-label-sm text-light-on-surface-variant">Cari Pedagang / Lapak / No. HP</label>
          <input name="q" type="search" value="${esc(state.tagihanSearch)}" placeholder="Contoh: Bu Sri, A-14, atau +62812..." class="min-h-[42px] px-gutter-md rounded-md border border-light-outline-variant text-body-md">
        </div>
        <div class="lg:col-span-3 flex flex-col gap-gutter-xs">
          <label class="font-headline text-label-sm text-light-on-surface-variant">Blok Pasar</label>
          <select name="blok" class="min-h-[42px] px-gutter-md rounded-md border border-light-outline-variant text-body-md">
            <option value="">Semua Blok</option>
            ${['Blok A', 'Blok B', 'Blok C'].map((b) => `<option value="${b}" ${state.tagihanBlok === b ? 'selected' : ''}>${b}</option>`).join('')}
          </select>
        </div>
        <div class="lg:col-span-2 flex flex-col gap-gutter-xs">
          <label class="font-headline text-label-sm text-light-on-surface-variant">Status</label>
          <select name="status" class="min-h-[42px] px-gutter-md rounded-md border border-light-outline-variant text-body-md">
            <option value="">Semua Status</option>
            <option value="belum_bayar" ${state.tagihanStatus === 'belum_bayar' ? 'selected' : ''}>Belum Bayar</option>
            <option value="menunggu_verifikasi" ${state.tagihanStatus === 'menunggu_verifikasi' ? 'selected' : ''}>Menunggu Verifikasi</option>
            <option value="lunas" ${state.tagihanStatus === 'lunas' ? 'selected' : ''}>Lunas</option>
          </select>
        </div>
        <div class="lg:col-span-2 flex gap-gutter-xs">
          <button type="submit" class="flex-1 min-h-[42px] px-gutter-md rounded-md bg-light-primary hover:bg-light-primary-container text-light-on-primary font-headline text-body-md">Terapkan</button>
        </div>
      </form>

      ${rows.length === 0
        ? `<div class="py-section text-center flex flex-col items-center gap-gutter-sm border-t border-light-outline-variant">
            <span class="material-symbols-outlined text-[40px] text-light-outline">table_rows</span>
            <p class="font-headline text-headline-md text-light-on-surface">Belum ada data tagihan yang cocok</p>
            <p class="font-body text-body-md text-light-on-surface-variant">Unggah file CSV, klik Sinkronkan Sheet UPTD, atau ubah filter pencarian.</p>
          </div>`
        : `<div class="overflow-x-auto border-t border-light-outline-variant pt-gutter-md">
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
                ${rows
                  .map((r) => {
                    const b = badgeMeta(r.status);
                    return `<tr class="hover:bg-light-surface-container-low/60">
                      <td class="py-3 pr-4"><div class="font-headline">${esc(r.nama)}</div><div class="text-label-sm text-light-on-surface-variant">${esc(r.komoditas)}</div></td>
                      <td class="py-3 pr-4"><span class="font-mono font-semibold text-light-primary">${esc(r.nomor_lapak)}</span><div class="text-label-sm text-light-on-surface-variant">${esc(r.blok)}</div></td>
                      <td class="py-3 pr-4 font-mono text-label-sm tabular-nums">${esc(r.nomor_hp)}</td>
                      <td class="py-3 pr-4">${r.telegram_chat_id ? `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-success-container text-on-success-container text-label-sm"><span class="material-symbols-outlined text-[14px]">check_circle</span>Terhubung</span>${r.status_stop_pengingat ? `<div class="text-label-sm text-light-on-surface-variant mt-0.5">Pengingat: STOP</div>` : ''}` : `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-light-surface-container text-light-on-surface-variant text-label-sm">Belum Tautkan HP</span>`}</td>
                      <td class="py-3 pr-4"><div class="font-mono font-semibold tabular-nums">${rupiah(r.nominal)}</div><div class="font-mono text-label-sm text-light-on-surface-variant">Tempo: ${formatTempo(r.jatuh_tempo)}</div></td>
                      <td class="py-3 pr-4"><span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full ${b.cls} text-label-sm"><span class="material-symbols-outlined text-[14px]">${b.icon}</span>${b.label}${r.status === 'lunas' && r.metode_bayar === 'tunai' ? ' (Tunai)' : ''}</span></td>
                      <td class="py-3 text-right">
                        <div class="inline-flex items-center justify-end gap-gutter-xs">
                          ${r.status !== 'lunas' ? `<button type="button" data-act="mark-tunai" data-id="${r.id}" class="min-h-[34px] px-2.5 rounded-md bg-success-container text-on-success-container hover:opacity-90 font-label text-label-sm">Lunas Tunai</button>` : ''}
                          <button type="button" data-act="mock-toast" data-msg="Mode edit cepat tagihan ${r.nomor_lapak} aktif di versi lengkap." class="min-h-[34px] px-2.5 rounded-md border border-light-outline-variant bg-light-surface-container-lowest hover:bg-light-surface-container font-label text-label-sm">Edit</button>
                          <button type="button" data-act="delete-tagihan" data-id="${r.id}" class="min-h-[34px] px-2.5 rounded-md border border-light-outline-variant bg-light-surface-container-lowest hover:bg-light-error-container text-light-error font-label text-label-sm">Hapus</button>
                        </div>
                      </td>
                    </tr>`;
                  })
                  .join('')}
              </tbody>
            </table>
          </div>`}
    </section>
  </main>`;

  return renderAdminShell('tagihan', main);
}

// ======================= SCREEN 4: ESKALASI & FAQ (PDF PAGE 3 BOTTOM) =======================
function renderEskalasiFaq() {
  const eCount = eskalasiCount();
  const list = state.eskalasi.filter((e) => state.faqShowAll || e.status_jawaban === 'eskalasi');

  const main = `<main class="flex-1 p-gutter-lg lg:p-gutter-xl flex flex-col gap-gutter-xl">
    <header class="flex flex-col md:flex-row md:items-center justify-between gap-gutter-md">
      <div>
        <h1 class="font-headline text-headline-lg text-light-on-surface">Log Eskalasi &amp; Katalog Dokumen FAQ</h1>
        <p class="font-body text-body-md text-light-on-surface-variant">Tinjau pertanyaan pedagang yang belum terjawab bot lalu ubah menjadi dokumen FAQ resmi Pasar Sleman Unit 2.</p>
      </div>
      <div class="inline-flex rounded-md border border-light-outline-variant bg-light-surface-container-lowest p-1">
        <button type="button" data-act="faq-tab" data-val="eskalasi" class="min-h-[40px] px-gutter-lg rounded-sm font-headline text-body-md inline-flex items-center gap-gutter-xs ${state.faqTab === 'eskalasi' ? 'bg-light-primary text-light-on-primary' : 'text-light-on-surface hover:bg-light-surface-container-low'}">
          <span>Pertanyaan Eskalasi</span>
          <span class="px-2 py-0.5 rounded-full font-mono text-label-sm ${state.faqTab === 'eskalasi' ? 'bg-light-primary-container text-light-on-primary' : 'bg-light-error-container text-light-on-error-container'}">${eCount}</span>
        </button>
        <button type="button" data-act="faq-tab" data-val="faq" class="min-h-[40px] px-gutter-lg rounded-sm font-headline text-body-md inline-flex items-center gap-gutter-xs ${state.faqTab === 'faq' ? 'bg-light-primary text-light-on-primary' : 'text-light-on-surface hover:bg-light-surface-container-low'}">
          <span>Katalog Dokumen FAQ</span>
          <span class="px-2 py-0.5 rounded-full font-mono text-label-sm ${state.faqTab === 'faq' ? 'bg-light-primary-container text-light-on-primary' : 'bg-light-surface-container text-light-on-surface-variant'}">${state.faqs.length}</span>
        </button>
      </div>
    </header>

    ${state.faqTab === 'eskalasi'
      ? `<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-lg">
          <div class="flex flex-wrap items-center justify-between gap-gutter-md border-b border-light-outline-variant pb-gutter-md">
            <h2 class="font-headline text-headline-md text-light-on-surface">Daftar Pertanyaan Belum Terjawab Bot</h2>
            <div class="flex items-center gap-gutter-sm">
              <button type="button" data-act="faq-show" data-val="pending" class="px-gutter-md py-1.5 rounded-full text-label-sm border ${!state.faqShowAll ? 'bg-light-primary text-light-on-primary border-light-primary' : 'bg-light-surface-container-low border-light-outline-variant'}">Perlu Tinjauan (${eCount})</button>
              <button type="button" data-act="faq-show" data-val="all" class="px-gutter-md py-1.5 rounded-full text-label-sm border ${state.faqShowAll ? 'bg-light-primary text-light-on-primary border-light-primary' : 'bg-light-surface-container-low border-light-outline-variant'}">Semua Riwayat</button>
            </div>
          </div>
          <div class="flex flex-col gap-gutter-md">
            ${list
              .map((item) => {
                const b = badgeMeta(item.status_jawaban);
                return `<article class="border border-light-outline-variant rounded-md p-gutter-lg bg-light-surface-container-low/50 flex flex-col lg:flex-row lg:items-center justify-between gap-gutter-lg">
                  <div class="flex flex-col gap-gutter-xs flex-1">
                    <div class="flex flex-wrap items-center gap-gutter-sm">
                      <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full ${b.cls} text-label-sm"><span class="material-symbols-outlined text-[14px]">${b.icon}</span>${b.label}</span>
                      <span class="font-headline text-body-md">${esc(item.pedagang_nama)} <span class="font-mono text-light-primary">• Lapak ${esc(item.nomor_lapak)}</span></span>
                      <span class="font-mono text-label-sm text-light-on-surface-variant">${esc(item.timestamp)}</span>
                    </div>
                    <p class="font-body text-body-lg bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-md mt-1">"${esc(item.isi_pesan)}"</p>
                  </div>
                  ${item.status_jawaban === 'eskalasi'
                    ? `<div class="flex flex-wrap lg:flex-col gap-gutter-sm shrink-0">
                        <button type="button" data-act="resolve-eskalasi" data-id="${item.id}" class="min-h-[42px] px-gutter-lg rounded-md bg-light-primary hover:bg-light-primary-container text-light-on-primary font-headline text-body-md inline-flex items-center justify-center gap-gutter-xs"><span class="material-symbols-outlined text-[18px]">library_add</span><span>Jawab &amp; Jadikan FAQ</span></button>
                        <button type="button" data-act="resolve-eskalasi" data-id="${item.id}" class="min-h-[42px] px-gutter-lg rounded-md border border-light-outline-variant bg-light-surface-container-lowest hover:bg-light-surface-container font-headline text-body-md inline-flex items-center justify-center gap-gutter-xs"><span class="material-symbols-outlined text-[18px] text-success">done</span><span>Tandai Selesai Ditinjau</span></button>
                        <button type="button" data-act="extract-json" data-id="${item.id}" class="min-h-[42px] px-gutter-lg rounded-md bg-info text-on-info hover:opacity-90 font-headline text-body-md inline-flex items-center justify-center gap-gutter-xs"><span class="material-symbols-outlined text-[18px]">data_object</span><span>Ekstrak JSON AI</span></button>
                      </div>`
                    : `<span class="text-label-sm text-on-success-container font-headline">Selesai ditinjau</span>`}
                </article>`;
              })
              .join('')}
          </div>
        </section>`
      : `<div role="note" class="p-gutter-lg rounded-md bg-info-container text-on-info-container border border-info/30 flex items-start gap-gutter-md">
          <span class="material-symbols-outlined text-[24px] shrink-0 mt-0.5">shield_lock</span>
          <div><p class="font-headline text-body-md">Audit Keamanan Basis Pengetahuan Telegram Bot</p><p class="font-body text-body-md mt-0.5">Hanya dokumen berstatus <strong>Publik</strong> atau <strong>Pedagang</strong> yang diindeks oleh bot.</p></div>
        </div>
        <section class="grid grid-cols-1 md:grid-cols-2 gap-gutter-md">
          ${state.faqs
            .map(
              (f) => `<article class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-lg flex flex-col gap-gutter-sm">
                <div class="flex items-start justify-between gap-2"><h3 class="font-headline text-headline-md">${esc(f.judul)}</h3><span class="px-2.5 py-0.5 rounded-full text-label-sm shrink-0 ${f.status_akses === 'publik' ? 'bg-success-container text-on-success-container' : 'bg-info-container text-on-info-container'}">${f.status_akses === 'publik' ? 'Publik' : 'Pedagang'}</span></div>
                <p class="font-mono text-label-sm text-light-on-surface-variant">${esc(f.kategori)} • ${esc(f.versi)} • ${esc(f.tanggal_berlaku)}</p>
                <p class="font-body text-body-md bg-light-surface-container-low border border-light-outline-variant rounded-md p-gutter-md">${esc(f.isi_chunk)}</p>
                <div class="bg-info-container/70 text-on-info-container rounded-sm px-gutter-md py-1.5 text-label-sm flex items-center gap-1.5"><span class="material-symbols-outlined text-[16px]">verified</span><span>Sumber: ${esc(f.sumber)}</span></div>
              </article>`
            )
            .join('')}
        </section>`}

    ${state.jsonModalOpen ? `<div role="dialog" aria-modal="true" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-gutter-lg">
      <div class="w-full max-w-[560px] bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-xl flex flex-col gap-gutter-md">
        <div class="flex items-center justify-between"><h3 class="font-headline text-headline-md">Hasil Ekstraksi JSON Terstruktur (AI)</h3><button type="button" data-act="close-json" class="min-w-[36px] min-h-[36px] rounded-full hover:bg-light-surface-container"><span class="material-symbols-outlined text-[20px]">close</span></button></div>
        <pre class="bg-light-surface-container-low border border-light-outline-variant rounded-md p-gutter-md font-mono text-label-sm overflow-x-auto max-h-[380px]">${esc(state.jsonModalText)}</pre>
      </div>
    </div>` : ''}
  </main>`;

  return renderAdminShell('eskalasi_faq', main);
}

// ======================= SCREEN 5: SIMULASI BOT PEDAGANG (PDF PAGES 4 & 5) =======================
function renderBot() {
  const chats = state.botChats[state.botPersona] || state.botChats.sri;
  const sub =
    state.botPersona === 'budi'
      ? 'Pak Budi • Lapak A-08 & B-03'
      : state.botPersona === 'warti'
        ? '@PasarSlemanBot • Belum terhubung'
        : 'Bu Sri • Lapak A-14';

  const bubbles = chats
    .map((m) => {
      if (m.arah === 'masuk') {
        return `<article class="max-w-[82%] self-end bg-light-primary text-light-on-primary rounded-lg px-gutter-lg py-gutter-md flex flex-col gap-gutter-xs">
          <p class="font-body text-body-lg text-pretty">${m.html}</p>
          <div class="flex items-center justify-end gap-gutter-xs text-light-on-primary/80">
            <span class="font-mono text-label-sm tabular-nums">${m.jam}</span>
            <span class="material-symbols-outlined text-[16px]">done_all</span>
          </div>
        </article>`;
      }
      const inline =
        m.intent === 'pengingat_h3' || m.intent === 'info_tagihan'
          ? `<div class="grid grid-cols-2 gap-gutter-xs">
              <a href="${TELEGRAM_BOT_URL}?start=jadwal_iuran" target="_blank" rel="noopener noreferrer" class="min-h-[44px] px-gutter-md py-gutter-sm rounded-md bg-light-primary text-light-on-primary font-headline text-label-lg inline-flex items-center justify-center gap-gutter-xs hover:bg-light-primary-container">
                <span class="material-symbols-outlined text-[18px]">photo_camera</span><span>Kirim Bukti</span>
              </a>
              <a href="${TELEGRAM_BOT_URL}?start=info_lain" target="_blank" rel="noopener noreferrer" class="min-h-[44px] px-gutter-md py-gutter-sm rounded-md bg-light-surface-container-lowest text-light-on-surface-variant border border-light-outline-variant font-body text-body-md inline-flex items-center justify-center gap-gutter-xs hover:bg-light-surface-container-low">
                <span class="material-symbols-outlined text-[18px]">notifications_off</span><span>Hentikan</span>
              </a>
            </div>`
          : '';
      return `<div class="max-w-[88%] self-start flex flex-col gap-gutter-xs">
        <article class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md">
          <div class="font-body text-body-lg text-light-on-surface text-pretty leading-relaxed">${m.html}</div>
          ${m.sumber ? `<div class="bg-info-container text-on-info-container rounded-md px-gutter-md py-gutter-sm flex items-center gap-gutter-sm"><span class="material-symbols-outlined text-[18px] shrink-0">verified</span><span class="font-body text-body-md">Sumber: ${esc(m.sumber)}</span></div>` : ''}
          <div class="flex justify-end"><span class="font-mono text-label-sm text-light-on-surface-variant tabular-nums">${m.jam}</span></div>
        </article>
        ${inline}
      </div>`;
    })
    .join('');

  return `<div class="min-h-screen bg-light-surface">
    <div class="bg-light-surface-container-lowest border-b border-light-outline-variant px-gutter-lg py-gutter-sm">
      <div class="max-w-[960px] mx-auto flex flex-wrap items-center justify-between gap-gutter-sm">
        <div class="flex flex-wrap items-center gap-gutter-sm">
          <span class="font-headline text-label-sm text-light-on-surface-variant">Sesi Pedagang:</span>
          <select data-change="bot-persona" class="min-h-[36px] px-gutter-md py-1 rounded-md border border-light-outline-variant bg-light-surface-container-low font-body text-body-md">
            <option value="sri" ${state.botPersona === 'sri' ? 'selected' : ''}>Bu Sri • Lapak A-14 (Terhubung)</option>
            <option value="budi" ${state.botPersona === 'budi' ? 'selected' : ''}>Pak Budi • A-08 &amp; B-03 (Multi-Lapak)</option>
            <option value="warti" ${state.botPersona === 'warti' ? 'selected' : ''}>Bu Warti / Tamu (Belum Terhubung)</option>
          </select>
        </div>
        <div class="flex items-center gap-gutter-sm">
          <a href="${TELEGRAM_BOT_URL}?start=info_lain" target="_blank" rel="noopener noreferrer" class="min-h-[36px] px-gutter-md rounded-md bg-info text-on-info hover:opacity-90 font-headline text-label-sm inline-flex items-center gap-1">
            <span class="material-symbols-outlined text-[16px]">photo_camera</span><span>Cek Komoditas (AI Vision)</span>
          </a>
          <button type="button" data-nav="verifikasi" class="min-h-[36px] px-gutter-md rounded-md border border-light-outline-variant bg-light-surface-container-low hover:bg-light-surface-container text-light-primary font-headline text-label-sm inline-flex items-center gap-1">
            <span class="material-symbols-outlined text-[16px]">dashboard</span><span>Buka Dashboard Admin</span>
          </button>
        </div>
      </div>
    </div>

    <div class="min-h-[calc(100vh-54px)] max-w-[430px] mx-auto bg-light-surface flex flex-col border-x border-light-outline-variant">
      <header class="shrink-0 bg-light-primary text-light-on-primary px-gutter-lg py-gutter-md flex items-center justify-between gap-gutter-md">
        <div class="flex items-center gap-gutter-md min-w-0">
          <div class="w-10 h-10 rounded-full bg-light-primary-container border border-light-on-primary/20 flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[22px]">smart_toy</span>
          </div>
          <div class="min-w-0">
            <div class="flex items-center gap-1"><h1 class="font-headline text-headline-md truncate">Asisten Pasar Sleman</h1><span class="material-symbols-outlined text-[18px]" style="font-variation-settings:'FILL' 1;">verified</span></div>
            <p class="font-mono text-label-sm text-light-on-primary/90 truncate">${esc(sub)}</p>
          </div>
        </div>
        <div class="flex items-center gap-1">
          <a href="${TELEGRAM_BOT_URL}" target="_blank" rel="noopener noreferrer" class="min-w-[40px] min-h-[40px] px-2 inline-flex items-center justify-center rounded-full hover:bg-light-primary-container font-mono text-label-sm">/start</a>
          <a href="${TELEGRAM_BOT_URL}" target="_blank" rel="noopener noreferrer" class="min-w-[40px] min-h-[40px] inline-flex items-center justify-center rounded-full hover:bg-light-primary-container" aria-label="Buka Bot Telegram"><span class="material-symbols-outlined text-[22px]">refresh</span></a>
        </div>
      </header>

      <main id="bot-feed" class="flex-1 px-gutter-lg py-gutter-lg flex flex-col gap-gutter-md overflow-y-auto sleman-scroll max-h-[600px]">
        <div class="flex justify-center"><span class="px-gutter-md py-gutter-xs rounded-full bg-light-surface-container text-light-on-surface-variant font-label text-label-sm">Riwayat Resmi • Pasar Sleman Unit 2</span></div>
        ${bubbles}
      </main>

      <footer class="shrink-0 bg-light-surface border-t border-light-outline-variant px-gutter-lg py-gutter-md flex flex-col gap-gutter-md">
        <form data-form="bot-chat" class="flex items-center gap-gutter-sm">
          <a href="${TELEGRAM_BOT_URL}?start=jadwal_iuran" target="_blank" rel="noopener noreferrer" class="min-w-[48px] min-h-[48px] shrink-0 inline-flex items-center justify-center rounded-full bg-light-surface-container-low text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container"><span class="material-symbols-outlined text-[22px]">photo_camera</span></a>
          <input name="pesan" type="text" placeholder="Tulis pertanyaan aturan pasar..." autocomplete="off" class="flex-1 min-h-[48px] px-gutter-lg py-gutter-sm rounded-full bg-light-surface-container-lowest border border-light-outline-variant font-body text-body-lg focus:border-light-primary focus:ring-1 focus:ring-light-primary">
          <button type="submit" class="min-w-[48px] min-h-[48px] shrink-0 inline-flex items-center justify-center rounded-full bg-light-primary text-light-on-primary hover:bg-light-primary-container"><span class="material-symbols-outlined text-[22px]">send</span></button>
        </form>
        <div class="grid grid-cols-2 gap-gutter-sm pt-gutter-xs border-t border-light-outline-variant">
          <a href="${TELEGRAM_BOT_URL}?start=jadwal_iuran" target="_blank" rel="noopener noreferrer" class="min-h-[44px] px-gutter-md py-gutter-sm rounded-md bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant font-headline text-label-lg inline-flex items-center justify-center gap-gutter-xs hover:bg-light-surface-container-low"><span class="material-symbols-outlined text-[18px] text-light-primary">receipt_long</span><span>Cek Tagihan</span></a>
          <a href="${TELEGRAM_BOT_URL}?start=jadwal_iuran" target="_blank" rel="noopener noreferrer" class="min-h-[44px] px-gutter-md py-gutter-sm rounded-md bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant font-headline text-label-lg inline-flex items-center justify-center gap-gutter-xs hover:bg-light-surface-container-low"><span class="material-symbols-outlined text-[18px] text-light-primary">upload_file</span><span>Kirim Bukti</span></a>
          <a href="${TELEGRAM_BOT_URL}?start=jam_buka" target="_blank" rel="noopener noreferrer" class="min-h-[44px] px-gutter-md py-gutter-sm rounded-md bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant font-headline text-label-lg inline-flex items-center justify-center gap-gutter-xs hover:bg-light-surface-container-low"><span class="material-symbols-outlined text-[18px] text-info">menu_book</span><span>Aturan Pasar</span></a>
          <a href="${TELEGRAM_BOT_URL}?start=info_lain" target="_blank" rel="noopener noreferrer" class="min-h-[44px] px-gutter-md py-gutter-sm rounded-md bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant font-headline text-label-lg inline-flex items-center justify-center gap-gutter-xs hover:bg-light-surface-container-low"><span class="material-symbols-outlined text-[18px] text-light-secondary">support_agent</span><span>Pengurus</span></a>
        </div>
      </footer>
    </div>
  </div>`;
}

// ======================= RENDER ROUTER =======================
function render() {
  if (state.route === 'bot') root.innerHTML = renderBot();
  else if (!state.admin || state.route === 'login') root.innerHTML = renderLogin();
  else if (state.route === 'tagihan') root.innerHTML = renderTagihan();
  else if (state.route === 'eskalasi_faq') root.innerHTML = renderEskalasiFaq();
  else root.innerHTML = renderVerifikasi();

  const bf = document.getElementById('bot-feed');
  if (bf) bf.scrollTop = bf.scrollHeight;
}

// ======================= EVENTS =======================
root.addEventListener('click', (e) => {
  const navEl = e.target.closest('[data-nav]');
  if (navEl) {
    e.preventDefault();
    const target = navEl.getAttribute('data-nav');
    if (target !== 'bot' && !state.admin) state.admin = MOCK_ADMINS[0];
    go(target);
    return;
  }

  const actEl = e.target.closest('[data-act]');
  if (!actEl) return;
  const act = actEl.getAttribute('data-act');
  const id = Number(actEl.getAttribute('data-id') || 0);
  const val = actEl.getAttribute('data-val') || '';

  if (act === 'clear-flash') { state.flash = null; render(); }
  else if (act === 'fill-dedi') {
    document.getElementById('login-email').value = 'dedi@pasarsleman.id';
    document.getElementById('login-password').value = 'password123';
  } else if (act === 'fill-rina') {
    document.getElementById('login-email').value = 'rina@uptdsleman.go.id';
    document.getElementById('login-password').value = 'password123';
  } else if (act === 'logout') {
    state.admin = null;
    setFlash('success', 'Anda telah keluar dari Dashboard Admin.');
    go('login');
  } else if (act === 'set-blok') {
    state.blokFilter = val;
    state.selectedBuktiId = null;
    render();
  } else if (act === 'select-bukti') {
    state.selectedBuktiId = id;
    state.zoom = 1;
    state.rotation = 0;
    state.aiReceiptText = '';
    render();
  } else if (act === 'zoom-in') { state.zoom = Math.min(2.5, +(state.zoom + 0.25).toFixed(2)); render(); }
  else if (act === 'zoom-out') { state.zoom = Math.max(0.5, +(state.zoom - 0.25).toFixed(2)); render(); }
  else if (act === 'zoom-reset') { state.zoom = 1; state.rotation = 0; render(); }
  else if (act === 'rotate') { state.rotation = (state.rotation + 90) % 360; render(); }
  else if (act === 'ai-receipt') {
    const b = state.bukti.find((x) => x.id === state.selectedBuktiId);
    state.aiReceiptText = b?.ai_note || 'Analisis selesai: periksa kecocokan nominal sebelum menyetujui.';
    render();
  } else if (act === 'approve-bukti') {
    const b = state.bukti.find((x) => x.id === id);
    if (b) {
      b.status = 'disetujui';
      const t = state.tagihan.find((x) => x.id === b.tagihan_id);
      if (t) { t.status = 'lunas'; t.metode_bayar = 'transfer'; }
      setFlash('success', `${b.kode_referensi} (${t?.nomor_lapak}) disetujui lunas. Notifikasi terkirim ke Telegram pedagang.`);
    }
    state.aiReceiptText = '';
    render();
  } else if (act === 'open-reject') { state.rejectModalOpen = true; state.rejectReason = ''; render(); }
  else if (act === 'close-reject') { state.rejectModalOpen = false; render(); }
  else if (act === 'reason-chip') {
    state.rejectReason = val;
    const ta = document.getElementById('reject-reason-input');
    if (ta) ta.value = val;
  } else if (act === 'confirm-reject') {
    const ta = document.getElementById('reject-reason-input');
    const reason = (ta?.value || state.rejectReason || '').trim();
    if (!reason) { setFlash('error', 'Alasan penolakan wajib diisi.'); render(); return; }
    const b = state.bukti.find((x) => x.id === id);
    if (b) {
      b.status = 'ditolak';
      b.catatan = reason;
      const t = state.tagihan.find((x) => x.id === b.tagihan_id);
      if (t) t.status = 'ditolak';
      setFlash('warning', `Bukti ${b.kode_referensi} ditolak. Alasan: ${reason}`);
    }
    state.rejectModalOpen = false;
    state.aiReceiptText = '';
    render();
  } else if (act === 'mark-tunai') {
    const t = state.tagihan.find((x) => x.id === id);
    if (t) { t.status = 'lunas'; t.metode_bayar = 'tunai'; setFlash('success', `Lapak ${t.nomor_lapak} (${t.nama}) ditandai Lunas (Tunai).`); }
    render();
  } else if (act === 'delete-tagihan') {
    state.tagihan = state.tagihan.filter((x) => x.id !== id);
    setFlash('success', 'Tagihan berhasil dihapus (data lokal).');
    render();
  } else if (act === 'sync-sheet') {
    setFlash('success', `Sinkronisasi Google Sheets periode ${formatPeriode(state.periode)} selesai (0 error).`);
    render();
  } else if (act === 'trigger-reminder') {
    setFlash('success', 'Pengingat H-3 berhasil dikirim ke Telegram pedagang aktif (kecuali yang memilih STOP).');
    render();
  } else if (act === 'ai-summary') {
    const list = state.tagihan.filter((t) => t.periode === state.periode);
    const lunas = list.filter((t) => t.status === 'lunas').length;
    const wait = list.filter((t) => t.status === 'menunggu_verifikasi').length;
    const belum = list.filter((t) => t.status === 'belum_bayar').length;
    state.aiSummaryText = `Ringkasan Eksekutif (${formatPeriode(state.periode)}):\n• Total ${list.length} tagihan aktif (${lunas} lunas, ${wait} menunggu verifikasi, ${belum} belum bayar).\n\nRekomendasi Tindak Lanjut:\n1. Prioritaskan pemeriksaan BB-042 (selisih Rp 20.000) dan BB-043/BB-044 (duplikat hash).\n2. Kirim pengingat H-3 kepada 4 pedagang belum bayar di Blok A & B.\n3. Bantu Bu Warti (A-19) menautkan nomor HP ke bot Telegram.`;
    render();
  } else if (act === 'close-summary') { state.aiSummaryText = ''; render(); }
  else if (act === 'faq-tab') { state.faqTab = val; render(); }
  else if (act === 'faq-show') { state.faqShowAll = val === 'all'; render(); }
  else if (act === 'resolve-eskalasi') {
    const item = state.eskalasi.find((x) => x.id === id);
    if (item) { item.status_jawaban = 'selesai'; item.admin_nama = state.admin?.nama || 'Pak Dedi'; setFlash('success', 'Pertanyaan eskalasi ditandai selesai ditinjau.'); }
    render();
  } else if (act === 'extract-json') {
    const item = state.eskalasi.find((x) => x.id === id);
    state.jsonModalText = JSON.stringify(
      {
        nama_pedagang: item?.pedagang_nama || '',
        nomor_lapak: item?.nomor_lapak || '',
        blok: item?.blok || '',
        kategori_laporan: /iuran|renovasi/i.test(item?.isi_pesan || '') ? 'iuran' : 'informasi_umum',
        nominal_terkait: 0,
        tingkat_urgensi: 'sedang',
        ringkasan: item?.isi_pesan || '',
        tindak_lanjut: ['Tinjau pertanyaan oleh Pengurus Paguyuban/UPTD', 'Tambahkan ke katalog FAQ resmi bila relevan'],
      },
      null,
      2
    );
    state.jsonModalOpen = true;
    render();
  } else if (act === 'close-json') { state.jsonModalOpen = false; render(); }
  else if (act === 'bot-stop') {
    state.botChats[state.botPersona].push({ arah: 'masuk', html: 'Hentikan Pengingat', jam: '13.45' }, { arah: 'keluar', html: 'Pengingat otomatis telah dihentikan. Anda tetap bisa cek tagihan lewat tombol <strong>Cek Tagihan</strong>.', jam: '13.45' });
    render();
  } else if (act === 'bot-refresh') { render(); }
  else if (act === 'mock-toast' || act === 'open-add-tagihan') {
    setFlash('info', actEl.getAttribute('data-msg') || 'Gunakan fitur ini di versi PHP/MySQL localhost untuk menyimpan permanen ke database.');
    render();
  }
});

root.addEventListener('change', (e) => {
  const el = e.target;
  if (el.getAttribute('data-change') === 'periode') {
    state.periode = el.value;
    state.selectedBuktiId = null;
    state.aiSummaryText = '';
    render();
  } else if (el.getAttribute('data-change') === 'bot-persona') {
    state.botPersona = el.value;
    render();
  }
});

root.addEventListener('submit', (e) => {
  e.preventDefault();
  const kind = e.target.getAttribute('data-form');
  const fd = new FormData(e.target);

  if (kind === 'login') {
    const email = String(fd.get('email') || '').trim();
    const password = String(fd.get('password') || '');
    const found = MOCK_ADMINS.find((a) => a.email === email && a.password === password);
    if (!found) { setFlash('error', 'Email atau kata sandi salah. Gunakan akun demo yang tersedia.'); render(); return; }
    state.admin = found;
    setFlash('success', `Selamat datang, ${found.nama} (${found.peran}).`);
    go('verifikasi');
  } else if (kind === 'filter-tagihan') {
    state.tagihanSearch = String(fd.get('q') || '').trim();
    state.tagihanBlok = String(fd.get('blok') || '');
    state.tagihanStatus = String(fd.get('status') || '');
    render();
  } else if (kind === 'bot-chat') {
    const pesan = String(fd.get('pesan') || '').trim();
    const lower = pesan.toLowerCase();
    const ctx = /jam|buka|tutup|gerbang|bongkar/.test(lower)
      ? 'jam_buka'
      : /jadwal|libur|shift|pindah/.test(lower)
        ? 'perubahan_jadwal'
        : /iuran|bayar|tagihan|rekening|transfer|tempo/.test(lower)
          ? 'jadwal_iuran'
          : 'info_lain';
    window.open(`${TELEGRAM_BOT_URL}?start=${ctx}`, '_blank', 'noopener,noreferrer');
    if (pesan) {
      state.botChats[state.botPersona].push(
        { arah: 'masuk', html: esc(pesan), jam: new Date().toTimeString().slice(0, 5).replace(':', '.') },
        { arah: 'keluar', html: `Membuka percakapan resmi di <a href="${TELEGRAM_BOT_URL}?start=${ctx}" target="_blank" rel="noopener noreferrer" class="underline text-light-primary font-semibold">@AsistenPasarSleman_bot ↗</a>`, jam: new Date().toTimeString().slice(0, 5).replace(':', '.') }
      );
      render();
    }
  }
});

window.addEventListener('hashchange', () => {
  const h = location.hash.slice(1);
  if (['login', 'verifikasi', 'tagihan', 'eskalasi_faq', 'bot'].includes(h)) {
    state.route = h;
    render();
  }
});

render();
