import { acceptInvite, getUser, handleAuthCallback, login, logout, requestPasswordRecovery, updateUser } from '@netlify/identity';
import Papa from 'papaparse';
import './style.css';

const root = document.querySelector('#app');
const TELEGRAM_BOT_URL = 'https://t.me/AsistenPasarSleman_bot';
const telegramLink = (start = '') => (start ? `${TELEGRAM_BOT_URL}?start=${encodeURIComponent(start)}` : TELEGRAM_BOT_URL);
const detectTelegramContext = (text = '') => {
  const lower = String(text || '').toLowerCase();
  if (/jam|buka|tutup|gerbang|bongkar/.test(lower)) return 'jam_buka';
  if (/jadwal|libur|shift|pindah|ganti/.test(lower)) return 'perubahan_jadwal';
  if (/iuran|bayar|tagihan|rekening|transfer|tempo/.test(lower)) return 'jadwal_iuran';
  return 'info_lain';
};
const pages = {
  simulasi: 'Chatbot & Simulasi Bot',
  faq: 'Info & Katalog FAQ',
  verifikasi: 'Verifikasi Bukti Bayar',
  tagihan: 'Data Tagihan',
};
const labels = {
  belum_bayar: 'Belum bayar',
  menunggu_verifikasi: 'Menunggu verifikasi',
  lunas: 'Lunas',
  ditolak: 'Ditolak',
  disetujui: 'Disetujui',
  menunggu: 'Menunggu',
};
const money = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
const date = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeZone: 'Asia/Jakarta' });
const localDate = () => new Intl.DateTimeFormat('sv-SE', { timeZone: 'Asia/Jakarta', year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date());
const showDate = (value) => (value ? date.format(new Date(value)) : '—');
const escape = (value = '') =>
  String(value ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char]);
const page = () => (Object.hasOwn(pages, location.hash.slice(1)) ? location.hash.slice(1) : 'simulasi');
const field = (title, name, value = '', type = 'text', attributes = 'required') =>
  `<label>${title}<input name="${name}" type="${type}" value="${escape(value)}" ${attributes}></label>`;
const area = (title, name, value = '', attributes = 'required') =>
  `<label>${title}<textarea name="${name}" ${attributes}>${escape(value)}</textarea></label>`;
const status = (value) => `<span class="pill ${escape(value)}">${escape(labels[value] ?? value)}</span>`;
const empty = (message) => `<p class="empty">${message}</p>`;
const waitMessage = 'Layanan sedang menggunakan data bawaan yang aman.';

// Data bawaan aman agar halaman publik tidak pernah tertahan di "Memuat data dashboard..."
const FALLBACK_DATA = {
  isFallback: true,
  bills: [
    { id: 1, periode: '2026-12', nominal: 150000, jatuhTempo: '2026-12-03', status: 'belum_bayar', metodeBayar: null, nama: 'Bu Sri', nomorLapak: 'A-14', blok: 'Blok A' },
    { id: 2, periode: '2026-12', nominal: 175000, jatuhTempo: '2026-12-03', status: 'belum_bayar', metodeBayar: null, nama: 'Pak Budi', nomorLapak: 'A-08', blok: 'Blok A' },
    { id: 3, periode: '2026-12', nominal: 150000, jatuhTempo: '2026-12-03', status: 'menunggu_verifikasi', metodeBayar: 'transfer', nama: 'Bu Tukiyem', nomorLapak: 'A-02', blok: 'Blok A' },
    { id: 4, periode: '2026-12', nominal: 200000, jatuhTempo: '2026-12-03', status: 'menunggu_verifikasi', metodeBayar: 'transfer', nama: 'Pak Slamet', nomorLapak: 'B-11', blok: 'Blok B' },
    { id: 5, periode: '2026-12', nominal: 125000, jatuhTempo: '2026-12-03', status: 'lunas', metodeBayar: 'transfer', nama: 'Pak Joko', nomorLapak: 'C-12', blok: 'Blok C' },
  ],
  receipts: [
    { id: 41, tagihanId: 3, status: 'menunggu', catatan: 'Struk BRImo Rp 150.000', dibuat: '2026-12-14T07:45:00Z', diverifikasi: null },
    { id: 42, tagihanId: 4, status: 'menunggu', catatan: 'Livin Mandiri — cek nominal', dibuat: '2026-12-14T08:16:00Z', diverifikasi: null },
    { id: 40, tagihanId: 5, status: 'disetujui', catatan: 'Nominal sesuai dan struk jelas.', dibuat: '2026-12-12T10:15:00Z', diverifikasi: '2026-12-12T11:02:00Z' },
  ],
  documents: [
    { id: 1, judul: 'Jam Buka Gerbang & Bongkar Muat Sayur', kategori: 'Jam Operasional', sumber: 'Surat Edaran Jam Pasar, Jan 2026', akses: 'publik', versi: 'v2.1', berlaku: '2026-01-05', kataKunci: 'jam,buka,tutup,gerbang,bongkar,sayur', isi: 'Gerbang selatan dibuka mulai pukul 02.30 WIB khusus untuk bongkar muat sayur dan bahan pangan. Kendaraan bongkar muat wajib keluar area pasar sebelum pukul 06.00 WIB. Operasional pasar utama buka sampai pukul 17.00 WIB.' },
    { id: 2, judul: 'Tarif Parkir Resmi Motor & Mobil', kategori: 'Retribusi & Parkir', sumber: 'Perda Retribusi Parkir Sleman, 2025', akses: 'publik', versi: 'v1.4', berlaku: '2025-07-01', kataKunci: 'parkir,tarif,motor,mobil,pickup,karcis', isi: 'Tarif parkir resmi sepeda motor di Pasar Sleman Unit 2 adalah Rp 2.000 per sekali masuk. Tarif mobil pribadi Rp 4.000 dan pikap barang Rp 6.000. Pastikan selalu meminta karcis resmi.' },
    { id: 3, judul: 'Jadwal & Rekening Pembayaran Iuran Lapak', kategori: 'Iuran Lapak', sumber: 'Surat Edaran Paguyuban Unit 2, Feb 2026', akses: 'pedagang', versi: 'v2.0', berlaku: '2026-02-01', kataKunci: 'bayar,iuran,rekening,bank,bpd,transfer,tempo', isi: 'Pembayaran iuran lapak jatuh tempo setiap tanggal 3 bulan berikutnya. Transfer ke Bank BPD DIY a.n. Paguyuban Pasar Sleman 2 (No. Rek 004.221.008912) atau tunai di Kantor Paguyuban Lt. 2 pukul 08.00–14.00 WIB.' },
    { id: 4, judul: 'Kontak Darurat & Posko Keamanan (24 Jam)', kategori: 'Keamanan & Darurat', sumber: 'Panduan Tanggap Darurat Pasar Sleman, 2026', akses: 'publik', versi: 'v1.1', berlaku: '2026-01-15', kataKunci: 'darurat,kebakaran,keamanan,maling,posko,listrik', isi: 'Jika terjadi keadaan darurat (kebakaran, keributan, kehilangan, atau gangguan listrik), segera hubungi Posko Keamanan Pasar Sleman Unit 2 di 0274-868911 atau 0811-2650-911 (24 jam).' },
  ],
  questions: [],
};

let currentUser = null;
let isAdmin = false;
let data = structuredClone(FALLBACK_DATA);
let editor = null;
let filter = '';
let authMode = 'login';
let inviteToken = null;
let busy = false;
let sessionCheck = 0;
let chatPersona = 'umum';
let chatMessages = [
  {
    arah: 'bot',
    html: 'Halo! Saya <strong>Asisten Pasar Sleman Unit 2</strong>. Silakan tanya jam buka gerbang, tarif parkir, rekening iuran, atau komoditas pasar.',
    sumber: null,
  },
];

async function api(body) {
  let response;
  try {
    const init =
      body === undefined
        ? {}
        : body instanceof FormData
          ? { method: 'POST', body }
          : { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) };
    response = await fetch('/api/dashboard', { ...init, cache: 'no-store' });
  } catch {
    throw new Error(waitMessage);
  }
  const result = await response.json().catch(() => null);
  if (!response.ok || !result) throw Object.assign(new Error(result?.error || waitMessage), { status: response.status });
  return result;
}

function notify(message = '', isError = false) {
  const box = document.querySelector('#notice');
  if (!box) return;
  box.setAttribute('role', isError ? 'alert' : 'status');
  box.textContent = message;
  box.classList.toggle('error', isError);
  box.hidden = !message;
}

function authView() {
  const title = { login: 'Masuk sebagai Admin', forgot: 'Atur ulang kata sandi', reset: 'Buat kata sandi baru', invite: 'Terima undangan admin' }[authMode];
  const newPassword = authMode === 'reset' || authMode === 'invite';
  root.innerHTML = `<div class="login">
    <section class="brand">
      <span class="mark" aria-hidden="true">PS</span>
      <p class="eyebrow">Pasar Sleman Unit 2</p>
      <h1>Asisten<br>Pasar Sleman</h1>
      <p>Portal layanan informasi publik, chatbot pedagang, serta pengelolaan verifikasi pembayaran bagi pengurus.</p>
      <span class="brand-caption">PORTAL PASAR SLEMAN 2</span>
    </section>
    <section class="login-panel">
      <div><p class="eyebrow">Akses pengurus (Opsional)</p><h2>${title}</h2>
      <p class="muted">${authMode === 'login' ? 'Khusus pengurus/admin. Pengguna umum dapat langsung kembali ke halaman Chatbot Pasar.' : authMode === 'forgot' ? 'Masukkan email akun untuk menerima tautan pemulihan.' : 'Gunakan minimal 8 karakter untuk kata sandi baru.'}</p>
      <div id="notice" class="notice" role="status" hidden></div>
      <form data-form="auth">
        ${newPassword ? '' : field('Email', 'email', '', 'email', 'required autocomplete="username"')}
        ${authMode === 'forgot' ? '' : field(newPassword ? 'Kata sandi baru' : 'Kata sandi', 'password', '', 'password', newPassword ? 'required minlength="8" autocomplete="new-password"' : 'required autocomplete="current-password"')}
        <button type="submit">${authMode === 'login' ? 'Masuk' : authMode === 'forgot' ? 'Kirim tautan pemulihan' : 'Simpan kata sandi'}</button>
      </form>
      <div class="actions">
        <button class="link" data-click="authMode" data-mode="${authMode === 'login' ? 'forgot' : 'login'}">${authMode === 'login' ? 'Lupa kata sandi?' : 'Kembali ke halaman masuk'}</button>
        <button class="link" data-click="backPublic">Kembali ke Chatbot Publik</button>
      </div></div>
    </section>
  </div>`;
  root.setAttribute('aria-busy', 'false');
}

function appShell(noticeText = '', isError = false) {
  const active = page();
  const accountBlock = isAdmin
    ? `<span>${escape(data?.user || currentUser?.email || 'Admin')}</span><button class="secondary" data-click="logout">Keluar</button>`
    : currentUser
      ? `<span>${escape(currentUser.email || 'Pengguna')} (Publik)</span><button class="secondary" data-click="logout">Keluar</button>`
      : `<span>Mode Akses Publik</span><button class="secondary" data-click="openLogin">Masuk Admin</button>`;

  root.innerHTML = `<div class="layout"><aside class="sidebar">
    <a class="site" href="#simulasi"><span class="mark">PS</span><span><strong>Pasar Sleman</strong><small>Unit 2 • Layanan Publik</small></span></a>
    <nav aria-label="Menu utama">${Object.entries(pages).map(([key, title], index) =>
      key === 'simulasi'
        ? `<a href="${telegramLink()}" target="_blank" rel="noopener noreferrer" ${active === key ? 'aria-current="page"' : ''}><small>0${index + 1}</small> ${title} ↗</a>`
        : `<a href="#${key}" ${active === key ? 'aria-current="page"' : ''}><small>0${index + 1}</small> ${title}</a>`
    ).join('')}</nav>
    <div class="account">${accountBlock}</div>
    </aside><section class="content"><header><p class="eyebrow">Pasar Sleman Unit 2 • Akses Terbuka</p><h1>${pages[active]}</h1></header>
    <div id="notice" class="notice" role="status" tabindex="-1" hidden></div>
    ${({ simulasi: simulationView, faq: faqView, verifikasi: verificationView, tagihan: billView })[active]()}
    </section></div>`;
  root.setAttribute('aria-busy', 'false');
  if (noticeText) notify(noticeText, isError);
  const feedEl = document.querySelector('#chat-feed');
  if (feedEl) feedEl.scrollTop = feedEl.scrollHeight;
}

function simulationView() {
  const personaLabels = {
    umum: '@PasarSlemanBot • Layanan Publik',
    sri: 'Bu Sri • Lapak A-14 (Blok A)',
    budi: 'Pak Budi • Lapak A-08 & B-03',
  };
  const bubbles = chatMessages
    .map((m) =>
      m.arah === 'user'
        ? `<article class="bubble user">${escape(m.html)}</article>`
        : `<article class="bubble bot"><div>${m.html}</div>${m.sumber ? `<div class="bubble-src">Sumber: ${escape(m.sumber)}</div>` : ''}</article>`
    )
    .join('');

  return `<p class="intro">Tanya langsung seputar jam operasional, tarif parkir, rekening iuran lapak, atau lokasi blok Pasar Sleman Unit 2.</p>
    <div class="chat-layout">
      <div class="chat-shell">
        <div class="chat-head">
          <div>
            <strong>Asisten Pasar Sleman</strong>
            <small>@AsistenPasarSleman_bot • Telegram Resmi</small>
          </div>
          <a class="secondary btn-link" href="${telegramLink()}" target="_blank" rel="noopener noreferrer">Buka Bot ↗</a>
        </div>
        <div style="padding:.6rem 1rem;border-bottom:1px solid var(--border);background:#f1f5ef;display:flex;align-items:center;justify-content:space-between;gap:.5rem;">
          <label style="font-size:.82rem;margin:0;flex:1;">Mode Pengguna
            <select id="persona-select" data-change="persona">
              <option value="umum" ${chatPersona === 'umum' ? 'selected' : ''}>Pengguna Umum / Pembeli</option>
              <option value="sri" ${chatPersona === 'sri' ? 'selected' : ''}>Bu Sri • Lapak A-14</option>
              <option value="budi" ${chatPersona === 'budi' ? 'selected' : ''}>Pak Budi • Multi-Lapak</option>
            </select>
          </label>
        </div>
        <div id="chat-feed" class="chat-feed" aria-live="polite">${bubbles}</div>
        <div class="chat-dock">
          <form class="chat-form" data-form="chat">
            <input name="message" type="text" placeholder="Tulis pertanyaan, lanjut di Telegram..." required autocomplete="off">
            <button type="submit">Chat Telegram</button>
          </form>
          <div class="chat-grid">
            <a class="chat-btn" href="${telegramLink('jam_buka')}" target="_blank" rel="noopener noreferrer">1. Jam buka pasar</a>
            <a class="chat-btn" href="${telegramLink('perubahan_jadwal')}" target="_blank" rel="noopener noreferrer">2. Perubahan jadwal pedagang</a>
            <a class="chat-btn" href="${telegramLink('jadwal_iuran')}" target="_blank" rel="noopener noreferrer">3. Jadwal iuran</a>
            <a class="chat-btn" href="${telegramLink('info_lain')}" target="_blank" rel="noopener noreferrer">4. Informasi/layanan lain</a>
          </div>
        </div>
      </div>

      <section class="card" style="margin-top:0;">
        <h2>Mulai Langsung di Telegram</h2>
        <p class="muted">Semua tombol di bawah membuka langsung bot resmi <strong>@AsistenPasarSleman_bot</strong> beserta konteks pertanyaan Anda:</p>
        <div class="quick-chips">
          <a class="chip-link" href="${telegramLink('jam_buka')}" target="_blank" rel="noopener noreferrer">Jam buka pasar ↗</a>
          <a class="chip-link" href="${telegramLink('perubahan_jadwal')}" target="_blank" rel="noopener noreferrer">Perubahan jadwal pedagang ↗</a>
          <a class="chip-link" href="${telegramLink('jadwal_iuran')}" target="_blank" rel="noopener noreferrer">Jadwal iuran ↗</a>
          <a class="chip-link" href="${telegramLink('info_lain')}" target="_blank" rel="noopener noreferrer">Informasi/layanan lain ↗</a>
        </div>
      </section>
    </div>`;
}

function verificationView() {
  const waiting = data.receipts.filter((item) => item.status === 'menunggu');
  const history = data.receipts.filter((item) => item.status !== 'menunggu');
  const billById = new Map(data.bills.map((item) => [item.id, item]));
  const previewBanner = !isAdmin
    ? `<div class="notice">Mode Pratinjau Publik: menampilkan data contoh. Masuk sebagai Admin bila ingin menyetujui atau menolak bukti bayar secara nyata.</div>`
    : '';

  const receipt = (item) => {
    const invoice = billById.get(item.tagihanId);
    return `<article class="entry"><div class="entry-heading"><div><h3>${escape(invoice?.nama ?? 'Bukti pembayaran')}</h3><p class="muted">${escape(invoice?.nomorLapak)} · ${escape(invoice?.periode)} · ${invoice ? money.format(invoice.nominal) : '—'}</p></div>${status(item.status)}</div>
      <p class="muted">Masuk ${showDate(item.dibuat)}${item.diverifikasi ? ` · Diputuskan ${showDate(item.diverifikasi)}` : ''}</p>
      ${isAdmin ? `<a class="file-link" href="/api/dashboard?bukti=${item.id}" download>Unduh bukti bayar</a>` : ''}
      ${item.status === 'menunggu' && isAdmin ? `<form class="review" data-form="review"><input type="hidden" name="id" value="${item.id}">${area('Catatan (wajib jika menolak)', 'reason', '', 'maxlength="1000"')}<div class="actions"><button name="decision" value="disetujui">Setujui</button><button class="danger" name="decision" value="ditolak">Tolak</button></div></form>` : `<p>${escape(item.catatan)}</p>`}</article>`;
  };
  return `${previewBanner}<p class="intro">Tinjau bukti transfer dan status verifikasi pembayaran pedagang.</p>
    <div class="stats"><div><span>Menunggu</span><strong>${waiting.length}</strong></div><div><span>Disetujui</span><strong>${history.filter((item) => item.status === 'disetujui').length}</strong></div><div><span>Ditolak</span><strong>${history.filter((item) => item.status === 'ditolak').length}</strong></div></div>
    <section class="card"><h2>Antrean verifikasi</h2>${waiting.length ? waiting.map(receipt).join('') : empty('Belum ada bukti bayar yang perlu diverifikasi.')}</section>
    <section class="card"><h2>Riwayat keputusan</h2>${history.length ? history.map(receipt).join('') : empty('Belum ada keputusan verifikasi.')}</section>`;
}

const billFields = (invoice = {}) =>
  `<div class="fields">${field('Periode', 'periode', invoice.periode ?? localDate().slice(0, 7), 'month')}${field('Nominal (Rp)', 'nominal', invoice.nominal, 'number', 'required min="1" max="2147483647"')}${field('Jatuh tempo', 'jatuh_tempo', invoice.jatuhTempo ?? localDate(), 'date')}</div>`;

function billView() {
  const rows = data.bills.filter((item) => item.periode.includes(filter.trim()));
  const edited = isAdmin && editor?.type === 'bill' && data.bills.find((item) => item.id === editor.id);
  const upload = isAdmin && editor?.type === 'upload' && data.bills.find((item) => item.id === editor.id);
  const previewBanner = !isAdmin
    ? `<div class="notice">Mode Pratinjau Publik: menampilkan ringkasan tagihan contoh. Fitur tambah/impor CSV tersedia setelah login Admin.</div>`
    : '';

  return `${previewBanner}<p class="intro">Daftar tagihan iuran lapak Pasar Sleman Unit 2.</p>
    ${isAdmin ? `<section class="card"><h2>Tambah tagihan</h2><form data-form="newBill">
      <div class="fields">${field('Nama pedagang', 'nama')}${field('Nomor HP', 'nomor_hp', '', 'tel')}${field('Nomor lapak', 'nomor_lapak')}${field('Blok', 'blok')}${field('Komoditas', 'komoditas', '', 'text', 'maxlength="80"')}</div>${billFields()}<button>Simpan tagihan</button></form></section>
    <section class="card"><h2>Impor CSV</h2><p class="muted">Maksimal 250 baris.</p>
      <a class="file-link" download="template-tagihan.csv" href="data:text/csv;charset=utf-8,nama%2Cnomor_hp%2Cnomor_lapak%2Cblok%2Ckomoditas%2Cperiode%2Cnominal%2Cjatuh_tempo%0A">Unduh template CSV</a>
      <form data-form="csv">${field('Berkas CSV', 'file', '', 'file', 'required accept=".csv,text/csv"')}<button>Impor tagihan</button></form></section>` : ''}
    <section class="card"><h2>Daftar tagihan</h2><form class="actions" data-form="filter">${field('Filter periode', 'period', filter, 'month', '')}<button class="secondary">Terapkan filter</button><button type="button" class="link" data-click="clear">Reset</button></form>
    ${edited ? `<form class="entry" data-form="editBill"><h3>Ubah tagihan ${escape(edited.nomorLapak)}</h3><input type="hidden" name="id" value="${edited.id}">${billFields(edited)}<div class="actions"><button>Simpan</button><button type="button" class="secondary" data-click="close">Batal</button></div></form>` : ''}
    ${upload ? `<form class="entry" data-form="upload"><h3>Unggah bukti untuk ${escape(upload.nomorLapak)}</h3><input type="hidden" name="id" value="${upload.id}">${field('Bukti bayar (PNG, JPEG, atau PDF, maksimal 4 MB)', 'file', '', 'file', 'required accept="image/png,image/jpeg,application/pdf"')}<div class="actions"><button>Kirim ke antrean</button><button type="button" class="secondary" data-click="close">Batal</button></div></form>` : ''}
    ${rows.length ? `<div class="scroll"><table><thead><tr><th>Pedagang</th><th>Periode</th><th>Nominal</th><th>Jatuh tempo</th><th>Status</th>${isAdmin ? '<th>Tindakan</th>' : ''}</tr></thead><tbody>${rows.map((item) => `<tr><td><strong>${escape(item.nama)}</strong><br><small>${escape(item.nomorLapak)} · ${escape(item.blok)}</small></td><td>${escape(item.periode)}</td><td>${money.format(item.nominal)}</td><td>${showDate(item.jatuhTempo)}</td><td>${status(item.status)} ${item.metodeBayar && item.status === 'lunas' ? `<small>${escape(item.metodeBayar)}</small>` : ''}</td>${isAdmin ? `<td><div class="row-actions">${item.status === 'belum_bayar' ? `<button class="link" data-click="editBill" data-id="${item.id}">Ubah</button><button class="link" data-click="deleteBill" data-id="${item.id}">Hapus</button>` : ''}${['belum_bayar', 'ditolak'].includes(item.status) ? `<button class="link" data-click="upload" data-id="${item.id}">Unggah bukti</button><button class="link" data-click="cash" data-id="${item.id}">Catat tunai</button>` : '—'}</div></td>` : ''}</tr>`).join('')}</tbody></table></div>` : empty('Tidak ada tagihan untuk ditampilkan.')}</section>`;
}

function faqView() {
  const item = (isAdmin && editor?.type === 'faq' && data.documents.find((doc) => doc.id === editor.id)) || {};
  return `<p class="intro">Katalog dokumen aturan resmi dan layanan Pasar Sleman Unit 2.</p>
    ${isAdmin ? `<section class="card"><h2>Pertanyaan eskalasi</h2>${data.questions.length ? data.questions.map((question) => `<article class="entry"><div class="entry-heading"><h3>${escape(question.pertanyaan)}</h3><small>${showDate(question.dibuat)}</small></div>${question.ditinjau ? `<p>Selesai: ${escape(question.catatan)}</p>` : `<form data-form="resolve"><input type="hidden" name="id" value="${question.id}">${area('Catatan pengurus', 'catatan', '', 'required maxlength="1000"')}<button>Tandai selesai</button></form>`}</article>`).join('') : empty('Belum ada pertanyaan yang perlu ditinjau.')}</section>
    <section class="card"><h2>${item.id ? 'Ubah dokumen FAQ' : 'Tambah dokumen FAQ'}</h2><form data-form="saveFaq"><input type="hidden" name="id" value="${item.id || ''}"><div class="fields">
    ${field('Judul', 'judul', item.judul)}${field('Kategori', 'kategori', item.kategori ?? 'Aturan Pasar')}${field('Sumber', 'sumber', item.sumber)}${field('Versi', 'versi', item.versi ?? 'v1.0')}${field('Berlaku sejak', 'berlaku', item.berlaku ?? localDate(), 'date')}
    <label>Akses<select name="akses"><option value="publik">Publik</option><option value="pedagang" ${item.akses === 'pedagang' ? 'selected' : ''}>Pedagang</option></select></label></div>
    ${field('Kata kunci (pisahkan dengan koma)', 'kataKunci', item.kataKunci)}${area('Isi dokumen', 'isi', item.isi, 'required maxlength="10000"')}<div class="actions"><button>Simpan FAQ</button>${item.id ? '<button type="button" class="secondary" data-click="close">Batal</button>' : ''}</div></form></section>` : ''}
    <section class="card"><h2>Katalog FAQ Resmi</h2>${data.documents.length ? data.documents.map((doc) => `<article class="entry"><div class="entry-heading"><div><h3>${escape(doc.judul)}</h3><p class="muted">${escape(doc.kategori)} · ${escape(doc.akses)} · ${escape(doc.versi)}</p></div></div><p>${escape(doc.isi)}</p><p class="muted">Sumber: ${escape(doc.sumber)}</p>${isAdmin ? `<div class="actions"><button class="secondary" data-click="editFaq" data-id="${doc.id}">Ubah</button><button class="danger" data-click="deleteFaq" data-id="${doc.id}">Hapus</button></div>` : ''}</article>`).join('') : empty('Belum ada dokumen FAQ.')}</section>`;
}

function localFaqAnswer(text) {
  const lower = text.toLowerCase();
  const doc = data.documents.find((d) =>
    String(d.kataKunci || '')
      .toLowerCase()
      .split(/[,;\s]+/)
      .some((k) => k.length >= 3 && lower.includes(k))
  );
  if (doc) return { reply: doc.isi, sumber: doc.sumber };
  return {
    reply: 'Terima kasih telah bertanya. Untuk bantuan langsung seputar Pasar Sleman Unit 2, hubungi Pengurus Paguyuban (Pak Dedi: 0812-2700-4511) atau Posko Pasar (0274-868911).',
    sumber: null,
  };
}

async function sendChat(text) {
  const ctx = detectTelegramContext(text);
  const url = telegramLink(ctx);
  window.open(url, '_blank', 'noopener,noreferrer');
  chatMessages.push({ arah: 'user', html: text });
  chatMessages.push({
    arah: 'bot',
    html: `Membuka percakapan di Telegram resmi <strong>@AsistenPasarSleman_bot</strong>.<br><a href="${url}" target="_blank" rel="noopener noreferrer">Klik di sini jika tab Telegram belum terbuka ↗</a>`,
    sumber: 'Telegram Resmi Pasar Sleman 2',
  });
  appShell();
}

async function refresh(message) {
  const check = ++sessionCheck;
  try {
    const snapshot = await api();
    if (check !== sessionCheck) return;
    isAdmin = true;
    data = snapshot;
    appShell(typeof message === 'string' ? message : '');
  } catch {
    if (check !== sessionCheck) return;
    isAdmin = false;
    // Pastikan tetap memakai data bawaan yang aman (tanpa memblokir dengan pesan error peran admin)
    if (!data) data = structuredClone(FALLBACK_DATA);
    appShell();
  }
}

async function auth(form) {
  if (authMode === 'forgot') {
    await requestPasswordRecovery(form.email);
    notify('Jika akun terdaftar, tautan pemulihan akan dikirim ke email Anda.');
    return;
  }
  if (authMode === 'invite') currentUser = await acceptInvite(inviteToken, form.password);
  else if (authMode === 'reset') currentUser = await updateUser({ password: form.password });
  else currentUser = await login(form.email, form.password);
  inviteToken = null;
  authMode = 'login';
  await refresh('Berhasil masuk.');
}

async function perform(work, control) {
  if (busy) return;
  busy = true;
  if (control) control.disabled = true;
  notify();
  try {
    await work();
  } catch (error) {
    notify(error.message || waitMessage, true);
  } finally {
    busy = false;
    if (control) control.disabled = false;
  }
}

root.addEventListener('change', (event) => {
  const sel = event.target.closest('select[data-change="persona"]');
  if (!sel) return;
  chatPersona = sel.value;
  const welcome = {
    umum: 'Halo! Saya <strong>Asisten Pasar Sleman Unit 2</strong>. Silakan tanya jam buka gerbang, tarif parkir, atau aturan pasar.',
    sri: 'Halo <strong>Bu Sri</strong> (Lapak A-14, Blok A). Ketuk <strong>Cek Tagihan</strong> untuk melihat status iuran Anda.',
    budi: 'Halo <strong>Pak Budi</strong> (Lapak A-08 & B-03). Akun multi-lapak Anda terhubung.',
  }[chatPersona];
  chatMessages = [{ arah: 'bot', html: welcome, sumber: null }];
  appShell();
});

root.addEventListener('submit', (event) => {
  event.preventDefault();
  const form = event.target;
  const formData = new FormData(form, event.submitter);
  const input = Object.fromEntries(formData);
  const kind = form.dataset.form;
  void perform(async () => {
    if (kind === 'chat') {
      const msg = String(input.message || '').trim();
      if (msg) await sendChat(msg);
      return;
    }
    if (kind === 'auth') return auth(input);
    if (kind === 'filter') {
      filter = input.period;
      appShell();
      return;
    }
    if (kind === 'csv') {
      if (!(input.file instanceof File) || input.file.size > 500_000) throw new Error('Ukuran CSV maksimal 500 KB.');
      const result = Papa.parse(await input.file.text(), { header: true, skipEmptyLines: 'greedy', transformHeader: (key) => key.trim().toLowerCase() });
      const expected = ['nama', 'nomor_hp', 'nomor_lapak', 'blok', 'komoditas', 'periode', 'nominal', 'jatuh_tempo'];
      if (result.errors.length || result.meta.renamedHeaders || !expected.every((key) => result.meta.fields.includes(key))) {
        throw new Error('Format CSV tidak valid. Gunakan template untuk nama kolom.');
      }
      const saved = await api({ action: 'import', rows: result.data });
      await refresh(`${saved.count} tagihan diimpor.`);
      return;
    }
    if (kind === 'review' && input.decision === 'ditolak' && !input.reason.trim()) throw new Error('Alasan penolakan wajib diisi.');
    if (kind === 'upload') await api(formData);
    else if (kind === 'newBill') await api({ action: 'import', rows: [input] });
    else await api({ action: kind, ...input });
    editor = null;
    await refresh(kind === 'upload' ? 'Bukti masuk ke antrean verifikasi.' : 'Perubahan tersimpan.');
  }, event.submitter);
});

root.addEventListener('click', (event) => {
  const button = event.target.closest('button[data-click]');
  if (!button) return;
  const { click, mode, id, q, act } = button.dataset;
  void perform(async () => {
    if (click === 'openLogin') { authMode = 'login'; authView(); return; }
    if (click === 'backPublic') { authMode = 'login'; appShell(); return; }
    if (click === 'authMode') {
      if (authMode === 'reset' && currentUser) { await logout(); currentUser = null; }
      authMode = mode;
      authView();
      return;
    }
    if (click === 'logout') {
      await logout();
      ++sessionCheck;
      currentUser = null;
      isAdmin = false;
      data = structuredClone(FALLBACK_DATA);
      editor = null;
      filter = '';
      appShell('Anda telah keluar.');
      return;
    }
    if (click === 'resetChat') {
      chatMessages = [{ arah: 'bot', html: 'Percakapan diulang. Silakan ajukan pertanyaan Anda seputar Pasar Sleman Unit 2.', sumber: null }];
      appShell();
      return;
    }
    if (click === 'quickAsk' && q) { await sendChat(q); return; }
    if (click === 'quickAction') {
      if (act === 'cek-tagihan') {
        const msg =
          chatPersona === 'sri'
            ? '<strong>Lapak A-14 (Blok A)</strong><br>Nominal: <strong>Rp 150.000</strong> · Jatuh Tempo: 03 Des 2026<br>Status: <strong>Belum Bayar</strong>'
            : chatPersona === 'budi'
              ? '<strong>1. Lapak A-08</strong>: Rp 175.000 (Belum Bayar)<br><strong>2. Lapak B-03</strong>: Rp 150.000 (Belum Bayar)'
              : 'Pilih mode pedagang (Bu Sri / Pak Budi) di atas untuk simulasi cek tagihan lapak.';
        chatMessages.push({ arah: 'user', html: 'Cek Tagihan' }, { arah: 'bot', html: msg, sumber: null });
        appShell();
      } else if (act === 'aturan-pasar') {
        await sendChat('Jam buka gerbang selatan dan tarif parkir motor berapa?');
      } else if (act === 'komoditas') {
        await sendChat('Dimana lokasi blok sayur, daging, dan kelontong di Pasar Sleman 2?');
      } else if (act === 'pengurus') {
        chatMessages.push(
          { arah: 'user', html: 'Hubungi Pengurus' },
          { arah: 'bot', html: '<strong>Pengurus Paguyuban Unit 2:</strong><br>Pak Dedi • <code>0812-2700-4511</code><br>Posko Keamanan 24 Jam • <code>0274-868911</code>', sumber: null }
        );
        appShell();
      }
      return;
    }
    if (click === 'clear') { filter = ''; editor = null; appShell(); return; }
    if (click === 'close') { editor = null; appShell(); return; }
    if (['editBill', 'editFaq', 'upload'].includes(click)) {
      editor = { type: { editBill: 'bill', editFaq: 'faq', upload: 'upload' }[click], id: Number(id) };
      appShell();
      return;
    }
    const questions = { deleteBill: 'Hapus tagihan ini?', deleteFaq: 'Hapus dokumen FAQ ini?', cash: 'Catat pembayaran ini sebagai lunas tunai?' };
    if (questions[click] && window.confirm(questions[click])) {
      await api({ action: click, id });
      await refresh('Perubahan tersimpan.');
    }
  }, button);
});

window.addEventListener('hashchange', () => {
  if (authMode === 'login') {
    editor = null;
    appShell();
  }
});

// Boot aplikasi langsung terbuka untuk publik (tanpa memblokir login admin)
try {
  const callback = await handleAuthCallback();
  if (callback?.type === 'invite') {
    inviteToken = callback.token;
    authMode = 'invite';
    authView();
  } else if (callback?.type === 'recovery') {
    currentUser = callback.user;
    authMode = 'reset';
    authView();
  } else {
    currentUser = callback?.user ?? (await getUser().catch(() => null));
    appShell();
    if (currentUser) void refresh();
  }
} catch {
  appShell();
}
