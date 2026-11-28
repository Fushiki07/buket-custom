<?php
/**
 * Halaman Cara Pesan (KF-01)
 *
 * Menjelaskan alur pemesanan. Angka aturan (lead time, kuota harian,
 * persen DP, batas bayar) dibaca dari tabel `pengaturan`, tidak ditulis
 * langsung di kode, supaya ikut berubah jika admin mengubah pengaturan.
 */

require_once __DIR__ . '/../config/koneksi.php';

$akar          = '../';
$judul_halaman = 'Cara Pesan';
$menu_aktif    = 'cara_pesan';

// Kunci pengaturan yang dibutuhkan halaman ini.
$kunci_aturan = ['lead_time_hari', 'kuota_harian', 'persen_dp', 'batas_bayar_jam'];

$aturan     = array_fill_keys($kunci_aturan, null);
$galat_data = false;

try {
    $tanda_tanya = implode(',', array_fill(0, count($kunci_aturan), '?'));
    $stmt = $pdo->prepare(
        'SELECT kunci, nilai FROM pengaturan WHERE kunci IN (' . $tanda_tanya . ')'
    );
    $stmt->execute($kunci_aturan);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $baris) {
        $aturan[$baris['kunci']] = (string) $baris['nilai'];
    }
} catch (PDOException $e) {
    $galat_data = true;
}

/**
 * Mengambil nilai aturan sebagai teks. Jika belum ada di database,
 * kembalikan penanda agar jelas bahwa pengaturannya belum diisi.
 */
function teks_aturan_cara_pesan(array $aturan, string $kunci): string
{
    $nilai = $aturan[$kunci] ?? null;
    return ($nilai === null || $nilai === '') ? '(belum diatur)' : $nilai;
}

$lead_time_hari  = teks_aturan_cara_pesan($aturan, 'lead_time_hari');
$kuota_harian    = teks_aturan_cara_pesan($aturan, 'kuota_harian');
$persen_dp       = teks_aturan_cara_pesan($aturan, 'persen_dp');
$batas_bayar_jam = teks_aturan_cara_pesan($aturan, 'batas_bayar_jam');

require_once __DIR__ . '/../includes/header_publik.php';
?>

<style>
    /* Gaya khusus halaman Cara Pesan. Memakai variabel dari tema.css dan
       nama class baru berawalan "cp-" agar tidak menimpa gaya tema. */
    .cp-bagian {
        padding: 24px 0 8px;
    }

    .cp-pengantar {
        margin-bottom: 20px;
    }

    .cp-langkah {
        list-style: none;
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 14px;
        counter-reset: langkah;
    }

    .cp-langkah-item {
        display: flex;
        align-items: flex-start;
        gap: 14px;
        counter-increment: langkah;
    }

    .cp-langkah-item::before {
        content: counter(langkah);
        flex: 0 0 auto;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background-color: var(--warna-utama);
        color: var(--warna-putih);
        font-family: var(--font-judul);
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .cp-langkah-isi {
        flex: 1 1 auto;
        min-width: 0;
    }

    .cp-langkah-isi h2 {
        font-size: 1.1rem;
        margin-bottom: 6px;
    }

    .cp-langkah-isi p {
        margin-bottom: 0;
        font-size: 0.94rem;
        word-break: break-word;
    }

    .cp-angka {
        font-weight: 700;
        color: var(--warna-utama);
        font-variant-numeric: tabular-nums;
    }

    .cp-galat {
        margin-bottom: 16px;
        background-color: var(--warna-aksen);
    }

    .cp-ajakan {
        margin-top: 24px;
        text-align: center;
    }

    .cp-ajakan h2 {
        margin-bottom: 8px;
    }

    .cp-ajakan-aksi {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 10px;
        margin-top: 8px;
    }

    .cp-ajakan-aksi .tombol {
        flex: 1 1 180px;
    }
</style>

<main class="cp-bagian">
    <div class="wadah">
        <h1>Cara Pesan</h1>
        <p class="cp-pengantar">Memesan buket tidak perlu membuat akun. Ikuti lima langkah berikut.</p>

        <?php if ($galat_data): ?>
            <div class="kartu cp-galat" role="alert">
                <p style="margin-bottom: 0;">Aturan pemesanan belum bisa dimuat dari database, sehingga angkanya belum tampil. Muat ulang halaman ini beberapa saat lagi.</p>
            </div>
        <?php endif; ?>

        <ol class="cp-langkah">
            <li class="kartu cp-langkah-item">
                <div class="cp-langkah-isi">
                    <h2>Pilih buket di katalog</h2>
                    <p>Buka halaman Katalog, pilih Buket Bunga atau Buket Uang, lalu klik <strong>Pesan Buket Ini</strong>. Produk yang Anda klik sudah terpilih di formulir.</p>
                </div>
            </li>

            <li class="kartu cp-langkah-item">
                <div class="cp-langkah-isi">
                    <h2>Kustomisasi buket</h2>
                    <p>Di formulir, pilih bunga, hiasan, ukuran, dan pembungkus. Untuk Buket Uang, isi juga nominal uangnya. Anda bisa menambahkan kartu ucapan dan catatan. Estimasi harga langsung tampil saat Anda memilih.</p>
                </div>
            </li>

            <li class="kartu cp-langkah-item">
                <div class="cp-langkah-isi">
                    <h2>Isi formulir pemesanan</h2>
                    <p>
                        Isi data pemesan dan penerima, pilih ambil di toko atau kirim, lalu tentukan tanggal pengerjaan.
                        Pesanan minimal <span class="cp-angka">H-<?= htmlspecialchars($lead_time_hari, ENT_QUOTES, 'UTF-8') ?></span> sebelum tanggal tersebut,
                        dan satu tanggal menerima maksimal <span class="cp-angka"><?= htmlspecialchars($kuota_harian, ENT_QUOTES, 'UTF-8') ?></span> pesanan.
                        Jika tanggal pilihan sudah penuh, pilih tanggal lain.
                    </p>
                </div>
            </li>

            <li class="kartu cp-langkah-item">
                <div class="cp-langkah-isi">
                    <h2>Bayar DP secara manual</h2>
                    <p>
                        Setelah pesanan dibuat, Anda mendapat nomor pesanan. Transfer uang muka (DP) sebesar
                        <span class="cp-angka"><?= htmlspecialchars($persen_dp, ENT_QUOTES, 'UTF-8') ?>%</span> dari total harga
                        dalam waktu <span class="cp-angka"><?= htmlspecialchars($batas_bayar_jam, ENT_QUOTES, 'UTF-8') ?> jam</span>.
                        Lalu konfirmasikan ke admin toko dengan menyebutkan nomor pesanan. Admin memeriksa pembayaran secara manual.
                        Jika batas waktu terlewat, pesanan dapat berstatus kedaluwarsa.
                    </p>
                </div>
            </li>

            <li class="kartu cp-langkah-item">
                <div class="cp-langkah-isi">
                    <h2>Lacak pesanan Anda</h2>
                    <p>Buka halaman Cek Status Pesanan, lalu masukkan <strong>nomor pesanan</strong> dan <strong>4 digit terakhir nomor HP</strong> yang Anda isi di formulir.</p>
                </div>
            </li>
        </ol>

        <section class="kartu cp-ajakan" aria-label="Mulai memesan atau cek status">
            <h2>Siap memesan?</h2>
            <p style="margin-bottom: 0;">Mulai pesan sekarang, atau cek status pesanan yang sudah Anda buat.</p>
            <div class="cp-ajakan-aksi">
                <a href="pesan.php" class="tombol tombol-utama">Pesan Sekarang</a>
                <a href="cek_status.php" class="tombol tombol-garis">Cek Status Pesanan</a>
            </div>
        </section>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer_publik.php'; ?>
