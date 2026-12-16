import { chatAsistenPasar } from '../../ai/pasarSlemanAI.mjs';
import {
  PASAR_FAQ_DOCS,
  isEmergencyQuery,
  isRestrictedQuery,
  matchFaqDoc,
} from '../../ai/faqKnowledge.mjs';

export const config = { path: '/api/telegram' };

const json = (data: unknown, status = 200) =>
  Response.json(data, { status, headers: { 'Cache-Control': 'no-store' } });

async function sendTelegramMessage(token: string, chatId: number | string, text: string) {
  const response = await fetch(`https://api.telegram.org/bot${token}/sendMessage`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      chat_id: chatId,
      text,
      parse_mode: 'HTML',
    }),
  });
  return response.ok;
}

async function buildBotReply(text: string): Promise<string> {
  const clean = text.trim();

  if (clean === '/start' || clean.toLowerCase() === 'halo' || clean.toLowerCase() === 'hai') {
    return (
      'Halo! Selamat datang di <b>Asisten Pasar Sleman Unit 2</b>.\n\n' +
      'Anda dapat menanyakan jam operasional gerbang, tarif parkir resmi, rekening iuran lapak, aturan kebersihan, atau informasi komoditas pasar.'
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
      'Maaf, asisten hanya menampilkan informasi aturan resmi pasar dan layanan umum. ' +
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

export default async function handler(request: Request) {
  if (request.method === 'GET') {
    return json({
      ok: true,
      service: 'Pasar Sleman 2 Telegram Webhook',
      hasToken: Boolean(process.env.TELEGRAM_BOT_TOKEN),
    });
  }

  if (request.method !== 'POST') {
    return json({ ok: true, ignored: true });
  }

  try {
    const update = await request.json().catch(() => ({})) as {
      message?: { chat?: { id?: number | string }; text?: string };
      edited_message?: { chat?: { id?: number | string }; text?: string };
    };
    const message = update.message || update.edited_message;
    const chatId = message?.chat?.id;
    const text = message?.text || '';

    if (!chatId) {
      return json({ ok: true, skipped: 'no_chat_id' });
    }

    const replyText = text
      ? await buildBotReply(text)
      : 'Saat ini bot menerima pesan teks. Silakan ketik pertanyaan Anda terkait Pasar Sleman Unit 2.';

    const token = process.env.TELEGRAM_BOT_TOKEN || '';
    let sent = false;
    if (token) {
      sent = await sendTelegramMessage(token, chatId, replyText);
    }

    return json({ ok: true, chat_id: chatId, sent });
  } catch (error) {
    console.error('Telegram webhook error:', error);
    return json({ ok: true, handled_error: true });
  }
}
