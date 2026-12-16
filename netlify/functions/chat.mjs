import { chatAsistenPasar } from '../../ai/pasarSlemanAI.mjs';
import {
  PASAR_FAQ_DOCS,
  isEmergencyQuery,
  isRestrictedQuery,
  matchFaqDoc,
} from '../../ai/faqKnowledge.mjs';

/**
 * Endpoint Chat Publik untuk Frontend Netlify (/api/chat -> /.netlify/functions/chat)
 * Terbuka untuk pengguna umum/pedagang/pembeli tanpa membutuhkan peran admin.
 */
export async function handler(event) {
  if (event.httpMethod !== 'POST') {
    return {
      statusCode: 405,
      headers: { 'Content-Type': 'application/json; charset=UTF-8' },
      body: JSON.stringify({ ok: false, error: 'Gunakan method POST.' }),
    };
  }

  try {
    const body = JSON.parse(event.body || '{}');
    const message = String(body.message || '').trim();
    if (!message) {
      return {
        statusCode: 400,
        headers: { 'Content-Type': 'application/json; charset=UTF-8' },
        body: JSON.stringify({ ok: false, error: 'Pesan tidak boleh kosong.' }),
      };
    }

    if (isEmergencyQuery(message)) {
      return {
        statusCode: 200,
        headers: { 'Content-Type': 'application/json; charset=UTF-8' },
        body: JSON.stringify({
          ok: true,
          source: 'rule',
          reply:
            'KONTAK DARURAT PASAR SLEMAN UNIT 2 (24 JAM): Posko Keamanan & Kebakaran Pasar 0274-868911 / 0811-2650-911. Pemadam Kebakaran Sleman: 113.',
          sumber: 'Panduan Tanggap Darurat Pasar Sleman, 2026',
        }),
      };
    }

    if (isRestrictedQuery(message)) {
      return {
        statusCode: 200,
        headers: { 'Content-Type': 'application/json; charset=UTF-8' },
        body: JSON.stringify({
          ok: true,
          source: 'guard',
          reply:
            'Maaf, asisten hanya menampilkan informasi aturan resmi pasar dan layanan umum. Data pribadi pedagang lain serta dokumen internal UPTD bersifat rahasia.',
          sumber: null,
        }),
      };
    }

    const matchedFaq = matchFaqDoc(message);
    const faqContext = matchedFaq ? [matchedFaq] : PASAR_FAQ_DOCS;
    const aiRes = await chatAsistenPasar({
      message,
      faqContext,
      role: 'pengguna_umum',
    });

    if (aiRes.ok && aiRes.source === 'gemini' && aiRes.data?.reply) {
      return {
        statusCode: 200,
        headers: { 'Content-Type': 'application/json; charset=UTF-8' },
        body: JSON.stringify({
          ok: true,
          source: 'gemini',
          reply: aiRes.data.reply,
          sumber: matchedFaq ? matchedFaq.sumber : 'Asisten AI Pasar Sleman 2',
        }),
      };
    }

    if (matchedFaq) {
      return {
        statusCode: 200,
        headers: { 'Content-Type': 'application/json; charset=UTF-8' },
        body: JSON.stringify({
          ok: true,
          source: 'faq_fallback',
          reply: matchedFaq.isi_chunk,
          sumber: matchedFaq.sumber,
        }),
      };
    }

    return {
      statusCode: 200,
      headers: { 'Content-Type': 'application/json; charset=UTF-8' },
      body: JSON.stringify({
        ok: true,
        source: 'fallback',
        reply:
          'Info tersebut belum tersedia di FAQ otomatis. Silakan hubungi Pengurus Paguyuban (Pak Dedi: 0812-2700-4511) atau Posko Pasar (0274-868911).',
        sumber: null,
      }),
    };
  } catch (err) {
    return {
      statusCode: 200,
      headers: { 'Content-Type': 'application/json; charset=UTF-8' },
      body: JSON.stringify({
        ok: true,
        source: 'fallback',
        reply:
          'Layanan sedang sibuk. Untuk info Pasar Sleman Unit 2, hubungi Pengurus Paguyuban (0812-2700-4511) atau Posko Pasar (0274-868911).',
        sumber: null,
      }),
    };
  }
}
