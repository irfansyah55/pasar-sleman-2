# Design Brief v2 — Asisten Pasar Sleman (Telegram Bot & Dashboard Web Admin Landscape)

**Basis Dokumen:** PRD v2 (`PRD_v2.md`) — Pasar Sleman Unit 2 (Pasar Sleman Baru)  
**Kanal Utama:**  
1. **Pedagang (Bu Sri, 52 th):** Telegram Bot (Mobile-First Conversational UI dengan *Reply Keyboard* & *Inline Keyboard*).  
2. **Admin / Pengurus (Pak Dedi, 45 th & Staf UPTD):** Dashboard Web Admin (**Website Landscape / Desktop-First ≥ 1024px**).  

---

## 1. Design Principles — 3 Aturan Wajib

### 1.1 Jawab Dulu, Tombol di Depan (*Answer-First, Tap Over Type*)
Bu Sri membaca pesan di sela melayani pembeli (*satisficing*) dan enggan mengetik perintah bot yang rumit seperti `/cek_tagihan`. Sementara Pak Dedi memproses puluhan bukti bayar di kantor pasar.
- **Aturan UI:** Di **Telegram Bot**, inti informasi (nominal, jatuh tempo, status, atau jawaban aturan ≤ 5 kalimat) wajib tampil di 2 baris pertama, dan aksi lanjutan selalu tersedia sebagai **tombol ketuk** (*Reply/Inline Keyboard*) sehingga pedagang nyaris tidak perlu mengetik. Di **Dashboard Web Landscape**, antrean dan panel inspeksi tampil berdampingan (*split-view*) tanpa klik berlapis.

### 1.2 Bukti Resmi yang Manusiawi (*Official Trust, Zero Blind Spots*)
Untuk mematahkan *information poverty* dan rasa sungkan bertanya ke kantor, setiap informasi harus terasa hangat namun memiliki jejak resmi yang tak terbantahkan.
- **Aturan UI:** Setiap jawaban aturan bot wajib menyertakan label sumber resmi (`Sumber: Surat Edaran..., Jan 2026`). Setiap bukti bayar memiliki kode referensi unik (`BB-042`), status eksplisit, dan notifikasi balik otomatis ke Telegram begitu diputuskan di Dashboard Admin.

### 1.3 Satu Fokus Aksi, Cegah Salah Keputusan (*Single-Focus & Forgiving*)
Kesalahan verifikasi nominal atau salah pilih lapak berdampak langsung pada kepercayaan pedagang dan akurasi kas paguyuban.
- **Aturan UI:** Target sentuh minimal `48px` di mobile dan `40–44px` di desktop. Sistem mencegah error sebelum terjadi: tombol `Bagikan Nomor HP` mencegah salah ketik nomor, pemilihan lapak muncul otomatis jika pedagang punya >1 lapak, dan penolakan bukti di Dashboard Admin **wajib disertai alasan** sebelum tombol kirim aktif.

---

## 2. Visual Direction

### Mood & Karakter Visual
**"Kantor Paguyuban yang Rapi di Pagi Hari"** — terang (*high-key daylight*), kontras tajam, bersih, dan membumi. Di ponsel pedagang, antarmuka terasa akrab seperti ruang obrolan Telegram yang tertib; di layar laptop kantor Pak Dedi, dashboard terasa seperti meja kerja administrasi yang lega: foto struk terlihat besar dan jernih di sebelah data tagihan, bebas dari kepadatan tabel akuntansi yang mengintimidasi.

### Referensi Desain
1. **Telegram Bot Native UX (Inline & Reply Keyboards):** Memanfaatkan pola tombol persisten di bawah kolom ketik dan tombol aksi menempel di gelembung pesan agar pengguna usia 50+ cukup mengetuk pilihan.
2. **BukuWarung / GoPay Merchant:** Kejelasan angka Rupiah, pemisahan status lunas vs tertunda, dan kartu ringkasan tanpa jargon keuangan rumit.
3. **Linear / Stripe Split-View Queue (untuk Admin Landscape):** Daftar item di kiri, area kerja/inspeksi di kanan, lengkap dengan pintasan keyboard untuk pemrosesan cepat.

### Apa yang Dihindari
- **Glassmorphism, gradien neon/ungu, atau animasi dekoratif:** Memperlambat rendering di komputer kantor/HP murah dan mengurangi keterbacaan di bawah cahaya terang.
- **Tabel multi-kolom sempit untuk verifikasi foto:** Pak Dedi tidak boleh mengklik "lihat foto" di tab baru bolak-balik. Foto struk dan data tagihan wajib tampil **bersamaan dalam satu layar landscape**.
- **Perintah teks kaku di Telegram:** Hindari memaksa pedagang menghafal sintaks seperti `/upload A-14 2026-03`.

---

## 3. Design Tokens

### 3.1 Palet Warna & Rasional

| Token | Hex | Kegunaan | Alasan Pemilihan |
| :--- | :--- | :--- | :--- |
| `--color-primary` | `#005133` | Tombol aksi utama, sidebar aktif, header resmi | **Hijau Pasar Sleman:** Mencerminkan identitas agraris Sleman & ketenangan layanan publik, dengan rasio kontras **9.2:1** terhadap putih (lolos WCAG AAA) agar tetap tajam di layar monitor kantor maupun HP di luar ruangan. |
| `--color-primary-container` | `#0F6B46` | Hover tombol primary, sorotan kartu | Variasi hijau lebih terang untuk umpan balik interaktif yang jelas. |
| `--color-secondary` | `#9B4500` | Peringatan jatuh tempo H-3, badge perhatian | **Kunyit / Terracotta Hangat:** Menarik perhatian secara manusiawi tanpa memicu panik seperti merah. |
| `--color-surface` | `#F7FAF5` | Latar belakang utama kanvas | **Kertas Karcis Hangat:** Menghindari silau putih murni (`#FFFFFF`) saat Pak Dedi menatap layar dashboard berjam-jam. |
| `--color-surface-card` | `#FFFFFF` | Latar kartu, panel inspeksi, gelembung bot | Memisahkan area konten secara bersih di atas kanvas. |
| `--color-on-surface` | `#181D19` | Teks utama, angka nominal | Hitam arang kehijauan dengan kontras **>15:1** di atas putih. |
| `--color-on-surface-variant` | `#3F4942` | Label metadata, subjudul, timestamp | Abu-abu gelap kehijauan (kontras **>8:1**). |
| `--color-outline-variant` | `#BEC9C0` | Garis tepi kartu & pemisah panel split-view | Menjaga struktur tetap tegas di layar LCD kantor dengan kontras rendah. |
| `--color-success` / `bg` | `#15803D` / `#DCFCE7` | Status `Lunas` / `Disetujui` | Sinyal penyelesaian yang tenang dan jelas. |
| `--color-warning` / `bg` | `#B45309` / `#FEF3C7` | Status `Menunggu Verifikasi` / `Selisih Nominal` | Membedakan item yang butuh tindakan admin. |
| `--color-error` / `bg` | `#BA1A1A` / `#FFDAD6` | Status `Ditolak` / `Duplikat Hash` / Aksi Tolak | Tegas untuk menandai bukti tidak valid atau perlu kirim ulang. |
| `--color-info` / `bg` | `#0369A1` / `#E0F2FE` | Label `Sumber Resmi FAQ` & tautan Telegram | Biru informatif yang berpadu natural dengan ekosistem Telegram serta menandai kutipan dokumen resmi. |

### 3.2 Tipografi & Rasional
- **Headline & Tombol:** `Plus Jakarta Sans` (600, 700) — Karakter modern Indonesia yang hangat, bukaan huruf lebar, sangat mudah dipindai pada judul kartu dan metrik dashboard.
- **Body & Percakapan:** `Instrument Sans` (400, 500) — Dirancang untuk keterbacaan UI tingkat tinggi pada ukuran 14–16px, membantu Bu Sri membaca pesan tanpa menyipitkan mata.
- **Angka, Kode Lapak & ID:** `Spline Sans Mono` (500, 600, `tabular-nums`) — Memastikan nominal `Rp 150.000`, kode `A-14`, dan ID `BB-042` sejajar vertikal dan nol (`0`) tidak tertukar huruf `O` saat pencocokan struk.

| Token | Ukuran / Line Height | Penggunaan |
| :--- | :--- | :--- |
| `--text-display-lg` | `36px / 42px` (Desktop) • `28px / 34px` (Mobile) | Angka metrik utama dashboard & nominal tagihan hero |
| `--text-headline-lg` | `24px / 30px` | Judul halaman Dashboard Admin |
| `--text-headline-md` | `18px / 24px` | Judul panel, nama pedagang di detail verifikasi |
| `--text-body-lg` | `16px / 24px` | **Standar minimum teks percakapan Telegram** & deskripsi utama |
| `--text-body-md` | `14px / 20px` | Tabel data admin, filter, label sumber dokumen |
| `--text-label-lg` | `15px / 20px` | Teks tombol aksi (`Setujui Lunas`, `Bagikan Nomor HP`) |
| `--text-label-sm` | `12px / 16px` | Badge status, timestamp, kode referensi |

### 3.3 Spacing, Radius & Shadow
- **Spacing (kelipatan 4px):** `4px`, `8px`, `12px`, `16px`, `24px`, `32px`. Jarak antar tombol di dashboard minimal `12px`, padding dalam kartu `16px` (mobile) dan `24px` (desktop).
- **Radius:** `6px` (badge/tag), `10px` (tombol, input, kotak sumber), `14px` (kartu, gelembung pesan), `9999px` (pill filter & status).
- **Shadow:** Mengandalkan `1px solid #BEC9C0` (*crisp outline*) sebagai pemisah utama. Bayangan tipis (`0 4px 12px rgba(24, 29, 25, 0.08)`) hanya dipakai pada modal/popover zoom foto dan *sticky action bar*.

---

## 4. Screen Inventory

| ID | Nama Screen | Platform & Orientasi | Pengguna | Tujuan Utama |
| :--- | :--- | :--- | :--- | :--- |
| **S1** | **Simulasi Telegram Bot Pedagang** | Mobile (`390x884`) | Bu Sri (Pedagang) | Alur onboarding `Bagikan Nomor HP`, tanya aturan (RAG), cek tagihan, pengingat H-3, dan upload foto bukti bayar. |
| **S2** | **Dashboard Admin: Verifikasi Bukti Bayar** | **Web Landscape (`1280x800+`)** | Pak Dedi (Pengurus) | Layar kerja utama admin: ringkasan 4 metrik periode berjalan + *Split-View* antrean bukti bayar (kiri) dan inspeksi foto struk + keputusan (kanan). |
| **S3** | **Dashboard Admin: Tagihan & Sinkronisasi Sheet** | **Web Landscape (`1280x800+`)** | Staf UPTD | Mengimpor/sinkronisasi CSV atau Google Sheets bulanan, validasi nomor HP E.164, dan mengelola daftar seluruh tagihan pedagang. |
| **S4** | **Dashboard Admin: Log Eskalasi & Katalog FAQ** | **Web Landscape (`1280x800+`)** | Staf UPTD / Pengurus | Meninjau pertanyaan pedagang yang gagal dijawab bot (`eskalasi`) untuk perbaikan FAQ, serta mengaudit dokumen aktif (`Publik`/`Pedagang`, nol `Rahasia`). |
| **S5** | **Masuk Dashboard Admin** | **Web Landscape (`1280x800+`)** | Pak Dedi & Staf UPTD | Autentikasi sederhana dan aman untuk pengurus/UPTD sebelum mengakses data pribadi pedagang. |

---

## 5. User Flow — Journey Utama

### Journey 1: Onboarding & Verifikasi Nomor HP di Telegram Bot (Bu Sri)
1. Bu Sri membuka link/QR Telegram Bot Pasar Sleman dan menekan tombol **Start** (`/start`).
2. Bot menyapa hangat dan menampilkan 1 tombol besar di bawah layar: **`Bagikan Nomor HP Saya`** (`request_contact`).
3. Bu Sri mengetuk tombol tersebut → konfirmasi `Bagikan Kontak` di Telegram.
4. Sistem mencocokkan `nomor_hp` ke database `Pedagang`:
   - *Terdaftar:* Menyimpan `telegram_chat_id`, membalas *"Halo Bu Sri (Lapak A-14, Blok A)! Akun Anda sudah terhubung."* + memunculkan *Reply Keyboard* 4 menu utama.
   - *Tidak terdaftar:* Membalas pesan umum agar mendaftarkan nomor ke pengurus paguyuban (nol data bocor).

### Journey 2: Tanya Aturan & Cek Tagihan di Telegram (Bu Sri)
1. Bu Sri mengetik *"jam buka gerbang?"* atau mengetuk tombol **`Cek Tagihan`**.
2. Untuk aturan: Bot menjawab ≤ 5 kalimat + kotak `Sumber: Surat Edaran...`. Jika tidak yakin, bot mencatat `eskalasi` (muncul di S4) dan memberi kontak pengurus.
3. Untuk tagihan: Bot menampilkan ringkasan Lapak, Periode, Nominal, Jatuh Tempo, Status, serta tombol *Inline* **`Kirim Foto Bukti`**.

### Journey 3: Kirim Foto Bukti Bayar (Bu Sri) → Verifikasi di Dashboard Landscape (Pak Dedi)
1. Bu Sri mengirim foto bukti transfer via Telegram.
2. Bot memvalidasi format (JPG/PNG ≤ 5 MB) dan `file_hash` (tolak jika duplikat). Jika punya >1 lapak terbuka, bot memunculkan tombol *Inline* pilih lapak.
3. Bot menyimpan `BuktiBayar` (`BB-042`), mengubah status tagihan ke `menunggu_verifikasi`, dan mengirim konfirmasi ke Bu Sri.
4. Di **S2 (Dashboard Web Landscape)**, item `BB-042` langsung muncul di daftar antrean panel kiri.
5. Pak Dedi mengklik `BB-042` → foto struk tampil besar di panel kanan (bisa di-zoom/putar) sejajar dengan nominal sistem (`Rp 150.000`).
6. Pak Dedi klik **`Setujui Lunas`** (atau **`Tolak`** lalu memilih alasan cepat: *Foto buram* / *Nominal kurang* / *Bukan bukti bayar*).
7. Sistem memperbarui status tagihan, mencatat `verifikator_id`, dan **mengirim notifikasi otomatis ke Telegram Bu Sri**.

---

## 6. Layout per Screen

### S1: Simulasi Telegram Bot Pedagang (Mobile `390x884`)
- **Hierarki:** Header Bot Resmi (*Asisten Pasar Sleman • Terverifikasi*) → Area chat kronologis (`aria-live="polite"`) dengan *Inline Keyboard* menempel di bawah pesan tagihan → *Persistent Reply Keyboard* (grid 2x2 tombol besar: `Cek Tagihan`, `Kirim Foto Bukti`, `Aturan Pasar`, `Hubungi Pengurus`) + Input bar teks & ikon kamera.
- **Primary Action:** Mengetuk tombol menu cepat atau mengirim foto bukti bayar.

### S2: Dashboard Admin — Verifikasi Bukti Bayar (Website Landscape `1280x800+`)
- **Shell Landscape Tetap:**
  - **Sidebar Kiri (`240px`):** Logo Pasar Sleman Unit 2, menu navigasi (`Verifikasi Bukti [7]`, `Data Tagihan & Sheet`, `Log Eskalasi & FAQ`), dan profil admin (`Pak Dedi • Paguyuban`).
  - **Area Utama (Fluid Landscape):**
    1. **Header Bar:** Judul halaman, pemilih periode (`Maret 2026`), dan status sinkronisasi terakhir.
    2. **KPI Strip (4 Kolom Sejajar):** Total Tagihan (`142`), Lunas (`98`), Menunggu Verifikasi (`7` — disorot kuning), Belum Bayar (`37`).
    3. **Split-View Workspace (2 Kolom `380px` : `1fr`):**
       - *Panel Kiri (Antrean):* Filter pill (`Semua`, `Blok A`, `Blok B`, `Selisih/Duplikat`) + daftar kartu antrean dengan thumbnail, kode lapak, nominal, dan waktu tunggu.
       - *Panel Kanan (Inspeksi & Keputusan):* Header detail (`BB-042 • Bu Sri • Lapak A-14`), area foto struk dengan tombol `Perbesar`, `Putar 90°`, dan `Unduh`, berdampingan dengan kartu pencocokan nominal + peringatan `file_hash`, serta bar tombol keputusan (`Tolak dengan Alasan` & `Setujui Lunas`).
- **Primary Action:** `Setujui Lunas` pada item bukti bayar yang sedang diperiksa.

### S3: Dashboard Admin — Tagihan & Sinkronisasi Sheet (Website Landscape)
- **Hierarki:** Menggunakan Sidebar Kiri yang sama → Banner Sinkronisasi CSV/Google Sheets (tombol `Unggah CSV / Sinkronkan Sheet`) → Filter & Pencarian Pedagang → Tabel Data Penuh (Nama, No. Lapak, Blok, No. HP E.164, Status Telegram Terhubung, Nominal, Status Tagihan).
- **Primary Action:** `Sinkronkan Data Tagihan`.

### S4: Dashboard Admin — Log Eskalasi & Katalog FAQ (Website Landscape)
- **Hierarki:** Sidebar Kiri yang sama → Tab `Pertanyaan Tak Terjawab (Eskalasi)` & `Katalog Dokumen FAQ` → Pada tab FAQ terdapat banner pengingat keamanan (*"Hanya dokumen Publik/Pedagang yang diindeks. Dokumen Rahasia ditolak otomatis."*).
- **Primary Action:** `Tandai Selesai Ditinjau` / `Tambah Dokumen FAQ`.

---

## 7. Component Library

| Komponen | Variant | State |
| :--- | :--- | :--- |
| **`StatusBadge`** | `lunas`, `menunggu_verifikasi`, `belum_bayar`, `ditolak`, `telegram_terhubung` | Default (ikon + teks eksplisit, tidak pernah warna saja) |
| **`ActionButton`** | `primary` (Hijau Pasar), `secondary` (Outline), `destructive` (Merah Bata — Tolak), `icon` | `default`, `hover`, `focus-visible`, `disabled`, `loading` |
| **`TelegramInlineButton`** | `action-row` (di bawah bubble pesan), `reply-grid-2x2` (di bawah input) | `default`, `pressed`, `disabled` |
| **`KpiMetricCard`** | `default`, `highlighted` (untuk jumlah antrean menunggu) | Default, loading skeleton |
| **`QueueItemCard`** | `normal`, `mismatch-warning`, `duplicate-hash` | `default`, `selected` (border kiri/highlight hijau), `hover` |
| **`ReceiptInspector`** | `landscape-panel` (dengan toolbar Zoom & Rotate) | `loading`, `loaded`, `zoomed`, `broken-image-fallback` |
| **`RejectReasonModal`** | Modal terpusat (Desktop Landscape) | Chip alasan cepat + catatan opsional; tombol konfirmasi nonaktif sebelum alasan dipilih |

---

## 8. State Matrix

| Screen | Empty | Loading | Error | Success | Offline |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **S1 (Telegram Bot)** | Pesan sambutan `/start` + tombol besar `Bagikan Nomor HP`. | Indikator *"Asisten sedang mengecek..."*. | Bot/LLM lambat atau down: tampilkan nomor pengurus resmi. File non-foto: instruksi kirim ulang JPG/PNG. | Notifikasi *"Bukti diterima (BB-042)"* atau notifikasi *"Lunas"* dari admin. | Indikator jam pada pesan keluar; antre kirim otomatis saat sinyal kembali. |
| **S2 (Verifikasi Landscape)** | Ilustrasi centang: *"Semua bukti bayar sudah diverifikasi. Tidak ada antrean."* | Skeleton 4 kartu KPI + 3 item antrean + placeholder foto. | Foto struk gagal dimuat: tombol `Muat Ulang Foto` tanpa mengunci tombol `Tolak (Foto Rusak)`. | Toast konfirmasi: *"Lapak A-14 disetujui lunas. Notifikasi Telegram terkirim ke Bu Sri."* + antrean otomatis pindah ke item berikutnya. | Banner merah di atas dashboard + tombol `Setujui`/`Tolak` dinonaktifkan agar tidak terjadi keputusan tanpa sinkronisasi server. |
| **S3 (Sync Sheet)** | *"Belum ada data tagihan periode ini. Unggah CSV atau hubungkan Google Sheets."* | Progress bar impor baris CSV. | Baris CSV error (misal nomor HP bukan E.164): daftar baris bermasalah untuk diperbaiki. | *"142 tagihan berhasil diperbarui (0 error)."* | Tampilkan waktu sinkronisasi terakhir; tombol unggah dinonaktifkan. |
| **S4 (Eskalasi & FAQ)** | *"Belum ada pertanyaan eskalasi baru."* | Skeleton daftar log. | Gagal mengindeks dokumen atau dokumen berlabel `Rahasia` ditolak sistem. | *"Dokumen FAQ diperbarui dan siap dijawab oleh Telegram Bot."* | Mode baca saja untuk daftar dokumen tersimpan. |

---

## 9. Responsive Behaviour

- **Desktop Landscape (`≥ 1024px` — Target Utama Dashboard Admin S2–S5):**
  - Layout landscape penuh (`max-width: 1440px`), Sidebar Kiri `240px` tetap terlihat, dan Split-View Antrean (`380px`) + Inspektor Foto (`1fr`) bekerja berdampingan tanpa scroll horizontal.
- **Tablet Landscape (`768px – 1023px` — Pak Dedi di Tablet Kantor):**
  - Sidebar kiri otomatis mengecil menjadi *icon-rail* (`72px`) atau *collapsible drawer* agar ruang Split-View Antrean + Foto Struk tetap cukup lega untuk mencocokkan angka.
- **Mobile (`< 640px` — Target Utama Telegram Bot S1):**
  - Ruang percakapan 1 kolom penuh dengan *Reply Keyboard* 2x2 di zona ibu jari. Jika admin terpaksa membuka Dashboard Web dari HP, Split-View bertumpuk vertikal (*stacked*) dan menampilkan banner anjuran membuka dari laptop/tablet untuk inspeksi foto lebih nyaman.

---

## 10. Accessibility (A11y)

1. **Rasio Kontras:** Seluruh teks utama memenuhi **WCAG AAA (≥ 7:1)** dan seluruh elemen interaktif/badge memenuhi **WCAG AA (≥ 4.5:1)**. Setiap `StatusBadge` dan penanda selisih nominal wajib menggabungkan **warna + ikon + label teks**.
2. **Focus Order & Keyboard Navigation (Dashboard Landscape):**
   - Urutan `Tab` logis: Sidebar → Filter Antrean → Item Antrean → Kontrol Foto (`Zoom`/`Rotate`) → Tombol Keputusan (`Tolak` / `Setujui`).
   - *Focus ring* jelas (`2px solid #005133`, `outline-offset: 2px`).
   - Pintasan keyboard produktivitas untuk verifikator di Desktop: `↑`/`↓` atau `J`/`K` untuk pindah item antrean, `A` untuk fokus `Setujui Lunas`, `R` untuk membuka modal `Tolak`.
3. **Kebutuhan ARIA & Screen Reader:**
   - `aria-live="polite"` pada feed chat Telegram (S1) dan toast hasil verifikasi (S2).
   - `role="alert"` pada peringatan duplikasi `file_hash` dan error upload CSV.
   - `alt` dinamis pada foto bukti bayar: `alt="Foto bukti bayar dari Bu Sri untuk Lapak A-14 periode Maret 2026"`.
   - Modal alasan penolakan mengikat pesan validasi dengan `aria-describedby` dan `aria-invalid="true"` bila alasan belum dipilih.
