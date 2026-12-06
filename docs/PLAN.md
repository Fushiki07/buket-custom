# Rencana Kerja dan Status

Ubah kolom Status saat fitur benar-benar selesai DAN sudah diuji manual. Jangan menandai selesai tanpa bukti.

## Urutan pengerjaan yang disarankan
| Urut | KF | Fitur | Status | Bukti (screenshot/commit) |
|---|---|---|---|---|
| 0 | - | Tema CSS, kerangka halaman (header, footer), koneksi basis data | selesai | Commit baeb3b6 |
| 1 | KF-09 | Login admin, sesi, proteksi halaman admin | belum | |
| 2 | KF-01 | Katalog pelanggan | belum | |
| 3 | KF-02, 03, 04 | Formulir pesan dan validasi | belum | |
| 4 | KF-05 | Perhitungan harga (fungsi terpisah, dapat diuji) | belum | |
| 5 | KF-06, 07 | Kuota, DP, nomor pesanan, simpan (transaksi) | belum | |
| 6 | KF-08 | Cek status via nomor pesanan | belum | |
| 7 | KF-10, 11, 12 | Daftar pesanan, konfirmasi DP, ubah status admin | belum | |
| 8 | KF-13, 14, 15 | Kalender, pengaturan, kedaluwarsa (jika sempat) | belum | |

## Usulan pembagian developer (sesuaikan)
- Rafi (Dev 1): KF-05, KF-06, KF-07, KF-08 (selesai), formulir pesan (KF-02 sampai KF-04) (selesai), KF-09, uji_admin_pesanan 12/12 lulus, commit [lihat hash dari git log --oneline -1] (update kf-11 dan kf-12 Selesai)   .
- Putri (Dev 2): KF-01 katalog, halaman Cara Pesan, dan pengujian sisi pelanggan(selesai).
- Yeni (Dev 3): KF-10 daftar pesanan admin dan pengujian sisi admin(selesai).
Tiap orang bekerja di branch sendiri (mis. fitur/katalog) dan menggabungkan lewat pull request.

## Bukti untuk laporan
Simpan screenshot tiap versi prototype/MVP, catatan evaluasi, dan hasil uji aktual (Bab 2.1, 5.5, 6.2).