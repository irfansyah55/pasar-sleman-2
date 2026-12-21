import { processTelegramUpdate } from '../../ai/telegramCore.mjs';

export const config = { path: '/api/telegram' };

const json = (data: unknown, status = 200) =>
  Response.json(data, { status, headers: { 'Cache-Control': 'no-store' } });

/**
 * Handler Webhook Telegram untuk Netlify Functions (/api/telegram).
 * Berbagi logika penuh dengan Vercel (/api/telegram.mjs) melalui ai/telegramCore.mjs.
 * Selalu merespons HTTP 200 OK agar webhook Telegram tidak gagal/retry berulang.
 */
export default async function handler(request: Request) {
  if (request.method === 'GET') {
    return json({
      ok: true,
      platform: 'netlify',
      service: 'Asisten Pasar Sleman 2 Telegram Webhook',
      hasToken: Boolean(process.env.TELEGRAM_BOT_TOKEN),
    });
  }

  if (request.method !== 'POST') {
    return json({ ok: true, ignored: true });
  }

  try {
    const update = await request.json().catch(() => ({}));
    const result = await processTelegramUpdate(update, process.env.TELEGRAM_BOT_TOKEN || '');
    return json(result, 200);
  } catch (error) {
    console.error('Netlify Telegram webhook error:', error);
    return json({ ok: true, handled_error: true }, 200);
  }
}
