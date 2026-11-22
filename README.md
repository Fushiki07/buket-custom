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

## Struktur
config/ koneksi & konfigurasi toko | database/ SQL dan skrip | public/ halaman pelanggan | admin/ halaman admin
includes/ potongan header & footer (publik & admin) | assets/ css, js, gambar | docs/ SRS, desain, basis data, rencana | .agents/ aturan dan workflow agen

## Data uji
Hanya data dummy. Jangan memasukkan data pribadi nyata.
