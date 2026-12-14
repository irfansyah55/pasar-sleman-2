import { acceptInvite, getUser, handleAuthCallback, login, logout, requestPasswordRecovery, updateUser } from '@netlify/identity';
import Papa from 'papaparse';
import './style.css';

const root = document.querySelector('#app');
const pages = { verifikasi: 'Verifikasi Bukti Bayar', tagihan: 'Data Tagihan', faq: 'Eskalasi & FAQ', simulasi: 'Simulasi Bot' };
const labels = { belum_bayar: 'Belum bayar', menunggu_verifikasi: 'Menunggu verifikasi', lunas: 'Lunas', ditolak: 'Ditolak', disetujui: 'Disetujui', menunggu: 'Menunggu' };
const money = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
const date = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeZone: 'Asia/Jakarta' });
const localDate = () => new Intl.DateTimeFormat('sv-SE', { timeZone: 'Asia/Jakarta', year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date());
const showDate = (value) => value ? date.format(new Date(value)) : '—';
const escape = (value = '') => String(value ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char]);
const page = () => Object.hasOwn(pages, location.hash.slice(1)) ? location.hash.slice(1) : 'verifikasi';
const field = (title, name, value = '', type = 'text', attributes = 'required') => `<label>${title}<input name="${name}" type="${type}" value="${escape(value)}" ${attributes}></label>`;
const area = (title, name, value = '', attributes = 'required') => `<label>${title}<textarea name="${name}" ${attributes}>${escape(value)}</textarea></label>`;
const status = (value) => `<span class="pill ${escape(value)}">${escape(labels[value] ?? value)}</span>`;
const empty = (message) => `<p class="empty">${message}</p>`;
const waitMessage = 'Layanan belum dapat dihubungi. Coba lagi.';
const firstLoad = 'Memuat data dashboard…';
let currentUser;
let data;
let editor;
let filter = '';
let simulation;
let authMode = 'login';
let inviteToken;
let busy = false;
let sessionCheck = 0;

async function api(body) {
  let response;
  try {
    const init = body === undefined ? {} : body instanceof FormData ? { method: 'POST', body }
      : { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) };
    response = await fetch('/api/dashboard', { ...init, cache: 'no-store' });
  } catch { throw new Error(waitMessage); }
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
  const title = { login: 'Masuk ke Dashboard Admin', forgot: 'Atur ulang kata sandi', reset: 'Buat kata sandi baru', invite: 'Terima undangan admin' }[authMode];
  const newPassword = authMode === 'reset' || authMode === 'invite';
  root.innerHTML = `<div class="login">
    <section class="brand">
      <span class="mark" aria-hidden="true">PS</span>
      <p class="eyebrow">Pasar Sleman Unit 2</p>
      <h1>Asisten<br>Pasar Sleman</h1>
      <p>Verifikasi pembayaran, kelola tagihan, dan tanggapi pertanyaan pedagang dari satu dashboard.</p>
      <span class="brand-caption">PORTAL PENGELOLA PASAR</span>
    </section>
    <section class="login-panel">
      <div><p class="eyebrow">Akses pengurus</p><h2>${title}</h2>
      <p class="muted">${authMode === 'login' ? 'Gunakan email dan kata sandi akun admin yang telah diundang.' : authMode === 'forgot' ? 'Masukkan email akun untuk menerima tautan pemulihan.' : 'Gunakan minimal 8 karakter untuk kata sandi baru.'}</p>
      <div id="notice" class="notice" role="status" hidden></div>
      <form data-form="auth">
        ${newPassword ? '' : field('Email', 'email', '', 'email', 'required autocomplete="username"')}
        ${authMode === 'forgot' ? '' : field(newPassword ? 'Kata sandi baru' : 'Kata sandi', 'password', '', 'password', newPassword ? 'required minlength="8" autocomplete="new-password"' : 'required autocomplete="current-password"')}
        <button type="submit">${authMode === 'login' ? 'Masuk' : authMode === 'forgot' ? 'Kirim tautan pemulihan' : 'Simpan kata sandi'}</button>
      </form>
      <button class="link" data-click="authMode" data-mode="${authMode === 'login' ? 'forgot' : 'login'}">${authMode === 'login' ? 'Lupa kata sandi?' : 'Kembali ke halaman masuk'}</button></div>
    </section>
  </div>`;
  root.setAttribute('aria-busy', 'false');
}

function adminView(error) {
  const active = page();
  root.innerHTML = `<div class="layout"><aside class="sidebar">
    <a class="site" href="#verifikasi"><span class="mark">PS</span><span><strong>Pasar Sleman</strong><small>Dashboard Admin</small></span></a>
    <nav aria-label="Menu dashboard">${Object.entries(pages).map(([key, title], index) => `<a href="#${key}" ${active === key ? 'aria-current="page"' : ''}><small>0${index + 1}</small> ${title}</a>`).join('')}</nav>
    <div class="account"><span>${escape(data?.user || currentUser?.email || 'Admin')}</span><button class="secondary" data-click="logout">Keluar</button></div>
    </aside><section class="content"><header><p class="eyebrow">Operasional pasar / Unit 2</p><h1>${pages[active]}</h1></header>
    <div id="notice" class="notice" role="status" tabindex="-1" hidden></div>
    ${data ? ({ verifikasi: verificationView, tagihan: billView, faq: faqView, simulasi: simulationView })[active]() : `<div class="card"><p role="status">${error ? escape(error) : firstLoad}</p>${error ? '<button data-click="reload">Muat ulang</button>' : ''}</div>`}
    </section></div>`;
  root.setAttribute('aria-busy', 'false');
}

function verificationView() {
  const waiting = data.receipts.filter((item) => item.status === 'menunggu');
  const history = data.receipts.filter((item) => item.status !== 'menunggu');
  const billById = new Map(data.bills.map((item) => [item.id, item]));
  const receipt = (item) => {
    const invoice = billById.get(item.tagihanId);
    return `<article class="entry"><div class="entry-heading"><div><h3>${escape(invoice?.nama ?? 'Bukti pembayaran')}</h3><p class="muted">${escape(invoice?.nomorLapak)} · ${escape(invoice?.periode)} · ${invoice ? money.format(invoice.nominal) : '—'}</p></div>${status(item.status)}</div>
      <p class="muted">Masuk ${showDate(item.dibuat)}${item.diverifikasi ? ` · Diputuskan ${showDate(item.diverifikasi)}` : ''}</p>
      <a class="file-link" href="/api/dashboard?bukti=${item.id}" download>Unduh bukti bayar</a>
      ${item.status === 'menunggu' ? `<form class="review" data-form="review"><input type="hidden" name="id" value="${item.id}">${area('Catatan (wajib jika menolak)', 'reason', '', 'maxlength="1000"')}<div class="actions"><button name="decision" value="disetujui">Setujui</button><button class="danger" name="decision" value="ditolak">Tolak</button></div></form>` : `<p>${escape(item.catatan)}</p>`}</article>`;
  };
  return `<p class="intro">Tinjau bukti transfer dan catat keputusan pembayaran pedagang.</p>
    <div class="stats"><div><span>Menunggu</span><strong>${waiting.length}</strong></div><div><span>Disetujui</span><strong>${history.filter((item) => item.status === 'disetujui').length}</strong></div><div><span>Ditolak</span><strong>${history.filter((item) => item.status === 'ditolak').length}</strong></div></div>
    <section class="card"><h2>Antrean verifikasi</h2>${waiting.length ? waiting.map(receipt).join('') : empty('Belum ada bukti bayar yang perlu diverifikasi. Unggah bukti dari menu Data Tagihan.')}</section>
    <section class="card"><h2>Riwayat keputusan</h2>${history.length ? history.map(receipt).join('') : empty('Belum ada keputusan verifikasi.')}</section>`;
}

const billFields = (invoice = {}) => `<div class="fields">${field('Periode', 'periode', invoice.periode ?? localDate().slice(0, 7), 'month')}${field('Nominal (Rp)', 'nominal', invoice.nominal, 'number', 'required min="1" max="2147483647"')}${field('Jatuh tempo', 'jatuh_tempo', invoice.jatuhTempo ?? localDate(), 'date')}</div>`;

function billView() {
  const rows = data.bills.filter((item) => item.periode.includes(filter.trim()));
  const edited = editor?.type === 'bill' && data.bills.find((item) => item.id === editor.id);
  const upload = editor?.type === 'upload' && data.bills.find((item) => item.id === editor.id);
  return `<p class="intro">Catat iuran lapak, impor tagihan dari spreadsheet, dan unggah bukti transfer.</p>
    <section class="card"><h2>Tambah tagihan</h2><form data-form="newBill">
      <div class="fields">${field('Nama pedagang', 'nama')}${field('Nomor HP', 'nomor_hp', '', 'tel')}${field('Nomor lapak', 'nomor_lapak')}${field('Blok', 'blok')}${field('Komoditas', 'komoditas', '', 'text', 'maxlength="80"')}</div>${billFields()}<button>Simpan tagihan</button></form></section>
    <section class="card"><h2>Impor CSV</h2><p class="muted">Maksimal 250 baris. Ekspor spreadsheet Anda ke CSV sebelum mengunggahnya.</p>
      <a class="file-link" download="template-tagihan.csv" href="data:text/csv;charset=utf-8,nama%2Cnomor_hp%2Cnomor_lapak%2Cblok%2Ckomoditas%2Cperiode%2Cnominal%2Cjatuh_tempo%0A">Unduh template CSV</a>
      <form data-form="csv">${field('Berkas CSV', 'file', '', 'file', 'required accept=".csv,text/csv"')}<button>Impor tagihan</button></form></section>
    <section class="card"><h2>Daftar tagihan</h2><form class="actions" data-form="filter">${field('Filter periode', 'period', filter, 'month', '')}<button class="secondary">Terapkan filter</button><button type="button" class="link" data-click="clear">Reset</button></form>
    ${edited ? `<form class="entry" data-form="editBill"><h3>Ubah tagihan ${escape(edited.nomorLapak)}</h3><input type="hidden" name="id" value="${edited.id}">${billFields(edited)}<div class="actions"><button>Simpan</button><button type="button" class="secondary" data-click="close">Batal</button></div></form>` : ''}
    ${upload ? `<form class="entry" data-form="upload"><h3>Unggah bukti untuk ${escape(upload.nomorLapak)}</h3><input type="hidden" name="id" value="${upload.id}">${field('Bukti bayar (PNG, JPEG, atau PDF, maksimal 4 MB)', 'file', '', 'file', 'required accept="image/png,image/jpeg,application/pdf"')}<div class="actions"><button>Kirim ke antrean</button><button type="button" class="secondary" data-click="close">Batal</button></div></form>` : ''}
    ${rows.length ? `<div class="scroll"><table><thead><tr><th>Pedagang</th><th>Periode</th><th>Nominal</th><th>Jatuh tempo</th><th>Status</th><th>Tindakan</th></tr></thead><tbody>${rows.map((item) => `<tr><td><strong>${escape(item.nama)}</strong><br><small>${escape(item.nomorLapak)} · ${escape(item.blok)}</small></td><td>${escape(item.periode)}</td><td>${money.format(item.nominal)}</td><td>${showDate(item.jatuhTempo)}</td><td>${status(item.status)} ${item.metodeBayar && item.status === 'lunas' ? `<small>${escape(item.metodeBayar)}</small>` : ''}</td><td><div class="row-actions">
    ${item.status === 'belum_bayar' ? `<button class="link" data-click="editBill" data-id="${item.id}">Ubah</button><button class="link" data-click="deleteBill" data-id="${item.id}">Hapus</button>` : ''}
    ${['belum_bayar', 'ditolak'].includes(item.status) ? `<button class="link" data-click="upload" data-id="${item.id}">Unggah bukti</button><button class="link" data-click="cash" data-id="${item.id}">Catat tunai</button>` : '—'}</div></td></tr>`).join('')}</tbody></table></div>` : empty('Tidak ada tagihan untuk ditampilkan.')}</section>`;
}

function faqView() {
  const item = (editor?.type === 'faq' && data.documents.find((doc) => doc.id === editor.id)) || {};
  return `<p class="intro">Tinjau pertanyaan yang belum terjawab dan pelihara katalog pengetahuan pasar.</p>
    <section class="card"><h2>Pertanyaan eskalasi</h2>${data.questions.length ? data.questions.map((question) => `<article class="entry"><div class="entry-heading"><h3>${escape(question.pertanyaan)}</h3><small>${showDate(question.dibuat)}</small></div>${question.ditinjau ? `<p>Selesai: ${escape(question.catatan)}</p>` : `<form data-form="resolve"><input type="hidden" name="id" value="${question.id}">${area('Catatan pengurus', 'catatan', '', 'required maxlength="1000"')}<button>Tandai selesai</button></form>`}</article>`).join('') : empty('Belum ada pertanyaan yang perlu ditinjau.')}</section>
    <section class="card"><h2>${item.id ? 'Ubah dokumen FAQ' : 'Tambah dokumen FAQ'}</h2><form data-form="saveFaq"><input type="hidden" name="id" value="${item.id || ''}"><div class="fields">
    ${field('Judul', 'judul', item.judul)}${field('Kategori', 'kategori', item.kategori ?? 'Aturan Pasar')}${field('Sumber', 'sumber', item.sumber)}${field('Versi', 'versi', item.versi ?? 'v1.0')}${field('Berlaku sejak', 'berlaku', item.berlaku ?? localDate(), 'date')}
    <label>Akses<select name="akses"><option value="publik">Publik</option><option value="pedagang" ${item.akses === 'pedagang' ? 'selected' : ''}>Pedagang</option></select></label></div>
    ${field('Kata kunci (pisahkan dengan koma)', 'kataKunci', item.kataKunci)}${area('Isi dokumen', 'isi', item.isi, 'required maxlength="10000"')}<div class="actions"><button>Simpan FAQ</button>${item.id ? '<button type="button" class="secondary" data-click="close">Batal</button>' : ''}</div></form></section>
    <section class="card"><h2>Katalog FAQ</h2>${data.documents.length ? data.documents.map((doc) => `<article class="entry"><div class="entry-heading"><div><h3>${escape(doc.judul)}</h3><p class="muted">${escape(doc.kategori)} · ${escape(doc.akses)} · ${escape(doc.versi)}</p></div></div><p>${escape(doc.isi)}</p><p class="muted">Sumber: ${escape(doc.sumber)}</p><div class="actions"><button class="secondary" data-click="editFaq" data-id="${doc.id}">Ubah</button><button class="danger" data-click="deleteFaq" data-id="${doc.id}">Hapus</button></div></article>`).join('') : empty('Belum ada dokumen FAQ.')}</section>`;
}

function simulationView() {
  return `<p class="intro">Uji pencocokan kata kunci pada dokumen FAQ publik. Simulasi ini tidak menghubungi Telegram.</p>
    <section class="card"><h2>Uji pertanyaan pedagang</h2><form data-form="simulate">${area('Pertanyaan', 'question', simulation?.question, 'required maxlength="1000"')}<button>Kirim pertanyaan</button></form>
    ${simulation ? `<article class="entry" role="status"><h3>Jawaban bot</h3><p>${escape(simulation.answer)}</p>${simulation.source ? `<p class="muted">Sumber: ${escape(simulation.source)}</p>` : ''}</article>` : ''}</section>`;
}

async function refresh(message) {
  const check = ++sessionCheck;
  try {
    const snapshot = await api();
    if (check !== sessionCheck) return;
    data = snapshot;
    adminView();
    if (typeof message === 'string') notify(message);
  } catch (error) {
    if (check !== sessionCheck) return;
    data = null;
    if (error.status === 401) {
      currentUser = null;
      authView();
      notify(error.message, true);
    } else adminView(error.message);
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
  adminView();
  await refresh();
}

async function perform(work, control) {
  if (busy) return;
  busy = true;
  if (control) control.disabled = true;
  notify();
  try { await work(); }
  catch (error) { notify(error.message || waitMessage, true); }
  finally { busy = false; if (control) control.disabled = false; }
}

root.addEventListener('submit', (event) => {
  event.preventDefault();
  const form = event.target;
  const formData = new FormData(form, event.submitter);
  const input = Object.fromEntries(formData);
  const kind = form.dataset.form;
  void perform(async () => {
    if (kind === 'auth') return auth(input);
    if (kind === 'filter') { filter = input.period; adminView(); return; }
    if (kind === 'csv') {
      if (!(input.file instanceof File) || input.file.size > 500_000) throw new Error('Ukuran CSV maksimal 500 KB.');
      const result = Papa.parse(await input.file.text(), { header: true, skipEmptyLines: 'greedy', transformHeader: (key) => key.trim().toLowerCase() });
      const expected = ['nama', 'nomor_hp', 'nomor_lapak', 'blok', 'komoditas', 'periode', 'nominal', 'jatuh_tempo'];
      if (result.errors.length || result.meta.renamedHeaders || !expected.every((key) => result.meta.fields.includes(key))) throw new Error('Format CSV tidak valid. Gunakan template untuk nama kolom.');
      const saved = await api({ action: 'import', rows: result.data });
      await refresh(`${saved.count} tagihan diimpor.`);
      return;
    }
    if (kind === 'review' && input.decision === 'ditolak' && !input.reason.trim()) throw new Error('Alasan penolakan wajib diisi.');
    if (kind === 'simulate') {
      simulation = { ...await api({ action: kind, ...input }), question: input.question };
      await refresh();
      return;
    }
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
  const { click, mode, id } = button.dataset;
  void perform(async () => {
    if (click === 'authMode') {
      if (authMode === 'reset' && currentUser) { await logout(); currentUser = null; }
      authMode = mode; authView(); return;
    }
    if (click === 'logout') {
      await logout(); ++sessionCheck; currentUser = null; data = null; editor = null; simulation = null; filter = ''; authView(); return;
    }
    if (click === 'reload') return refresh();
    if (click === 'clear') { filter = ''; editor = null; adminView(); return; }
    if (click === 'close') { editor = null; adminView(); return; }
    if (['editBill', 'editFaq', 'upload'].includes(click)) {
      editor = { type: { editBill: 'bill', editFaq: 'faq', upload: 'upload' }[click], id: Number(id) };
      adminView();
      root.querySelector(`form[data-form="${{ editBill: 'editBill', editFaq: 'saveFaq', upload: 'upload' }[click]}"] input:not([type="hidden"])`)?.focus();
      return;
    }
    const questions = { deleteBill: 'Hapus tagihan ini?', deleteFaq: 'Hapus dokumen FAQ ini?', cash: 'Catat pembayaran ini sebagai lunas tunai?' };
    if (questions[click] && window.confirm(questions[click])) {
      await api({ action: click, id });
      await refresh('Perubahan tersimpan.');
    }
  }, button);
});

window.addEventListener('hashchange', () => { if (currentUser && authMode === 'login') { editor = null; adminView(); } });

try {
  const callback = await handleAuthCallback();
  if (callback?.type === 'invite') { inviteToken = callback.token; authMode = 'invite'; authView(); }
  else if (callback?.type === 'recovery') { currentUser = callback.user; authMode = 'reset'; authView(); }
  else {
    currentUser = callback?.user ?? await getUser();
    if (currentUser) { adminView(); void refresh(); }
    else authView();
  }
} catch {
  authView();
  notify('Sesi atau tautan tidak dapat diproses. Silakan masuk kembali.', true);
}
