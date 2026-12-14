CREATE TYPE "metode_bayar" AS ENUM('tunai', 'transfer');--> statement-breakpoint
CREATE TYPE "status_akses" AS ENUM('publik', 'pedagang');--> statement-breakpoint
CREATE TYPE "status_bukti" AS ENUM('menunggu', 'disetujui', 'ditolak');--> statement-breakpoint
CREATE TYPE "status_tagihan" AS ENUM('belum_bayar', 'menunggu_verifikasi', 'lunas', 'ditolak');--> statement-breakpoint
CREATE TABLE "bukti_bayar" (
	"id" serial PRIMARY KEY,
	"tagihan_id" integer NOT NULL,
	"file_key" uuid NOT NULL UNIQUE,
	"file_type" text NOT NULL,
	"file_hash" text NOT NULL UNIQUE,
	"status" "status_bukti" DEFAULT 'menunggu'::"status_bukti" NOT NULL,
	"catatan" text DEFAULT '' NOT NULL,
	"verifikator" text,
	"dibuat" timestamp with time zone DEFAULT now() NOT NULL,
	"diverifikasi" timestamp with time zone
);
--> statement-breakpoint
CREATE TABLE "eskalasi" (
	"id" serial PRIMARY KEY,
	"pertanyaan" text NOT NULL,
	"dibuat" timestamp with time zone DEFAULT now() NOT NULL,
	"catatan" text,
	"ditinjau" timestamp with time zone,
	"peninjau" text
);
--> statement-breakpoint
CREATE TABLE "dokumen_faq" (
	"id" serial PRIMARY KEY,
	"judul" text NOT NULL,
	"kategori" text NOT NULL,
	"sumber" text NOT NULL,
	"akses" "status_akses" DEFAULT 'publik'::"status_akses" NOT NULL,
	"versi" text DEFAULT 'v1.0' NOT NULL,
	"berlaku" date NOT NULL,
	"kata_kunci" text NOT NULL,
	"isi" text NOT NULL
);
--> statement-breakpoint
CREATE TABLE "pedagang" (
	"id" serial PRIMARY KEY,
	"nama" text NOT NULL,
	"nomor_hp" text NOT NULL,
	"nomor_lapak" text NOT NULL UNIQUE,
	"blok" text NOT NULL,
	"komoditas" text DEFAULT '' NOT NULL
);
--> statement-breakpoint
CREATE TABLE "tagihan" (
	"id" serial PRIMARY KEY,
	"pedagang_id" integer NOT NULL,
	"periode" text NOT NULL,
	"nominal" integer NOT NULL,
	"jatuh_tempo" date NOT NULL,
	"status" "status_tagihan" DEFAULT 'belum_bayar'::"status_tagihan" NOT NULL,
	"metode_bayar" "metode_bayar",
	CONSTRAINT "tagihan_pedagang_id_periode_unique" UNIQUE("pedagang_id","periode")
);
--> statement-breakpoint
CREATE UNIQUE INDEX "satu_bukti_menunggu_per_tagihan" ON "bukti_bayar" ("tagihan_id") WHERE "status" = 'menunggu';--> statement-breakpoint
ALTER TABLE "bukti_bayar" ADD CONSTRAINT "bukti_bayar_tagihan_id_tagihan_id_fkey" FOREIGN KEY ("tagihan_id") REFERENCES "tagihan"("id");--> statement-breakpoint
ALTER TABLE "tagihan" ADD CONSTRAINT "tagihan_pedagang_id_pedagang_id_fkey" FOREIGN KEY ("pedagang_id") REFERENCES "pedagang"("id");