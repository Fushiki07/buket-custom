---
name: php-aman
description: Pola PHP + PDO yang aman untuk proyek ini (query, sesi login, validasi, transaksi). Gunakan saat menulis kode PHP yang menyentuh basis data atau login.
---
# Pola PHP aman

Query: selalu $stmt = $pdo->prepare('... WHERE kolom = ?'); $stmt->execute([$nilai]);
Cetak ke HTML: htmlspecialchars($teks, ENT_QUOTES, 'UTF-8').
Login admin: ambil baris admin berdasarkan username, cek password_verify(), lalu session_regenerate_id(true) dan simpan id_admin di $_SESSION.
Proteksi halaman admin: di awal setiap file admin/, session_start(); jika tidak ada $_SESSION['id_admin'], redirect ke login dan exit.
Validasi: periksa di server (kosong, tipe, rentang, tanggal tidak lampau, lead time dari tabel pengaturan).
Transaksi: $pdo->beginTransaction(); simpan pesanan lalu detail; commit; di catch lakukan rollBack().
Kuota: hitung pesanan pada tanggal itu dengan status bukan dibatalkan dan bukan kedaluwarsa, bandingkan dengan pengaturan kuota_harian.
Nomor pesanan: format mudah dibaca (mis. BKT-YYYYMMDD-XXXX acak); jika bentrok UNIQUE, coba ulang.
Pesan galat untuk pengguna singkat; jangan tampilkan detail internal/SQL.
