import { chatAsistenPasar } from './pasarSlemanAI.mjs';
import {
  PASAR_FAQ_DOCS,
  isEmergencyQuery,
  isRestrictedQuery,
  matchFaqDoc,
} from './faqKnowledge.mjs';

export const TELEGRAM_BOT_USERNAME = 'AsistenPasarSleman_bot';
export const TELEGRAM_BOT_URL = `https://t.me/${TELEGRAM_BOT_USERNAME}`;

/**
 * 4 Tombol Inline Keyboard utama pada /start sesuai ketentuan Pasar Sleman Unit 2.
 */
export const MAIN_MENU_KEYBOARD = {
  inline_keyboard: [
    [
      { text: '1. Jam buka pasar', callback_data: 'faq_jam_buka' },
      { text: '2. Perubahan jadwal pedagang', callback_data: 'faq_perubahan_jadwal' },
    ],
    [
      { text: '3. Jadwal iuran', callback_data: 'faq_jadwal_iuran' },
      { text: '4. Informasi/layanan lain', callback_data: 'faq_info_lain' },
    ],
  ],
};

/**
 * Pemetaan callback_data dan payload ?start=... ke jawaban resmi.
 */
const MENU_ANSWERS = {
  faq_jam_buka:
    '<b>Jam Buka Pasar Sleman Unit 2</b>\n' +
    '• Gerbang Selatan (bongkar muat sayur & bahan pangan): <b>02.30 – 06.00 WIB</b> (kendaraan wajib keluar sebelum 06.00 WIB).\n' +
    '• Operasional pasar utama: <b>Setiap hari hingga 17.00 WIB</b>.\n' +
    '• Kantor Paguyuban (Lantai 2): <b>08.00 – 14.00 WIB</b>.\n\n' +
    '<i>Sumber: Surat Edaran Jam Pasar, Jan 2026</i>',

  faq_perubahan_jadwal:
    '<b>Perubahan Jadwal Pedagang</b>\n' +
    '• Pengajuan izin tutup lapak sementara, perubahan shift, atau pergantian petugas lapak disampaikan minimal <b>H-1</b> ke Kantor Paguyuban Lantai 2 (08.00 – 14.00 WIB).\n' +
    '• Atau hubungi Pengurus Paguyuban: <b>Pak Dedi</b> (<code>0812-2700-4511</code>).\n' +
    '• Penyesuaian jadwal saat hari besar diumumkan lewat surat edaran resmi dan bot ini.\n\n' +
    '<i>Sumber: Pengumuman Paguyuban Unit 2, 2026</i>',

  faq_jadwal_iuran:
    '<b>Jadwal & Cara Pembayaran Iuran Lapak</b>\n' +
    '• Jatuh tempo setiap <b>tanggal 3 bulan berikutnya</b>.\n' +
    '• Transfer ke <b>Bank BPD DIY</b> a.n. Paguyuban Pasar Sleman 2 (No. Rek: <code>004.221.008912</code>).\n' +
    '• Atau bayar tunai di Kantor Paguyuban Lantai 2 pukul <b>08.00 – 14.00 WIB</b>.\n' +
    '• Keterlambatan lebih dari 7 hari akan menerima teguran tertulis.\n\n' +
    '<i>Sumber: Surat Edaran Paguyuban Unit 2, Feb 2026</i>',

  faq_info_lain:
    '<b>Informasi & Layanan Lain Pasar Sleman Unit 2</b>\n' +
    '• <b>Tarif Parkir Resmi:</b> Motor Rp 2.000 · Mobil Rp 4.000 · Pikap Rp 6.000.\n' +
    '• <b>Kebersihan:</b> Pilah sampah organik & plastik sebelum pukul 15.00 WIB.\n' +
    '• <b>Izin Renovasi Kios:</b> Ajukan ke Kantor UPTD Wilayah II minimal H-3.\n' +
    '• <b>Kontak Pengurus Paguyuban:</b> Pak Dedi (<code>0812-2700-4511</code>).\n' +
    '• <b>Posko Keamanan & Darurat (24 Jam):</b> <code>0274-868911</code> / <code>0811-2650-911</code>.\n\n' +
    'Silakan ketik pertanyaan lain langsung di chat ini jika masih membutuhkan bantuan.',
};

const START_PAYLOAD_MAP = {
  jam_buka: 'faq_jam_buka',
  perubahan_jadwal: 'faq_perubahan_jadwal',
  jadwal_iuran: 'faq_jadwal_iuran',
  info_lain: 'faq_info_lain',
};

export function getWelcomeMessage(firstName = '') {
  const sapaan = firstName ? `Halo <b>${escapeHtml(firstName)}</b>!` : 'Halo!';
  return (
    `${sapaan} Selamat datang di <b>Asisten Pasar Sleman Unit 2</b>.\n\n` +
    'Ada keperluan apa hari ini? Silakan pilih salah satu menu tombol di bawah, atau ketik langsung pertanyaan Anda.'
  );
}

function escapeHtml(str) {
  return String(str || '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

async function callTelegramApi(token, method, payload) {
  if (!token) return { ok: false, skipped: 'no_token' };
  const res = await fetch(`https://api.telegram.org/bot${token}/${method}`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload),
  });
  return { ok: res.ok, status: res.status };
}

export async function sendTelegramMessage(token, chatId, text, replyMarkup = null) {
  const payload = {
    chat_id: chatId,
    text,
    parse_mode: 'HTML',
  };
  if (replyMarkup) {
    payload.reply_markup = replyMarkup;
  }
  return callTelegramApi(token, 'sendMessage', payload);
}

export async function answerTelegramCallback(token, callbackQueryId, text = '') {
  const payload = { callback_query_id: callbackQueryId };
  if (text) payload.text = text;
  return callTelegramApi(token, 'answerCallbackQuery', payload);
}

export function getMenuAnswer(callbackData) {
  return MENU_ANSWERS[callbackData] || null;
}

/**
 * Membangun balasan teks bebas menggunakan guardrails + FAQ + Gemini AI (opsional).
 */
export async function buildTextReply(text, firstName = '') {
  const clean = String(text || '').trim();

  // Tangani /start dan deep-link payload (contoh: /start jam_buka)
  if (clean === '/start' || clean.startsWith('/start ')) {
    const startArg = clean.split(/\s+/)[1] || '';
    const mappedCallback = START_PAYLOAD_MAP[startArg];
    if (mappedCallback && MENU_ANSWERS[mappedCallback]) {
      return {
        text: `${getWelcomeMessage(firstName)}\n\n${MENU_ANSWERS[mappedCallback]}`,
        replyMarkup: MAIN_MENU_KEYBOARD,
        intent: mappedCallback,
      };
    }
    return {
      text: getWelcomeMessage(firstName),
      replyMarkup: MAIN_MENU_KEYBOARD,
      intent: 'start_menu',
    };
  }

  if (/^(halo|hai|hi|selamat pagi|selamat siang|selamat sore|menu)$/i.test(clean)) {
    return {
      text: getWelcomeMessage(firstName),
      replyMarkup: MAIN_MENU_KEYBOARD,
      intent: 'greeting_menu',
    };
  }

  if (isEmergencyQuery(clean)) {
    return {
      text:
        '<b>KONTAK DARURAT PASAR SLEMAN UNIT 2 (24 JAM):</b>\n' +
        '• Posko Keamanan & Kebakaran Pasar: <code>0274-868911</code> / <code>0811-2650-911</code>\n' +
        '• Pemadam Kebakaran Sleman: <code>113</code>\n\n' +
        '<i>Sumber: Panduan Tanggap Darurat Pasar Sleman, 2026</i>',
      replyMarkup: MAIN_MENU_KEYBOARD,
      intent: 'darurat',
    };
  }

  if (isRestrictedQuery(clean)) {
    return {
      text:
        'Maaf, asisten hanya dapat menampilkan informasi aturan resmi pasar dan layanan umum. ' +
        'Data pribadi pedagang lain serta dokumen internal UPTD bersifat rahasia.',
      replyMarkup: MAIN_MENU_KEYBOARD,
      intent: 'restricted',
    };
  }

  const matchedFaq = matchFaqDoc(clean);
  const faqContext = matchedFaq ? [matchedFaq] : PASAR_FAQ_DOCS;

  const aiRes = await chatAsistenPasar({
    message: clean,
    faqContext,
    role: 'pengguna_telegram',
  });

  if (aiRes.ok && aiRes.source === 'gemini' && aiRes.data?.reply) {
    const sourceNote = matchedFaq ? `\n\n<i>Sumber: ${escapeHtml(matchedFaq.sumber)}</i>` : '';
    return {
      text: `${escapeHtml(aiRes.data.reply)}${sourceNote}`,
      replyMarkup: MAIN_MENU_KEYBOARD,
      intent: 'gemini_reply',
    };
  }

  if (matchedFaq) {
    return {
      text: `${escapeHtml(matchedFaq.isi_chunk)}\n\n<i>Sumber: ${escapeHtml(matchedFaq.sumber)}</i>`,
      replyMarkup: MAIN_MENU_KEYBOARD,
      intent: 'faq_match',
    };
  }

  return {
    text:
      'Terima kasih telah menghubungi <b>Asisten Pasar Sleman Unit 2</b>.\n' +
      'Informasi tersebut belum tersedia di jawaban otomatis. Silakan pilih salah satu tombol menu di bawah atau hubungi Pengurus Paguyuban (<b>Pak Dedi</b>: <code>0812-2700-4511</code>).',
    replyMarkup: MAIN_MENU_KEYBOARD,
    intent: 'fallback_menu',
  };
}

/**
 * Handler utama pemrosesan update Telegram (Webhook POST).
 * Digunakan bersama oleh Vercel (/api/telegram.mjs) dan Netlify (/netlify/functions/telegram.mts).
 */
export async function processTelegramUpdate(update, token = process.env.TELEGRAM_BOT_TOKEN || '') {
  // 1. Tangani klik tombol inline keyboard (callback_query)
  if (update?.callback_query) {
    const cb = update.callback_query;
    const cbId = cb.id;
    const chatId = cb.message?.chat?.id ?? cb.from?.id;
    const data = String(cb.data || '');

    if (cbId && token) {
      await answerTelegramCallback(token, cbId);
    }

    const answerText = getMenuAnswer(data);
    if (!chatId) {
      return { ok: true, type: 'callback_query', skipped: 'no_chat_id' };
    }

    const replyText =
      answerText ||
      'Maaf, pilihan menu belum dikenali. Silakan ketik /start untuk menampilkan menu utama.';

    const sentRes = token
      ? await sendTelegramMessage(token, chatId, replyText, MAIN_MENU_KEYBOARD)
      : { ok: false, skipped: 'no_token' };

    return {
      ok: true,
      type: 'callback_query',
      callback_data: data,
      chat_id: chatId,
      sent: Boolean(sentRes.ok),
      reply_preview: replyText.slice(0, 120),
    };
  }

  // 2. Tangani pesan teks (/start atau pesan bebas)
  const message = update?.message || update?.edited_message;
  const chatId = message?.chat?.id;
  if (!chatId) {
    return { ok: true, skipped: 'no_chat_id' };
  }

  const text = String(message?.text || '').trim();
  const firstName = message?.from?.first_name || '';

  const reply = text
    ? await buildTextReply(text, firstName)
    : {
        text: 'Saat ini bot memproses pesan teks dan tombol menu. Silakan ketik /start atau pilih keperluan Anda di bawah.',
        replyMarkup: MAIN_MENU_KEYBOARD,
        intent: 'non_text',
      };

  const sentRes = token
    ? await sendTelegramMessage(token, chatId, reply.text, reply.replyMarkup)
    : { ok: false, skipped: 'no_token' };

  return {
    ok: true,
    type: 'message',
    intent: reply.intent,
    chat_id: chatId,
    sent: Boolean(sentRes.ok),
    reply_preview: reply.text.slice(0, 120),
  };
}
