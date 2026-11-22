# Panduan Desain

## Palet warna (dari docs/referensi/palet-warna.png)
| Peran | Nama | Hex |
|---|---|---|
| Latar halaman | Vanilla Cream | #FFF7E6 |
| Aksen lembut, kartu, hover | Blush Petal | #F7C8D3 |
| Warna utama: header, footer, tombol utama | Rosewood | #B46A72 |
| Pendukung: tombol sekunder, badge sukses | Sage Leaf | #A8B58A |
| Pendukung dingin: info, garis tipis | Misty Sky | #A9B7C6 |
| Teks utama dan judul | Midnight Lagoon | #2D3A47 |

Definisikan sebagai CSS variables di assets/css/tema.css (contoh: --warna-latar, --warna-utama).
Jangan menulis kode hex langsung di banyak tempat.
Kontras: teks putih di atas Rosewood harus tetap terbaca; teks gelap (Midnight Lagoon) di atas Vanilla Cream.

## Gaya
- Nuansa lembut dan feminin, bersih, banyak ruang kosong.
- Font judul: serif (mis. Google Font "Cormorant Garamond" atau "Playfair Display"); font isi: sans-serif sederhana.
- Sudut membulat (radius 12-16 px) untuk kartu dan tombol. Bayangan tipis.
- Responsif mobile-first, lebar uji 360 px (KNF-04).

## Acuan tata letak (HANYA referensi, JANGAN disalin)
File docs/referensi/acuan-beranda.png dan acuan-login.png adalah tangkapan layar situs usaha nyata.
Boleh meniru POLA: pita pengumuman di atas, header dengan logo di tengah, tab kategori
(Flower / Money / Custom), grid kartu produk 3 kolom (nama dan harga di bawah gambar), footer berisi kontak.
DILARANG menyalin: logo, nama merek, foto produk, teks hak cipta mereka.
Buat nama dan logo teks sendiri (placeholder: "Nama Toko"), dan gambar placeholder atau foto sendiri.

## Perbedaan penting dari acuan (ikuti SRS, bukan acuan)
- TIDAK ada daftar akun pelanggan, login pelanggan, atau keranjang belanja.
- Login hanya untuk admin, di alamat terpisah (/admin/login.php), tidak ditautkan di header publik.
- Ganti ikon keranjang/akun dengan tautan "Cek Status Pesanan".

## Halaman publik (public/)
Beranda, katalog (tab bunga/uang/custom), formulir pesan (kustomisasi + data penerima + ringkasan harga),
halaman konfirmasi (nomor pesanan, DP, batas bayar), cek status.
## Halaman admin (admin/)
Login, daftar pesanan (filter), detail pesanan (konfirmasi DP, ubah status), kalender kuota (jika sempat), pengaturan (jika sempat).
