# Catatan Bug Temuan Pengujian

## Batch 1
Belum ada bug yang ditemukan pada **Batch 1** (TC-54 s/d TC-60, TC-38, TC-52).

---

## Batch 2

### 1. [TC-12] Validasi `nominal_uang` negatif pada buket uang dan `nominal_uang > 0` pada buket bunga tidak ditolak di `public/pesan.php` — **[SUDAH DIPERBAIKI & LULUS]**
- **Prioritas:** Sedang (Medium)
- **Gejala:**
  1. Saat memesan **buket uang** dengan `nominal_uang = -50000`, pesanan **diterima** dan tersimpan dengan `nominal_uang = 50000` (tanda minus hilang).
  2. Saat memesan **buket bunga** dengan `nominal_uang = 50000`, pesanan **diterima** dan tersimpan dengan `nominal_uang = 0` tanpa pesan penolakan.
- **Langkah mengulang:**
  1. Buka `public/pesan.php`.
  2. Pilih produk buket uang (mis. `id_produk=3`), kirim POST dengan `nominal_uang=-50000` dan data lainnya valid. Pesanan berhasil disimpan.
  3. Pilih produk buket bunga (mis. `id_produk=1`), kirim POST dengan `nominal_uang=50000` dan data lainnya valid. Pesanan berhasil disimpan.
- **Perkiraan penyebab:** Pada `public/pesan.php` baris 215–219, sebelum memanggil `simpan_pesanan()`:
  - Untuk jenis `'uang'`, dilakukan `preg_replace('/\D+/', '', $isian['nominal_uang'])` yang menghapus tanda `-` sehingga nilai negatif berubah menjadi positif.
  - Untuk jenis selain `'uang'` (bunga), `$nominal_kirim` di-set paksa ke `0` sehingga nilai `$_POST['nominal_uang']` yang dikirim pengguna tidak pernah diteruskan ke `simpan_pesanan()` untuk ditolak oleh validasi server.
- **Bukti:** [TC-12.txt](file:///c:/laragon/www/buket-custom/docs/uji/log/TC-12.txt)

### 2. [TC-21] Pengiriman ganda cepat (double submit POST dengan token CSRF yang sama) membentuk pesanan duplikat — **[SUDAH DIPERBAIKI & LULUS]**
- **Prioritas:** Sedang (Medium)
- **Gejala:** Refresh (GET) pada halaman konfirmasi (`pesan.php?berhasil=1`) sudah aman dan tidak menduplikasi pesanan. Namun, apabila permintaan `POST` ke `public/pesan.php` dikirim dua kali berturut-turut dengan `csrf_token` yang sama (simulasi klik ganda cepat pada tombol Kirim sebelum halaman berpindah), kedua permintaan diproses dan membentuk 2 baris pesanan di tabel `pesanan` (jumlah baris naik dari 25 → 26 → 27).
- **Langkah mengulang:**
  1. Ambil `csrf_token` dari `public/pesan.php`.
  2. Kirim 2 permintaan `POST` berturut-turut ke `public/pesan.php` menggunakan cookie sesi dan `csrf_token` yang sama serta data pesanan valid.
  3. Periksa tabel `pesanan`: terbentuk 2 pesanan berbeda.
- **Perkiraan penyebab:** Pada `public/pesan.php` setelah `simpan_pesanan()` berhasil dan sebelum `header('Location: pesan.php?berhasil=1')`, `$_SESSION['csrf_token_pesan']` tidak di-`unset` atau dirotasi (sekali pakai), sehingga token CSRF yang sama masih valid untuk pengiriman `POST` kedua.
- **Bukti:** [TC-21.txt](file:///c:/laragon/www/buket-custom/docs/uji/log/TC-21.txt)

---

## Batch 3

### 3. [TC-40] Fitur pencarian nomor atau nama belum tersedia pada halaman daftar pesanan admin (`admin/pesanan.php`) — **[SUDAH DIPERBAIKI & LULUS]**
- **Prioritas:** Rendah (Low) — catatan: di `docs/SRS.md` KF-10 hanya menyebut "filter status/tanggal", sedangkan di `daftar-test-case.csv` TC-40 mensyaratkan "pencarian nomor atau nama".
- **Gejala:** Pada `admin/pesanan.php` (alias dari `admin/index.php`), filter untuk ke-7 status dan filter tanggal (termasuk hasil kosong) berfungsi dengan baik. Namun tidak terdapat kolom input pencarian nomor pesanan atau nama pemesan.
- **Langkah mengulang:**
  1. Login sebagai admin dan buka `admin/pesanan.php`.
  2. Periksa formulir filter yang tersedia: hanya ada dropdown `status` dan input `tanggal`.
- **Perkiraan penyebab:** Fitur pencarian teks (nomor/nama) belum diimplementasikan di `admin/index.php` dan `includes/fungsi_admin_pesanan.php`.
- **Bukti:** [TC-40.txt](file:///c:/laragon/www/buket-custom/docs/uji/log/TC-40.txt)
