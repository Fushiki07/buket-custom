# Buket Impian — Aplikasi Web Pemesanan Buket Custom

Aplikasi web pemesanan buket bunga dan buket uang *custom* yang dibangun menggunakan **Native PHP 8** dan **MySQL (PDO)** tanpa kerangka kerja (*framework*). Sistem ini menggantikan pencatatan pemesanan manual lewat chat dengan alur kustomisasi mandiri, kalkulasi harga otomatis, pengendalian kuota produksi harian, serta pelacakan progres pesanan secara visual.

Proyek ini dikembangkan oleh **Kelompok 2 — Kelas SIREG 3C**, Program Studi Sistem Informasi, Fakultas Ilmu Komputer, Universitas Sriwijaya untuk mata kuliah **Rekayasa Perangkat Lunak (RPL)**.

---

## Fitur Utama

### Sisi Pelanggan (`public/`)
- **Katalog Produk & Filter Kategori:** Menampilkan daftar produk aktif (*Buket Bunga* dan *Buket Uang*) beserta harga dasar dan detail produk (`public/katalog.php`).
- **Formulir Kustomisasi Satu Halaman:** Pelanggan dapat memilih produk dasar, mengatur jumlah tangkai bunga (maksimal 20 tangkai per jenis), memilih hiasan tambahan, ukuran buket, jenis/warna pembungkus, mengisi nominal uang (khusus buket uang), kartu ucapan, hingga memilih metode ambil di toko atau kirim ke alamat (`public/pesan.php`).
- **Estimasi Harga & DP Real-Time + Validasi Server:** Pratinjau total biaya dan nominal DP (50%) diperbarui langsung di antarmuka menggunakan JavaScript, kemudian dihitung ulang dan divalidasi secara resmi oleh server sebelum disimpan.
- **Kendali Kapasitas & Aturan Usaha Otomatis:** Validasi pemesanan minimal **H-3** sebelum tanggal pengerjaan dan pembatasan **kuota harian** (default 5 pesanan/hari) menggunakan penguncian baris transaksi basis data untuk mencegah bentrok jadwal.
- **Mode Tamu (*Guest*) & Akun Pelanggan:** Pelanggan dapat memesan langsung tanpa akun dan menerima nomor pesanan unik (`BKT-YYYYMMDD-XXXX`), atau mendaftar/masuk akun untuk menyimpan seluruh riwayat transaksi (`public/daftar.php`, `public/login.php`, `public/riwayat_pesanan.php`).
- **Order Progress Tracker:** Pelacakan visual 5 tahap proses pesanan (*Menunggu Pembayaran DP* $\rightarrow$ *Pesanan Dikonfirmasi* $\rightarrow$ *Sedang Dirangkai Florist* $\rightarrow$ *Siap Diambil/Dikirim* $\rightarrow$ *Pesanan Selesai*) melalui halaman **Cek Status Pesanan** (dengan validasi 4 digit terakhir nomor HP) maupun **Riwayat Pesanan** (`includes/komponen_tracker.php`).

### Sisi Operasional Toko (`admin/`)
- **Panel Admin Terpisah:** Manajemen pesanan dengan filter status dan tanggal pengerjaan, verifikasi bukti transfer DP manual, pencatatan pelunasan, serta validasi transisi status agar tidak melompat atau mundur secara tidak sah.
- **Pengaturan Aturan Usaha Dinamis:** Kuota harian, *lead time* (H-3), persentase DP, batas waktu transfer DP (24 jam), dan biaya kemasan disimpan di basis data dan dapat diubah langsung melalui menu Pengaturan.
- **Pemisahan Hak Akses Florist:** Antarmuka khusus perangkai (*florist*) hanya menampilkan spesifikasi komponen buket yang dikerjakan dan menyembunyikan data sensitif pelanggan (nomor HP, alamat pengiriman, serta nominal pembayaran).
- **Otomasi Status Kedaluwarsa:** Pesanan yang melewati batas waktu pembayaran DP otomatis ditandai sebagai *Kedaluwarsa* dan melepaskan kembali slot kuota pada tanggal terkait.

### Keamanan Aplikasi
- Perlindungan formulir dengan token **CSRF** dan pola *Post-Redirect-Get* (PRG) untuk mencegah pengiriman ganda.
- Kueri basis data menggunakan **PDO Prepared Statements** untuk mencegah *SQL Injection*.
- Sanitasi keluaran HTML menggunakan `htmlspecialchars` untuk mencegah *Cross-Site Scripting* (XSS).
- Hashing kata sandi menggunakan `bcrypt` serta pembatasan percobaan login gagal.

---

## Teknologi yang Digunakan

- **Backend:** PHP 8.x (Native PHP)
- **Basis Data:** MySQL / MariaDB (Engine InnoDB, ekstensi PDO)
- **Frontend:** HTML5, CSS3 (Custom CSS Variables), Vanilla JavaScript
- **Lingkungan Pengembangan:** Laragon / XAMPP

---

## Struktur Direktori

```text
buket-custom/
├── admin/              # Halaman panel admin & operasional internal (login, daftar & detail pesanan, pengaturan)
├── assets/             # Stylesheet (tema.css, beranda-b.css), logo, dan foto produk katalog
├── config/             # Konfigurasi koneksi database PDO (koneksi.php) dan profil toko (toko.php)
├── database/           # Skema SQL utama (db_buket.sql), migrasi pelanggan, dan skrip pengujian
├── docs/               # Dokumentasi analisis & perancangan (SRS.md, DATABASE.md, DESIGN.md)
├── includes/           # Komponen UI (header, footer, komponen_tracker.php) & logika bisnis (harga, kuota, status)
└── public/             # Halaman publik pelanggan (index, katalog, pesan, cek_status, login, daftar, riwayat_pesanan)
