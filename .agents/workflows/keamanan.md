---
description: Tinjau keamanan kode terhadap daftar periksa proyek
---
1. Cari semua query SQL di proyek; pastikan memakai prepared statement.
2. Cari semua tempat data dicetak ke HTML; pastikan memakai htmlspecialchars().
3. Periksa setiap file di admin/ memeriksa sesi login di awal.
4. Periksa penyimpanan kata sandi memakai password_hash().
5. Periksa tidak ada kata sandi atau config/config.php di file yang akan masuk repositori (.gitignore).
6. Periksa penyimpanan pesanan memakai transaksi.
7. Laporkan temuan dalam tabel: file, baris, masalah, tingkat risiko, saran perbaikan. Jangan mengubah kode sebelum disetujui.
