/**
 * Basis Pengetahuan FAQ Resmi & Guardrails Pasar Sleman Unit 2
 * Digunakan bersama oleh Vercel (/api/telegram), Netlify (/api/telegram & /api/chat), dan UI publik.
 */

export const PASAR_FAQ_DOCS = [
  {
    id: 1,
    judul: 'Jam Buka Gerbang & Bongkar Muat Sayur',
    kategori: 'Jam Operasional',
    sumber: 'Surat Edaran Jam Pasar, Jan 2026',
    kata_kunci: 'jam buka gerbang selatan bongkar muat sayur tutup malam pagi subuh operasional',
    isi_chunk:
      'Gerbang selatan dibuka mulai pukul 02.30 WIB khusus untuk bongkar muat sayur dan bahan pangan. Kendaraan bongkar muat wajib keluar area pasar sebelum pukul 06.00 WIB. Operasional pasar utama buka setiap hari sampai pukul 17.00 WIB.',
  },
  {
    id: 2,
    judul: 'Perubahan Jadwal Pedagang',
    kategori: 'Jadwal Pedagang',
    sumber: 'Pengumuman Paguyuban Unit 2, 2026',
    kata_kunci: 'perubahan jadwal pedagang libur pindah shift tutup lapak izin tidak jualan',
    isi_chunk:
      'Pengajuan perubahan jadwal berjualan, izin tutup lapak sementara, atau pergantian petugas lapak disampaikan minimal H-1 ke Kantor Paguyuban (Lantai 2, pukul 08.00–14.00 WIB) atau melalui Pengurus Paguyuban Pak Dedi (0812-2700-4511). Perubahan jadwal khusus hari besar diumumkan lewat surat edaran resmi dan bot ini.',
  },
  {
    id: 3,
    judul: 'Jadwal & Rekening Pembayaran Iuran Lapak',
    kategori: 'Iuran Lapak',
    sumber: 'Surat Edaran Paguyuban Unit 2, Feb 2026',
    kata_kunci: 'jadwal bayar iuran rekening bank bpd bri transfer tunai tanggal jatuh tempo denda tagihan',
    isi_chunk:
      'Pembayaran iuran lapak jatuh tempo setiap tanggal 3 bulan berikutnya. Transfer ditujukan ke Rekening Bank BPD DIY a.n. Paguyuban Pasar Sleman 2 (No. Rek 004.221.008912) atau bayar tunai di Kantor Paguyuban Lantai 2 pukul 08.00–14.00 WIB. Keterlambatan di atas 7 hari dikenai teguran tertulis.',
  },
  {
    id: 4,
    judul: 'Tarif Parkir Resmi Motor & Mobil',
    kategori: 'Retribusi & Parkir',
    sumber: 'Perda Retribusi Parkir Sleman, 2025',
    kata_kunci: 'tarif parkir motor mobil pickup karcis retribusi sepeda',
    isi_chunk:
      'Tarif parkir resmi sepeda motor di Pasar Sleman Unit 2 adalah Rp 2.000 per sekali masuk. Tarif mobil pribadi Rp 4.000 dan kendaraan pikap barang Rp 6.000. Pastikan selalu meminta karcis resmi dari petugas berseragam.',
  },
  {
    id: 5,
    judul: 'Aturan Kebersihan & Pengelolaan Sampah Lapak',
    kategori: 'Kebersihan',
    sumber: 'SOP Kebersihan Pasar Sleman Unit 2, 2026',
    kata_kunci: 'sampah kebersihan plastik pilah organik los lorong',
    isi_chunk:
      'Setiap pedagang wajib memisahkan sampah organik sisa sayur dan sampah plastik ke dalam kantong terpisah sebelum pukul 15.00 WIB. Dilarang membuang air cucian ikan atau limbah cair ke saluran lorong pejalan kaki.',
  },
  {
    id: 6,
    judul: 'Prosedur Izin Perbaikan & Renovasi Kios',
    kategori: 'Perizinan Lapak',
    sumber: 'Peraturan UPTD Pasar Wilayah II, 2025',
    kata_kunci: 'renovasi perbaikan kios cat atap listrik tambah daya izin uptd',
    isi_chunk:
      'Pedagang yang akan melakukan perbaikan fisik kios, pengecatan ulang, atau penambahan titik listrik wajib mengajukan surat pemberitahuan ke Kantor UPTD Wilayah II minimal 3 hari sebelumnya.',
  },
  {
    id: 7,
    judul: 'Prosedur Keamanan & Nomor Posko Darurat',
    kategori: 'Keamanan & Darurat',
    sumber: 'Panduan Tanggap Darurat Pasar Sleman, 2026',
    kata_kunci: 'darurat keamanan kebakaran satpam posko maling kehilangan listrik korsleting',
    isi_chunk:
      'Jika terjadi keadaan darurat (kebakaran, keributan, kehilangan, atau gangguan listrik), segera hubungi Posko Keamanan Pasar Sleman Unit 2 di 0274-868911 atau WA/Telp Posko 0811-2650-911 (siaga 24 jam).',
  },
];

const EMERGENCY_KEYWORDS = [
  'kebakaran', 'api besar', 'kebakar', 'keamanan', 'keributan',
  'berkelahi', 'maling', 'pencurian', 'darurat', 'korsleting', 'kebanjiran', 'pingsan',
];

const RESTRICTED_PATTERNS = [
  'tagihan bu ', 'tagihan pak ', 'tagihan mbak ', 'data pedagang lain',
  'gaji uptd', 'keuangan internal', 'rahasia', 'password admin',
  'rekening pribadi', 'daftar penunggak',
];

export function isEmergencyQuery(text) {
  const lower = String(text || '').toLowerCase();
  return EMERGENCY_KEYWORDS.some((kw) => lower.includes(kw));
}

export function isRestrictedQuery(text) {
  const lower = String(text || '').toLowerCase();
  return RESTRICTED_PATTERNS.some((p) => lower.includes(p));
}

export function normalizeInformalQuery(text) {
  let s = String(text || '').toLowerCase().trim();
  const rules = [
    [/\bjam\s+brp\b/g, 'jam buka'],
    [/\bbrp\b/g, 'berapa'],
    [/\bbyr\b/g, 'bayar'],
    [/\brek\b/g, 'rekening'],
    [/\bnorek\b/g, 'rekening'],
    [/\btrf\b/g, 'transfer'],
    [/\bsyr\b/g, 'sayur'],
  ];
  for (const [re, rep] of rules) {
    s = s.replace(re, rep);
  }
  return s.replace(/[^\p{L}\p{N}\s]/gu, ' ').replace(/\s+/g, ' ').trim();
}

export function matchFaqDoc(query) {
  const norm = normalizeInformalQuery(query);
  if (!norm) return null;

  const stopwords = new Set([
    'yang', 'di', 'ke', 'dari', 'dan', 'untuk', 'buat', 'apa', 'apakah',
    'bisa', 'boleh', 'ada', 'itu', 'ini', 'saya', 'mau', 'tanya', 'pak', 'bu', 'ya',
  ]);
  const tokens = norm.split(' ').filter((t) => t.length >= 3 && !stopwords.has(t));
  if (tokens.length === 0) return null;

  let best = null;
  let bestScore = 0;

  for (const doc of PASAR_FAQ_DOCS) {
    let score = 0;
    const kw = doc.kata_kunci.toLowerCase();
    const title = doc.judul.toLowerCase();
    const body = doc.isi_chunk.toLowerCase();

    for (const tok of tokens) {
      if (kw.includes(tok)) score += 4;
      if (title.includes(tok)) score += 3;
      if (body.includes(tok)) score += 1;
    }

    if (score > bestScore) {
      bestScore = score;
      best = doc;
    }
  }

  return bestScore >= 4 ? best : null;
}
