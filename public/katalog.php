<?php
/**
 * Halaman Katalog Produk (KF-01)
 *
 * Menampilkan produk aktif dari tabel `produk`, dengan filter jenis
 * lewat ?jenis=bunga atau ?jenis=uang. Setiap kartu punya tombol
 * "Pesan Buket Ini" yang mengarah ke pesan.php?produk=<id_produk>.
 */

require_once __DIR__ . '/../config/koneksi.php';

$akar          = '../';
$judul_halaman = 'Katalog';
$menu_aktif    = 'katalog';

// Folder gambar produk, relatif terhadap folder utama proyek.
// ASUMSI: ubah nilai ini jika folder gambar di proyek berbeda.
$folder_gambar = 'assets/img/produk/';

// Daftar jenis yang boleh dipakai sebagai filter (daftar putih).
$label_jenis = [
    'bunga' => 'Buket Bunga',
    'uang'  => 'Buket Uang',
];

/**
 * Memformat bilangan bulat menjadi format Rupiah.
 */
function format_rupiah_katalog(int $nominal): string
{
    return 'Rp ' . number_format($nominal, 0, ',', '.');
}

/**
 * Memotong teks panjang menjadi ringkasan singkat.
 */
function ringkas_teks_katalog(string $teks, int $batas): string
{
    $teks = trim(preg_replace('/\s+/', ' ', $teks));
    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($teks, 0, $batas, '...', 'UTF-8');
    }
    return strlen($teks) > $batas ? substr($teks, 0, $batas - 3) . '...' : $teks;
}

/**
 * Mengembalikan alamat gambar produk jika file-nya benar-benar ada,
 * atau null jika kosong/tidak ditemukan (nanti dipakai placeholder).
 */
function alamat_gambar_katalog(?string $nama_file, string $folder, string $akar_url, ?string $nama_produk = null): ?string
{
    // 1. Cek jika kolom produk.gambar di database terisi
    if ($nama_file !== null && trim($nama_file) !== '') {
        $nama_file_clean = basename(trim($nama_file));
        if (preg_match('/^[A-Za-z0-9._ -]+$/', $nama_file_clean)) {
            $lokasi_fisik = __DIR__ . '/../' . $folder . $nama_file_clean;
            if (is_file($lokasi_fisik)) {
                return $akar_url . $folder . $nama_file_clean;
            }
        }
    }

    // 2. Pencarian otomatis berdasarkan judul produk ($nama_produk)
    if ($nama_produk !== null && trim($nama_produk) !== '') {
        $nama_bersih = trim($nama_produk);
        $pola_a = $nama_bersih;
        $pola_b = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $nama_bersih), '-'));

        $kandidat_pola = array_unique([$pola_a, $pola_b]);
        $ekstensi = ['.jpg', '.jpeg', '.png', '.webp'];

        foreach ($kandidat_pola as $pola) {
            if ($pola === '') {
                continue;
            }
            foreach ($ekstensi as $ext) {
                $nama_kandidat = basename($pola . $ext);
                if (preg_match('/^[A-Za-z0-9._ -]+$/', $nama_kandidat)) {
                    $lokasi_fisik = __DIR__ . '/../' . $folder . $nama_kandidat;
                    if (is_file($lokasi_fisik)) {
                        return $akar_url . $folder . $nama_kandidat;
                    }
                }
            }
        }
    }

    return null;
}

// Baca filter dari alamat (hanya nilai yang ada di daftar putih).
$jenis_dipilih = '';
if (isset($_GET['jenis']) && is_string($_GET['jenis']) && isset($label_jenis[$_GET['jenis']])) {
    $jenis_dipilih = $_GET['jenis'];
}

// Ambil produk aktif dengan prepared statement.
$daftar_produk = [];
$galat_data    = false;
try {
    if ($jenis_dipilih !== '') {
        $stmt = $pdo->prepare(
            'SELECT id_produk, nama, jenis, deskripsi, harga_dasar, gambar
             FROM produk
             WHERE aktif = 1 AND jenis = :jenis
             ORDER BY id_produk ASC'
        );
        $stmt->execute([':jenis' => $jenis_dipilih]);
    } else {
        $stmt = $pdo->prepare(
            'SELECT id_produk, nama, jenis, deskripsi, harga_dasar, gambar
             FROM produk
             WHERE aktif = 1
             ORDER BY jenis ASC, id_produk ASC'
        );
        $stmt->execute();
    }
    $daftar_produk = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $galat_data = true;
}

require_once __DIR__ . '/../includes/header_publik.php';
?>

<style>
    /* Gaya khusus halaman katalog. Memakai variabel dari tema.css dan
       nama class baru berawalan "kat-" agar tidak menimpa gaya tema. */
    .kat-bagian {
        padding: 24px 0 8px;
    }

    .kat-pengantar {
        margin-bottom: 0;
    }

    .kat-filter {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin: 18px 0 8px;
    }

    .kat-jumlah {
        font-size: 0.88rem;
        margin: 8px 0 16px;
    }

    .kat-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 16px;
    }

    @media (min-width: 520px) {
        .kat-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (min-width: 900px) {
        .kat-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    .kat-kartu {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    .kat-gambar {
        aspect-ratio: 4 / 3;
        width: 100%;
        border-radius: var(--radius-input);
        overflow: hidden;
        margin-bottom: 12px;
        background: linear-gradient(135deg, var(--warna-aksen) 0%, var(--warna-latar) 100%);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 6px;
        color: var(--warna-utama);
        font-size: 0.78rem;
        font-weight: 600;
    }

    .kat-gambar img {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .kat-isi {
        display: flex;
        flex-direction: column;
        flex: 1 1 auto;
        min-width: 0;
    }

    .kat-jenis {
        align-self: flex-start;
        background-color: var(--warna-aksen);
        color: var(--warna-utama);
        font-size: 0.78rem;
        font-weight: 700;
        padding: 2px 10px;
        border-radius: var(--radius-kecil);
        margin-bottom: 8px;
    }

    .kat-nama {
        font-size: 1.1rem;
        margin-bottom: 6px;
    }

    .kat-deskripsi {
        flex: 1 1 auto;
        font-size: 0.9rem;
        margin-bottom: 10px;
        word-break: break-word;
    }

    .kat-harga {
        color: var(--warna-utama);
        font-weight: 700;
        margin-bottom: 12px;
    }

    .kat-harga small {
        display: block;
        color: var(--warna-teks);
        font-size: 0.78rem;
        font-weight: 500;
    }

    .kat-isi .tombol {
        width: 100%;
    }

    .kat-kosong {
        text-align: center;
    }

    .kat-ajakan {
        margin-top: 28px;
        text-align: center;
    }

    .kat-ajakan h2 {
        margin-bottom: 8px;
    }
</style>

<main class="kat-bagian">
    <div class="wadah">
        <h1>Katalog Buket</h1>
        <p class="kat-pengantar">Pilih buket dasar yang Anda suka. Isi buketnya bisa dikustomisasi di halaman pemesanan.</p>

        <!-- Tombol filter jenis -->
        <nav class="kat-filter" aria-label="Filter jenis buket">
            <a href="katalog.php"
               class="tombol <?= $jenis_dipilih === '' ? 'tombol-utama' : 'tombol-garis' ?>"
               <?= $jenis_dipilih === '' ? 'aria-current="page"' : '' ?>>Semua</a>
            <?php foreach ($label_jenis as $kode_jenis => $nama_jenis): ?>
                <a href="katalog.php?jenis=<?= htmlspecialchars(urlencode($kode_jenis), ENT_QUOTES, 'UTF-8') ?>"
                   class="tombol <?= $jenis_dipilih === $kode_jenis ? 'tombol-utama' : 'tombol-garis' ?>"
                   <?= $jenis_dipilih === $kode_jenis ? 'aria-current="page"' : '' ?>><?= htmlspecialchars($nama_jenis, ENT_QUOTES, 'UTF-8') ?></a>
            <?php endforeach; ?>
        </nav>

        <?php if ($galat_data): ?>
            <section class="kartu kat-kosong" aria-label="Galat data">
                <h2>Katalog belum bisa dimuat</h2>
                <p style="margin-bottom: 0;">Terjadi gangguan saat mengambil data produk. Muat ulang halaman ini beberapa saat lagi.</p>
            </section>

        <?php elseif (empty($daftar_produk)): ?>
            <section class="kartu kat-kosong" aria-label="Produk kosong">
                <h2>Belum ada produk di sini</h2>
                <p>
                    <?php if ($jenis_dipilih !== ''): ?>
                        Saat ini belum ada <?= htmlspecialchars(strtolower($label_jenis[$jenis_dipilih]), ENT_QUOTES, 'UTF-8') ?> yang tersedia.
                    <?php else: ?>
                        Saat ini belum ada produk yang tersedia.
                    <?php endif; ?>
                </p>
                <?php if ($jenis_dipilih !== ''): ?>
                    <a href="katalog.php" class="tombol tombol-garis">Lihat semua produk</a>
                <?php endif; ?>
            </section>

        <?php else: ?>
            <p class="kat-jumlah angka-tabular">Menampilkan <?= htmlspecialchars((string) count($daftar_produk), ENT_QUOTES, 'UTF-8') ?> produk</p>

            <div class="kat-grid">
                <?php foreach ($daftar_produk as $p): ?>
                    <?php
                        $id_produk  = (int) $p['id_produk'];
                        $jenis_p    = (string) $p['jenis'];
                        $teks_jenis = $label_jenis[$jenis_p] ?? $jenis_p;
                        $deskripsi  = trim((string) ($p['deskripsi'] ?? ''));
                        $ringkasan  = $deskripsi !== ''
                            ? ringkas_teks_katalog($deskripsi, 110)
                            : 'Buket ini bisa disesuaikan dengan keinginan Anda.';
                        $url_gambar = alamat_gambar_katalog($p['gambar'] ?? null, $folder_gambar, $akar, $p['nama'] ?? null);
                    ?>
                    <article class="kartu kat-kartu">
                        <div class="kat-gambar">
                            <?php if ($url_gambar !== null): ?>
                                <img src="<?= htmlspecialchars($url_gambar, ENT_QUOTES, 'UTF-8') ?>"
                                     alt="<?= htmlspecialchars((string) $p['nama'], ENT_QUOTES, 'UTF-8') ?>"
                                     loading="lazy">
                            <?php else: ?>
                                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 2a5 5 0 0 1 5 5c0 3-5 9-5 9s-5-6-5-9a5 5 0 0 1 5-5z"></path>
                                    <circle cx="12" cy="7" r="1.8"></circle>
                                    <path d="M12 16v6"></path>
                                    <path d="M9 19c1.5.5 4.5.5 6 0"></path>
                                </svg>
                                <span>Foto produk menyusul</span>
                            <?php endif; ?>
                        </div>

                        <div class="kat-isi">
                            <span class="kat-jenis"><?= htmlspecialchars($teks_jenis, ENT_QUOTES, 'UTF-8') ?></span>
                            <h2 class="kat-nama"><?= htmlspecialchars((string) $p['nama'], ENT_QUOTES, 'UTF-8') ?></h2>
                            <p class="kat-deskripsi"><?= htmlspecialchars($ringkasan, ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="kat-harga angka-tabular">
                                <small>Harga mulai dari</small>
                                <?= htmlspecialchars(format_rupiah_katalog((int) $p['harga_dasar']), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <a href="pesan.php?produk=<?= htmlspecialchars((string) $id_produk, ENT_QUOTES, 'UTF-8') ?>" class="tombol tombol-utama">
                                Pesan Buket Ini
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Ajakan ke halaman Cara Pesan -->
        <section class="kartu kat-ajakan" aria-label="Ajakan melihat cara pesan">
            <h2>Belum tahu cara memesan?</h2>
            <p>Lihat langkah-langkahnya, mulai dari memilih buket sampai melacak pesanan.</p>
            <a href="cara_pesan.php" class="tombol tombol-sekunder">Lihat Cara Pesan</a>
        </section>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer_publik.php'; ?>
