# AGENTS.md (instruksi utama proyek)

Baca dokumen di docs/ sebelum bekerja: docs/SRS.md, docs/DESIGN.md, docs/DATABASE.md, docs/PLAN.md.
Seluruh aturan di bawah ini berlaku. Jawab dan beri komentar kode dalam bahasa Indonesia yang sederhana.

Baca dulu: docs/SRS.md, docs/DESIGN.md, docs/DATABASE.md, docs/PLAN.md. Selalu jawab dan beri komentar kode dalam bahasa Indonesia yang sederhana.

## Batasan lingkup
- Kerjakan HANYA KF yang diminta pengguna. Jangan menambah fitur di luar docs/SRS.md.
- Pelanggan TANPA akun dan TANPA keranjang. Login hanya untuk admin.
- Jangan menyalin logo, nama merek, atau foto dari docs/referensi/. Itu hanya acuan tata letak.
- Jangan mengubah struktur tabel tanpa persetujuan pengguna; jika perlu, usulkan dulu, ubah database/db_buket.sql dan docs/DATABASE.md bersamaan.

## Teknologi
- PHP biasa (tanpa framework), MySQL lewat PDO (config/koneksi.php), HTML, CSS, JavaScript biasa.
- Server lokal Laragon. Alamat: http://buket-custom.test atau http://localhost/buket-custom/public/.
- Jangan memasang framework atau pustaka berat tanpa izin. Bootstrap hanya jika pengguna menyetujui.

## Keamanan (wajib, ini bagian KNF-01, KNF-02, KNF-06)
- Semua query SQL memakai prepared statement. DILARANG menyambung string input ke SQL.
- Semua data yang ditampilkan ke HTML dibungkus htmlspecialchars().
- Kata sandi memakai password_hash() dan password_verify(). Jangan simpan teks asli.
- Setiap halaman di admin/ memeriksa sesi login di awal file. Gunakan session_regenerate_id(true) setelah login.
- Validasi di sisi server untuk semua isian (jangan hanya JavaScript).
- Simpan pesanan dan detail_pesanan dalam satu transaksi.
- Jangan menulis kata sandi, token, atau config/config.php ke repositori.
- Jangan mengakses file di luar folder proyek dan jangan menjalankan perintah yang menghapus data massal tanpa izin.

## Aturan usaha
- Nilai kuota, lead time, persen DP, batas bayar, biaya kemasan dibaca dari tabel pengaturan. Jangan ditulis tetap di kode.
- Semua angka itu ASUMSI SIMULASI. Jangan menulis di dokumen atau komentar bahwa pemilik usaha sudah mengonfirmasinya.

## Cara bekerja
1. Untuk fitur baru: buat RENCANA dulu (file yang dibuat/diubah, tabel yang dipakai, KF terkait) dan tunggu persetujuan. Jangan menulis kode sebelum disetujui.
2. Satu fitur per tugas. Setelah selesai, jelaskan setiap file yang dibuat dengan bahasa sederhana dan sebutkan istilah teknis beserta artinya.
3. Beri daftar langkah uji manual untuk pengguna. Jangan menulis "sudah lulus" untuk uji yang tidak benar-benar dijalankan.
4. Jangan menyimpan (commit) otomatis. Berikan saran pesan commit, pengguna yang memutuskan.
5. Perbarui status di docs/PLAN.md hanya setelah pengguna mengonfirmasi fitur berfungsi.
6. Jika instruksi pengguna bertentangan dengan SRS, beri tahu pertentangannya dulu.
7. Jika tidak yakin, bertanya; jangan menebak aturan bisnis.
