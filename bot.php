<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

// Pastikan database siap
$pdo = get_db();

if (empty($_SESSION['sim_chat_id'])) {
    $_SESSION['sim_chat_id'] = 'tg_1001';
}

$pageTitle = 'Simulasi Chat Telegram Bot Pedagang';
require __DIR__ . '/views/components/head.php';
?>

<!-- Bar Alat Simulator untuk Pengujian Lokal (Desktop & Mobile) -->
<div class="bg-light-surface-container-lowest border-b border-light-outline-variant px-gutter-lg py-gutter-sm">
  <div class="max-w-[960px] mx-auto flex flex-wrap items-center justify-between gap-gutter-sm">
    <div class="flex flex-wrap items-center gap-gutter-sm">
      <span class="font-headline text-label-sm text-light-on-surface-variant">Sesi Pedagang:</span>
      <select id="persona-select" aria-label="Pilih sesi pedagang simulasi"
              class="min-h-[36px] px-gutter-md py-1 rounded-md border border-light-outline-variant bg-light-surface-container-low font-body text-body-md text-light-on-surface">
        <option value="tg_1001">Bu Sri • Lapak A-14 (Terhubung)</option>
        <option value="tg_1002">Pak Budi • A-08 &amp; B-03 (Multi-Lapak)</option>
        <option value="tg_demo_unlinked">Bu Warti / Tamu (Belum Terhubung — Uji Bagikan HP)</option>
      </select>
    </div>

    <div class="flex items-center gap-gutter-sm">
      <button type="button" id="ai-komoditas-btn"
              class="min-h-[36px] px-gutter-md rounded-md bg-info text-on-info hover:opacity-90 font-headline text-label-sm inline-flex items-center gap-1">
        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">photo_camera</span>
        <span>Cek Komoditas (AI Vision)</span>
      </button>
      <a href="<?= e(base_url('verifikasi.php')) ?>"
         class="min-h-[36px] px-gutter-md rounded-md border border-light-outline-variant bg-light-surface-container-low hover:bg-light-surface-container text-light-primary font-headline text-label-sm inline-flex items-center gap-1">
        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">dashboard</span>
        <span>Buka Dashboard Admin</span>
      </a>
    </div>
  </div>
</div>

<!-- Bingkai Mobile Telegram Bot (Sesuai Stitch S1: max-w-[430px]) -->
<div class="min-h-[calc(100vh-54px)] max-w-[430px] mx-auto bg-light-surface flex flex-col border-x border-light-outline-variant">

  <!-- Header Telegram Bot Resmi -->
  <header class="relative z-20 shrink-0 bg-light-primary text-light-on-primary px-gutter-lg py-gutter-md flex items-center justify-between gap-gutter-md">
    <div class="flex items-center gap-gutter-md min-w-0">
      <div class="w-10 h-10 rounded-full bg-light-primary-container border border-light-on-primary/20 flex items-center justify-center shrink-0">
        <span class="material-symbols-outlined text-[22px] text-light-on-primary" aria-hidden="true">smart_toy</span>
      </div>
      <div class="min-w-0">
        <div class="flex items-center gap-gutter-xs">
          <h1 class="font-headline text-headline-md text-light-on-primary truncate">Asisten Pasar Sleman</h1>
          <span class="material-symbols-outlined text-[18px] text-light-on-primary shrink-0" style="font-variation-settings: 'FILL' 1;" title="Bot Resmi Terverifikasi" aria-label="Bot Resmi Terverifikasi">verified</span>
        </div>
        <p id="bot-subtitle" class="font-mono text-label-sm text-light-on-primary/90 truncate">@PasarSlemanBot • bot</p>
      </div>
    </div>

    <div class="flex items-center gap-1">
      <button type="button" id="start-cmd-btn" title="Kirim /start" aria-label="Kirim perintah start"
              class="min-w-[40px] min-h-[40px] px-2 inline-flex items-center justify-center rounded-full hover:bg-light-primary-container font-mono text-label-sm">
        /start
      </button>
      <button type="button" id="refresh-chat-btn" aria-label="Muat ulang pesan" title="Sinkronkan pesan terbaru"
              class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-full hover:bg-light-primary-container focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-on-primary transition-colors">
        <span class="material-symbols-outlined text-[22px]" aria-hidden="true">refresh</span>
      </button>
    </div>
  </header>

  <!-- Area Percakapan Telegram (Diisi Dinamis dari MySQL) -->
  <main id="chat-feed" aria-live="polite" class="flex-1 px-gutter-lg py-gutter-lg flex flex-col gap-gutter-md overflow-y-auto sleman-scroll max-h-[620px]">
    <div class="flex justify-center">
      <span class="px-gutter-md py-gutter-xs rounded-full bg-light-surface-container text-light-on-surface-variant font-label text-label-sm">
        Memuat percakapan...
      </span>
    </div>
  </main>

  <!-- Input File Tersembunyi untuk Upload Bukti Bayar & Foto Komoditas (AI Vision) -->
  <input type="file" id="receipt-file-input" accept="image/jpeg,image/png,.jpg,.jpeg,.png,.pdf" class="hidden">
  <input type="file" id="komoditas-file-input" accept="image/jpeg,image/png,.jpg,.jpeg,.png" class="hidden">

  <!-- Dock Bawah Telegram -->
  <footer class="relative z-20 shrink-0 bg-light-surface border-t border-light-outline-variant px-gutter-lg py-gutter-md flex flex-col gap-gutter-md">

    <!-- Panel Bagikan Kontak (Muncul jika akun belum terverifikasi) -->
    <div id="onboarding-dock" class="hidden flex flex-col gap-gutter-sm bg-light-surface-container-low border border-light-outline-variant rounded-md p-gutter-md">
      <p class="font-body text-body-md text-light-on-surface">Hubungkan nomor HP terdaftar untuk melihat tagihan Anda:</p>
      <button type="button" id="open-contact-sheet-btn"
              class="w-full min-h-[48px] px-gutter-lg rounded-md bg-light-primary hover:bg-light-primary-container text-light-on-primary font-headline text-label-lg inline-flex items-center justify-center gap-gutter-sm">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">contact_phone</span>
        <span>Bagikan Nomor HP Saya</span>
      </button>
    </div>

    <!-- Bar Ketik Pesan Telegram -->
    <form id="chat-form" class="flex items-center gap-gutter-sm">
      <button type="button" id="upload-photo-btn" aria-label="Lampirkan foto bukti bayar"
              class="min-w-[48px] min-h-[48px] shrink-0 inline-flex items-center justify-center rounded-full bg-light-surface-container-low text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container transition-colors">
        <span class="material-symbols-outlined text-[22px]" aria-hidden="true">photo_camera</span>
      </button>

      <label for="chat-input" class="sr-only">Tulis pesan ke bot Telegram</label>
      <input id="chat-input" type="text" placeholder="Tulis pertanyaan aturan pasar..." autocomplete="off"
             class="flex-1 min-h-[48px] px-gutter-lg py-gutter-sm rounded-full bg-light-surface-container-lowest border border-light-outline-variant font-body text-body-lg text-light-on-surface placeholder:text-light-outline focus:border-light-primary focus:ring-1 focus:ring-light-primary">

      <button type="submit" aria-label="Kirim pesan"
              class="min-w-[48px] min-h-[48px] shrink-0 inline-flex items-center justify-center rounded-full bg-light-primary text-light-on-primary hover:bg-light-primary-container transition-colors">
        <span class="material-symbols-outlined text-[22px]" aria-hidden="true">send</span>
      </button>
    </form>

    <!-- Telegram Persistent Reply Keyboard (2x2 Grid Ramah Ibu Jari) -->
    <div id="reply-keyboard" class="grid grid-cols-2 gap-gutter-sm pt-gutter-xs border-t border-light-outline-variant" role="group" aria-label="Menu utama Telegram Bot">
      <button type="button" data-bot-action="cek-tagihan"
              class="min-h-[44px] px-gutter-md py-gutter-sm rounded-md bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant font-headline text-label-lg inline-flex items-center justify-center gap-gutter-xs hover:bg-light-surface-container-low transition-colors">
        <span class="material-symbols-outlined text-[18px] text-light-primary" aria-hidden="true">receipt_long</span>
        <span>Cek Tagihan</span>
      </button>

      <button type="button" data-bot-action="kirim-bukti"
              class="min-h-[44px] px-gutter-md py-gutter-sm rounded-md bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant font-headline text-label-lg inline-flex items-center justify-center gap-gutter-xs hover:bg-light-surface-container-low transition-colors">
        <span class="material-symbols-outlined text-[18px] text-light-primary" aria-hidden="true">upload_file</span>
        <span>Kirim Bukti</span>
      </button>

      <button type="button" data-bot-action="aturan-pasar"
              class="min-h-[44px] px-gutter-md py-gutter-sm rounded-md bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant font-headline text-label-lg inline-flex items-center justify-center gap-gutter-xs hover:bg-light-surface-container-low transition-colors">
        <span class="material-symbols-outlined text-[18px] text-info" aria-hidden="true">menu_book</span>
        <span>Aturan Pasar</span>
      </button>

      <button type="button" data-bot-action="pengurus"
              class="min-h-[44px] px-gutter-md py-gutter-sm rounded-md bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant font-headline text-label-lg inline-flex items-center justify-center gap-gutter-xs hover:bg-light-surface-container-low transition-colors">
        <span class="material-symbols-outlined text-[18px] text-light-secondary" aria-hidden="true">support_agent</span>
        <span>Pengurus</span>
      </button>
    </div>

  </footer>
</div>

<!-- Sheet Simulasi Bagikan Kontak (request_contact) -->
<div id="contact-modal" role="dialog" aria-modal="true" class="hidden fixed inset-0 z-50 bg-black/50 flex items-end sm:items-center justify-center p-gutter-md">
  <div class="w-full max-w-[400px] bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-xl flex flex-col gap-gutter-md">
    <div class="flex items-center justify-between">
      <h2 class="font-headline text-headline-md text-light-on-surface">Bagikan Kontak Telegram</h2>
      <button type="button" onclick="document.getElementById('contact-modal').classList.add('hidden')" class="min-w-[36px] min-h-[36px] rounded-full hover:bg-light-surface-container inline-flex items-center justify-center">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
      </button>
    </div>
    <p class="font-body text-body-md text-light-on-surface-variant">
      Telegram akan membagikan nomor HP akun Anda ke <strong>@PasarSlemanBot</strong> untuk mencocokkan data lapak.
    </p>
    <div class="flex flex-col gap-2">
      <button type="button" onclick="submitContact('+6282134556677')"
              class="min-h-[44px] px-gutter-md rounded-md bg-light-surface-container-low border border-light-outline-variant text-left hover:bg-light-surface-container">
        <div class="font-headline text-body-md">Pakai Nomor Bu Warti (Terdaftar)</div>
        <div class="font-mono text-label-sm text-light-primary">+6282134556677 • Lapak A-19</div>
      </button>
      <button type="button" onclick="submitContact('+6289999999999')"
              class="min-h-[44px] px-gutter-md rounded-md bg-light-surface-container-low border border-light-outline-variant text-left hover:bg-light-surface-container">
        <div class="font-headline text-body-md">Uji Nomor Tidak Terdaftar</div>
        <div class="font-mono text-label-sm text-light-secondary">+6289999999999</div>
      </button>
    </div>
    <form id="custom-contact-form" class="flex gap-gutter-sm pt-2 border-t border-light-outline-variant">
      <input id="custom-phone-input" type="text" placeholder="+62812..." required
             class="flex-1 min-h-[42px] px-3 rounded-md border border-light-outline-variant font-mono text-body-md">
      <button type="submit" class="min-h-[42px] px-gutter-lg rounded-md bg-light-primary text-light-on-primary font-headline text-body-md">Bagikan</button>
    </form>
  </div>
</div>

<!-- Sheet Pilih Topik Aturan Cepat -->
<div id="rules-modal" role="dialog" aria-modal="true" class="hidden fixed inset-0 z-50 bg-black/50 flex items-end sm:items-center justify-center p-gutter-md">
  <div class="w-full max-w-[400px] bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-xl flex flex-col gap-gutter-md">
    <div class="flex items-center justify-between">
      <h2 class="font-headline text-headline-md text-light-on-surface">Pilih Topik Aturan Pasar</h2>
      <button type="button" onclick="document.getElementById('rules-modal').classList.add('hidden')" class="min-w-[36px] min-h-[36px] rounded-full hover:bg-light-surface-container inline-flex items-center justify-center">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
      </button>
    </div>
    <div class="flex flex-col gap-gutter-sm">
      <?php
        $quickQs = [
            'Jam buka gerbang selatan buat bongkar sayur jam berapa?',
            'Tarif parkir resmi sepeda motor berapa?',
            'Bayar iuran lapak transfer ke rekening bank mana?',
            'Aturan buang sampah lapak bagaimana?',
            'Kebakaran di dekat los sayur! Tolong!',
        ];
        foreach ($quickQs as $qq):
      ?>
        <button type="button" onclick="sendQuickRule(<?= json_encode($qq, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>)"
                class="min-h-[44px] px-gutter-md py-2 rounded-md border border-light-outline-variant bg-light-surface-container-low hover:bg-light-surface-container text-left font-body text-body-md">
          <?= e($qq) ?>
        </button>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<script>
  (function () {
    const API_URL = <?= json_encode(base_url('controllers/bot_api.php')) ?>;
    const BASE_URL = <?= json_encode(base_url('')) ?>;
    const feed = document.getElementById('chat-feed');
    const chatForm = document.getElementById('chat-form');
    const chatInput = document.getElementById('chat-input');
    const fileInput = document.getElementById('receipt-file-input');
    const uploadPhotoBtn = document.getElementById('upload-photo-btn');
    const onboardingDock = document.getElementById('onboarding-dock');
    const personaSelect = document.getElementById('persona-select');
    const subtitleEl = document.getElementById('bot-subtitle');

    let csrfToken = <?= json_encode(csrf_token()) ?>;
    let currentState = null;
    let pendingTagihanId = 0;
    let lastMessageCount = -1;

    function escapeHtml(str) {
      return String(str || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    }

    function scrollToBottom() {
      feed.scrollTop = feed.scrollHeight;
    }

    function renderMessages(state, forceScroll = false) {
      currentState = state;
      if (state.csrf_token) csrfToken = state.csrf_token;
      personaSelect.value = state.chat_id;

      if (state.verified && state.stalls.length > 0) {
        const s = state.stalls[0];
        const lapaks = state.stalls.map((x) => x.nomor_lapak).join(', ');
        subtitleEl.textContent = `${s.nama} • Lapak ${lapaks}`;
        onboardingDock.classList.add('hidden');
      } else {
        subtitleEl.textContent = '@PasarSlemanBot • Belum terhubung';
        onboardingDock.classList.remove('hidden');
      }

      const prevCount = lastMessageCount;
      lastMessageCount = state.messages.length;

      let html = `
        <div class="flex justify-center">
          <span class="px-gutter-md py-gutter-xs rounded-full bg-light-surface-container text-light-on-surface-variant font-label text-label-sm">
            Riwayat Resmi • Pasar Sleman Unit 2
          </span>
        </div>
      `;

      state.messages.forEach((msg) => {
        if (msg.arah === 'masuk') {
          const imgBlock = msg.lampiran_url
            ? `<img src="${escapeHtml(BASE_URL + msg.lampiran_url)}" alt="Foto bukti bayar" class="w-full max-h-48 object-cover rounded-sm border border-light-on-primary/20 mb-1">`
            : '';
          html += `
            <article class="max-w-[82%] self-end bg-light-primary text-light-on-primary rounded-lg px-gutter-lg py-gutter-md flex flex-col gap-gutter-xs">
              ${imgBlock}
              <p class="font-body text-body-lg text-pretty">${msg.isi_pesan}</p>
              <div class="flex items-center justify-end gap-gutter-xs text-light-on-primary/80">
                <span class="font-mono text-label-sm tabular-nums">${escapeHtml(msg.jam_kirim)}</span>
                <span class="material-symbols-outlined text-[16px]" aria-label="Terkirim">done_all</span>
              </div>
            </article>
          `;
        } else {
          const sumberBlock = msg.sumber_faq ? `
            <div class="bg-info-container text-on-info-container rounded-md px-gutter-md py-gutter-sm flex items-center gap-gutter-sm">
              <span class="material-symbols-outlined text-[18px] shrink-0" aria-hidden="true">verified</span>
              <span class="font-body text-body-md">Sumber: ${escapeHtml(msg.sumber_faq)}</span>
            </div>
          ` : '';

          let inlineButtons = '';
          if (msg.intent === 'pengingat_h3' || msg.intent === 'info_tagihan') {
            inlineButtons = `
              <div class="grid grid-cols-2 gap-gutter-xs" role="group" aria-label="Aksi cepat tagihan">
                <button type="button" data-bot-action="kirim-bukti" class="min-h-[44px] px-gutter-md py-gutter-sm rounded-md bg-light-primary text-light-on-primary font-headline text-label-lg inline-flex items-center justify-center gap-gutter-xs hover:bg-light-primary-container transition-colors">
                  <span class="material-symbols-outlined text-[18px]" aria-hidden="true">photo_camera</span>
                  <span>Kirim Bukti</span>
                </button>
                <button type="button" data-bot-action="stop-pengingat" class="min-h-[44px] px-gutter-md py-gutter-sm rounded-md bg-light-surface-container-lowest text-light-on-surface-variant border border-light-outline-variant font-body text-body-md inline-flex items-center justify-center gap-gutter-xs hover:bg-light-surface-container-low transition-colors">
                  <span class="material-symbols-outlined text-[18px]" aria-hidden="true">notifications_off</span>
                  <span>Hentikan</span>
                </button>
              </div>
            `;
          }

          if (msg.intent === 'pilih_lapak' && state.bills) {
            const openBills = state.bills.filter((b) => b.status === 'belum_bayar' || b.status === 'ditolak');
            if (openBills.length > 0) {
              inlineButtons = `<div class="flex flex-col gap-gutter-xs">` +
                openBills.map((b) => `
                  <button type="button" data-pick-tagihan="${b.tagihan_id}"
                          class="min-h-[44px] px-gutter-md py-2 rounded-md bg-light-primary text-light-on-primary font-headline text-body-md flex items-center justify-between hover:bg-light-primary-container">
                    <span>Lapak ${escapeHtml(b.nomor_lapak)} (${escapeHtml(b.blok)})</span>
                    <span class="font-mono">Rp ${Number(b.nominal).toLocaleString('id-ID')}</span>
                  </button>
                `).join('') + `</div>`;
            }
          }

          html += `
            <div class="max-w-[88%] self-start flex flex-col gap-gutter-xs">
              <article class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg flex flex-col gap-gutter-md">
                <div class="font-body text-body-lg text-light-on-surface text-pretty leading-relaxed">${msg.isi_pesan}</div>
                ${sumberBlock}
                <div class="flex justify-end">
                  <span class="font-mono text-label-sm text-light-on-surface-variant tabular-nums">${escapeHtml(msg.jam_kirim)}</span>
                </div>
              </article>
              ${inlineButtons}
            </div>
          `;
        }
      });

      feed.innerHTML = html;
      if (forceScroll || state.messages.length !== prevCount) {
        scrollToBottom();
      }
    }

    async function fetchState(forceScroll = false) {
      const res = await fetch(`${API_URL}?action=state`);
      const data = await res.json();
      if (data.ok) renderMessages(data, forceScroll);
    }

    async function postBot(action, payload = {}) {
      const fd = new FormData();
      fd.append('action', action);
      fd.append('csrf_token', csrfToken);
      Object.entries(payload).forEach(([k, v]) => fd.append(k, v));

      const res = await fetch(API_URL, { method: 'POST', body: fd });
      const data = await res.json();
      if (data.ok) {
        renderMessages(data, true);
      }
      return data;
    }

    window.submitContact = async function (phone) {
      document.getElementById('contact-modal').classList.add('hidden');
      await postBot('share_contact', { nomor_hp: phone });
    };

    window.sendQuickRule = async function (qText) {
      document.getElementById('rules-modal').classList.add('hidden');
      await postBot('tanya', { pesan: qText });
    };

    function initiateUpload(tagihanId = 0) {
      if (!currentState || !currentState.verified) {
        document.getElementById('contact-modal').classList.remove('hidden');
        return;
      }
      const openBills = (currentState.bills || []).filter((b) => b.status === 'belum_bayar' || b.status === 'ditolak');
      if (tagihanId === 0 && openBills.length > 1) {
        // Trigger server-side pilih_lapak bubble
        const fd = new FormData();
        fd.append('action', 'upload_bukti');
        fd.append('csrf_token', csrfToken);
        fetch(API_URL, { method: 'POST', body: fd })
          .then((r) => r.json())
          .then((d) => { if (d.ok) renderMessages(d, true); });
        return;
      }
      pendingTagihanId = tagihanId || (openBills[0]?.tagihan_id || 0);
      fileInput.value = '';
      fileInput.click();
    }

    fileInput.addEventListener('change', async () => {
      const file = fileInput.files?.[0];
      if (!file) return;
      const fd = new FormData();
      fd.append('action', 'upload_bukti');
      fd.append('csrf_token', csrfToken);
      if (pendingTagihanId > 0) fd.append('tagihan_id', String(pendingTagihanId));
      fd.append('foto_bukti', file);

      const res = await fetch(API_URL, { method: 'POST', body: fd });
      const data = await res.json();
      if (data.ok) renderMessages(data, true);
      pendingTagihanId = 0;
    });

    document.addEventListener('click', (e) => {
      const actBtn = e.target.closest('[data-bot-action]');
      if (actBtn) {
        const act = actBtn.getAttribute('data-bot-action');
        if (act === 'cek-tagihan') postBot('cek_tagihan');
        else if (act === 'kirim-bukti') initiateUpload(0);
        else if (act === 'stop-pengingat') postBot('stop_pengingat');
        else if (act === 'aturan-pasar') document.getElementById('rules-modal').classList.remove('hidden');
        else if (act === 'pengurus') postBot('hubungi_pengurus');
        return;
      }

      const pickBtn = e.target.closest('[data-pick-tagihan]');
      if (pickBtn) {
        const tid = Number(pickBtn.getAttribute('data-pick-tagihan') || 0);
        initiateUpload(tid);
      }
    });

    uploadPhotoBtn.addEventListener('click', () => initiateUpload(0));
    document.getElementById('open-contact-sheet-btn').addEventListener('click', () => {
      document.getElementById('contact-modal').classList.remove('hidden');
    });
    document.getElementById('custom-contact-form').addEventListener('submit', (e) => {
      e.preventDefault();
      const val = document.getElementById('custom-phone-input').value.trim();
      if (val) window.submitContact(val);
    });

    chatForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const text = chatInput.value.trim();
      if (!text) return;
      chatInput.value = '';
      await postBot('tanya', { pesan: text });
    });

    personaSelect.addEventListener('change', () => {
      postBot('switch_session', { chat_id: personaSelect.value });
    });

    document.getElementById('start-cmd-btn').addEventListener('click', () => postBot('start'));
    document.getElementById('refresh-chat-btn').addEventListener('click', () => fetchState(true));

    // Upload Foto Komoditas untuk Analisis Gemini Vision AI
    const komoditasInput = document.getElementById('komoditas-file-input');
    document.getElementById('ai-komoditas-btn')?.addEventListener('click', () => {
      komoditasInput.value = '';
      komoditasInput.click();
    });
    komoditasInput?.addEventListener('change', async () => {
      const file = komoditasInput.files?.[0];
      if (!file) return;
      const fd = new FormData();
      fd.append('action', 'analyze_komoditas');
      fd.append('csrf_token', csrfToken);
      fd.append('foto_komoditas', file);
      const res = await fetch(API_URL, { method: 'POST', body: fd });
      const data = await res.json();
      if (data.ok) renderMessages(data, true);
    });

    // Muat state awal & sinkronisasi berkala setiap 5 detik (untuk menerima notifikasi verifikasi admin secara otomatis)
    fetchState(true);
    setInterval(() => fetchState(false), 5000);
  })();
</script>

</body>
</html>
