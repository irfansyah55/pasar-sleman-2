import 'dotenv/config';
import fs from 'node:fs/promises';
import path from 'node:path';
import { GoogleGenAI, Type } from '@google/genai';

const DEFAULT_MODEL = process.env.GEMINI_MODEL || 'gemini-2.5-flash';

/**
 * Mengambil API Key secara aman hanya di sisi server.
 */
function resolveApiKey() {
  return process.env.GEMINI_API_KEY || process.env.GOOGLE_API_KEY || '';
}

/**
 * Menyensor API Key untuk keperluan log diagnostik agar tidak pernah bocor.
 */
export function maskApiKey(key) {
  if (!key || key.length < 10) return '(kosong)';
  return `${key.slice(0, 6)}...${key.slice(-4)}`;
}

/**
 * Membuat instance resmi GoogleGenAI (@google/genai).
 */
export function createGenAIClient() {
  const apiKey = resolveApiKey();
  if (!apiKey) {
    const err = new Error('GEMINI_API_KEY atau GOOGLE_API_KEY belum dikonfigurasi di file .env');
    err.code = 'MISSING_API_KEY';
    throw err;
  }
  return new GoogleGenAI({ apiKey });
}

/**
 * Klasifikasi error autentikasi, kuota/rate limit, dan layanan sibuk.
 */
export function classifyAIError(err) {
  const status = err?.status || err?.statusCode || 0;
  const msg = String(err?.message || err || 'Unknown AI error');
  const lower = msg.toLowerCase();

  if (err?.code === 'MISSING_API_KEY' || status === 401 || status === 403 || lower.includes('api key') || lower.includes('permission') || lower.includes('unauthenticated')) {
    return {
      code: 'AUTH_ERROR',
      httpStatus: 401,
      userMessage: 'Autentikasi layanan AI gagal. Periksa GEMINI_API_KEY di file .env server.',
      detail: msg,
    };
  }

  if (status === 429 || lower.includes('429') || lower.includes('quota') || lower.includes('rate limit') || lower.includes('resource_exhausted')) {
    return {
      code: 'RATE_LIMIT',
      httpStatus: 429,
      userMessage: 'Kuota atau batas permintaan AI sedang penuh. Sistem beralih ke mode fallback sementara.',
      detail: msg,
    };
  }

  if (status === 503 || status === 504 || lower.includes('unavailable') || lower.includes('timeout') || lower.includes('fetch failed') || lower.includes('enotfound')) {
    return {
      code: 'SERVICE_BUSY',
      httpStatus: 503,
      userMessage: 'Layanan AI sedang sibuk atau jaringan tidak terjangkau. Menggunakan respons fallback.',
      detail: msg,
    };
  }

  return {
    code: 'AI_ERROR',
    httpStatus: 500,
    userMessage: 'Terjadi kendala saat memproses permintaan AI. Menggunakan respons fallback.',
    detail: msg,
  };
}

/**
 * Wrapper eksekusi AI dengan fallback otomatis bila terjadi error/rate limit/busy.
 */
async function executeWithFallback(fn, fallbackBuilder) {
  try {
    const data = await fn();
    return {
      ok: true,
      source: 'gemini',
      model: DEFAULT_MODEL,
      data,
    };
  } catch (err) {
    const classified = classifyAIError(err);
    const fallbackData = typeof fallbackBuilder === 'function' ? fallbackBuilder(classified) : null;
    return {
      ok: fallbackData !== null,
      source: 'fallback',
      model: DEFAULT_MODEL,
      error: classified,
      data: fallbackData,
    };
  }
}

/**
 * 1. Asisten Chatbot & Layanan Informasi Pasar Sleman 2
 */
export async function chatAsistenPasar({
  message,
  faqContext = [],
  merchantContext = null,
  role = 'pedagang',
}) {
  const systemInstruction = [
    'Anda adalah Asisten Resmi Pasar Sleman Unit 2 (Kabupaten Sleman, DIY).',
    'Jawablah dengan bahasa Indonesia yang ramah, jelas, sopan, dan ringkas (maksimal 5 kalimat kecuali diminta rinci).',
    'Bantu pembeli, pedagang, dan pengelola terkait alur pasar, komoditas, jam operasional, iuran lapak, dan layanan umum.',
    'Jika informasi berasal dari konteks FAQ resmi, sebutkan sumbernya secara singkat.',
    'DILARANG mengarang nominal tagihan atau membocorkan data pribadi pedagang lain maupun dokumen rahasia UPTD.',
    'Untuk keadaan darurat (kebakaran, keamanan, keributan), arahkan segera ke Posko Keamanan Pasar (0274-868911 / 0811-2650-911).',
  ].join(' ');

  const contextParts = [];
  if (merchantContext) {
    contextParts.push(`Profil pengguna aktif (${role}): ${JSON.stringify(merchantContext)}`);
  }
  if (Array.isArray(faqContext) && faqContext.length > 0) {
    contextParts.push(`Referensi FAQ resmi:\n${faqContext.map((f, i) => `${i + 1}. [${f.judul} - Sumber: ${f.sumber}] ${f.isi_chunk}`).join('\n')}`);
  }
  contextParts.push(`Pertanyaan pengguna: ${message}`);

  return executeWithFallback(
    async () => {
      const ai = createGenAIClient();
      const response = await ai.models.generateContent({
        model: DEFAULT_MODEL,
        contents: contextParts.join('\n\n'),
        config: {
          systemInstruction,
          temperature: 0.3,
        },
      });
      return {
        reply: (response.text || '').trim(),
      };
    },
    (errInfo) => ({
      reply: `Mohon maaf, Asisten AI sedang sibuk (${errInfo.code}). Untuk bantuan cepat terkait Pasar Sleman Unit 2, silakan hubungi Pengurus Paguyuban (Pak Dedi: 0812-2700-4511) atau Posko Pasar (0274-868911).`,
    })
  );
}

/**
 * 2. Pemrosesan Gambar / Multimodal (Vision)
 * Mendukung analisis foto komoditas/produk maupun foto struk bukti pembayaran.
 */
export async function analyzeMarketImage({
  imagePath = '',
  base64Data = '',
  mimeType = 'image/jpeg',
  mode = 'komoditas',
  prompt = '',
}) {
  let finalBase64 = base64Data;
  let finalMime = mimeType;

  if (!finalBase64 && imagePath) {
    const absPath = path.resolve(imagePath);
    const buf = await fs.readFile(absPath);
    finalBase64 = buf.toString('base64');
    const ext = path.extname(absPath).toLowerCase();
    if (ext === '.png') finalMime = 'image/png';
    else if (ext === '.webp') finalMime = 'image/webp';
    else finalMime = 'image/jpeg';
  }

  if (!finalBase64) {
    return {
      ok: false,
      source: 'fallback',
      error: { code: 'INVALID_INPUT', httpStatus: 400, userMessage: 'Data gambar atau path file wajib disediakan.' },
      data: null,
    };
  }

  const defaultPrompt = mode === 'bukti_bayar'
    ? 'Analisis foto bukti transfer / struk pembayaran ini untuk verifikasi admin Pasar Sleman 2. Sebutkan: (1) Status keterbacaan gambar, (2) Nominal transfer yang terlihat, (3) Nama bank/kanal pembayaran & pengirim jika terbaca, (4) Catatan kejanggalan jika ada.'
    : 'Analisis foto produk atau komoditas pasar ini untuk Pasar Sleman 2. Sebutkan: (1) Jenis produk/komoditas, (2) Kondisi visual & kesegaran/kualitas barang, (3) Rekomendasi blok/kategori lapak dan saran penataan singkat untuk pedagang.';

  const userPrompt = prompt ? `${defaultPrompt}\nCatatan tambahan: ${prompt}` : defaultPrompt;

  return executeWithFallback(
    async () => {
      const ai = createGenAIClient();
      const response = await ai.models.generateContent({
        model: DEFAULT_MODEL,
        contents: [
          {
            role: 'user',
            parts: [
              { text: userPrompt },
              {
                inlineData: {
                  data: finalBase64,
                  mimeType: finalMime,
                },
              },
            ],
          },
        ],
        config: {
          temperature: 0.2,
        },
      });
      return {
        mode,
        analysis: (response.text || '').trim(),
      };
    },
    (errInfo) => ({
      mode,
      analysis: `Analisis gambar otomatis belum tersedia (${errInfo.code}). Silakan periksa gambar secara manual melalui panel inspeksi.`,
    })
  );
}

/**
 * 3. Pencarian & Ringkasan Cerdas / Rekomendasi
 */
export async function smartSearchAndRecommend({
  query,
  records = [],
  task = 'search_komoditas',
}) {
  const taskInstruction = task === 'summarize_report'
    ? 'Buat ringkasan eksekutif singkat dan 3 poin rekomendasi tindak lanjut untuk pengelola Pasar Sleman 2 berdasarkan data berikut.'
    : 'Bantu pengguna mencari komoditas, lapak, atau layanan di Pasar Sleman 2 berdasarkan data berikut, lalu berikan rekomendasi paling relevan beserta lokasi blok/lapaknya.';

  const prompt = `${taskInstruction}\n\nPermintaan pengguna: ${query}\n\nData Pasar Sleman 2:\n${JSON.stringify(records)}`;

  return executeWithFallback(
    async () => {
      const ai = createGenAIClient();
      const response = await ai.models.generateContent({
        model: DEFAULT_MODEL,
        contents: prompt,
        config: {
          systemInstruction: 'Anda adalah asisten pencarian & analitik Pasar Sleman Unit 2. Jawab akurat hanya berdasarkan data yang diberikan dalam bahasa Indonesia yang ringkas.',
          temperature: 0.2,
        },
      });
      return {
        task,
        summary: (response.text || '').trim(),
      };
    },
    (errInfo) => ({
      task,
      summary: `Pencarian cerdas sedang dalam mode fallback (${errInfo.code}). Ditemukan ${records.length} data terkait untuk kata kunci "${query}".`,
    })
  );
}

/**
 * 4. Ekstraksi Data Terstruktur (JSON Schema)
 * Mengubah teks bebas laporan/keluhan/transaksi menjadi JSON terstruktur siap simpan ke DB.
 */
export async function extractStructuredData({ rawText }) {
  const schema = {
    type: Type.OBJECT,
    properties: {
      nama_pedagang: {
        type: Type.STRING,
        description: 'Nama pedagang atau pelapor jika disebutkan, kosongkan jika tidak ada',
      },
      nomor_lapak: {
        type: Type.STRING,
        description: 'Kode lapak seperti A-14 atau B-11 jika disebutkan',
      },
      blok: {
        type: Type.STRING,
        description: 'Blok pasar seperti Blok A, Blok B, atau Blok C',
      },
      komoditas: {
        type: Type.STRING,
        description: 'Jenis barang dagangan atau komoditas',
      },
      kategori_laporan: {
        type: Type.STRING,
        description: 'Salah satu dari: iuran, kebersihan, keamanan, fasilitas, informasi_umum',
      },
      nominal_terkait: {
        type: Type.INTEGER,
        description: 'Nominal uang dalam Rupiah (angka bulat) jika ada, atau 0',
      },
      tingkat_urgensi: {
        type: Type.STRING,
        description: 'Salah satu dari: rendah, sedang, tinggi',
      },
      ringkasan: {
        type: Type.STRING,
        description: 'Ringkasan 1 kalimat yang jelas untuk dicatat di dashboard admin',
      },
      tindak_lanjut: {
        type: Type.ARRAY,
        items: { type: Type.STRING },
        description: 'Daftar langkah tindak lanjut singkat bagi pengurus/UPTD',
      },
    },
    required: [
      'kategori_laporan',
      'tingkat_urgensi',
      'ringkasan',
      'tindak_lanjut',
    ],
  };

  return executeWithFallback(
    async () => {
      const ai = createGenAIClient();
      const response = await ai.models.generateContent({
        model: DEFAULT_MODEL,
        contents: `Ekstrak teks berikut menjadi JSON terstruktur untuk sistem database Pasar Sleman Unit 2:\n\n"${rawText}"`,
        config: {
          responseMimeType: 'application/json',
          responseSchema: schema,
          temperature: 0.1,
        },
      });
      const parsed = JSON.parse(response.text || '{}');
      return parsed;
    },
    () => ({
      nama_pedagang: '',
      nomor_lapak: '',
      blok: '',
      komoditas: '',
      kategori_laporan: 'informasi_umum',
      nominal_terkait: 0,
      tingkat_urgensi: 'sedang',
      ringkasan: String(rawText || '').slice(0, 140),
      tindak_lanjut: ['Tinjau laporan secara manual oleh pengurus Paguyuban/UPTD'],
    })
  );
}
