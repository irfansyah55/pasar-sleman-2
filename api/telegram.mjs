import { processTelegramUpdate } from '../ai/telegramCore.mjs';

/**
 * Handler Webhook Telegram untuk Vercel Serverless Function (/api/telegram).
 * Membaca TELEGRAM_BOT_TOKEN dari environment variable (tanpa hardcode rahasia).
 * Selalu merespons HTTP 200 OK agar webhook Telegram tidak gagal/retry berulang.
 */
export default async function handler(req, res) {
  if (req.method === 'GET') {
    return res.status(200).json({
      ok: true,
      platform: 'vercel',
      service: 'Asisten Pasar Sleman 2 Telegram Webhook',
      hasToken: Boolean(process.env.TELEGRAM_BOT_TOKEN),
    });
  }

  if (req.method !== 'POST') {
    return res.status(200).json({ ok: true, ignored: true });
  }

  try {
    const update = typeof req.body === 'string' ? JSON.parse(req.body || '{}') : (req.body || {});
    const result = await processTelegramUpdate(update, process.env.TELEGRAM_BOT_TOKEN || '');
    return res.status(200).json(result);
  } catch (err) {
    console.error('Vercel Telegram webhook error:', err?.message || err);
    return res.status(200).json({ ok: true, handled_error: true });
  }
}
