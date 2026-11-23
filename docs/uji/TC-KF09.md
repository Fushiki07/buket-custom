# Uji KF-09 Login Admin (KNF-01)

| ID | Langkah | Hasil harapan | Hasil aktual | Status |
|---|---|---|---|---|
| TC-09-01 | Buka admin/index.php tanpa login | Dialihkan ke login | | |
| TC-09-02 | Kata sandi salah | Pesan galat umum | | |
| TC-09-03 | Username tidak ada | Pesan sama dengan TC-09-02 | | |
| TC-09-04 | Kolom kosong | Pesan wajib diisi | | |
| TC-09-05 | Login benar | Masuk ke dasbor | | |
| TC-09-06 | Cek cookie | PHPSESSID berubah, HttpOnly, SameSite Strict | | |
| TC-09-07 | Keluar lalu tombol Kembali | Isi admin tidak tampil | | |
| TC-09-08 | Gagal 5 kali | Terkunci sementara | | |
| TC-09-09 | Hapus disabled lalu isi sandi benar | Tetap ditolak | | |
| TC-09-10 | Tampilan 360 px | Rapi, tanpa geser horizontal | | |