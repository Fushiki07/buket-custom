<?php
/**
 * Halaman Utama Beranda (public/index.php)
 * Isi identik dengan beranda-b.php (Desain B: Hangat, Ekspresif & Minimalis).
 * beranda-a.php dan beranda-b.php tetap tidak diubah sebagai arsip pembanding.
 */

$akar = '../';
$judul_halaman = 'Beranda';
$menu_aktif = 'beranda';
$css_tambahan = ['assets/css/beranda-b.css'];

require_once __DIR__ . '/../includes/header_publik.php';

// Data produk contoh statis (hanya simulasi tampilan, belum menyambung basis data KF-01)
$produk_contoh_b = [
    [
        'nama'     => 'Sweet Peony Romance',
        'kategori' => 'Buket Bunga',
        'harga'    => 'Mulai Rp 165.000 (contoh)',
    ],
    [
        'nama'     => 'Golden Bloom Money',
        'kategori' => 'Buket Uang',
        'harga'    => 'Mulai Rp 210.000 (contoh)',
    ],
    [
        'nama'     => 'Rustic Sunflower Dream',
        'kategori' => 'Buket Bunga',
        'harga'    => 'Mulai Rp 185.000 (contoh)',
    ],
    [
        'nama'     => 'Pastel Hydrangea Pure',
        'kategori' => 'Buket Bunga',
        'harga'    => 'Mulai Rp 195.000 (contoh)',
    ],
    [
        'nama'     => 'Emerald Velvet Cash',
        'kategori' => 'Buket Uang',
        'harga'    => 'Mulai Rp 260.000 (contoh)',
    ],
    [
        'nama'     => 'Special Custom Anniversary',
        'kategori' => 'Buket Kustom',
        'harga'    => 'Mulai Rp 230.000 (contoh)',
    ],
];
?>

<main>
    <!-- 1. Hero Ekspresif & Minimalis (Pola Referensi-1 & 2: Judul Dua Warna & Bingkai Lengkung) -->
    <section class="hero-b">
        <div class="wadah hero-b-wadah">
            <div class="hero-b-teks">
                <span class="label-editorial" style="color: #7b8e5c; margin-bottom: 8px;">
                    Handmade with Love &bull; Tanpa Akun
                </span>
                <h1 class="hero-b-judul">
                    <span class="warna-rosewood">Kreasi Buket</span><br>
                    <span class="warna-sage">Penuh Makna.</span>
                </h1>
                <p class="hero-b-deskripsi">
                    Rangkai hadiah berharga untuk orang tersayang. Bebas kustomisasi jenis bunga, nuansa warna pembungkus, hingga buket uang sesuai anggaran Anda.
                </p>
                <div>
                    <!-- TODO: KF-02 Formulir Pemesanan Kustomisasi -->
                    <a href="pesan.php" class="tombol tombol-utama" style="padding: 12px 28px;">
                        Pesan Buket Custom &rarr;
                    </a>
                </div>
            </div>

            <!-- Bingkai Lengkung Kubah (Arch Frame - Pola Referensi-1) -->
            <div class="hero-b-visual">
                <div class="bingkai-lengkung-b">
                    <svg class="ikon-botani-b" viewBox="0 0 24 24" fill="none" stroke="#B46A72" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 21a9 9 0 0 0 9-9c0-4.97-4.03-9-9-9s-9 4.03-9 9a9 9 0 0 0 9 9z"></path>
                        <path d="M12 3v18"></path>
                        <path d="M12 8a4 4 0 0 1 4 4"></path>
                        <path d="M12 14a4 4 0 0 1-4 4"></path>
                    </svg>
                    <span class="bingkai-lengkung-teks">
                        Sentuhan Estetik<br>
                        <small style="font-weight: normal; color: #667482;">Foto produk menyusul</small>
                    </span>
                </div>
            </div>
        </div>
    </section>

    <!-- Pembatas Gelombang Lembut -->
    <div class="pemisah-gelombang">
        <svg viewBox="0 0 1200 38" preserveAspectRatio="none">
            <path d="M0,0 C300,32 600,38 900,10 C1050,-5 1150,18 1200,26 L1200,38 L0,38 Z" fill="rgba(247, 200, 211, 0.16)"></path>
        </svg>
    </div>

    <!-- 2. Kategori Berbentuk Lingkaran (Pola Referensi-2) -->
    <section class="seksi-kategori-b" style="background-color: rgba(247, 200, 211, 0.16);">
        <div class="wadah">
            <h2 class="judul-seksi-b">Pilihan Kategori</h2>
            <p class="subjudul-seksi-b">Pilih kategori buket sesuai perayaan momen spesial Anda</p>

            <div class="wadah-kategori-bulat">
                <!-- Kategori 1: Buket Bunga -->
                <!-- TODO: KF-01 Filter Kategori Bunga -->
                <a href="katalog.php?jenis=bunga" class="item-kategori-bulat">
                    <div class="lingkaran-ikon-b">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="3"></circle>
                            <path d="M12 2a4 4 0 0 0-4 4 4 4 0 0 0 4 4 4 4 0 0 0 4-4 4 4 0 0 0-4-4z"></path>
                            <path d="M12 14a4 4 0 0 0-4 4 4 4 0 0 0 4 4 4 4 0 0 0 4-4 4 4 0 0 0-4 4z"></path>
                            <path d="M2 12a4 4 0 0 0 4 4 4 4 0 0 0 4-4 4 4 0 0 0-4-4 4 4 0 0 0-4 4z"></path>
                            <path d="M14 12a4 4 0 0 0 4 4 4 4 0 0 0 4-4 4 4 0 0 0-4-4 4 4 0 0 0-4 4z"></path>
                        </svg>
                    </div>
                    <span class="label-kategori-bulat">Buket Bunga</span>
                </a>

                <!-- Kategori 2: Buket Uang -->
                <!-- TODO: KF-01 Filter Kategori Uang -->
                <a href="katalog.php?jenis=uang" class="item-kategori-bulat">
                    <div class="lingkaran-ikon-b">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="2" y="6" width="20" height="12" rx="2"></rect>
                            <circle cx="12" cy="12" r="2.5"></circle>
                            <path d="M6 12h.01M18 12h.01"></path>
                        </svg>
                    </div>
                    <span class="label-kategori-bulat">Buket Uang</span>
                </a>

                <!-- Kategori 3: Buket Custom -->
                <!-- TODO: KF-01 Filter Kategori Custom -->
                <a href="pesan.php" class="item-kategori-bulat">
                    <div class="lingkaran-ikon-b">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"></path>
                        </svg>
                    </div>
                    <span class="label-kategori-bulat">Kustom Khusus</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 3. Grid Katalog Produk Pilihan (3 Kolom Desktop / 2 Kolom Mobile) -->
    <section class="seksi-katalog-b">
        <div class="wadah">
            <div style="text-align: center;">
                <h2 class="judul-seksi-b">Katalog Pilihan</h2>
                <p class="subjudul-seksi-b">Inspirasi model buket terfavorit yang siap dikustomisasi</p>
            </div>

            <!-- Grid 3 Kolom Desktop / 2 Kolom Mobile -->
            <div class="grid-produk-b">
                <?php foreach ($produk_contoh_b as $produk): ?>
                    <?php
                        $folder_gambar_index = 'assets/img/produk/';
                        $nama_p = (string) ($produk['nama'] ?? '');
                        $url_gambar_index = null;
                        if ($nama_p !== '') {
                            $pola_a = trim($nama_p);
                            $pola_b = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $nama_p), '-'));
                            $kandidat_pola = array_unique([$pola_a, $pola_b]);
                            $ekstensi = ['.jpg', '.jpeg', '.png', '.webp'];
                            foreach ($kandidat_pola as $pola) {
                                if ($pola === '') continue;
                                foreach ($ekstensi as $ext) {
                                    $nama_cand = basename($pola . $ext);
                                    if (preg_match('/^[A-Za-z0-9._ -]+$/', $nama_cand)) {
                                        if (is_file(__DIR__ . '/../' . $folder_gambar_index . $nama_cand)) {
                                            $url_gambar_index = $akar . $folder_gambar_index . $nama_cand;
                                            break 2;
                                        }
                                    }
                                }
                            }
                        }
                    ?>
                    <article class="kartu-produk-b">
                        <!-- Bingkai Gambar Bersudut Lengkung Halus -->
                        <div class="bingkai-produk-b">
                            <?php if ($url_gambar_index !== null): ?>
                                <img src="<?= htmlspecialchars($url_gambar_index, ENT_QUOTES, 'UTF-8') ?>"
                                     alt="<?= htmlspecialchars($nama_p, ENT_QUOTES, 'UTF-8') ?>"
                                     loading="lazy"
                                     style="width: 100%; height: 100%; object-fit: cover; border-radius: var(--radius-kartu, 12px);">
                            <?php else: ?>
                                <svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="#B46A72" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" style="opacity: 0.75; margin-bottom: 6px;">
                                    <path d="M12 2a5 5 0 0 1 5 5c0 3-5 9-5 9s-5-6-5-9a5 5 0 0 1 5-5z"></path>
                                    <circle cx="12" cy="7" r="1.8"></circle>
                                    <path d="M12 16v6"></path>
                                    <path d="M9 19c1.5.5 4.5.5 6 0"></path>
                                </svg>
                                <span style="font-size: 0.74rem; color: #6e7a87; font-weight: 500;">Foto produk menyusul</span>
                            <?php endif; ?>
                        </div>

                        <!-- Keterangan Produk -->
                        <div class="kartu-produk-b-isi">
                            <h3 class="produk-b-nama"><?= htmlspecialchars($produk['nama'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="produk-b-harga"><?= htmlspecialchars($produk['harga'], ENT_QUOTES, 'UTF-8') ?></p>
                            <div class="produk-b-aksi">
                                <!-- TODO: KF-02 Pesan / Kustomisasi Produk -->
                                <a href="pesan.php" class="tombol tombol-garis" style="width: 100%; padding: 8px 12px; font-size: 0.84rem;">
                                    Kustomisasi Model Ini
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <!-- Tombol Lihat Semua Katalog -->
            <div class="seksi-katalog-b-aksi">
                <!-- TODO: KF-01 Katalog Lengkap -->
                <a href="katalog.php" class="tombol tombol-sekunder">
                    Lihat Semua Produk Katalog &rarr;
                </a>
            </div>
        </div>
    </section>

    <!-- Pembatas Gelombang Menuju Konten Bawah -->
    <div class="pemisah-gelombang">
        <svg viewBox="0 0 1200 38" preserveAspectRatio="none">
            <path d="M0,0 L1200,0 L1200,10 C900,38 600,32 300,14 C150,5 50,22 0,28 Z" fill="rgba(247, 200, 211, 0.16)"></path>
        </svg>
    </div>

    <!-- 4. Cara Pesan 4 Langkah (Minimalis & Lembut) -->
    <section class="seksi-langkah-b">
        <div class="wadah">
            <h2 class="judul-seksi-b" style="text-align: center;">Cara Mudah Memesan</h2>
            <p class="subjudul-seksi-b" style="text-align: center;">Pesan langsung lewat formulir tanpa perlu mendaftar akun</p>

            <div class="grid-langkah-b">
                <div class="kartu-langkah-b">
                    <span class="ikon-langkah-b">1</span>
                    <h3>Pilih Model & Nuansa</h3>
                    <p>Pilih buket bunga atau tentukan nominal uang. Atur warna pembungkus dan kartu ucapan personal.</p>
                </div>

                <div class="kartu-langkah-b">
                    <span class="ikon-langkah-b">2</span>
                    <h3>Tentukan Jadwal</h3>
                    <p>Tentukan tanggal pengambilan atau pengiriman minimal H-3 agar perangkai dapat bekerja maksimal.</p>
                </div>

                <div class="kartu-langkah-b">
                    <span class="ikon-langkah-b">3</span>
                    <h3>Transfer DP 50%</h3>
                    <p>Transfer uang muka sesuai rincian. Admin akan memverifikasi bukti pembayaran secara manual.</p>
                </div>

                <div class="kartu-langkah-b">
                    <span class="ikon-langkah-b">4</span>
                    <h3>Pantau Status</h3>
                    <p>Simpan nomor pesanan unik dan pantau perkembangan pengerjaan buket Anda kapan saja.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- 5. Info Pemesanan Simulasi (Ketentuan SRS AB-01 s.d AB-04) -->
    <section class="seksi-info-b">
        <div class="wadah">
            <div class="kartu-info-b">
                <h3>
                    <span>Ketentuan Pemesanan</span>
                    <small style="font-size: 0.8rem; font-weight: normal; color: var(--warna-utama);">(Asumsi Simulasi Proyek)</small>
                </h3>
                <ul>
                    <li><strong>Batas Waktu (Lead Time):</strong> Pemesanan minimal H-3 sebelum tanggal ambil/kirim (AB-02).</li>
                    <li><strong>Uang Muka (DP):</strong> Pembayaran DP 50% maksimal 24 jam setelah pesanan dibuat (AB-03, AB-04).</li>
                    <li><strong>Konfirmasi Manual:</strong> Pembayaran melalui transfer bank dan diverifikasi manual oleh admin (AB-05, AB-10).</li>
                    <li><strong>Pelunasan:</strong> Dilakukan saat buket diambil di toko atau sebelum pengiriman (AB-08).</li>
                </ul>
            </div>
        </div>
    </section>

    <!-- 6. Ajakan Cek Status Pesanan (Banner Elegan) -->
    <section class="seksi-lacak-b">
        <div class="wadah">
            <div class="kartu-lacak-b">
                <h2>Sudah Memesan Sebelumnya?</h2>
                <p>
                    Periksa status verifikasi DP, pengerjaan, atau kesiapan buket Anda secara langsung dengan nomor pesanan.
                </p>
                <!-- TODO: KF-08 Halaman Cek Status Pesanan -->
                <a href="cek_status.php" class="tombol tombol-sekunder" style="background-color: var(--warna-putih); color: var(--warna-utama); font-weight: 700;">
                    Periksa Status Pesanan Sekarang &rarr;
                </a>
            </div>
        </div>
    </section>
</main>

<?php
require_once __DIR__ . '/../includes/footer_publik.php';
?>
