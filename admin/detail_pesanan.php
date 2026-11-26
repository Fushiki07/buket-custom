<?php
/**
 * Halaman Detail Pesanan Admin (KF-11 & KF-12)
 *
 * Menampilkan detail lengkap satu pesanan, menyediakan aksi konfirmasi DP
 * manual (KF-11), dan pembaruan status bertahap sesuai aturan AB-07 (KF-12).
 */

require_once __DIR__ . '/../includes/auth_admin.php';
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/fungsi_admin_pesanan.php';
require_once __DIR__ . '/../includes/fungsi_status.php';

// Siapkan token CSRF untuk aksi POST pada halaman ini
if (empty($_SESSION['csrf_token_admin_detail'])) {
    $_SESSION['csrf_token_admin_detail'] = bin2hex(random_bytes(32));
}

/**
 * Memformat bilangan bulat menjadi format Rupiah.
 */
function format_rupiah_admin(int $nominal): string
{
    return 'Rp ' . number_format($nominal, 0, ',', '.');
}

/**
 * Memformat tanggal Y-m-d menjadi teks tanggal Indonesia.
 */
function format_tanggal_admin(string $tanggal): string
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
    return (int) $obj->format('j') . ' ' . ($bulan[(int) $obj->format('n')] ?? $obj->format('m')) . ' ' . $obj->format('Y');
}

/**
 * Memformat tanggal-waktu Y-m-d H:i:s menjadi teks Indonesia dengan jam WIB.
 */
function format_datetime_admin(string $waktu): string
{
    $obj = DateTime::createFromFormat('Y-m-d H:i:s', $waktu);
    if ($obj === false) {
        return $waktu;
    }
    return format_tanggal_admin($obj->format('Y-m-d')) . ', ' . $obj->format('H:i') . ' WIB';
}

/**
 * Menentukan kelas CSS badge status sesuai palet docs/DESIGN.md.
 */
function kelas_badge_admin(string $kode): string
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

// Tentukan halaman kembali ke daftar pesanan / dasbor yang tersedia
$tujuan_kembali = file_exists(__DIR__ . '/pesanan.php') ? 'pesanan.php' : 'index.php';

// ============================================================================
// 1. PROSES AKSI POST (KF-11 & KF-12) DENGAN CSRF + PRG
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_post     = filter_input(INPUT_POST, 'id_pesanan', FILTER_VALIDATE_INT);
    $id_tujuan   = ($id_post !== false && $id_post !== null && $id_post > 0) ? (int) $id_post : 0;
    $token_kirim = (string) ($_POST['csrf_token'] ?? '');

    if (!hash_equals((string) ($_SESSION['csrf_token_admin_detail'] ?? ''), $token_kirim)) {
        $_SESSION['flash_detail_pesanan'] = [
            'jenis' => 'galat',
            'pesan' => 'Sesi formulir tidak valid atau sudah kedaluwarsa. Silakan coba lagi.',
        ];
    } else {
        $aksi     = (string) ($_POST['aksi'] ?? '');
        $id_admin = (int) ($_SESSION['id_admin'] ?? 0);

        try {
            if ($aksi === 'konfirmasi_dp') {
                konfirmasi_dp($pdo, $id_tujuan, $id_admin > 0 ? $id_admin : null);
                $_SESSION['flash_detail_pesanan'] = [
                    'jenis' => 'sukses',
                    'pesan' => 'Pembayaran DP berhasil diverifikasi. Status pesanan kini Dikonfirmasi.',
                ];
            } elseif ($aksi === 'ubah_status') {
                $status_baru = trim((string) ($_POST['status_baru'] ?? ''));
                ubah_status_pesanan($pdo, $id_tujuan, $status_baru);
                $_SESSION['flash_detail_pesanan'] = [
                    'jenis' => 'sukses',
                    'pesan' => 'Status pesanan berhasil diperbarui menjadi "' . label_status($status_baru) . '".',
                ];
            } else {
                $_SESSION['flash_detail_pesanan'] = [
                    'jenis' => 'galat',
                    'pesan' => 'Aksi yang diminta tidak dikenal.',
                ];
            }
        } catch (GalatAdminPesanan $e) {
            $_SESSION['flash_detail_pesanan'] = [
                'jenis' => 'galat',
                'pesan' => $e->getMessage(),
            ];
        } catch (Throwable $e) {
            $_SESSION['flash_detail_pesanan'] = [
                'jenis' => 'galat',
                'pesan' => 'Terjadi gangguan saat memproses permintaan. Silakan coba lagi.',
            ];
        }
    }

    $target_redirect = $id_tujuan > 0
        ? 'detail_pesanan.php?id=' . $id_tujuan
        : 'detail_pesanan.php';
    header('Location: ' . $target_redirect);
    exit;
}

// ============================================================================
// 2. AMBIL FLASH MESSAGE & DATA DETAIL PESANAN (GET ?id=...)
// ============================================================================
$flash = $_SESSION['flash_detail_pesanan'] ?? null;
unset($_SESSION['flash_detail_pesanan']);

$id_pesanan = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$pesanan    = null;
$detail_komponen = [];

if ($id_pesanan !== false && $id_pesanan !== null && $id_pesanan > 0) {
    $stmt_pesanan = $pdo->prepare(
        'SELECT p.*, pr.nama AS nama_produk, pr.jenis AS jenis_produk
         FROM pesanan p
         LEFT JOIN produk pr ON p.id_produk = pr.id_produk
         WHERE p.id_pesanan = ?
         LIMIT 1'
    );
    $stmt_pesanan->execute([(int) $id_pesanan]);
    $baris = $stmt_pesanan->fetch();

    if ($baris !== false) {
        $pesanan = $baris;

        $stmt_detail = $pdo->prepare(
            'SELECT id_detail, tipe, nama_komponen, jumlah, harga_satuan
             FROM detail_pesanan
             WHERE id_pesanan = ?
             ORDER BY id_detail ASC'
        );
        $stmt_detail->execute([(int) $id_pesanan]);
        $detail_komponen = $stmt_detail->fetchAll();
    }
}

$akar          = '../';
$judul_halaman = $pesanan !== null
    ? 'Detail Pesanan ' . $pesanan['nomor_pesanan']
    : 'Detail Pesanan';
$menu_aktif    = 'pesanan';

require_once __DIR__ . '/../includes/header_admin.php';
?>

<style>
    .bagian-admin-detail {
        padding: 24px 0 36px;
    }

    .baris-atas-detail {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 18px;
    }

    .tautan-kembali {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.92rem;
        font-weight: 600;
        color: var(--warna-utama);
    }

    .tautan-kembali:hover {
        text-decoration: underline;
    }

    .kotak-flash {
        border-radius: var(--radius-input);
        padding: 12px 16px;
        margin-bottom: 18px;
        font-size: 0.92rem;
        font-weight: 500;
    }

    .kotak-flash-sukses {
        background-color: var(--warna-pendukung);
        color: var(--warna-putih);
    }

    .kotak-flash-galat {
        background-color: var(--warna-aksen);
        color: var(--warna-teks);
        border: 1.5px solid var(--warna-utama);
    }

    .tata-letak-detail {
        display: grid;
        grid-template-columns: 1fr;
        gap: 20px;
        align-items: start;
    }

    @media (min-width: 860px) {
        .tata-letak-detail {
            grid-template-columns: 1.55fr 1fr;
            gap: 24px;
        }
    }

    .kolom-kiri-detail {
        display: flex;
        flex-direction: column;
        gap: 20px;
        min-width: 0;
    }

    .kolom-kanan-aksi {
        display: flex;
        flex-direction: column;
        gap: 20px;
        min-width: 0;
    }

    .kepala-kartu-detail {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding-bottom: 14px;
        margin-bottom: 16px;
        border-bottom: 1px solid rgba(169, 183, 198, 0.45);
    }

    .judul-seksi-detail {
        font-family: var(--font-judul);
        font-size: 1.15rem;
        color: var(--warna-teks);
        margin-bottom: 12px;
    }

    .badge-status {
        display: inline-block;
        padding: 6px 14px;
        border-radius: 999px;
        font-size: 0.84rem;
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

    .grid-info-detail {
        display: grid;
        grid-template-columns: 1fr;
        gap: 12px;
    }

    @media (min-width: 540px) {
        .grid-info-detail {
            grid-template-columns: 1fr 1fr;
        }
    }

    .kotak-info {
        background-color: var(--warna-admin-latar);
        border-radius: var(--radius-input);
        padding: 10px 12px;
    }

    .kotak-info.penuh {
        grid-column: 1 / -1;
    }

    .label-info {
        display: block;
        font-size: 0.78rem;
        color: var(--warna-teks);
        opacity: 0.72;
        margin-bottom: 2px;
    }

    .nilai-info {
        font-size: 0.93rem;
        font-weight: 600;
        color: var(--warna-teks);
        font-variant-numeric: tabular-nums;
        word-break: break-word;
    }

    .daftar-rincian-komponen {
        list-style: none;
        border: 1px solid rgba(169, 183, 198, 0.45);
        border-radius: var(--radius-input);
        overflow: hidden;
    }

    .daftar-rincian-komponen li {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        padding: 10px 12px;
        font-size: 0.9rem;
        border-bottom: 1px solid rgba(169, 183, 198, 0.4);
        font-variant-numeric: tabular-nums;
    }

    .daftar-rincian-komponen li:last-child {
        border-bottom: none;
    }

    .baris-bayar {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        gap: 10px;
        padding: 8px 0;
        font-size: 0.92rem;
        border-bottom: 1px dashed rgba(169, 183, 198, 0.55);
        font-variant-numeric: tabular-nums;
    }

    .baris-bayar.sorot-total {
        font-size: 1.05rem;
        font-weight: 700;
        color: var(--warna-utama);
    }

    .baris-bayar.tanpa-garis {
        border-bottom: none;
    }

    .grup-input-admin {
        display: flex;
        flex-direction: column;
        gap: 6px;
        margin-bottom: 14px;
    }

    .select-admin {
        width: 100%;
        min-height: 44px;
        padding: 10px 12px;
        font-family: var(--font-isi);
        font-size: 0.94rem;
        color: var(--warna-teks);
        background-color: var(--warna-putih);
        border: 1.5px solid var(--warna-dingin);
        border-radius: var(--radius-input);
    }

    .select-admin:focus {
        outline: none;
        border-color: var(--warna-utama);
    }

    .tombol-penuh {
        width: 100%;
    }

    .info-status-terkunci {
        background-color: var(--warna-admin-latar);
        border-left: 4px solid var(--warna-dingin);
        padding: 12px;
        border-radius: var(--radius-kecil);
        font-size: 0.9rem;
    }

    .info-dp-ok {
        background-color: var(--warna-latar);
        border-left: 4px solid var(--warna-pendukung);
        padding: 12px;
        border-radius: var(--radius-kecil);
        font-size: 0.9rem;
    }
</style>

<main class="bagian-admin-detail">
    <div class="wadah">
        <div class="baris-atas-detail">
            <a href="<?= htmlspecialchars($tujuan_kembali, ENT_QUOTES, 'UTF-8') ?>" class="tautan-kembali">
                &larr; Kembali ke Daftar Pesanan
            </a>
        </div>

        <?php if (is_array($flash) && !empty($flash['pesan'])): ?>
            <div class="kotak-flash <?= ($flash['jenis'] ?? '') === 'sukses' ? 'kotak-flash-sukses' : 'kotak-flash-galat' ?>" role="alert">
                <?= htmlspecialchars((string) $flash['pesan'], ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if ($pesanan === null): ?>
            <div class="kartu">
                <h1 class="judul-seksi-detail" style="margin-bottom: 8px;">Pesanan Tidak Ditemukan</h1>
                <p style="margin-bottom: 16px;">
                    Data pesanan yang Anda cari tidak ditemukan atau parameter ID pesanan tidak valid.
                </p>
                <a href="<?= htmlspecialchars($tujuan_kembali, ENT_QUOTES, 'UTF-8') ?>" class="tombol tombol-utama">
                    Kembali ke Daftar Pesanan
                </a>
            </div>
        <?php else: ?>
            <?php
                $kode_status      = (string) $pesanan['status'];
                $teks_status      = label_status($kode_status);
                $dp_terverifikasi = ((int) $pesanan['dp_terverifikasi']) === 1;
                $total_harga      = (int) $pesanan['total_harga'];
                $jumlah_dp        = (int) $pesanan['jumlah_dp'];
                $sisa_pelunasan   = $total_harga - $jumlah_dp;

                // Saring kandidat status tujuan yang sah sesuai AB-07
                $opsi_status_sah = [];
                foreach (STATUS_PESANAN_VALID as $kandidat) {
                    if (transisi_status_sah($kode_status, $kandidat)) {
                        $opsi_status_sah[] = $kandidat;
                    }
                }
            ?>

            <div class="tata-letak-detail">
                <!-- Kolom Kiri: Informasi Lengkap Pesanan -->
                <div class="kolom-kiri-detail">
                    <section class="kartu" aria-label="Informasi Utama Pesanan">
                        <div class="kepala-kartu-detail">
                            <div>
                                <span class="label-info">Nomor Pesanan</span>
                                <h1 style="font-size: 1.35rem; margin: 0;">
                                    <?= htmlspecialchars((string) $pesanan['nomor_pesanan'], ENT_QUOTES, 'UTF-8') ?>
                                </h1>
                            </div>
                            <span class="badge-status <?= htmlspecialchars(kelas_badge_admin($kode_status), ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($teks_status, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>

                        <div class="grid-info-detail">
                            <div class="kotak-info">
                                <span class="label-info">Nama Pemesan</span>
                                <span class="nilai-info"><?= htmlspecialchars((string) $pesanan['nama_pemesan'], ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="kotak-info">
                                <span class="label-info">Nomor HP Pemesan</span>
                                <span class="nilai-info"><?= htmlspecialchars((string) $pesanan['no_hp'], ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="kotak-info">
                                <span class="label-info">Nama Penerima</span>
                                <span class="nilai-info"><?= htmlspecialchars((string) $pesanan['nama_penerima'], ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="kotak-info">
                                <span class="label-info">Metode Pengambilan</span>
                                <span class="nilai-info"><?= htmlspecialchars($pesanan['metode'] === 'kirim' ? 'Kirim ke Alamat' : 'Ambil di Toko', ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="kotak-info">
                                <span class="label-info">Tanggal Pengerjaan</span>
                                <span class="nilai-info"><?= htmlspecialchars(format_tanggal_admin((string) $pesanan['tanggal_pengerjaan']), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="kotak-info">
                                <span class="label-info">Batas Pembayaran DP</span>
                                <span class="nilai-info"><?= htmlspecialchars(format_datetime_admin((string) $pesanan['batas_bayar']), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>

                            <?php if ($pesanan['metode'] === 'kirim' || !empty($pesanan['alamat'])): ?>
                                <div class="kotak-info penuh">
                                    <span class="label-info">Alamat Pengiriman</span>
                                    <span class="nilai-info"><?= htmlspecialchars((string) ($pesanan['alamat'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                            <?php endif; ?>

                            <div class="kotak-info penuh">
                                <span class="label-info">Kartu Ucapan</span>
                                <span class="nilai-info"><?= htmlspecialchars(!empty($pesanan['kartu_ucapan']) ? (string) $pesanan['kartu_ucapan'] : '-', ENT_QUOTES, 'UTF-8') ?></span>
                            </div>

                            <div class="kotak-info penuh">
                                <span class="label-info">Catatan Tambahan</span>
                                <span class="nilai-info"><?= htmlspecialchars(!empty($pesanan['catatan']) ? (string) $pesanan['catatan'] : '-', ENT_QUOTES, 'UTF-8') ?></span>
                            </div>

                            <div class="kotak-info">
                                <span class="label-info">Dibuat Pada</span>
                                <span class="nilai-info"><?= htmlspecialchars(format_datetime_admin((string) $pesanan['dibuat_pada']), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="kotak-info">
                                <span class="label-info">Terakhir Diperbarui</span>
                                <span class="nilai-info"><?= htmlspecialchars(format_datetime_admin((string) $pesanan['diperbarui_pada']), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        </div>
                    </section>

                    <section class="kartu" aria-label="Rincian Item dan Pembayaran">
                        <h2 class="judul-seksi-detail">Rincian Buket &amp; Pembayaran</h2>

                        <div class="kotak-info" style="margin-bottom: 14px;">
                            <span class="label-info">Produk Dasar</span>
                            <span class="nilai-info">
                                <?= htmlspecialchars((string) ($pesanan['nama_produk'] ?? 'Produk tidak tersedia'), ENT_QUOTES, 'UTF-8') ?>
                                <?php if (!empty($pesanan['jenis_produk'])): ?>
                                    (<?= htmlspecialchars($pesanan['jenis_produk'] === 'uang' ? 'Buket Uang' : 'Buket Bunga', ENT_QUOTES, 'UTF-8') ?>)
                                <?php endif; ?>
                            </span>
                        </div>

                        <?php if (!empty($detail_komponen)): ?>
                            <ul class="daftar-rincian-komponen" style="margin-bottom: 16px;">
                                <?php foreach ($detail_komponen as $item): ?>
                                    <?php $subtotal_item = ((int) $item['harga_satuan']) * ((int) $item['jumlah']); ?>
                                    <li>
                                        <div>
                                            <strong><?= htmlspecialchars((string) $item['nama_komponen'], ENT_QUOTES, 'UTF-8') ?></strong>
                                            <span class="label-info" style="display: inline; margin-left: 4px;">
                                                (<?= htmlspecialchars((string) $item['tipe'], ENT_QUOTES, 'UTF-8') ?> &times; <?= (int) $item['jumlah'] ?>)
                                            </span>
                                        </div>
                                        <span><?= htmlspecialchars(format_rupiah_admin($subtotal_item), ENT_QUOTES, 'UTF-8') ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p style="font-size: 0.9rem; opacity: 0.78; margin-bottom: 16px;">Tidak ada tambahan komponen khusus.</p>
                        <?php endif; ?>

                        <?php if ((int) $pesanan['nominal_uang'] > 0): ?>
                            <div class="baris-bayar">
                                <span>Nominal Uang Buket</span>
                                <strong><?= htmlspecialchars(format_rupiah_admin((int) $pesanan['nominal_uang']), ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                        <?php endif; ?>

                        <div class="baris-bayar">
                            <span>Biaya Kemasan</span>
                            <span><?= htmlspecialchars(format_rupiah_admin((int) $pesanan['biaya_kemasan']), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div class="baris-bayar sorot-total">
                            <span>Total Harga</span>
                            <span><?= htmlspecialchars(format_rupiah_admin($total_harga), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div class="baris-bayar">
                            <span>Nominal DP</span>
                            <strong><?= htmlspecialchars(format_rupiah_admin($jumlah_dp), ENT_QUOTES, 'UTF-8') ?></strong>
                        </div>
                        <div class="baris-bayar tanpa-garis">
                            <span>Sisa Pelunasan (AB-08)</span>
                            <strong><?= htmlspecialchars(format_rupiah_admin($sisa_pelunasan), ENT_QUOTES, 'UTF-8') ?></strong>
                        </div>
                    </section>
                </div>

                <!-- Kolom Kanan: Panel Kontrol KF-11 & KF-12 -->
                <aside class="kolom-kanan-aksi">
                    <!-- Panel KF-11: Konfirmasi Pembayaran DP -->
                    <section class="kartu" aria-label="Verifikasi Pembayaran DP">
                        <h2 class="judul-seksi-detail">Verifikasi Pembayaran DP</h2>

                        <?php if ($dp_terverifikasi): ?>
                            <div class="info-dp-ok">
                                <strong>DP Sudah Terverifikasi</strong><br>
                                Pembayaran uang muka sebesar <?= htmlspecialchars(format_rupiah_admin($jumlah_dp), ENT_QUOTES, 'UTF-8') ?> telah dicatat.
                            </div>
                        <?php elseif ($kode_status === 'menunggu_pembayaran'): ?>
                            <p style="font-size: 0.9rem; margin-bottom: 14px;">
                                Pastikan transfer DP sebesar <strong><?= htmlspecialchars(format_rupiah_admin($jumlah_dp), ENT_QUOTES, 'UTF-8') ?></strong> sudah diterima sebelum melakukan konfirmasi.
                            </p>
                            <form method="post" action="" onsubmit="return confirm('Konfirmasi pembayaran DP untuk pesanan ini? Status akan berubah menjadi Dikonfirmasi.');">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $_SESSION['csrf_token_admin_detail'], ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="id_pesanan" value="<?= (int) $pesanan['id_pesanan'] ?>">
                                <input type="hidden" name="aksi" value="konfirmasi_dp">
                                <button type="submit" class="tombol tombol-sekunder tombol-penuh">
                                    Konfirmasi Pembayaran DP
                                </button>
                            </form>
                        <?php else: ?>
                            <div class="info-status-terkunci">
                                Konfirmasi DP tidak tersedia karena status pesanan saat ini adalah <strong><?= htmlspecialchars($teks_status, ENT_QUOTES, 'UTF-8') ?></strong>.
                            </div>
                        <?php endif; ?>
                    </section>

                    <!-- Panel KF-12: Pembaruan Status Pesanan -->
                    <section class="kartu" aria-label="Ubah Status Pesanan">
                        <h2 class="judul-seksi-detail">Ubah Status Pesanan</h2>

                        <?php if (empty($opsi_status_sah)): ?>
                            <div class="info-status-terkunci">
                                Pesanan ini sudah berada pada status final (<strong><?= htmlspecialchars($teks_status, ENT_QUOTES, 'UTF-8') ?></strong>) dan tidak dapat diubah lagi.
                            </div>
                        <?php else: ?>
                            <form method="post" action="">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $_SESSION['csrf_token_admin_detail'], ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="id_pesanan" value="<?= (int) $pesanan['id_pesanan'] ?>">
                                <input type="hidden" name="aksi" value="ubah_status">

                                <div class="grup-input-admin">
                                    <label for="status_baru" class="label-info" style="font-size: 0.88rem; opacity: 1; font-weight: 600;">
                                        Pilih Status Berikutnya
                                    </label>
                                    <select id="status_baru" name="status_baru" class="select-admin" required>
                                        <?php foreach ($opsi_status_sah as $kandidat): ?>
                                            <option value="<?= htmlspecialchars($kandidat, ENT_QUOTES, 'UTF-8') ?>">
                                                <?= htmlspecialchars(label_status($kandidat), ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <button type="submit" class="tombol tombol-utama tombol-penuh">
                                    Perbarui Status
                                </button>
                            </form>
                        <?php endif; ?>
                    </section>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer_admin.php'; ?>
