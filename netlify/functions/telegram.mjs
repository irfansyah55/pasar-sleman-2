import { chatAsistenPasar } from '../../ai/pasarSlemanAI.mjs';
import {
  PASAR_FAQ_DOCS,
  isEmergencyQuery,
  isRestrictedQuery,
  matchFaqDoc,
} from '../../ai/faqKnowledge.mjs';

function jsonReply(statusCode, body) {
  return {
    statusCode,
    headers: { 'Content-Type': 'application/json; charset=UTF-8' },
    body: JSON.stringify(body),
  };
}

/**
 * Mengirim balasan ke Telegram Bot API sendMessage.
 */
async function sendTelegramMessage(token, chatId, text) {
  const url = `https://api.telegram.org/bot${token}/sendMessage`;
  const res = await fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      chat_id: chatId,
      text,
      parse_mode: 'HTML',
    }),
  });
  return res.ok;
}

/**
 * Menentukan balasan asisten untuk pesan teks Telegram.
 */
async function buildBotReply(text) {
  const clean = String(text || '').trim();

  if (clean === '/start' || clean.toLowerCase() === 'halo' || clean.toLowerCase() === 'hai') {
    return (
      'Halo! Selamat datang di <b>Asisten Pasar Sleman Unit 2</b>.\n\n' +
      'Anda bisa bertanya tentang jam operasional, tarif parkir, rekening iuran lapak, kebersihan, atau komoditas pasar. ' +
      'Untuk layanan cepat, cukup ketik pertanyaan Anda.'
    );
  }

  if (isEmergencyQuery(clean)) {
    return (
      '<b>KONTAK DARURAT PASAR SLEMAN UNIT 2 (24 JAM):</b>\n' +
      'Posko Keamanan & Kebakaran Pasar: <code>0274-868911</code> / <code>0811-2650-911</code>\n' +
      'Pemadam Kebakaran Sleman: <code>113</code>\n' +
      '<i>Sumber: Panduan Tanggap Darurat Pasar Sleman, 2026</i>'
    );
  }

  if (isRestrictedQuery(clean)) {
    return (
      'Maaf, asisten hanya dapat memberikan informasi aturan resmi pasar dan layanan umum. ' +
      'Data pribadi pedagang lain serta dokumen internal UPTD bersifat rahasia.'
    );
  }

  const matchedFaq = matchFaqDoc(clean);
  const faqContext = matchedFaq ? [matchedFaq] : PASAR_FAQ_DOCS;

  const aiRes = await chatAsistenPasar({
    message: clean,
    faqContext,
    role: 'pengguna_telegram',
  });

  if (aiRes.ok && aiRes.source === 'gemini' && aiRes.data?.reply) {
    const sourceNote = matchedFaq ? `\n\n<i>Sumber: ${matchedFaq.sumber}</i>` : '';
    return `${aiRes.data.reply}${sourceNote}`;
  }

  if (matchedFaq) {
    return `${matchedFaq.isi_chunk}\n\n<i>Sumber: ${matchedFaq.sumber}</i>`;
  }

  return (
    'Terima kasih telah menghubungi <b>Asisten Pasar Sleman Unit 2</b>.\n' +
    'Info tersebut belum ditemukan di FAQ otomatis. Silakan hubungi Pengurus Paguyuban (Pak Dedi: <code>0812-2700-4511</code>) atau Posko Pasar (<code>0274-868911</code>).'
  );
}

/**
 * Handler Webhook Telegram Netlify (/api/telegram -> /.netlify/functions/telegram)
 * Selalu mengembalikan HTTP 200 OK agar webhook Telegram tidak gagal/retry berulang.
 */
export async function handler(event) {
  if (event.httpMethod === 'GET') {
    return jsonReply(200, {
      ok: true,
      service: 'Pasar Sleman 2 Telegram Webhook',
      hasToken: Boolean(process.env.TELEGRAM_BOT_TOKEN),
    });
  }

  if (event.httpMethod !== 'POST') {
    return jsonReply(200, { ok: true, ignored: true });
  }

  try {
    const update = JSON.parse(event.body || '{}');
    const message = update.message || update.edited_message || null;
    const chatId = message?.chat?.id;
    const text = message?.text || '';

    if (!chatId) {
      return jsonReply(200, { ok: true, skipped: 'no_chat_id' });
    }

    const replyText = text
      ? await buildBotReply(text)
      : 'Saat ini bot menerima pesan teks. Silakan ketik pertanyaan Anda terkait Pasar Sleman Unit 2.';

    const token = process.env.TELEGRAM_BOT_TOKEN || '';
    if (token) {
      await sendTelegramMessage(token, chatId, replyText);
    }

    return jsonReply(200, {
      ok: true,
      chat_id: chatId,
      sent: Boolean(token),
    });
  } catch (err) {
    console.error('Telegram webhook error:', err?.message || err);
    return jsonReply(200, { ok: true, handled_error: true });
  }
}
