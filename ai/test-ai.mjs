import 'dotenv/config';
import {
  maskApiKey,
  chatAsistenPasar,
  analyzeMarketImage,
  smartSearchAndRecommend,
  extractStructuredData,
} from './pasarSlemanAI.mjs';

// PNG 1x1 merah valid (base64) untuk uji cepat Vision multimodal tanpa ketergantungan file eksternal
const SAMPLE_PNG_BASE64 =
  'iVBORw0KGgoAAAANSUhEUgAAAAoAAAAKCAYAAACNMs+9AAAAFUlEQVR42mP8z8BQz0AEYBxVSF+FABJADveWkH6oAAAAAElFTkSuQmCC';

async function runTests() {
  const key = process.env.GEMINI_API_KEY || process.env.GOOGLE_API_KEY || '';
  console.log('=== TEST AI PASAR SLEMAN 2 (@google/genai) ===');
  console.log(`Project   : ${process.env.PROJECT_NAME || 'pasar sleman 2'} (${process.env.GOOGLE_CLOUD_PROJECT || '-'})`);
  console.log(`Model     : ${process.env.GEMINI_MODEL || 'gemini-2.5-flash'}`);
  console.log(`API Key   : ${maskApiKey(key)}\n`);

  // 1. Uji Chatbot Informasi Pasar
  console.log('1) Menguji Asisten Chatbot Pasar...');
  const chatRes = await chatAsistenPasar({
    message: 'Jam berapa gerbang selatan dibuka untuk bongkar muat sayur?',
    faqContext: [
      {
        judul: 'Jam Buka Gerbang & Bongkar Muat Sayur',
        sumber: 'Surat Edaran Jam Pasar, Jan 2026',
        isi_chunk: 'Gerbang selatan dibuka mulai pukul 02.30 WIB khusus untuk bongkar muat sayur dan bahan pangan. Kendaraan bongkar muat wajib keluar area pasar sebelum pukul 06.00 WIB.',
      },
    ],
  });
  console.log('   Source:', chatRes.source, '| Ok:', chatRes.ok);
  console.log('   Reply :', chatRes.data?.reply || chatRes.error?.userMessage, '\n');

  // 2. Uji Pemrosesan Gambar / Multimodal (Vision)
  console.log('2) Menguji Multimodal Vision (Analisis Gambar)...');
  const visionRes = await analyzeMarketImage({
    base64Data: SAMPLE_PNG_BASE64,
    mimeType: 'image/png',
    mode: 'komoditas',
    prompt: 'Identifikasi warna dominan dan jelaskan singkat apakah gambar ini layak sebagai foto produk pasar.',
  });
  console.log('   Source:', visionRes.source, '| Ok:', visionRes.ok);
  console.log('   Vision:', (visionRes.data?.analysis || visionRes.error?.userMessage || '').slice(0, 220), '\n');

  // 3. Uji Pencarian & Ringkasan Cerdas
  console.log('3) Menguji Pencarian & Rekomendasi Cerdas...');
  const searchRes = await smartSearchAndRecommend({
    query: 'Saya mau cari pedagang sayur segar dan tahu tempe di Blok A',
    task: 'search_komoditas',
    records: [
      { nama: 'Bu Sri', nomor_lapak: 'A-14', blok: 'Blok A', komoditas: 'Sayur Mayur' },
      { nama: 'Bu Ngatini', nomor_lapak: 'A-21', blok: 'Blok A', komoditas: 'Tahu & Tempe' },
      { nama: 'Pak Slamet', nomor_lapak: 'B-11', blok: 'Blok B', komoditas: 'Daging & Ayam' },
    ],
  });
  console.log('   Source:', searchRes.source, '| Ok:', searchRes.ok);
  console.log('   Result:', (searchRes.data?.summary || searchRes.error?.userMessage || '').slice(0, 220), '\n');

  // 4. Uji Ekstraksi Data Terstruktur (JSON Schema)
  console.log('4) Menguji Ekstraksi Data Terstruktur (JSON Schema)...');
  const extractRes = await extractStructuredData({
    rawText: 'Lapor Pak Dedi, saya Bu Tukiyem di Lapak A-02 Blok A pedagang bumbu dapur. Mau bayar iuran 150000 tapi saluran air di depan lapak mampet sejak pagi.',
  });
  console.log('   Source:', extractRes.source, '| Ok:', extractRes.ok);
  console.log('   JSON  :', JSON.stringify(extractRes.data, null, 2), '\n');

  const allGemini = [chatRes, visionRes, searchRes, extractRes].every((r) => r.source === 'gemini');
  if (allGemini) {
    console.log('SEMUA 4 FITUR AI TERVERIFIKASI AKTIF MENGGUNAKAN GEMINI API!');
  } else {
    console.log('CATATAN: Sebagian/seluruh fitur berjalan pada mode fallback. Cek detail error di atas bila koneksi/kuota bermasalah.');
    const firstErr = [chatRes, visionRes, searchRes, extractRes].find((r) => r.error)?.error;
    if (firstErr) {
      console.log('Detail Error Terakhir:', firstErr);
    }
  }
}

runTests().catch((err) => {
  console.error('Test AI gagal dijalankan:', err);
  process.exit(1);
});
