# PRD: Asisten Pasar Sleman (Telegram Bot & Dashboard Web Admin)

**Mitra:** Pasar Sleman Unit 2 (Pasar Sleman Baru)  
**Kelompok:** SHIFT (Kelompok 3)  
**Versi:** 2.0 (Pembaruan Arsitektur Kanal: Telegram Bot + Dashboard Web Admin Landscape)  

---

## 1. Problem Statement

Pedagang Pasar Sleman Unit 2 menghadapi dua masalah utama.

Pertama, pengumuman dan aturan pasar tidak sampai dengan efektif. Pengumuman biasanya berbentuk surat edaran tertulis yang panjang dan birokratis. Pedagang sibuk melayani pembeli dan cenderung tidak membacanya, sehingga aturan tarif, jadwal, atau kebijakan sering terlewat. Akibatnya, pedagang bisa melanggar aturan tanpa sengaja, atau pengurus harus mengulang penjelasan secara langsung berulang kali.

Kedua, tidak ada pengingat dan pencatatan digital yang praktis untuk iuran lapak. Pedagang lupa jadwal pembayaran, tidak tahu pasti nominal tagihannya, dan harus mengirim bukti bayar dengan cara yang tidak terstruktur. Di sisi lain, pengurus paguyuban dan UPTD harus mencocokkan bukti bayar secara manual dari berbagai chat pribadi yang tercecer.

**Pihak yang dirugikan:**
- **Pedagang:** Tidak mendapat informasi tepat waktu, berisiko denda atau teguran, dan sungkan bertanya langsung ke kantor pengelola.
- **Pengurus paguyuban dan staf UPTD:** Beban administrasi tinggi untuk mengingatkan, mencatat, dan memverifikasi foto bukti pembayaran secara manual tanpa antrean terpusat.

**Akar perilaku informasi (Chatman):** Sebagian pedagang berada dalam kondisi *information poverty*, yaitu mereka merasa tidak punya akses atau kepercayaan pada sumber resmi (*outsider*). Mereka lebih mengandalkan pedagang senior atau obrolan informal (*small world*). Akibatnya, informasi resmi tidak sampai dan kebiasaan menghindari informasi (*information avoidance*) makin kuat.

---

## 2. Target User dan Persona

### Pengguna Utama (Kanal Telegram Bot)
Pedagang aktif Pasar Sleman Unit 2 (estimasi awal ratusan pedagang aktif).

### Pengguna Admin / Verifikator (Kanal Dashboard Web Landscape)
Pengurus Paguyuban Pedagang dan staf UPTD Pelayanan Pasar Wilayah II Sleman. Mereka memverifikasi bukti bayar, memperbarui data tagihan bulanan, serta memantau pertanyaan yang dieskalasi melalui **Dashboard Web Admin berorientasi landscape (desktop/tablet)**.

### Persona 1: Bu Sri (Pedagang Sayur, 52 tahun) *(FIKTIF)*
- **Konteks:** Berjualan di Blok A sejak 15 tahun. Menggunakan ponsel Android, terbiasa aplikasi chat dan tombol sederhana, tetapi jarang membuka email atau dokumen PDF panjang.
- **Kebutuhan:** Tahu tanggal bayar iuran dan nominalnya tanpa membaca surat edaran panjang. Bisa bertanya langsung atau menekan tombol menu cepat di Telegram.
- **Frustrasi:** Pernah telat bayar karena lupa tanggal jatuh tempo, dan malu bertanya ke kantor pasar.
- **Perilaku:** Membaca pesan singkat sambil melayani pembeli. Menghindari teks panjang (*satisficing*).
- **Kutipan:** *"Saya cuma mau tahu bayar berapa dan kapan, jangan disuruh baca surat tiga halaman."*

### Persona 2: Pak Dedi (Pengurus Paguyuban, 45 tahun) *(FIKTIF)*
- **Konteks:** Pengurus paguyuban di kantor pasar yang mencatat iuran dan memverifikasi bukti bayar di laptop/tablet kantor.
- **Kebutuhan:** Melihat seluruh antrean bukti bayar yang masuk dalam satu layar web landscape yang rapi, memperbesar foto struk untuk pencocokan nominal, dan menyetujui/menolak dengan satu klik tanpa spreadsheet rumit.
- **Frustrasi:** Bukti bayar tercecer di chat pribadi, sulit dicocokkan dengan daftar tagihan, dan rawan salah catat.
- **Perilaku:** Nyaman menggunakan browser di laptop kantor atau tablet dalam posisi mendatar (*landscape*), tetapi belum terbiasa dengan rumus spreadsheet yang kompleks.

---

## 3. Goals dan Non-Goals

### Goals
1. Pedagang mendapat jawaban aturan dan pengumuman pasar yang akurat, singkat, dan mudah dipahami melalui percakapan bahasa bebas maupun tombol cepat di **Telegram Bot**.
2. Pedagang dapat mengecek nominal dan status tagihan iuran bulanan mereka secara mandiri di Telegram.
3. Pedagang menerima pengingat otomatis sebelum jatuh tempo melalui Telegram Bot API resmi (bebas risiko pemblokiran nomor).
4. Pedagang dapat mengirim foto bukti bayar langsung lewat Telegram, dan pengurus memverifikasinya secara terpusat melalui **Dashboard Web Admin (Landscape)**.
5. Pengurus dan staf UPTD dapat memantau ringkasan iuran, mengelola data tagihan CSV/Google Sheets, serta meninjau log eskalasi pertanyaan di satu dashboard web.

### Non-Goals (Tidak Dikerjakan di MVP)
1. Pembayaran otomatis melalui QRIS atau Virtual Account.
2. Pesan suara (*voice note*) sebagai input di Telegram Bot.
3. Pengelolaan keuangan lengkap, termasuk laporan kas, pembukuan akuntansi, atau rekonsiliasi mutasi bank otomatis.
4. Akses ke data administrasi dan keuangan internal UPTD (dokumen kategori **Rahasia** tidak pernah masuk basis pengetahuan).
5. Pengiriman pesan massal ke pengguna Telegram di luar daftar pedagang yang terverifikasi.
6. Penggantian atau penghapusan sistem pengumuman resmi fisik/papan pengumuman pengelola pasar.

---

## 4. User Stories

### Pedagang (Telegram Bot)
1. Sebagai pedagang, saya ingin mendaftar sekali lewat tombol **"Bagikan Nomor HP"** di Telegram Bot, supaya nomor lapak saya langsung terhubung dengan akun Telegram saya.
2. Sebagai pedagang, saya ingin bertanya dengan bahasa sehari-hari atau menekan tombol menu cepat tentang aturan pasar, supaya mendapat jawaban singkat tanpa membaca surat panjang.
3. Sebagai pedagang, saya ingin mengetahui nominal dan jatuh tempo iuran bulan ini lewat Telegram, supaya tidak perlu menelepon kantor pasar.
4. Sebagai pedagang, saya ingin menerima pengingat otomatis sebelum jatuh tempo di Telegram, supaya tidak lupa membayar iuran.
5. Sebagai pedagang, saya ingin mengirim foto bukti bayar lewat chat Telegram, supaya pembayaran tercatat tanpa harus datang ke kantor.
6. Sebagai pedagang, saya ingin mendapat notifikasi otomatis di Telegram apakah bukti bayar saya disetujui atau ditolak beserta alasannya.
7. Sebagai pedagang, saya ingin tahu bahwa jawaban bot bersumber dari dokumen resmi, dan diarahkan ke pengurus jika bot tidak bisa menjawab.

### Admin / Verifikator (Dashboard Web Landscape)
8. Sebagai pengurus paguyuban, saya ingin membuka **Dashboard Web Admin** di laptop/tablet dalam tampilan landscape untuk melihat ringkasan status iuran bulan ini secara sekilas.
9. Sebagai pengurus paguyuban, saya ingin melihat antrean bukti bayar di panel kiri dan foto struk ukuran besar beserta data tagihan di panel kanan, supaya saya bisa memverifikasi dengan cepat tanpa bolak-balik halaman.
10. Sebagai pengurus paguyuban, saya ingin menyetujui atau menolak bukti bayar dengan catatan alasan dari dashboard, supaya pedagang langsung menerima notifikasi di Telegram.
11. Sebagai staf UPTD, saya ingin mengunggah/menyinkronkan file CSV atau Google Sheets tagihan bulanan serta meninjau log pertanyaan yang belum terjawab bot langsung dari dashboard web.

---

## 5. Daftar Fitur: MVP, v2, Nanti

| Fitur | Prioritas | Kanal | Keterangan |
| :--- | :--- | :--- | :--- |
| **F1. Tanya jawab aturan & pengumuman (RAG)** | **MVP** | Telegram Bot | Bahasa bebas + *Reply Keyboard* cepat, jawaban ≤ 5 kalimat bersumber dokumen FAQ |
| **F2. Verifikasi akun & cek tagihan iuran** | **MVP** | Telegram Bot | Tautan `telegram_chat_id` via `request_contact`, menampilkan nominal & status dari database/sheet |
| **F3. Pengingat tagihan otomatis** | **MVP** | Telegram Bot | Terjadwal H-3 via Telegram Bot API resmi, dengan tombol *Inline* `Hentikan Pengingat` / `STOP` |
| **F4. Upload foto bukti bayar** | **MVP** | Telegram Bot | Foto JPG/PNG diterima, validasi ukuran & duplikasi hash, masuk antrean verifikasi |
| **F5. Dashboard Web Admin (Landscape)** | **MVP** | Website Landscape | Ringkasan metrik, split-view antrean & inspeksi bukti bayar, sinkronisasi CSV/Sheet, log eskalasi & katalog FAQ |
| **F6. Eskalasi ke pengurus & kontak darurat** | **MVP** | Telegram Bot | Fallback saat bot tidak yakin atau kata kunci darurat, sekaligus tercatat di Dashboard Admin |
| **F7. Pesan suara (voice note)** | **v2** | Telegram Bot | Transkripsi audio ke teks untuk pedagang yang kesulitan mengetik |
| **F8. Pembayaran QRIS / Virtual Account** | **v2 / Nanti** | Telegram Bot & Web | Butuh kerja sama dengan penyedia pembayaran |
| **F9. Rekonsiliasi otomatis mutasi bank** | **Nanti** | Dashboard Web | Bergantung pada akses API perbankan |

---

## 6. Functional Requirements per Fitur MVP

### F1. Tanya Jawab Aturan dan Pengumuman (Telegram Bot)
- **FR-1.1** Bot menerima pertanyaan bahasa Indonesia informal (termasuk singkatan dan typo ringan) serta menyediakan *Reply Keyboard* cepat (`Cek Tagihan`, `Aturan Pasar`, `Kirim Bukti`, `Hubungi Pengurus`).
- **FR-1.2** Bot melakukan *retrieval* dari basis pengetahuan FAQ (`Publik` / `Pedagang`) dan menyusun jawaban maksimal ~5 kalimat atau 600 karakter dengan gaya ramah dan *to-the-point*.
- **FR-1.3** Setiap jawaban menyertakan sumber singkat (misal: *"Sumber: Surat Edaran Pasar, Jan 2026"*).
- **FR-1.4** Jika keyakinan di bawah ambang batas, bot mengakui belum menemukan informasi dan menawarkan eskalasi ke pengurus (F6).
- **FR-1.5** Bot menolak menjawab pertanyaan tentang data pedagang lain, keuangan internal UPTD, atau hal di luar konteks pasar. Dokumen **Rahasia** dilarang masuk basis pengetahuan.

### F2. Verifikasi Akun & Cek Info Tagihan (Telegram Bot)
- **FR-2.1** Saat pertama kali mengirim `/start`, bot meminta pedagang menekan tombol **"Bagikan Nomor HP"** (`request_contact` Telegram) untuk mencocokkan `nomor_hp` terdaftar dan menyimpan `telegram_chat_id`.
- **FR-2.2** Jika pedagang bertanya tagihan atau menekan tombol `Cek Tagihan`, bot membalas nomor lapak, periode, nominal, jatuh tempo, dan status (`belum_bayar`, `menunggu_verifikasi`, `lunas`, atau `ditolak`) disertai tombol *Inline* `Kirim Bukti Bayar`.
- **FR-2.3** Bot hanya menampilkan data milik `telegram_chat_id` yang terverifikasi. Nomor yang tidak terdaftar di data mitra hanya mendapat pesan umum dan arahan menghubungi pengurus.
- **FR-2.4** Jika data bulan berjalan belum diperbarui, bot menyatakan data belum tersedia dan tidak menebak dari bulan sebelumnya.

### F3. Pengingat Tagihan Otomatis (Telegram Bot)
- **FR-3.1** Sistem mengirim pengingat H-3 sebelum jatuh tempo melalui Telegram Bot API resmi hanya untuk tagihan berstatus `belum_bayar`.
- **FR-3.2** Pengingat dikirim maksimal sekali per periode per tagihan pada jam operasional `08.00–20.00 WIB` dan dicatat ke log.
- **FR-3.3** Pesan pengingat dilengkapi tombol *Inline* `Kirim Foto Bukti` dan `Hentikan Pengingat` (atau balas `STOP`) yang memperbarui `status_stop_pengingat`.

### F4. Upload Foto Bukti Bayar (Telegram Bot)
- **FR-4.1** Bot menerima foto (JPG/PNG, maksimal 5 MB) dari pedagang terverifikasi. File selain gambar (dokumen PDF, video, stiker) ditolak ramah dengan instruksi kirim ulang sebagai foto.
- **FR-4.2** Jika pedagang memiliki lebih dari satu lapak/tagihan terbuka, bot menampilkan tombol *Inline Keyboard* untuk memilih lapak mana yang dibayar.
- **FR-4.3** Bot mendeteksi duplikasi melalui `file_hash`, menyimpan `BuktiBayar` berstatus `menunggu`, mengubah status tagihan menjadi `menunggu_verifikasi`, dan membalas konfirmasi penerimaan beserta kode referensi (misal `BB-042`).

### F5. Dashboard Web Admin — Website Landscape (MVP)
- **FR-5.1** **Orientasi & Layout Landscape (Desktop ≥ 1024px / Tablet Landscape):** Dashboard menggunakan navigasi samping kiri (*sidebar*) tetap dan area kerja lebar dengan tata letak multi-kolom agar optimal di layar laptop/monitor kantor.
- **FR-5.2** **Ringkasan Eksekutif Periode Berjalan:** Menampilkan 4 kartu metrik utama (Total Tagihan, Lunas, Menunggu Verifikasi, Belum Bayar) beserta persentase ketercapaian iuran.
- **FR-5.3** **Antrean Verifikasi Bukti Bayar (Split-View Master-Detail):**
  - Panel kiri menampilkan daftar antrean `menunggu_verifikasi` yang dapat difilter berdasarkan Blok (`Semua`, `Blok A`, `Blok B`, `Selisih Nominal`, `Duplikat`).
  - Panel kanan menampilkan foto struk beresolusi penuh dengan kontrol **Zoom** dan **Putar Gambar (Rotate)**, disandingkan dengan data pedagang, nominal sistem, peringatan `file_hash` ganda, serta tombol **Setujui Lunas** dan **Tolak (Wajib Pilih/Isi Alasan)**.
- **FR-5.4** **Notifikasi Otomatis ke Telegram:** Setiap keputusan `Setujui` atau `Tolak` di dashboard langsung memperbarui database, mencatat `verifikator_id` & `verified_at`, dan mengirim pesan notifikasi ke `telegram_chat_id` pedagang.
- **FR-5.5** **Manajemen Tagihan & Sinkronisasi CSV/Google Sheets:** Staf UPTD dapat mengunggah/menyinkronkan file tagihan bulanan, melihat validasi error baris (misal format nomor E.164 tidak valid), dan melihat daftar seluruh tagihan pedagang.
- **FR-5.6** **Log Eskalasi & Katalog Dokumen FAQ:** Admin dapat melihat daftar pertanyaan pedagang yang gagal dijawab bot untuk ditambahkan ke FAQ, serta mengaudit daftar dokumen aktif (memastikan hanya status `Publik` / `Pedagang` yang terindeks).

### F6. Eskalasi ke Pengurus (Telegram Bot)
- **FR-6.1** Jika bot tidak menemukan jawaban atau pedagang menekan `Hubungi Pengurus`, bot mengirimkan kontak resmi pengurus beserta tautan langsung (`t.me/...` atau nomor telepon).
- **FR-6.2** Setiap pertanyaan tak terjawab tercatat di `PesanLog` dengan status `eskalasi` dan muncul di tab Log Eskalasi pada Dashboard Web Admin.
- **FR-6.3** Kata kunci darurat (kebakaran, keamanan, keributan) langsung membalas nomor darurat pasar tanpa jeda.

---

## 7. Sketsa Data Model

| Entitas | Field Kunci | Keterangan |
| :--- | :--- | :--- |
| **Pedagang** | `id`, `nama`, `nomor_hp` (E.164), `telegram_chat_id`, `telegram_username`, `nomor_lapak`, `blok`, `status_aktif`, `status_stop_pengingat`, `tanggal_consent` | `telegram_chat_id` terisi saat pedagang menekan *Bagikan Nomor HP* di Telegram. |
| **Tagihan** | `id`, `pedagang_id` (FK), `periode` (YYYY-MM), `nominal`, `jatuh_tempo`, `status` (`belum_bayar` / `menunggu_verifikasi` / `lunas` / `ditolak`), `updated_at` | Sumber: impor CSV / Google Sheets via Dashboard Web Admin. |
| **BuktiBayar** | `id`, `tagihan_id` (FK), `telegram_file_id`, `file_url`, `file_hash`, `uploaded_at`, `status` (`menunggu` / `disetujui` / `ditolak`), `verifikator_id` (FK), `catatan`, `verified_at` | `file_hash` mencegah pengiriman gambar duplikat. |
| **Admin** | `id`, `nama`, `email`, `nomor_hp`, `peran` (`pengurus` / `UPTD`), `wilayah` | Akses login ke Dashboard Web Admin Landscape. |
| **DokumenFAQ** | `id`, `judul`, `sumber`, `status_akses` (`publik` / `pedagang`), `versi`, `tanggal_berlaku`, `isi_chunk`, `embedding_ref` | Hanya dokumen teraudit; kategori `rahasia` ditolak sistem. |
| **PesanLog** | `id`, `telegram_chat_id`, `arah` (`masuk` / `keluar`), `jenis` (`teks` / `foto` / `callback`), `intent`, `timestamp`, `status_jawaban` (`terjawab` / `eskalasi`) | Sumber data untuk tab Log Eskalasi di Dashboard Admin. |
| **Pengingat** | `id`, `tagihan_id` (FK), `jadwal_kirim`, `status_kirim`, `timestamp_kirim` | Kunci unik mencegah pengingat ganda. |

---

## 8. Edge Case dan Failure State

| Skenario | Perilaku yang Diharapkan |
| :--- | :--- |
| **Pedagang belum menekan *Bagikan Nomor HP*** | Bot tidak menampilkan data tagihan apa pun; mengirim ulang tombol `Bagikan Nomor HP` dan panduan singkat. |
| **Nomor HP tidak terdaftar di data mitra** | Balas pesan umum, arahkan pendaftaran nomor ke pengurus/UPTD, nol data ditampilkan. |
| **Pedagang punya >1 lapak** | Saat cek tagihan, tampilkan semua lapak; saat kirim bukti foto, tampilkan *Inline Keyboard* pilih lapak. |
| **Foto bukti sama dikirim dua kali** | Deteksi `file_hash` duplikat, balas bahwa bukti sudah diterima dan sedang/sudah diproses. |
| **Foto bukti buram / bukan struk** | Admin klik `Tolak` di Dashboard Web dengan memilih alasan; bot otomatis mengirim notifikasi penolakan ke Telegram pedagang agar kirim ulang. |
| **Nominal di foto tidak sesuai tagihan** | Admin menandai atau menolak dengan catatan di panel kanan Dashboard Web; keputusan tetap di tangan admin. |
| **Pedagang kirim voice note / video / PDF** | Bot membalas format belum didukung di MVP dan meminta mengirim foto JPG/PNG atau teks. |
| **Admin mengakses Dashboard Web di layar kecil** | Sistem tetap mengutamakan tata letak landscape; pada tablet/layar sempit, sidebar dapat diciutkan (*collapsible*) agar area inspeksi foto tetap lega. |
| **Bot down atau LLM tidak merespons** | Balas pesan *fallback* dengan nomor kontak pengurus dan catat pesan untuk ditinjau. |

---

## 9. Success Metrics

- **Kualitas Jawaban Bot:** Akurasi FAQ ≥ 90% pada 40 pertanyaan uji; 0 halusinasi aturan/nominal; 100% akurasi nominal tagihan sesuai data dashboard.
- **Adopsi & Efektivitas:** ≥ 70% pedagang uji coba aktif menggunakan Telegram Bot; waktu rata-rata verifikasi bukti bayar oleh admin melalui Dashboard Web **di bawah 12 jam kerja** (lebih cepat dari target sebelumnya karena antrean visual terpusat).
- **Keamanan & Privasi:** 0 kebocoran data antar-pedagang dan 0 dokumen Rahasia masuk ke basis pengetahuan.

---

## 10. Open Questions

1. **Adopsi Telegram oleh Pedagang (Kritis):** Berapa persen pedagang Pasar Sleman Unit 2 yang sudah memiliki aplikasi Telegram di ponselnya, dan apakah mitra bersedia melakukan sosialisasi/pendampingan instalasi Telegram saat uji coba?
2. **Autentikasi Dashboard Web Admin:** Metode login apa yang paling nyaman untuk Pak Dedi dan staf UPTD (Email + Password, atau Magic Link / OTP via Telegram)?
3. **Alur Pembayaran Tunai:** Jika pedagang membayar tunai langsung ke kantor pasar tanpa mengirim foto di Telegram, apakah admin langsung menandai status `Lunas (Tunai)` melalui Dashboard Web?
4. **Jadwal & Kebijakan Pengingat:** Apakah pengingat H-3 sudah final, dan apakah perlu pengingat susulan H+1 setelah jatuh tempo?
5. **Bahasa Daerah:** Apakah bot cukup berbahasa Indonesia informal, atau perlu memahami kosakata bahasa Jawa sehari-hari yang sering dipakai pedagang Sleman?
