<?php
/**
 * Halaman Cek Status Pesanan (KF-08)
 *
 * Pelanggan tanpa akun dapat melihat status pesanannya dengan memasukkan
 * nomor pesanan dan 4 digit terakhir nomor HP yang dipakai saat memesan (KNF-02).
 */

session_start();

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/fungsi_status.php';

/**
 * Mengubah tanggal format Y-m-d menjadi teks tanggal Indonesia yang mudah dibaca.
 */
function format_tanggal_id(string $tanggal): string
{
    $bulan = [
        1  => 'Januari',
        2  => 'Februari',
        3  => 'Maret',
        4  => 'April',
        5  => 'Mei',
        6  => 'Juni',
        7  => 'Juli',
        8  => 'Agustus',
        9  => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    $obj = DateTime::createFromFormat('Y-m-d', $tanggal);
    if ($obj === false) {
        return $tanggal;
    }

    $nama_bulan = $bulan[(int) $obj->format('n')] ?? $obj->format('m');
    return (int) $obj->format('j') . ' ' . $nama_bulan . ' ' . $obj->format('Y');
}

/**
 * Mengubah tanggal-waktu format Y-m-d H:i:s menjadi teks Indonesia dengan jam WIB.
 */
function format_datetime_id(string $waktu): string
{
    $obj = DateTime::createFromFormat('Y-m-d H:i:s', $waktu);
    if ($obj === false) {
        return $waktu;
    }

    return format_tanggal_id($obj->format('Y-m-d')) . ', ' . $obj->format('H:i') . ' WIB';
}

/**
 * Memformat bilangan bulat menjadi format mata uang Rupiah.
 */
function format_rupiah(int $nominal): string
{
    return 'Rp ' . number_format($nominal, 0, ',', '.');
}

/**
 * Menentukan kelas badge status yang selaras dengan palet docs/DESIGN.md.
 */
function kelas_badge_status(string $kode): string
{
    switch ($kode) {
        case 'siap':
        case 'selesai':
            return 'badge-sukses';
        case 'dikonfirmasi':
        case 'diproses':
            return 'badge-info';
        case 'dibatalkan':
        case 'kedaluwarsa':
            return 'badge-batal';
        case 'menunggu_pembayaran':
        default:
            return 'badge-menunggu';
    }
}

$input_nomor   = '';
$input_hp      = '';
$pesan_galat   = '';
$hasil_pesanan = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input_nomor = trim((string) ($_POST['nomor_pesanan'] ?? ''));
    $input_hp    = trim((string) ($_POST['hp_empat_digit'] ?? ''));

    $batas = cek_batas_percobaan_status($_SESSION);
    if (!$batas['diizinkan']) {
        $menit = max(1, (int) ceil($batas['tunggu_detik'] / 60));
        $pesan_galat = "Terlalu banyak percobaan yang gagal. Silakan tunggu sekitar {$menit} menit sebelum mencoba kembali.";
    } elseif ($input_nomor === '' || $input_hp === '') {
        $pesan_galat = 'Mohon isi nomor pesanan dan 4 digit terakhir nomor HP Anda.';
    } else {
        $hasil = cek_status_pesanan($pdo, $input_nomor, $input_hp);
        if (!empty($hasil['ditemukan']) && isset($hasil['pesanan'])) {
            catat_percobaan_status($_SESSION, true);
            $hasil_pesanan = $hasil['pesanan'];
        } else {
            catat_percobaan_status($_SESSION, false);
            $pesan_galat = (string) ($hasil['pesan'] ?? PESAN_STATUS_TIDAK_DITEMUKAN);
        }
    }
} elseif (isset($_GET['nomor'])) {
    // Parameter GET hanya mengisi awal kolom nomor pesanan tanpa memicu pencarian otomatis
    $input_nomor = trim((string) $_GET['nomor']);
}

$akar          = '../';
$judul_halaman = 'Cek Status Pesanan';
$menu_aktif    = 'cek_status';

require_once __DIR__ . '/../includes/header_publik.php';
?>

<style>
    .bagian-status {
        padding: 28px 0 16px;
    }

    .wadah-status {
        max-width: 720px;
        margin: 0 auto;
    }

    .kepala-halaman-status {
        text-align: center;
        margin-bottom: 24px;
    }

    .kepala-halaman-status h1 {
        color: var(--warna-utama);
        margin-bottom: 8px;
    }

    .kepala-halaman-status p {
        font-size: 0.95rem;
        color: var(--warna-teks);
        opacity: 0.88;
        margin-bottom: 0;
    }

    .kartu-form-status {
        margin-bottom: 24px;
    }

    .form-status-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 16px;
    }

    @media (min-width: 640px) {
        .form-status-grid {
            grid-template-columns: 1.4fr 1fr;
        }
    }

    .grup-input {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .label-input {
        font-size: 0.9rem;
        font-weight: 600;
        color: var(--warna-teks);
    }

    .kolom-input {
        width: 100%;
        min-height: 44px;
        padding: 10px 14px;
        font-family: var(--font-isi);
        font-size: 0.95rem;
        color: var(--warna-teks);
        background-color: var(--warna-putih);
        border: 1.5px solid var(--warna-dingin);
        border-radius: var(--radius-input);
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    .kolom-input:focus {
        outline: none;
        border-color: var(--warna-utama);
        box-shadow: 0 0 0 3px var(--warna-aksen);
    }

    .bantuan-input {
        font-size: 0.8rem;
        color: var(--warna-teks);
        opacity: 0.78;
    }

    .aksi-form-status {
        margin-top: 18px;
    }

    .tombol-penuh {
        width: 100%;
    }

    .kotak-galat-status {
        background-color: var(--warna-aksen);
        color: var(--warna-teks);
        border: 1.5px solid var(--warna-utama);
        border-radius: var(--radius-input);
        padding: 14px 16px;
        margin-bottom: 20px;
        font-size: 0.92rem;
        font-weight: 500;
    }

    .kartu-hasil-status {
        border-top: 4px solid var(--warna-utama);
    }

    .kepala-hasil-status {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding-bottom: 18px;
        border-bottom: 2px dashed rgba(180, 106, 114, 0.3);
        margin-bottom: 18px;
    }

    .label-nomor-kecil {
        display: block;
        font-size: 0.76rem;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: var(--warna-teks);
        opacity: 0.72;
        margin-bottom: 4px;
    }

    .nilai-nomor-pesanan {
        display: inline-block;
        font-family: var(--font-judul);
        font-size: 1.2rem;
        font-weight: 700;
        color: var(--warna-utama);
        background: linear-gradient(145deg, rgba(247, 200, 211, 0.28) 0%, var(--warna-latar) 100%);
        border: 1px solid rgba(180, 106, 114, 0.38);
        border-radius: var(--radius-input);
        padding: 5px 12px;
        letter-spacing: 0.03em;
        font-variant-numeric: tabular-nums;
        word-break: break-word;
    }

    .badge-status {
        display: inline-block;
        padding: 6px 14px;
        border-radius: 999px;
        font-size: 0.85rem;
        font-weight: 600;
        line-height: 1.3;
    }

    .badge-menunggu {
        background-color: rgba(247, 200, 211, 0.45);
        color: #7A3B42;
        border: 1px solid rgba(180, 106, 114, 0.35);
    }

    .badge-info {
        background-color: rgba(169, 183, 198, 0.32);
        color: var(--warna-teks);
        border: 1px solid rgba(169, 183, 198, 0.55);
    }

    .badge-sukses {
        background-color: rgba(168, 181, 138, 0.28);
        color: #3F4D2A;
        border: 1px solid rgba(168, 181, 138, 0.55);
    }

    .badge-batal {
        background-color: rgba(180, 106, 114, 0.18);
        color: #8B424A;
        border: 1px solid rgba(180, 106, 114, 0.4);
    }

    .info-pesanan-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 14px;
        margin-bottom: 20px;
    }

    @media (min-width: 640px) {
        .info-pesanan-grid {
            grid-template-columns: 1fr 1fr;
        }
    }

    .item-info-status {
        background-color: var(--warna-latar);
        border-radius: var(--radius-input);
        padding: 12px 14px;
    }

    .item-info-label {
        display: block;
        font-size: 0.8rem;
        color: var(--warna-teks);
        opacity: 0.75;
        margin-bottom: 2px;
    }

    .item-info-nilai {
        font-size: 0.96rem;
        font-weight: 600;
        color: var(--warna-teks);
        font-variant-numeric: tabular-nums;
        word-break: break-word;
    }

    .kotak-batas-bayar {
        background-color: var(--warna-aksen);
        border-radius: var(--radius-input);
        padding: 12px 14px;
        margin-bottom: 20px;
        font-size: 0.9rem;
        color: var(--warna-teks);
    }

    .subjudul-komponen {
        font-family: var(--font-judul);
        font-size: 1.08rem;
        color: var(--warna-teks);
        margin-bottom: 10px;
    }

    .daftar-komponen {
        list-style: none;
        border: 1px solid var(--warna-dingin);
        border-radius: var(--radius-input);
        overflow: hidden;
    }

    .daftar-komponen li {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 10px 14px;
        font-size: 0.92rem;
        border-bottom: 1px solid var(--warna-dingin);
    }

    .daftar-komponen li:last-child {
        border-bottom: none;
    }

    .jumlah-komponen {
        font-weight: 600;
        color: var(--warna-utama);
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }
</style>

<main class="bagian-status">
    <div class="wadah">
        <div class="wadah-status">
            <div class="kepala-halaman-status">
                <span class="label-editorial">Pelacakan Pesanan</span>
                <h1>Cek Status Pesanan</h1>
                <p>Masukkan nomor pesanan dan 4 digit terakhir nomor HP yang Anda gunakan saat memesan.</p>
            </div>

            <section class="kartu kartu-form-status" aria-label="Formulir Cek Status Pesanan">
                <form method="post" action="">
                    <div class="form-status-grid">
                        <div class="grup-input">
                            <label class="label-input" for="nomor_pesanan">Nomor Pesanan</label>
                            <input
                                type="text"
                                id="nomor_pesanan"
                                name="nomor_pesanan"
                                class="kolom-input"
                                placeholder="BKT-20261201-1234"
                                value="<?= htmlspecialchars($input_nomor, ENT_QUOTES, 'UTF-8') ?>"
                                autocomplete="off"
                                required
                            >
                            <span class="bantuan-input">Format: BKT-YYYYMMDD-XXXX</span>
                        </div>

                        <div class="grup-input">
                            <label class="label-input" for="hp_empat_digit">4 Digit Terakhir Nomor HP</label>
                            <input
                                type="text"
                                id="hp_empat_digit"
                                name="hp_empat_digit"
                                class="kolom-input"
                                inputmode="numeric"
                                maxlength="4"
                                pattern="\d{4}"
                                placeholder="Contoh: 7890"
                                value="<?= htmlspecialchars($input_hp, ENT_QUOTES, 'UTF-8') ?>"
                                autocomplete="off"
                                required
                            >
                            <span class="bantuan-input">Tepat 4 angka terakhir</span>
                        </div>
                    </div>

                    <div class="aksi-form-status">
                        <button type="submit" class="tombol tombol-utama tombol-penuh">
                            Cek Status Pesanan
                        </button>
                    </div>
                </form>
            </section>

            <?php if ($pesan_galat !== ''): ?>
                <div class="kotak-galat-status" role="alert">
                    <?= htmlspecialchars($pesan_galat, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <?php if ($hasil_pesanan !== null): ?>
                <?php
                    $kode_status   = (string) $hasil_pesanan['status']['kode'];
                    $label_status  = (string) $hasil_pesanan['status']['label'];
                    $teks_metode   = $hasil_pesanan['metode'] === 'kirim' ? 'Kirim' : 'Ambil di toko';
                    $teks_verif_dp = !empty($hasil_pesanan['dp_terverifikasi'])
                        ? 'Sudah terverifikasi'
                        : 'Menunggu pembayaran DP';
                ?>
                <section class="kartu kartu-hasil-status" aria-label="Hasil Status Pesanan">
                    <div class="kepala-hasil-status">
                        <div>
                            <span class="label-nomor-kecil">Nomor Pesanan</span>
                            <div class="nilai-nomor-pesanan">
                                <?= htmlspecialchars((string) $hasil_pesanan['nomor_pesanan'], ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        </div>
                        <span class="badge-status <?= htmlspecialchars(kelas_badge_status($kode_status), ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($label_status, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>

                    <?php if ($kode_status === 'menunggu_pembayaran'): ?>
                        <div class="kotak-batas-bayar">
                            <strong>Batas Waktu Pembayaran DP:</strong>
                            <?= htmlspecialchars(format_datetime_id((string) $hasil_pesanan['batas_bayar']), ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>

                    <div class="info-pesanan-grid">
                        <div class="item-info-status">
                            <span class="item-info-label">Tanggal Pengerjaan / Ambil / Kirim</span>
                            <span class="item-info-nilai">
                                <?= htmlspecialchars(format_tanggal_id((string) $hasil_pesanan['tanggal_pengerjaan']), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>

                        <div class="item-info-status">
                            <span class="item-info-label">Metode Pengambilan</span>
                            <span class="item-info-nilai">
                                <?= htmlspecialchars($teks_metode, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>

                        <div class="item-info-status">
                            <span class="item-info-label">Total Harga</span>
                            <span class="item-info-nilai">
                                <?= htmlspecialchars(format_rupiah((int) $hasil_pesanan['total_harga']), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>

                        <div class="item-info-status">
                            <span class="item-info-label">Nominal DP</span>
                            <span class="item-info-nilai">
                                <?= htmlspecialchars(format_rupiah((int) $hasil_pesanan['jumlah_dp']), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>

                        <div class="item-info-status">
                            <span class="item-info-label">Status Verifikasi DP</span>
                            <span class="item-info-nilai">
                                <?= htmlspecialchars($teks_verif_dp, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>
                    </div>

                    <h2 class="subjudul-komponen">Rincian Komponen Buket</h2>
                    <?php if (!empty($hasil_pesanan['ringkasan_komponen'])): ?>
                        <ul class="daftar-komponen">
                            <?php foreach ($hasil_pesanan['ringkasan_komponen'] as $item): ?>
                                <li>
                                    <span><?= htmlspecialchars((string) $item['nama'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="jumlah-komponen">x<?= htmlspecialchars((string) (int) $item['jumlah'], ENT_QUOTES, 'UTF-8') ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="bantuan-input">Tidak ada tambahan komponen khusus.</p>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer_publik.php'; ?>
