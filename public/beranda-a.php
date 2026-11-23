<?php
/**
 * Beranda Desain A: Rapi dan Fokus Katalog
 * Mengadopsi tata letak terstruktur dari acuan-beranda.png, referensi-3, dan referensi-4.
 */

$akar = '../';
$judul_halaman = 'Beranda - Rapi & Fokus Katalog';
$menu_aktif = 'beranda';

require_once __DIR__ . '/../includes/varian/header_a.php';

// Data produk contoh statis (hanya simulasi tampilan, belum menyambung basis data KF-01)
$produk_contoh = [
    [
        'nama'  => 'Buket Mawar Pink Harmoni',
        'kategori' => 'Bunga',
        'harga' => 'Mulai Rp 150.000 (contoh)',
    ],
    [
        'nama'  => 'Buket Uang Elegant Bloom',
        'kategori' => 'Uang',
        'harga' => 'Mulai Rp 200.000 (contoh)',
    ],
    [
        'nama'  => 'Buket Bunga Matahari Ceria',
        'kategori' => 'Bunga',
        'harga' => 'Mulai Rp 175.000 (contoh)',
    ],
    [
        'nama'  => 'Buket Lily Putih Anggun',
        'kategori' => 'Bunga',
        'harga' => 'Mulai Rp 220.000 (contoh)',
    ],
    [
        'nama'  => 'Buket Uang Wisuda Spesial',
        'kategori' => 'Uang',
        'harga' => 'Mulai Rp 250.000 (contoh)',
    ],
    [
        'nama'  => 'Buket Custom Kombinasi Romantis',
        'kategori' => 'Custom',
        'harga' => 'Mulai Rp 180.000 (contoh)',
    ],
];
?>

<main>
    <!-- 1. Hero Ringkas (Pola Referensi-4: Satu Tombol Aksi Fokus) -->
    <section class="hero-a">
        <div class="wadah">
            <span class="hero-a-badge">Pemesanan Praktis Tanpa Akun</span>
            <h1 class="hero-a-judul">Rangkaian Buket Custom untuk Momen Istimewa</h1>
            <p class="hero-a-deskripsi">
                Pilih buket bunga atau buket uang impian Anda. Tentukan warna pembungkus, nominal, dan kartu ucapan sesuai keinginan tanpa ribet.
            </p>
            <div class="hero-a-aksi">
                <!-- TODO: KF-02 Formulir Pemesanan Kustomisasi -->
                <a href="#" class="tombol tombol-utama" style="padding: 12px 28px; font-size: 1rem;">
                    Pesan Buket Custom Sekarang
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Katalog Pilihan & Tab Kategori (Pola Acuan-Beranda & Referensi-3) -->
    <section class="seksi-katalog-a">
        <div class="wadah">
            <!-- Tab Kategori -->
            <div class="tab-kategori-a">
                <span class="tab-item-a aktif">Semua Kategori</span>
                <span class="tab-item-a">Buket Bunga</span>
                <span class="tab-item-a">Buket Uang</span>
                <span class="tab-item-a">Custom Khusus</span>
            </div>

            <!-- Grid Produk (3 Kolom Desktop / 2 Kolom Mobile) -->
            <div class="grid-produk-a">
                <?php foreach ($produk_contoh as $produk): ?>
                    <article class="kartu-produk-a">
                        <!-- Placeholder Gambar Mandiri (Tanpa Foto Eksternal) -->
                        <div class="placeholder-gambar-a">
                            <svg class="placeholder-ikon-a" viewBox="0 0 24 24" fill="none" stroke="#B46A72" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 2a5 5 0 0 1 5 5c0 3-5 9-5 9s-5-6-5-9a5 5 0 0 1 5-5z"></path>
                                <circle cx="12" cy="7" r="1.8"></circle>
                                <path d="M12 16v6"></path>
                                <path d="M9 19c1.5.5 4.5.5 6 0"></path>
                            </svg>
                            <span class="placeholder-teks-a">Foto produk menyusul</span>
                        </div>

                        <!-- Keterangan Produk -->
                        <div class="kartu-produk-a-isi">
                            <h2 class="produk-a-nama"><?= htmlspecialchars($produk['nama'], ENT_QUOTES, 'UTF-8') ?></h2>
                            <p class="produk-a-harga"><?= htmlspecialchars($produk['harga'], ENT_QUOTES, 'UTF-8') ?></p>
                            <div class="produk-a-aksi">
                                <!-- TODO: KF-02 Kustomisasi Produk Terpilih -->
                                <a href="#" class="tombol tombol-garis" style="width: 100%; padding: 8px 12px; font-size: 0.85rem;">
                                    Kustomisasi Buket
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <!-- Tombol Lihat Semua Katalog -->
            <div class="seksi-katalog-aksi">
                <!-- TODO: KF-01 Katalog Lengkap -->
                <a href="#" class="tombol tombol-sekunder">
                    Lihat Seluruh Katalog Buket &rarr;
                </a>
            </div>
        </div>
    </section>

    <!-- 3. Alur Pemesanan 4 Langkah (Pola Referensi-3 & Referensi-4) -->
    <section class="seksi-langkah-a">
        <div class="wadah">
            <h2 class="judul-bagian-a">Cara Memesan di <?= htmlspecialchars($nama_toko, ENT_QUOTES, 'UTF-8') ?></h2>
            <p class="subjudul-bagian-a">Alur pemesanan mudah dan cepat langsung dari formulir tanpa perlu mendaftar akun</p>

            <div class="grid-langkah-a">
                <div class="kartu-langkah-a">
                    <span class="nomor-langkah-a">1</span>
                    <h3>Pilih & Kustomisasi</h3>
                    <p>Pilih model buket dan atur detail kustomisasi: jenis bunga, warna pembungkus, nominal uang, serta kartu ucapan.</p>
                </div>

                <div class="kartu-langkah-a">
                    <span class="nomor-langkah-a">2</span>
                    <h3>Isi Data & Jadwal</h3>
                    <p>Lengkapi identitas pemesan, tanggal pengambilan/pengiriman (minimal H-3), serta opsi ambil di toko atau kirim.</p>
                </div>

                <div class="kartu-langkah-a">
                    <span class="nomor-langkah-a">3</span>
                    <h3>Transfer DP 50%</h3>
                    <p>Lakukan pembayaran DP via transfer bank. Admin akan memverifikasi pembayaran secara manual agar pesanan masuk jadwal.</p>
                </div>

                <div class="kartu-langkah-a">
                    <span class="nomor-langkah-a">4</span>
                    <h3>Pantau Status</h3>
                    <p>Simpan nomor pesanan unik Anda untuk memantau proses pengerjaan buket secara transparan kapan saja.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- 4. Kotak Info Pemesanan (Aturan Usaha Simulasi Sesuai SRS) -->
    <section class="seksi-info-a">
        <div class="wadah">
            <div class="kartu-info-a">
                <h3>
                    <span>Ketentuan Pemesanan</span>
                    <small style="font-size: 0.8rem; font-weight: normal; color: var(--warna-utama);">(Asumsi Simulasi Proyek)</small>
                </h3>
                <ul>
                    <li><strong>Batas Waktu Pemesanan (Lead Time):</strong> Pemesanan wajib dilakukan minimal H-3 sebelum tanggal ambil atau kirim (AB-02).</li>
                    <li><strong>Uang Muka (DP):</strong> Pembayaran awal sebesar 50% dari total pesanan, dibayarkan maksimal 24 jam setelah pesanan dibuat (AB-03, AB-04).</li>
                    <li><strong>Verifikasi Manual:</strong> Pesanan resmi dijadwalkan setelah admin memverifikasi bukti transfer (AB-05, AB-10).</li>
                    <li><strong>Pelunasan:</strong> Pelunasan sisa biaya dilakukan saat pengambilan pesanan atau sebelum pengiriman (AB-08).</li>
                </ul>
            </div>
        </div>
    </section>

    <!-- 5. Spanduk Ajakan Cek Status Pesanan (Pola Banner Referensi-4) -->
    <section class="seksi-lacak-a">
        <div class="wadah">
            <div class="banner-lacak-a">
                <h2>Sudah Memiliki Pesanan?</h2>
                <p>
                    Periksa status konfirmasi pembayaran DP, progres pembuatan buket, atau kesiapan pengambilan dengan nomor pesanan Anda.
                </p>
                <!-- TODO: KF-08 Halaman Cek Status Pesanan -->
                <a href="#" class="tombol tombol-sekunder" style="background-color: var(--warna-putih); color: var(--warna-utama); font-weight: 700;">
                    Cek Status Pesanan Sekarang
                </a>
            </div>
        </div>
    </section>
</main>

<?php
require_once __DIR__ . '/../includes/footer_publik.php';
?>
