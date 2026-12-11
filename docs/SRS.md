# SRS Ringkas: Software Pemesanan Buket Custom

Sumber kebenaran proyek. Agen WAJIB mengikuti dokumen ini dan tidak menambah fitur di luar KF.
Konteks: tugas mata kuliah Rekayasa Perangkat Lunak, Kelompok 2, model Prototyping, objek SIMULASI.
Aplikasi web responsif. Backend PHP biasa, basis data MySQL, server lokal Laragon.

## Aktor
- Pelanggan: Dapat memesan tanpa akun (guest checkout) maupun mendaftar/masuk akun pelanggan untuk menyimpan dan melihat riwayat pesanan secara otomatis.
- Admin/Pemilik: login (username + kata sandi ter-hash).
- Sistem: validasi, hitung harga, cek kuota, buat nomor pesanan, tandai kedaluwarsa.

## Ruang lingkup
Prioritas WAJIB (MVP): KF-01 sampai KF-12. PENTING (jika sempat): KF-13 sampai KF-15. OPSIONAL: KF-16.
Di luar lingkup: payment gateway, kurir, pratinjau 3D, stok otomatis, laporan keuangan lengkap,
notifikasi WhatsApp, notifikasi email (hanya jika sempat), aplikasi mobile native, AKUN PELANGGAN.

## Kebutuhan fungsional
| ID | Aktor | Kebutuhan | Prioritas | Kriteria penerimaan |
|---|---|---|---|---|
| KF-01 | Pelanggan | Melihat katalog buket bunga dan buket uang beserta harga dasar | Wajib | Semua item aktif tampil dengan nama, gambar, harga; item nonaktif tidak tampil |
| KF-02 | Pelanggan | Mengustomisasi buket: jenis bunga, hiasan, ukuran, warna pembungkus, nominal uang (buket uang), kartu ucapan | Wajib | Semua pilihan di satu formulir; pesanan tersimpan tanpa chat tambahan |
| KF-03 | Pelanggan | Mengisi data penerima, tanggal, alamat kirim atau opsi ambil | Wajib | Data tersimpan dan tampil lengkap di detail pesanan admin |
| KF-04 | Sistem | Memvalidasi semua isian wajib sebelum simpan | Wajib | Isian kosong/tidak valid (tanggal lampau, nominal negatif) ditolak dengan pesan jelas |
| KF-05 | Sistem | Menghitung estimasi harga otomatis termasuk biaya kemasan | Wajib | Hasil sama dengan hitungan manual pada semua kombinasi uji |
| KF-06 | Sistem | Memeriksa kuota harian pada tanggal yang dipilih | Wajib | Kuota penuh: pesanan ditolak atau pelanggan diarahkan memilih tanggal lain |
| KF-07 | Sistem | Menampilkan DP dan batas bayar, menyimpan pesanan, memberi nomor pesanan unik | Wajib | DP dan batas bayar sesuai aturan; nomor pesanan tidak pernah ganda |
| KF-08 | Pelanggan | Melihat status pesanan lewat nomor pesanan | Wajib | Nomor valid: status terkini; tidak valid: pesan tidak ditemukan |
| KF-09 | Admin | Login ke halaman pengelolaan | Wajib | Hanya akun admin terdaftar yang dapat membuka halaman admin |
| KF-10 | Admin | Melihat daftar dan detail pesanan, filter status/tanggal | Wajib | Semua pesanan tampil; filter menghasilkan data sesuai |
| KF-11 | Admin | Mencatat konfirmasi DP manual | Wajib | Setelah konfirmasi, status pembayaran berubah dan pesanan masuk jadwal |
| KF-12 | Admin | Memperbarui status pesanan | Wajib | Perubahan langsung terlihat pelanggan di KF-08 |
| KF-13 | Admin | Melihat kalender pesanan dan sisa kuota per tanggal | Penting | Jumlah dan sisa kuota sesuai data |
| KF-14 | Admin | Mengelola katalog dan aturan usaha (harga, kuota, DP, batas bayar, kemasan) | Penting | Perubahan berlaku pada pesanan baru tanpa mengubah kode |
| KF-15 | Sistem | Menandai pesanan lewat batas bayar sebagai kedaluwarsa dan melepas kuota | Penting | Pesanan tanpa DP setelah batas bayar berstatus kedaluwarsa; kuota kembali |
| KF-16 | Admin | Rekap penjualan sederhana | Opsional | Jumlah dan total per periode sesuai data |
| KF-17 | Pelanggan | Registrasi, login, dan riwayat pesanan pelanggan | Siklus 3 | Pelanggan dapat daftar/masuk dengan email & kata sandi, melihat daftar pesanannya tanpa menghafal nomor pesanan, serta tetap dapat memesan tanpa login |

## Kebutuhan nonfungsional
| ID | Kebutuhan | Cara uji |
|---|---|---|
| KNF-01 | Keamanan akses: halaman admin hanya untuk admin; kata sandi ter-hash | Buka URL admin tanpa login harus dialihkan; kolom kata sandi bukan teks asli |
| KNF-02 | Privasi: detail pesanan hanya untuk admin dan pemegang nomor pesanan | Akses detail tanpa nomor benar ditolak |
| KNF-03 | Usability: pelanggan baru dapat memesan tanpa bantuan | Uji 3-5 pelanggan sampel dengan skenario tugas |
| KNF-04 | Responsif: ponsel (~360 px) dan desktop; Chrome, Firefox, Edge | Jalankan alur utama di tiap perangkat dan peramban |
| KNF-05 | Kinerja: halaman utama < 3 detik, hitung harga < 1 detik | Ukur waktu muat dan respons |
| KNF-06 | Integritas data: pesanan tersimpan utuh, nomor unik, tidak ada data setengah jadi | Uji simpan berulang dan simulasi gagal |
| KNF-07 | Aturan usaha disimpan sebagai pengaturan, bukan di kode | Ubah kuota/DP dari admin, pesanan baru ikut berubah |

## Aturan bisnis (SEMUA ANGKA = ASUMSI SIMULASI, belum dikonfirmasi pemilik)
| ID | Aturan | Nilai awal (tabel pengaturan) |
|---|---|---|
| AB-01 | Kuota maksimal pesanan per tanggal pengerjaan | kuota_harian = 5 |
| AB-02 | Pesanan dibuat minimal H-n sebelum tanggal ambil/kirim | lead_time_hari = 3 |
| AB-03 | DP = persen dari total harga | persen_dp = 50 |
| AB-04 | DP dibayar paling lambat n jam setelah pesanan dibuat; lewat = kedaluwarsa, kuota dilepas | batas_bayar_jam = 24 |
| AB-05 | Pesanan pasti dan masuk jadwal setelah admin memverifikasi DP manual | - |
| AB-06 | Total = harga dasar produk + jumlah(komponen x jumlah) + nominal uang (khusus buket uang) + biaya kemasan | biaya_kemasan = 10000 |
| AB-07 | Urutan status: menunggu_pembayaran, dikonfirmasi, diproses, siap, selesai; juga dibatalkan dan kedaluwarsa | - |
| AB-08 | Pelunasan paling lambat saat ambil atau sebelum kirim | - |
| AB-09 | Ubah detail setelah konfirmasi hanya atas persetujuan admin dan jika jadwal memungkinkan | - |
| AB-10 | Pembayaran lewat transfer bank, dikonfirmasi manual oleh admin | - |

Catatan: kuota dihitung dari pesanan pada tanggal itu yang statusnya BUKAN dibatalkan dan BUKAN kedaluwarsa.
Rumus AB-06 adalah tafsiran sementara (nominal uang masuk ke total harga); belum diputuskan kelompok.
