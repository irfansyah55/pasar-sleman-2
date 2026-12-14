# Asisten Pasar Sleman Unit 2

Dashboard admin Netlify tersedia di halaman utama. Netlify hanya memublikasikan `dist`, hasil dari frontend di `web`. Berkas PHP, SQL MySQL, dan unggahan lokal dari versi lama tetap berada di repositori dan tidak disajikan sebagai berkas publik.

## Akses admin

- Akses proyek Netlify dan login dashboard adalah dua hal terpisah. Jika Netlify meminta login sebelum menampilkan halaman, gunakan akun Netlify yang memiliki akses proyek.
- Untuk dashboard, undang pengurus lewat Netlify Identity. Pengurus membuka tautan undangan dan membuat kata sandi. Setelah itu, tetapkan peran `admin` pada akun mereka di Identity. Pengurus perlu masuk lagi jika peran baru belum terbaca oleh sesi yang lama. Login dashboard memakai email, bukan nama pengguna PHP.
- Hanya akun dengan peran `admin` yang dapat membaca atau mengubah data melalui API, termasuk mengunduh bukti pembayaran.

## Data dan batasan

Netlify menerapkan migrasi PostgreSQL saat deploy. Data MySQL, akun, dan lampiran versi PHP tidak disalin otomatis. Untuk memindahkan tagihan, gunakan template CSV di menu **Data Tagihan**. Periksa status pembayaran lama sebelum mengimpor: CSV hanya membuat atau memperbarui tagihan yang belum dibayar, bukan memulihkan riwayat pembayaran. Jika satu baris tidak valid, seluruh impor dibatalkan.

Bukti bayar baru disimpan di Netlify Blobs, bukan di folder publik. Simulasi bot mencari jawaban di FAQ publik yang sudah berlaku dan mencatat pertanyaan tanpa jawaban di menu **Eskalasi & FAQ**. Simulasi tidak mengirim pesan ke Telegram. Integrasi lama untuk AI, sinkronisasi Google Sheets, dan pengingat belum dipindahkan ke dashboard Netlify.
