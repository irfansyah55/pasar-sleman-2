import { date, integer, pgEnum, pgTable, serial, text, timestamp, unique, uniqueIndex, uuid } from 'drizzle-orm/pg-core';
import { sql } from 'drizzle-orm';

export const statusTagihan = pgEnum('status_tagihan', ['belum_bayar', 'menunggu_verifikasi', 'lunas', 'ditolak']);
export const statusBukti = pgEnum('status_bukti', ['menunggu', 'disetujui', 'ditolak']);
export const metodeBayar = pgEnum('metode_bayar', ['tunai', 'transfer']);
export const statusAkses = pgEnum('status_akses', ['publik', 'pedagang']);

export const pedagang = pgTable('pedagang', {
  id: serial().primaryKey(),
  nama: text().notNull(),
  nomorHp: text('nomor_hp').notNull(),
  nomorLapak: text('nomor_lapak').notNull().unique(),
  blok: text().notNull(),
  komoditas: text().notNull().default(''),
});

export const tagihan = pgTable('tagihan', {
  id: serial().primaryKey(),
  pedagangId: integer('pedagang_id').notNull().references(() => pedagang.id),
  periode: text().notNull(),
  nominal: integer().notNull(),
  jatuhTempo: date('jatuh_tempo').notNull(),
  status: statusTagihan().notNull().default('belum_bayar'),
  metodeBayar: metodeBayar('metode_bayar'),
}, (table) => [unique().on(table.pedagangId, table.periode)]);

export const bukti = pgTable('bukti_bayar', {
  id: serial().primaryKey(),
  tagihanId: integer('tagihan_id').notNull().references(() => tagihan.id),
  fileKey: uuid('file_key').notNull().unique(),
  fileType: text('file_type').notNull(),
  fileHash: text('file_hash').notNull().unique(),
  status: statusBukti().notNull().default('menunggu'),
  catatan: text().notNull().default(''),
  verifikator: text(),
  dibuat: timestamp({ withTimezone: true }).notNull().defaultNow(),
  diverifikasi: timestamp({ withTimezone: true }),
}, (table) => [uniqueIndex('satu_bukti_menunggu_per_tagihan').on(table.tagihanId).where(sql`${table.status} = 'menunggu'`)]);

export const faq = pgTable('dokumen_faq', {
  id: serial().primaryKey(),
  judul: text().notNull(),
  kategori: text().notNull(),
  sumber: text().notNull(),
  akses: statusAkses().notNull().default('publik'),
  versi: text().notNull().default('v1.0'),
  berlaku: date().notNull(),
  kataKunci: text('kata_kunci').notNull(),
  isi: text().notNull(),
});

export const eskalasi = pgTable('eskalasi', {
  id: serial().primaryKey(),
  pertanyaan: text().notNull(),
  dibuat: timestamp({ withTimezone: true }).notNull().defaultNow(),
  catatan: text(),
  ditinjau: timestamp({ withTimezone: true }),
  peninjau: text(),
});
