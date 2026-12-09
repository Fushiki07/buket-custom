# Basis Data: db_buket

Sumber: database/db_buket.sql. Jika struktur diubah, ubah file SQL DAN dokumen ini, lalu beri tahu seluruh anggota.

| Tabel | Fungsi | KF/KNF |
|---|---|---|
| admin | Akun admin; kata sandi disimpan sebagai hash | KF-09, KNF-01 |
| pelanggan | Akun pelanggan (nama, email UNIQUE, no_hp, password_hash) | KF-17, KNF-01 |
| produk | Katalog buket (jenis: bunga/uang), harga dasar, status aktif | KF-01, KF-14 |
| komponen | Pilihan kustomisasi (bunga, hiasan, ukuran, pembungkus) dan tambahan harga | KF-02, KF-05 |
| pesanan | Satu baris per pesanan; nomor_pesanan UNIQUE; id_pelanggan NULL (opsional); status; DP; batas bayar | KF-03, 07, 08, 10-12, 17 |
| detail_pesanan | Komponen terpilih; menyimpan nama dan harga SAAT pesanan dibuat | KF-02, KNF-06 |
| pengaturan | Aturan usaha (kuota, lead time, persen DP, batas bayar, biaya kemasan) | KF-14, KNF-07 |

Relasi: pesanan.id_pelanggan -> pelanggan (SET NULL); pesanan.id_produk -> produk; detail_pesanan.id_pesanan -> pesanan (CASCADE);
detail_pesanan.id_komponen -> komponen (SET NULL).

Catatan desain:
- Harga disalin ke detail_pesanan agar perubahan harga katalog tidak mengubah pesanan lama.
- Penyimpanan pesanan + detail_pesanan WAJIB dalam satu transaksi (beginTransaction/commit/rollBack).
- Nomor pesanan dibuat di sisi PHP; jika bentrok UNIQUE, coba ulang dengan nomor baru.
