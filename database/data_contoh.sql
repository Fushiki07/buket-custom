USE db_buket;

-- Jalankan SEKALI setelah db_buket.sql. Bukan data usaha nyata.
-- Berisi data dummy untuk keperluan pengujian sistem (katalog, kustomisasi, kuota, status pesanan).

-- ============================================================================
-- 1. DATA PRODUK (8 produk tambahan: 5 bunga, 3 uang, 1 produk nonaktif)
-- ============================================================================
INSERT INTO produk (id_produk, nama, jenis, deskripsi, harga_dasar, gambar, aktif) VALUES
(4,  'Buket Lily Elegan',           'bunga', 'Buket bunga lily putih segar dengan aroma harum lembut',       300000, NULL, 1),
(5,  'Buket Anggrek Ungu',          'bunga', 'Buket anggrek ungu cantik bernuansa elegan dan anggun',       350000, NULL, 1),
(6,  'Buket Baby Breath Minimalis', 'bunga', 'Buket bunga baby breath putih bersih nuansa estetik',         180000, NULL, 1),
(7,  'Buket Anyelir Merah',         'bunga', 'Buket anyelir merah cerah cocok untuk momen kasih sayang',    220000, NULL, 1),
(8,  'Buket Lavender Kering',       'bunga', 'Buket lavender kering tahan lama (arsip contoh nonaktif)',    150000, NULL, 0),
(9,  'Buket Uang Pecahan 50rb',     'uang',  'Buket uang tarik berisi 10 lembar uang pecahan Rp50.000',     120000, NULL, 1),
(10, 'Buket Uang Pecahan 100rb',    'uang',  'Buket uang mewah berisi 20 lembar uang pecahan Rp100.000',    250000, NULL, 1),
(11, 'Buket Uang Menara Cantik',    'uang',  'Buket uang bertingkat bentuk menara untuk hadiah kelulusan',  450000, NULL, 1);

-- ============================================================================
-- 2. DATA KOMPONEN (15 komponen tambahan: 4 bunga, 4 hiasan, 3 ukuran, 4 pembungkus)
-- ============================================================================
INSERT INTO komponen (id_komponen, tipe, nama, tambahan_harga, aktif) VALUES
-- 4 Bunga tambahan
(11, 'bunga',      'Bunga Lily Putih (per tangkai)',      25000, 1),
(12, 'bunga',      'Bunga Anggrek (per tangkai)',         30000, 1),
(13, 'bunga',      'Bunga Baby Breath (per ikat)',        15000, 1),
(14, 'bunga',      'Bunga Anyelir (per tangkai)',         10000, 1),

-- 4 Hiasan tambahan
(15, 'hiasan',     'Lampu LED String',                    15000, 1),
(16, 'hiasan',     'Topper Akrilik Wisuda',               20000, 1),
(17, 'hiasan',     'Cokelat Ferrero Rocher (3 pcs)',      35000, 1),
(18, 'hiasan',     'Kartu Ucapan Pop-up 3D',              10000, 1),

-- 3 Ukuran tambahan
(19, 'ukuran',     'Ukuran Mini',                             0, 1),
(20, 'ukuran',     'Ukuran Extra Large (XL)',            150000, 1),
(21, 'ukuran',     'Ukuran Jumbo 2 Tingkat',             250000, 1),

-- 4 Pembungkus tambahan
(22, 'pembungkus', 'Cellophane Emas Mewah',               10000, 1),
(23, 'pembungkus', 'Cellophane Hitam Mewah',              10000, 1),
(24, 'pembungkus', 'Kertas Kraft Vintage',                 5000, 1),
(25, 'pembungkus', 'Kain Spunbond Transparan',             8000, 1);

-- ============================================================================
-- 3. DATA PESANAN (7 pesanan: mencakup semua status, 5 tanggal bulan depan, uji kuota)
-- ============================================================================
INSERT INTO pesanan (
  id_pesanan, nomor_pesanan, id_produk,
  nama_pemesan, no_hp, nama_penerima,
  metode, alamat,
  tanggal_pengerjaan, nominal_uang, kartu_ucapan, catatan,
  biaya_kemasan, total_harga, jumlah_dp, batas_bayar,
  status, dp_terverifikasi, dibuat_pada
) VALUES
-- Pesanan 1: Menunggu Pembayaran, Kirim (tanggal 2026-12-05)
(
  1, 'BKT-20261125-0001', 4,
  'Pelanggan Contoh 1', '0800-0000-0001', 'Penerima Contoh 1',
  'kirim', 'Jl. Melati Contoh No. 12, Indralaya, Ogan Ilir',
  '2026-12-05', 0, 'Selamat atas kelulusannya!', 'Harap dikirim sebelum jam 10 pagi',
  10000, 375000, 187500, '2026-11-26 09:00:00',
  'menunggu_pembayaran', 0, '2026-11-25 09:00:00'
),

-- Pesanan 2: Dikonfirmasi, Ambil (tanggal 2026-12-10 - berbagi tanggal uji kuota)
(
  2, 'BKT-20261125-0002', 1,
  'Pelanggan Contoh 2', '0800-0000-0002', 'Penerima Contoh 2',
  'ambil', NULL,
  '2026-12-10', 0, 'Selamat ulang tahun sahabatku!', 'Akan diambil langsung pukul 14:00 WIB',
  10000, 265000, 132500, '2026-11-26 10:15:00',
  'dikonfirmasi', 1, '2026-11-25 10:15:00'
),

-- Pesanan 3: Diproses, Kirim (tanggal 2026-12-10 - berbagi tanggal uji kuota)
(
  3, 'BKT-20261125-0003', 9,
  'Pelanggan Contoh 3', '0800-0000-0003', 'Penerima Contoh 3',
  'kirim', 'Jl. Anggrek Contoh No. 45, Palembang',
  '2026-12-10', 500000, 'Selamat anniversary ke-5!', 'Mohon uang disusun rapi tanpa lipatan tajam',
  10000, 660000, 330000, '2026-11-26 11:30:00',
  'diproses', 1, '2026-11-25 11:30:00'
),

-- Pesanan 4: Siap, Ambil (tanggal 2026-12-15 - berbagi tanggal uji kuota)
(
  4, 'BKT-20261125-0004', 2,
  'Pelanggan Contoh 4', '0800-0000-0004', 'Penerima Contoh 4',
  'ambil', NULL,
  '2026-12-15', 0, 'Semoga lekas sembuh dan ceria kembali', 'Diambil sore hari sepulang kantor',
  10000, 290000, 145000, '2026-11-26 13:00:00',
  'siap', 1, '2026-11-25 13:00:00'
),

-- Pesanan 5: Selesai, Kirim (tanggal 2026-12-15 - berbagi tanggal uji kuota)
(
  5, 'BKT-20261125-0005', 6,
  'Pelanggan Contoh 5', '0800-0000-0005', 'Penerima Contoh 5',
  'kirim', 'Perumahan Contoh Asri Blok C-3, Indralaya',
  '2026-12-15', 0, 'Terima kasih banyak atas bimbingan Ibu', NULL,
  10000, 235000, 117500, '2026-11-26 14:20:00',
  'selesai', 1, '2026-11-25 14:20:00'
),

-- Pesanan 6: Dibatalkan, Ambil (tanggal 2026-12-20)
(
  6, 'BKT-20261125-0006', 7,
  'Pelanggan Contoh 6', '0800-0000-0006', 'Penerima Contoh 6',
  'ambil', NULL,
  '2026-12-20', 0, 'Selamat wisuda!', 'Batal karena jadwal acara wisuda pemesan diundur tahun depan',
  10000, 260000, 130000, '2026-11-26 15:45:00',
  'dibatalkan', 0, '2026-11-25 15:45:00'
),

-- Pesanan 7: Kedaluwarsa, Kirim (tanggal 2026-12-25, batas bayar telah terlewat)
(
  7, 'BKT-20261120-0007', 3,
  'Pelanggan Contoh 7', '0800-0000-0007', 'Penerima Contoh 7',
  'kirim', 'Jl. Kenanga Contoh No. 77, Palembang',
  '2026-12-25', 200000, 'Sukses untuk usaha barunya!', NULL,
  10000, 325000, 162500, '2026-11-21 08:00:00',
  'kedaluwarsa', 0, '2026-11-20 08:00:00'
);

-- ============================================================================
-- 4. DATA DETAIL PESANAN (1 s.d. 3 baris per pesanan, harga sesuai komponen)
-- ============================================================================
INSERT INTO detail_pesanan (
  id_detail, id_pesanan, id_komponen,
  tipe, nama_komponen, jumlah, harga_satuan
) VALUES
-- Detail Pesanan 1 (2 baris: bunga lily 2 tangkai, hiasan LED 1)
(1,  1, 11, 'bunga',      'Bunga Lily Putih (per tangkai)', 2, 25000),
(2,  1, 15, 'hiasan',     'Lampu LED String',               1, 15000),

-- Detail Pesanan 2 (1 baris: hiasan pita satin 1)
(3,  2, 3,  'hiasan',     'Pita satin',                     1,  5000),

-- Detail Pesanan 3 (2 baris: hiasan topper wisuda 1, pembungkus cellophane emas 1)
(4,  3, 16, 'hiasan',     'Topper Akrilik Wisuda',          1, 20000),
(5,  3, 22, 'pembungkus', 'Cellophane Emas Mewah',          1, 10000),

-- Detail Pesanan 4 (3 baris: boneka 1, ukuran sedang 1, kertas pink 1)
(6,  4, 4,  'hiasan',     'Boneka kecil',                   1, 25000),
(7,  4, 6,  'ukuran',     'Sedang',                         1, 50000),
(8,  4, 9,  'pembungkus', 'Kertas pink',                    1,  5000),

-- Detail Pesanan 5 (2 baris: cokelat 1, pembungkus cellophane hitam 1)
(9,  5, 17, 'hiasan',     'Cokelat Ferrero Rocher (3 pcs)', 1, 35000),
(10, 5, 23, 'pembungkus', 'Cellophane Hitam Mewah',         1, 10000),

-- Detail Pesanan 6 (1 baris: bunga anyelir 3 tangkai)
(11, 6, 14, 'bunga',      'Bunga Anyelir (per tangkai)',    3, 10000),

-- Detail Pesanan 7 (2 baris: kartu ucapan pop-up 1, pembungkus kertas kraft 1)
(12, 7, 18, 'hiasan',     'Kartu Ucapan Pop-up 3D',         1, 10000),
(13, 7, 24, 'pembungkus', 'Kertas Kraft Vintage',           1,  5000);
