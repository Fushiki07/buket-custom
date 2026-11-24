# Software Pemesanan Buket Custom

Proyek Rekayasa Perangkat Lunak, Kelompok 2, Program Studi Sistem Informasi, Universitas Sriwijaya.
Aplikasi web (PHP + MySQL). Data usaha bersifat simulasi.

## Cara menjalankan (Laragon)
1. Pasang Laragon, buka, klik Start All (Apache dan MySQL menyala).
2. Letakkan folder proyek ini di C:\laragon\www\buket-custom.
3. Salin config\config.example.php menjadi config\config.php (nilai bawaan Laragon: user root, kata sandi kosong).
4. Impor basis data: buka Menu Laragon > Terminal, lalu jalankan
   mysql -u root < database/db_buket.sql
   (atau impor file database/db_buket.sql lewat HeidiSQL).
5. Buat akun admin: di Terminal Laragon jalankan
   php database/buat_admin.php
   lalu isi kata sandi. Jangan menulis kata sandi ini di repositori.
6. Buka http://buket-custom.test atau http://localhost/buket-custom/public/ .

## Cara menjalankan dengan XAMPP
Syarat: PHP versi 8 ke atas.
1. Pasang XAMPP (dengan PHP 8 ke atas), Git, dan VS Code di komputer Anda.
2. Buka XAMPP Control Panel, lalu Start Apache dan MySQL.
3. Buka terminal / Git Bash, clone repositori ke folder `C:\xampp\htdocs`:
   ```bash
   cd C:\xampp\htdocs
   git clone <url-repositori> buket-custom
   ```
4. Buka folder proyek, lalu SALIN `config\config.example.php` menjadi `config\config.php` (bukan ganti nama). Nilai bawaan XAMPP: user `root`, kata sandi kosong.
5. Impor `database\db_buket.sql` lewat phpMyAdmin:
   - Buka `http://localhost/phpmyadmin` di peramban.
   - Buka tab **Import**, pilih berkas `database\db_buket.sql`, lalu klik **Import** / **Go**.
6. Impor `database\data_contoh.sql` dengan cara yang sama (lewat tab **Import** di phpMyAdmin).
7. Buat akun admin dengan menjalankan perintah berikut di Command Prompt (CMD) dari folder proyek:
   ```cmd
   C:\xampp\php\php.exe database\buat_admin.php
   ```
   Lalu masukkan username dan kata sandi admin sesuai petunjuk.
8. Buka peramban di alamat: `http://localhost/buket-custom/public/index.php`.

## Panduan Kontribusi
- **Satu cabang per orang**: Buat cabang fitur masing-masing menggunakan perintah `git checkout -b fitur-nama`.
- **Commit**: Lakukan commit atas nama sendiri.
- **Izin khusus**: Jangan ubah berkas `database/db_buket.sql`, `config/koneksi.php`, `AGENTS.md`, dan `includes/auth_admin.php` tanpa izin Rafi.
- **Keamanan**:
  - Semua query SQL wajib memakai **prepared statement** PDO (dilarang concatenation langsung ke SQL).
  - Semua keluaran teks ke tampilan HTML wajib dibungkus fungsi `htmlspecialchars()`.
- **Spesifikasi**: Baca dokumen `docs/SRS.md` untuk memahami spesifikasi Kebutuhan Fungsional (KF) masing-masing.

## Struktur
config/ koneksi & konfigurasi toko | database/ SQL dan skrip | public/ halaman pelanggan | admin/ halaman admin
includes/ potongan header & footer (publik & admin) | assets/ css, js, gambar | docs/ SRS, desain, basis data, rencana | .agents/ aturan dan workflow agen

## Data uji
Hanya data dummy. Jangan memasukkan data pribadi nyata.
