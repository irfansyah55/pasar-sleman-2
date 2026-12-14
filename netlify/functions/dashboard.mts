import { createHash, randomUUID } from 'node:crypto';
import { getStore } from '@netlify/blobs';
import { getUser, verifyRequestOrigin } from '@netlify/identity';
import { and, desc, eq, inArray, isNull, lte } from 'drizzle-orm';
import { database } from '../../db/index.ts';
import { bukti, eskalasi, faq, pedagang, tagihan } from '../../db/schema.ts';

export const config = { path: '/api/dashboard' };

class RequestError extends Error {
  readonly status: number;
  constructor(message: string, status = 400) { super(message); this.status = status; }
}

type Input = Record<string, unknown>;
const editable = ['belum_bayar', 'ditolak'] as const;
const json = (data: unknown, status = 200) => Response.json(data, { status, headers: { 'Cache-Control': 'no-store' } });
const storage = () => getStore({ name: 'bukti-bayar', consistency: 'strong' });

function object(value: unknown): Input {
  if (!value || typeof value !== 'object' || Array.isArray(value)) throw new RequestError('Data tidak valid.');
  return value as Input;
}

function text(value: unknown, label: string, max: number, required = true) {
  const cleaned = typeof value === 'string' ? value.trim() : '';
  if ((required && !cleaned) || cleaned.length > max) throw new RequestError(`${label} tidak valid (maks. ${max} karakter).`);
  return cleaned;
}

function integer(value: unknown, label: string) {
  const parsed = typeof value === 'number' || (typeof value === 'string' && /^\d+$/.test(value)) ? Number(value) : NaN;
  if (!Number.isSafeInteger(parsed) || parsed < 1 || parsed > 2147483647) throw new RequestError(`${label} harus berupa bilangan bulat positif.`);
  return parsed;
}

function date(value: unknown, label: string) {
  const parsed = text(value, label, 10);
  const stamp = Date.parse(`${parsed}T00:00:00Z`);
  if (!/^\d{4}-\d{2}-\d{2}$/.test(parsed) || parsed.startsWith('0000') || !Number.isFinite(stamp) || new Date(stamp).toISOString().slice(0, 10) !== parsed) {
    throw new RequestError(`${label} tidak valid.`);
  }
  return parsed;
}

function bill(input: Input) {
  const periode = text(input.periode, 'Periode', 7);
  if (!/^\d{4}-(0[1-9]|1[0-2])$/.test(periode)) throw new RequestError('Periode harus dalam format YYYY-MM.');
  return { periode, nominal: integer(input.nominal, 'Nominal'), jatuhTempo: date(input.jatuh_tempo, 'Jatuh tempo') };
}

function merchant(input: Input) {
  const nomorHp = text(input.nomor_hp, 'Nomor HP', 30).replace(/[\s()-]/g, '').replace(/^0/, '+62').replace(/^62/, '+62');
  if (!/^\+62\d{8,13}$/.test(nomorHp)) throw new RequestError('Nomor HP Indonesia tidak valid.');
  return {
    nama: text(input.nama, 'Nama', 120), nomorHp,
    nomorLapak: text(input.nomor_lapak, 'Nomor lapak', 30).toUpperCase(),
    blok: text(input.blok, 'Blok', 30), komoditas: text(input.komoditas, 'Komoditas', 80, false),
  };
}

function document(input: Input) {
  if (input.akses !== 'publik' && input.akses !== 'pedagang') throw new RequestError('Akses FAQ tidak valid.');
  return {
    judul: text(input.judul, 'Judul', 180), kategori: text(input.kategori, 'Kategori', 60),
    sumber: text(input.sumber, 'Sumber', 180), akses: input.akses,
    versi: text(input.versi, 'Versi', 30), berlaku: date(input.berlaku, 'Tanggal berlaku'),
    kataKunci: text(input.kataKunci, 'Kata kunci', 255), isi: text(input.isi, 'Isi', 10000),
  } as const;
}

const notEditable = () => new RequestError('Data tidak ditemukan atau statusnya sudah berubah. Muat ulang halaman.', 409);

async function snapshot() {
  const db = database();
  const [bills, receipts, documents, questions] = await Promise.all([
    db.select({ id: tagihan.id, periode: tagihan.periode, nominal: tagihan.nominal, jatuhTempo: tagihan.jatuhTempo,
      status: tagihan.status, metodeBayar: tagihan.metodeBayar, nama: pedagang.nama, nomorLapak: pedagang.nomorLapak, blok: pedagang.blok })
      .from(tagihan).innerJoin(pedagang, eq(tagihan.pedagangId, pedagang.id)).orderBy(desc(tagihan.periode), pedagang.nomorLapak),
    db.select({ id: bukti.id, tagihanId: bukti.tagihanId, status: bukti.status, catatan: bukti.catatan,
      dibuat: bukti.dibuat, diverifikasi: bukti.diverifikasi }).from(bukti).orderBy(desc(bukti.dibuat)),
    db.select().from(faq).orderBy(faq.judul),
    db.select().from(eskalasi).orderBy(desc(eskalasi.dibuat)),
  ]);
  return { bills, receipts, documents, questions };
}

async function upload(request: Request) {
  const db = database();
  const form = await request.formData().catch(() => { throw new RequestError('Formulir unggahan tidak valid.'); });
  const billId = integer(form.get('id'), 'Nomor tagihan');
  const file = form.get('file');
  if (!(file instanceof File) || !file.size || file.size > 4_000_000) throw new RequestError('Ukuran bukti bayar maksimal 4 MB.');
  const buffer = await file.arrayBuffer();
  const bytes = new Uint8Array(buffer);
  const matches = (signature: number[]) => signature.every((value, index) => bytes[index] === value);
  const fileType = matches([137, 80, 78, 71, 13, 10, 26, 10]) ? 'image/png'
    : matches([255, 216, 255]) ? 'image/jpeg'
      : matches([37, 80, 68, 70, 45]) ? 'application/pdf' : null;
  if (!fileType) throw new RequestError('Gunakan berkas PNG, JPEG, atau PDF.');
  const fileKey = randomUUID();
  const fileHash = createHash('sha256').update(bytes).digest('hex');
  const store = storage();
  await store.set(fileKey, buffer);
  try {
    await db.transaction(async (tx) => {
      const [updated] = await tx.update(tagihan).set({ status: 'menunggu_verifikasi', metodeBayar: 'transfer' })
        .where(and(eq(tagihan.id, billId), inArray(tagihan.status, editable))).returning({ id: tagihan.id });
      if (!updated) throw notEditable();
      const [inserted] = await tx.insert(bukti).values({ tagihanId: billId, fileKey, fileHash, fileType })
        .onConflictDoNothing().returning({ id: bukti.id });
      if (!inserted) throw new RequestError('Berkas bukti bayar ini sudah pernah digunakan.', 409);
    });
  } catch (error) {
    if (error instanceof RequestError) await store.delete(fileKey).catch(() => undefined);
    throw error;
  }
}

async function mutate(input: Input, reviewer: string) {
  const db = database();
  switch (input.action) {
    case 'import': {
      if (!Array.isArray(input.rows) || !input.rows.length || input.rows.length > 250) throw new RequestError('Masukkan 1–250 baris tagihan.');
      const rows = input.rows.map((value, index) => {
        try { const row = object(value); return [merchant(row), bill(row)] as const; }
        catch (error) { if (error instanceof RequestError) throw new RequestError(`Baris ${index + 2}: ${error.message}`); throw error; }
      });
      if (new Set(rows.map(([seller, invoice]) => `${seller.nomorLapak}\n${invoice.periode}`)).size !== rows.length) {
        throw new RequestError('Terdapat lapak dan periode yang sama dalam satu impor.');
      }
      rows.sort(([left, leftBill], [right, rightBill]) => left.nomorLapak.localeCompare(right.nomorLapak) || leftBill.periode.localeCompare(rightBill.periode));
      await db.transaction(async (tx) => {
        for (const [seller, invoice] of rows) {
          const [saved] = await tx.insert(pedagang).values(seller).onConflictDoUpdate({ target: pedagang.nomorLapak, set: seller }).returning();
          const [savedBill] = await tx.insert(tagihan).values({ ...invoice, pedagangId: saved.id }).onConflictDoUpdate({
            target: [tagihan.pedagangId, tagihan.periode], set: { nominal: invoice.nominal, jatuhTempo: invoice.jatuhTempo }, setWhere: eq(tagihan.status, 'belum_bayar'),
          }).returning({ id: tagihan.id });
          if (!savedBill) throw new RequestError(`Tagihan ${seller.nomorLapak} (${invoice.periode}) sudah diproses dan tidak dapat ditimpa.`, 409);
        }
      });
      return { count: rows.length };
    }
    case 'editBill':
    case 'cash':
    case 'deleteBill': {
      const id = integer(input.id, 'Nomor tagihan');
      const available = and(eq(tagihan.id, id), eq(tagihan.status, 'belum_bayar'));
      const [updated] = input.action === 'deleteBill' ? await db.delete(tagihan).where(available).returning()
        : await db.update(tagihan).set(input.action === 'cash' ? { status: 'lunas', metodeBayar: 'tunai' } : bill(input))
          .where(input.action === 'cash' ? and(eq(tagihan.id, id), inArray(tagihan.status, editable)) : available).returning();
      if (!updated) throw notEditable();
      return {};
    }
    case 'review': {
      const id = integer(input.id, 'Nomor bukti bayar');
      if (input.decision !== 'disetujui' && input.decision !== 'ditolak') throw new RequestError('Keputusan tidak valid.');
      const decision = input.decision;
      const reason = text(input.reason, 'Catatan', 1000, decision === 'ditolak');
      await db.transaction(async (tx) => {
        const [receipt] = await tx.select({ tagihanId: bukti.tagihanId }).from(bukti).where(eq(bukti.id, id));
        if (!receipt) throw notEditable();
        const [invoice] = await tx.update(tagihan).set({ status: decision === 'disetujui' ? 'lunas' : 'ditolak' })
          .where(and(eq(tagihan.id, receipt.tagihanId), eq(tagihan.status, 'menunggu_verifikasi'))).returning();
        if (!invoice) throw notEditable();
        const [updated] = await tx.update(bukti).set({ status: decision, catatan: reason, verifikator: reviewer, diverifikasi: new Date() })
          .where(and(eq(bukti.id, id), eq(bukti.status, 'menunggu'))).returning();
        if (!updated) throw notEditable();
      });
      return {};
    }
    case 'saveFaq': {
      const data = document(input);
      if (!input.id) await db.insert(faq).values(data);
      else if (!(await db.update(faq).set(data).where(eq(faq.id, integer(input.id, 'Nomor FAQ'))).returning()).length) throw notEditable();
      return {};
    }
    case 'deleteFaq': {
      if (!(await db.delete(faq).where(eq(faq.id, integer(input.id, 'Nomor FAQ'))).returning()).length) throw notEditable();
      return {};
    }
    case 'resolve': {
      const id = integer(input.id, 'Nomor eskalasi');
      const [updated] = await db.update(eskalasi).set({ catatan: text(input.catatan, 'Catatan', 1000), ditinjau: new Date(), peninjau: reviewer })
        .where(and(eq(eskalasi.id, id), isNull(eskalasi.ditinjau))).returning();
      if (!updated) throw notEditable();
      return {};
    }
    case 'simulate': {
      const question = text(input.question, 'Pertanyaan', 1000);
      const clean = (value: string) => value.toLocaleLowerCase('id-ID').replace(/[^\p{L}\p{N}]+/gu, ' ').trim();
      const normalized = ` ${clean(question)} `;
      const today = new Intl.DateTimeFormat('sv-SE', { timeZone: 'Asia/Jakarta', year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date());
      const docs = await db.select().from(faq).where(and(lte(faq.berlaku, today), eq(faq.akses, 'publik'))).orderBy(desc(faq.berlaku), faq.id);
      const match = docs.find((item) => item.kataKunci.split(/[,;]+/).map(clean).some((keyword) => keyword && normalized.includes(` ${keyword} `)));
      if (match) return { answer: match.isi, source: `${match.sumber} (${match.versi})` };
      await db.insert(eskalasi).values({ pertanyaan: question });
      return { answer: 'Jawaban belum tersedia. Pertanyaan dicatat untuk ditinjau pengurus.' };
    }
    default: throw new RequestError('Aksi tidak dikenal.');
  }
}

export default async function handler(request: Request) {
  if (!['GET', 'POST'].includes(request.method)) return json({ error: 'Metode tidak didukung.' }, 405);
  try {
    const user = await getUser();
    if (!user) return json({ error: 'Silakan masuk terlebih dahulu.' }, 401);
    if (!user.roles?.includes('admin')) return json({ error: 'Akun ini belum memiliki peran admin.' }, 403);
    const url = new URL(request.url);
    if (request.method === 'GET') {
      const proofId = url.searchParams.get('bukti');
      if (proofId === null) return json({ user: user.name || user.email || 'Admin', ...await snapshot() });
      const db = database();
      const [receipt] = await db.select({ key: bukti.fileKey, type: bukti.fileType }).from(bukti).where(eq(bukti.id, integer(proofId, 'Nomor bukti')));
      const file = receipt && await storage().get(receipt.key, { type: 'arrayBuffer' });
      if (!file) throw new RequestError('Berkas bukti bayar tidak ditemukan.', 404);
      const ext = receipt.type === 'image/png' ? 'png' : receipt.type === 'image/jpeg' ? 'jpg' : 'pdf';
      return new Response(file, { headers: { 'Content-Type': receipt.type, 'Content-Disposition': `attachment; filename="bukti-${Number(proofId)}.${ext}"`, 'Cache-Control': 'no-store', 'X-Content-Type-Options': 'nosniff' } });
    }
    verifyRequestOrigin(request);
    const contentType = request.headers.get('content-type') ?? '';
    if (contentType.startsWith('multipart/form-data;')) { await upload(request); return json({ ok: true }); }
    if (!contentType.startsWith('application/json')) throw new RequestError('Format permintaan tidak didukung.', 415);
    const input = object(await request.json().catch(() => { throw new RequestError('JSON tidak valid.'); }));
    return json({ ok: true, ...await mutate(input, user.id) });
  } catch (error) {
    if (error instanceof RequestError) return json({ error: error.message }, error.status);
    if (error instanceof Error && error.name === 'AuthError' && 'status' in error && error.status === 403) return json({ error: 'Asal permintaan tidak diizinkan.' }, 403);
    return json({ error: 'Layanan belum dapat memproses permintaan. Coba lagi.' }, 500);
  }
}
