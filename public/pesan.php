<?php
/**
 * Halaman Formulir Pemesanan Buket Custom (KF-02, KF-03, KF-04)
 *
 * Pelanggan tanpa akun dapat mengustomisasi buket, melihat estimasi harga
 * langsung, mengisi data pemesan/penerima, dan mengirim pesanan.
 * Perhitungan resmi dan penyimpanan transaksi dilakukan di server lewat
 * includes/fungsi_harga.php, includes/fungsi_kuota.php, dan includes/fungsi_pesanan.php.
 */

session_start();

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/fungsi_pesanan.php';

// Siapkan token CSRF di sesi
if (empty($_SESSION['csrf_token_pesan'])) {
    $_SESSION['csrf_token_pesan'] = bin2hex(random_bytes(32));
}

/**
 * Memformat bilangan bulat menjadi format mata uang Rupiah.
 */
function format_rupiah_pesan(int $nominal): string
{
    return 'Rp ' . number_format($nominal, 0, ',', '.');
}

/**
 * Mengubah tanggal Y-m-d menjadi teks Indonesia yang mudah dibaca.
 */
function format_tanggal_pesan_id(string $tanggal): string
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
 * Mengubah tanggal-waktu Y-m-d H:i:s menjadi teks Indonesia dengan jam WIB.
 */
function format_datetime_pesan_id(string $waktu): string
{
    $obj = DateTime::createFromFormat('Y-m-d H:i:s', $waktu);
    if ($obj === false) {
        return $waktu;
    }
    return format_tanggal_pesan_id($obj->format('Y-m-d')) . ', ' . $obj->format('H:i') . ' WIB';
}

// ============================================================================
// 1. AMBIL DATA KATALOG & ATURAN USAHA DARI BASIS DATA
// ============================================================================
$stmt_produk = $pdo->prepare(
    'SELECT id_produk, nama, jenis, deskripsi, harga_dasar
     FROM produk
     WHERE aktif = 1
     ORDER BY jenis ASC, id_produk ASC'
);
$stmt_produk->execute();
$daftar_produk = $stmt_produk->fetchAll();

$produk_by_id = [];
foreach ($daftar_produk as $p) {
    $produk_by_id[(int) $p['id_produk']] = $p;
}

$stmt_komponen = $pdo->prepare(
    'SELECT id_komponen, tipe, nama, tambahan_harga
     FROM komponen
     WHERE aktif = 1
     ORDER BY tipe ASC, id_komponen ASC'
);
$stmt_komponen->execute();
$semua_komponen = $stmt_komponen->fetchAll();

$komponen_per_tipe = [
    'bunga'      => [],
    'hiasan'     => [],
    'ukuran'     => [],
    'pembungkus' => [],
];
foreach ($semua_komponen as $k) {
    $tipe = (string) $k['tipe'];
    if (isset($komponen_per_tipe[$tipe])) {
        $komponen_per_tipe[$tipe][] = $k;
    }
}

// Baca seluruh pengaturan usaha dari tabel `pengaturan` (KNF-07)
$lead_time_hari  = ambil_pengaturan($pdo, 'lead_time_hari');
$kuota_harian    = ambil_pengaturan($pdo, 'kuota_harian');
$persen_dp       = ambil_pengaturan($pdo, 'persen_dp');
$batas_bayar_jam = ambil_pengaturan($pdo, 'batas_bayar_jam');
$biaya_kemasan   = ambil_pengaturan($pdo, 'biaya_kemasan');

// Hitung tanggal minimum pemesanan (hari ini + lead_time_hari di Asia/Jakarta)
$tz          = new DateTimeZone('Asia/Jakarta');
$hari_ini    = new DateTime('now', $tz);
$hari_ini->setTime(0, 0, 0);
$tanggal_min = (clone $hari_ini)->modify("+{$lead_time_hari} days")->format('Y-m-d');

// ============================================================================
// 2. INISIALISASI NILAI FORMULIR (BAWAAN / GET / POST)
// ============================================================================
$pesan_galat      = '';
$pesanan_berhasil = null;

// Cek apakah baru saja diarahkan dari PRG sukses
if (isset($_GET['berhasil']) && $_GET['berhasil'] === '1' && isset($_SESSION['pesanan_berhasil'])) {
    $pesanan_berhasil = $_SESSION['pesanan_berhasil'];
    unset($_SESSION['pesanan_berhasil']);
}

// Nilai awal formulir
$id_produk_awal = 0;
if (!empty($daftar_produk)) {
    $id_produk_awal = (int) $daftar_produk[0]['id_produk'];
}
if (isset($_GET['produk'])) {
    $id_get = (int) $_GET['produk'];
    if (isset($produk_by_id[$id_get])) {
        $id_produk_awal = $id_get;
    }
}

$isian = [
    'id_produk'          => $id_produk_awal,
    'bunga_jumlah'       => [], // [id_komponen => jumlah]
    'hiasan_terpilih'    => [], // [id_komponen, ...]
    'ukuran_id'          => '',
    'pembungkus_id'      => '',
    'nominal_uang'       => '',
    'kartu_ucapan'       => '',
    'catatan'            => '',
    'nama_pemesan'       => !empty($_SESSION['id_pelanggan']) ? (string) ($_SESSION['nama_pelanggan'] ?? '') : '',
    'no_hp'              => !empty($_SESSION['id_pelanggan']) ? (string) ($_SESSION['no_hp_pelanggan'] ?? '') : '',
    'nama_penerima'      => '',
    'metode'             => 'ambil',
    'alamat'             => '',
    'tanggal_pengerjaan' => $tanggal_min,
];

// ============================================================================
// 3. PROSES PENGIRIMAN FORMULIR (POST)
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token_kirim = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals((string) ($_SESSION['csrf_token_pesan'] ?? ''), $token_kirim)) {
        $pesan_galat = 'Sesi formulir tidak valid atau sudah kedaluwarsa. Silakan muat ulang halaman dan coba lagi.';
    } else {
        // Ambil kembali seluruh isian pengguna agar tidak hilang jika terjadi galat
        $isian['id_produk']          = (int) ($_POST['id_produk'] ?? 0);
        $isian['ukuran_id']          = trim((string) ($_POST['ukuran_id'] ?? ''));
        $isian['pembungkus_id']      = trim((string) ($_POST['pembungkus_id'] ?? ''));
        $isian['nominal_uang']       = trim((string) ($_POST['nominal_uang'] ?? ''));
        $isian['kartu_ucapan']       = trim((string) ($_POST['kartu_ucapan'] ?? ''));
        $isian['catatan']            = trim((string) ($_POST['catatan'] ?? ''));
        $isian['nama_pemesan']       = trim((string) ($_POST['nama_pemesan'] ?? ''));
        $isian['no_hp']              = trim((string) ($_POST['no_hp'] ?? ''));
        $isian['nama_penerima']      = trim((string) ($_POST['nama_penerima'] ?? ''));
        $isian['metode']             = (string) ($_POST['metode'] ?? 'ambil');
        $isian['alamat']             = trim((string) ($_POST['alamat'] ?? ''));
        $isian['tanggal_pengerjaan'] = trim((string) ($_POST['tanggal_pengerjaan'] ?? ''));

        $bunga_post = isset($_POST['bunga']) && is_array($_POST['bunga']) ? $_POST['bunga'] : [];
        foreach ($bunga_post as $id_k => $jml) {
            $id_int  = (int) $id_k;
            $jml_int = (int) $jml;
            if ($id_int > 0 && $jml_int > 0) {
                $isian['bunga_jumlah'][$id_int] = $jml_int;
            }
        }

        $hiasan_post = isset($_POST['hiasan']) && is_array($_POST['hiasan']) ? $_POST['hiasan'] : [];
        foreach ($hiasan_post as $id_k) {
            $id_int = (int) $id_k;
            if ($id_int > 0) {
                $isian['hiasan_terpilih'][] = $id_int;
            }
        }

        // Susun array komponen untuk hitung_harga_pesanan() & simpan_pesanan()
        $komponen_kirim = [];
        foreach ($isian['bunga_jumlah'] as $id_k => $jml) {
            $komponen_kirim[] = ['id_komponen' => $id_k, 'jumlah' => $jml];
        }
        foreach ($isian['hiasan_terpilih'] as $id_k) {
            $komponen_kirim[] = ['id_komponen' => $id_k, 'jumlah' => 1];
        }
        if ($isian['ukuran_id'] !== '') {
            $komponen_kirim[] = ['id_komponen' => (int) $isian['ukuran_id'], 'jumlah' => 1];
        }
        if ($isian['pembungkus_id'] !== '') {
            $komponen_kirim[] = ['id_komponen' => (int) $isian['pembungkus_id'], 'jumlah' => 1];
        }

        // Parsing nominal_uang dengan mempertahankan tanda minus agar nilai negatif dan nominal pada buket bunga tetap divalidasi server
        $teks_nominal = str_replace(['.', ',', ' '], '', trim($isian['nominal_uang']));
        if ($teks_nominal === '') {
            $nominal_kirim = 0;
        } elseif (preg_match('/^-?\d+$/', $teks_nominal)) {
            $nominal_kirim = (int) $teks_nominal;
        } else {
            $nominal_kirim = -1;
        }

        try {
            $hasil_simpan = simpan_pesanan($pdo, [
                'id_produk'          => $isian['id_produk'],
                'komponen'           => $komponen_kirim,
                'nominal_uang'       => $nominal_kirim,
                'nama_pemesan'       => $isian['nama_pemesan'],
                'no_hp'              => $isian['no_hp'],
                'nama_penerima'      => $isian['nama_penerima'],
                'metode'             => $isian['metode'],
                'alamat'             => $isian['metode'] === 'kirim' ? $isian['alamat'] : null,
                'tanggal_pengerjaan' => $isian['tanggal_pengerjaan'],
                'kartu_ucapan'       => $isian['kartu_ucapan'],
                'catatan'            => $isian['catatan'],
            ]);

            // Ambil rincian item tersimpan dari basis data untuk ringkasan sukses
            $stmt_rincian = $pdo->prepare(
                'SELECT nama_komponen, jumlah, harga_satuan
                 FROM detail_pesanan
                 WHERE id_pesanan = ?
                 ORDER BY id_detail ASC'
            );
            $stmt_rincian->execute([(int) $hasil_simpan['id_pesanan']]);
            $rincian_komponen = $stmt_rincian->fetchAll();

            $nama_produk_terpilih = $produk_by_id[$isian['id_produk']]['nama'] ?? 'Buket Custom';

            $_SESSION['pesanan_berhasil'] = [
                'nomor_pesanan'      => $hasil_simpan['nomor_pesanan'],
                'nama_produk'        => $nama_produk_terpilih,
                'nominal_uang'       => $nominal_kirim,
                'biaya_kemasan'      => $biaya_kemasan,
                'total_harga'        => $hasil_simpan['total_harga'],
                'jumlah_dp'          => $hasil_simpan['jumlah_dp'],
                'batas_bayar'        => $hasil_simpan['batas_bayar'],
                'metode'             => $hasil_simpan['metode'],
                'tanggal_pengerjaan' => $hasil_simpan['tanggal_pengerjaan'],
                'komponen'           => $rincian_komponen,
            ];

            // Hapus token CSRF agar pengiriman ganda cepat dengan token sama ditolak
            unset($_SESSION['csrf_token_pesan']);

            // Pola Post-Redirect-Get (PRG) agar refresh tidak mengirim pesanan ganda
            header('Location: pesan.php?berhasil=1');
            exit;
        } catch (GalatPesanan | GalatHarga | GalatKuota $e) {
            $pesan_galat = $e->getMessage();
        } catch (Throwable $e) {
            $pesan_galat = 'Terjadi gangguan saat menyimpan pesanan. Silakan periksa kembali isian Anda dan coba lagi.';
        }
    }
}

$akar          = '../';
$judul_halaman = 'Pesan Buket Custom';
$menu_aktif    = 'pesan';

require_once __DIR__ . '/../includes/header_publik.php';
?>

<style>
    .bagian-pesan {
        padding: 28px 0 24px;
    }

    .kepala-halaman-pesan {
        text-align: center;
        max-width: 680px;
        margin: 0 auto 24px;
    }

    .kepala-halaman-pesan h1 {
        color: var(--warna-utama);
        margin-bottom: 8px;
    }

    .kepala-halaman-pesan p {
        font-size: 0.95rem;
        opacity: 0.88;
        margin-bottom: 0;
    }

    .kotak-galat-pesan {
        background-color: var(--warna-aksen);
        color: var(--warna-teks);
        border: 1.5px solid var(--warna-utama);
        border-radius: var(--radius-input);
        padding: 14px 16px;
        margin-bottom: 20px;
        font-size: 0.94rem;
        font-weight: 500;
    }

    .tata-letak-pesan {
        display: grid;
        grid-template-columns: 1fr;
        gap: 20px;
        align-items: start;
    }

    @media (min-width: 860px) {
        .tata-letak-pesan {
            grid-template-columns: 1.55fr 1fr;
            gap: 24px;
        }
    }

    .kolom-formulir {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .judul-bagian-form {
        font-family: var(--font-judul);
        font-size: 1.2rem;
        color: var(--warna-utama);
        margin-bottom: 14px;
        padding-bottom: 8px;
        border-bottom: 1px solid var(--warna-dingin);
    }

    .sublabel-grup {
        display: block;
        font-size: 0.92rem;
        font-weight: 600;
        color: var(--warna-teks);
        margin: 14px 0 8px;
    }

    .sublabel-grup:first-of-type {
        margin-top: 0;
    }

    /* Pilihan Produk */
    .daftar-produk-pesan {
        display: grid;
        grid-template-columns: 1fr;
        gap: 10px;
    }

    @media (min-width: 540px) {
        .daftar-produk-pesan {
            grid-template-columns: 1fr 1fr;
        }
    }

    .pilihan-kartu {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 12px;
        border: 1.5px solid rgba(169, 183, 198, 0.65);
        border-radius: var(--radius-input);
        background-color: var(--warna-putih);
        cursor: pointer;
        transition: border-color 0.22s ease, background-color 0.22s ease, transform 0.2s ease, box-shadow 0.22s ease;
    }

    .pilihan-kartu:hover {
        border-color: var(--warna-utama);
        background-color: rgba(255, 247, 230, 0.75);
        transform: translateY(-2px);
        box-shadow: var(--bayangan-tipis);
    }

    .pilihan-kartu:has(input:checked),
    .pilihan-kartu.terpilih {
        border-color: var(--warna-utama);
        background-color: rgba(247, 200, 211, 0.24);
        box-shadow: 0 8px 20px -10px rgba(180, 106, 114, 0.32);
    }

    .pilihan-kartu input {
        margin-top: 4px;
        accent-color: var(--warna-utama);
        flex-shrink: 0;
    }

    .pilihan-info {
        min-width: 0;
        flex: 1;
    }

    .pilihan-nama {
        display: block;
        font-weight: 600;
        font-size: 0.94rem;
        color: var(--warna-teks);
    }

    .pilihan-meta {
        display: block;
        font-size: 0.82rem;
        color: var(--warna-utama);
        font-weight: 600;
        margin-top: 2px;
        font-variant-numeric: tabular-nums;
    }

    .pilihan-desk {
        display: block;
        font-size: 0.8rem;
        opacity: 0.78;
        margin-top: 2px;
    }

    /* Daftar Bunga dengan input jumlah tangkai */
    .daftar-bunga {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .baris-bunga {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 10px 12px;
        border: 1.5px solid rgba(169, 183, 198, 0.55);
        border-radius: var(--radius-input);
        background-color: var(--warna-latar);
        transition: border-color 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease;
    }

    .baris-bunga.terisi {
        border-color: var(--warna-utama);
        background-color: rgba(247, 200, 211, 0.22);
        box-shadow: var(--bayangan-tipis);
    }

    .baris-bunga-info {
        min-width: 0;
        flex: 1;
    }

    .input-jumlah-kecil {
        width: 78px;
        min-height: 40px;
        padding: 6px 10px;
        text-align: center;
        font-family: var(--font-isi);
        font-size: 0.95rem;
        border: 1.5px solid var(--warna-dingin);
        border-radius: var(--radius-input);
        background-color: var(--warna-putih);
        color: var(--warna-teks);
    }

    /* Input Formulir Umum */
    .grup-input {
        display: flex;
        flex-direction: column;
        gap: 6px;
        margin-bottom: 14px;
    }

    .grup-input:last-child {
        margin-bottom: 0;
    }

    .label-input {
        font-size: 0.9rem;
        font-weight: 600;
        color: var(--warna-teks);
    }

    .kolom-input,
    .kolom-textarea {
        width: 100%;
        padding: 10px 12px;
        font-family: var(--font-isi);
        font-size: 0.95rem;
        color: var(--warna-teks);
        background-color: var(--warna-putih);
        border: 1.5px solid var(--warna-dingin);
        border-radius: var(--radius-input);
    }

    .kolom-input {
        min-height: 44px;
    }

    .kolom-textarea {
        min-height: 84px;
        resize: vertical;
    }

    .kolom-input:focus,
    .kolom-textarea:focus,
    .input-jumlah-kecil:focus {
        outline: none;
        border-color: var(--warna-utama);
        box-shadow: 0 0 0 3px var(--warna-aksen);
    }

    .bantuan-input {
        font-size: 0.8rem;
        opacity: 0.78;
    }

    .opsi-baris {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }

    .opsi-pilihan-radio {
        flex: 1 1 140px;
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 10px 12px;
        border: 1.5px solid rgba(169, 183, 198, 0.65);
        border-radius: var(--radius-input);
        cursor: pointer;
        min-height: 44px;
        font-size: 0.92rem;
        font-weight: 500;
        transition: border-color 0.2s ease, background-color 0.2s ease, transform 0.2s ease;
    }

    .opsi-pilihan-radio:hover {
        border-color: var(--warna-utama);
        transform: translateY(-1px);
    }

    .opsi-pilihan-radio:has(input:checked),
    .opsi-pilihan-radio.terpilih {
        border-color: var(--warna-utama);
        background-color: rgba(247, 200, 211, 0.24);
    }

    .opsi-pilihan-radio input {
        accent-color: var(--warna-utama);
    }

    .tersembunyi {
        display: none;
    }

    /* Panel Ringkasan Estimasi Harga */
    .panel-ringkasan {
        border-top: 4px solid var(--warna-utama);
    }

    @media (min-width: 860px) {
        .panel-ringkasan {
            position: sticky;
            top: 86px;
        }
    }

    .baris-ringkasan {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        gap: 10px;
        padding: 8px 0;
        font-size: 0.92rem;
        border-bottom: 1px dashed rgba(180, 106, 114, 0.25);
        font-variant-numeric: tabular-nums;
    }

    .baris-ringkasan.total-utama {
        font-size: 1.08rem;
        font-weight: 700;
        color: var(--warna-utama);
        border-bottom: none;
        padding-top: 12px;
    }

    .kotak-dp-ringkasan {
        background-color: var(--warna-latar);
        border: 1px solid rgba(180, 106, 114, 0.22);
        border-radius: var(--radius-input);
        padding: 12px 14px;
        margin: 12px 0 16px;
        font-size: 0.9rem;
        font-variant-numeric: tabular-nums;
    }

    .kotak-dp-ringkasan strong {
        color: var(--warna-utama);
    }

    .tombol-penuh {
        width: 100%;
    }

    /* Tampilan Sukses PRG (Konsep Tiket / Struk Butik) */
    .wadah-sukses {
        max-width: 680px;
        margin: 0 auto;
    }

    .kartu-sukses {
        border-top: 4px solid var(--warna-pendukung);
    }

    .tiket-kepala-sukses {
        padding-bottom: 20px;
        margin-bottom: 18px;
        border-bottom: 2px dashed rgba(180, 106, 114, 0.3);
    }

    .kotak-nomor-sukses {
        background: linear-gradient(145deg, rgba(247, 200, 211, 0.32) 0%, var(--warna-latar) 100%);
        border: 1.5px solid rgba(180, 106, 114, 0.45);
        border-radius: var(--radius-kartu);
        padding: 18px 16px;
        text-align: center;
        margin: 16px 0 0;
        box-shadow: 0 8px 20px -10px rgba(180, 106, 114, 0.2);
    }

    .nomor-pesanan-besar {
        display: inline-block;
        font-family: var(--font-judul);
        font-size: 1.4rem;
        font-weight: 700;
        color: var(--warna-utama);
        background-color: var(--warna-putih);
        border: 1px solid rgba(180, 106, 114, 0.35);
        border-radius: var(--radius-input);
        padding: 8px 18px;
        margin: 8px 0 14px;
        letter-spacing: 0.04em;
        font-variant-numeric: tabular-nums;
        word-break: break-word;
    }

    .aksi-sukses {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 20px;
    }

    .aksi-sukses .tombol {
        flex: 1 1 200px;
    }

    .petunjuk-bayar {
        background-color: var(--warna-aksen);
        border-radius: var(--radius-input);
        padding: 12px 14px;
        margin-top: 16px;
        font-size: 0.9rem;
    }
</style>

<main class="bagian-pesan">
    <div class="wadah">
        <?php if ($pesanan_berhasil !== null): ?>
            <div class="wadah-sukses">
                <section class="kartu kartu-sukses" aria-label="Ringkasan Pesanan Berhasil">
                    <div class="tiket-kepala-sukses">
                        <span class="label-editorial">Tiket Konfirmasi Pesanan</span>
                        <h1 style="color: var(--warna-utama); margin-bottom: 6px;">Pesanan Berhasil Dibuat</h1>
                        <p style="margin-bottom: 0;">Simpan nomor pesanan Anda di bawah ini untuk mengecek status pengerjaan.</p>

                        <div class="kotak-nomor-sukses">
                            <span class="bantuan-input" style="display: block;">Nomor Pesanan Anda</span>
                            <div class="nomor-pesanan-besar" id="teksNomorPesanan">
                                <?= htmlspecialchars((string) $pesanan_berhasil['nomor_pesanan'], ENT_QUOTES, 'UTF-8') ?>
                            </div>
                            <div>
                                <button type="button" class="tombol tombol-garis" id="tombolSalinNomor">
                                    Salin Nomor Pesanan
                                </button>
                            </div>
                            <div id="statusSalin" class="bantuan-input" style="margin-top: 6px;"></div>
                        </div>
                    </div>

                    <div class="baris-ringkasan">
                        <span>Produk Dasar</span>
                        <strong><?= htmlspecialchars((string) $pesanan_berhasil['nama_produk'], ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                    <div class="baris-ringkasan">
                        <span>Tanggal Pengerjaan</span>
                        <strong><?= htmlspecialchars(format_tanggal_pesan_id((string) $pesanan_berhasil['tanggal_pengerjaan']), ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                    <div class="baris-ringkasan">
                        <span>Metode</span>
                        <strong><?= htmlspecialchars($pesanan_berhasil['metode'] === 'kirim' ? 'Kirim' : 'Ambil di toko', ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>

                    <?php if (!empty($pesanan_berhasil['komponen'])): ?>
                        <?php foreach ($pesanan_berhasil['komponen'] as $item): ?>
                            <div class="baris-ringkasan">
                                <span><?= htmlspecialchars((string) $item['nama_komponen'], ENT_QUOTES, 'UTF-8') ?> (x<?= (int) $item['jumlah'] ?>)</span>
                                <span><?= htmlspecialchars(format_rupiah_pesan(((int) $item['harga_satuan']) * ((int) $item['jumlah'])), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <?php if ((int) $pesanan_berhasil['nominal_uang'] > 0): ?>
                        <div class="baris-ringkasan">
                            <span>Nominal Uang Buket</span>
                            <span><?= htmlspecialchars(format_rupiah_pesan((int) $pesanan_berhasil['nominal_uang']), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    <?php endif; ?>

                    <div class="baris-ringkasan">
                        <span>Biaya Kemasan</span>
                        <span><?= htmlspecialchars(format_rupiah_pesan((int) $pesanan_berhasil['biaya_kemasan']), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="baris-ringkasan total-utama">
                        <span>Total Harga</span>
                        <span><?= htmlspecialchars(format_rupiah_pesan((int) $pesanan_berhasil['total_harga']), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>

                    <div class="kotak-dp-ringkasan">
                        <div>DP yang harus dibayar (<?= (int) $persen_dp ?>%): <strong><?= htmlspecialchars(format_rupiah_pesan((int) $pesanan_berhasil['jumlah_dp']), ENT_QUOTES, 'UTF-8') ?></strong></div>
                        <div>Batas waktu pembayaran DP: <strong><?= htmlspecialchars(format_datetime_pesan_id((string) $pesanan_berhasil['batas_bayar']), ENT_QUOTES, 'UTF-8') ?></strong></div>
                    </div>

                    <div class="petunjuk-bayar">
                        <strong>Petunjuk Pembayaran Manual:</strong> Lakukan transfer DP sesuai nominal di atas sebelum batas waktu berakhir, lalu konfirmasikan ke admin toko dengan menyertakan nomor pesanan Anda agar pesanan segera diproses.
                    </div>

                    <div class="aksi-sukses">
                        <a
                            href="cek_status.php?nomor=<?= htmlspecialchars(urlencode((string) $pesanan_berhasil['nomor_pesanan']), ENT_QUOTES, 'UTF-8') ?>"
                            class="tombol tombol-utama"
                        >
                            Cek Status Pesanan
                        </a>
                        <a href="pesan.php" class="tombol tombol-sekunder">
                            Buat Pesanan Baru
                        </a>
                    </div>
                </section>
            </div>

            <script>
            (function () {
                var btn = document.getElementById('tombolSalinNomor');
                var teks = document.getElementById('teksNomorPesanan');
                var status = document.getElementById('statusSalin');
                if (btn && teks && navigator.clipboard) {
                    btn.addEventListener('click', function () {
                        navigator.clipboard.writeText(teks.textContent.trim()).then(function () {
                            status.textContent = 'Nomor pesanan berhasil disalin.';
                        });
                    });
                }
            })();
            </script>
        <?php else: ?>
            <div class="kepala-halaman-pesan">
                <span class="label-editorial">Studio Buket Custom</span>
                <h1>Pesan Buket Custom</h1>
                <p>Rangkai buket bunga atau buket uang sesuai keinginan Anda tanpa perlu membuat akun.</p>
            </div>

            <?php if ($pesan_galat !== ''): ?>
                <div class="kotak-galat-pesan" role="alert">
                    <?= htmlspecialchars($pesan_galat, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <?php if (empty($daftar_produk)): ?>
                <div class="kartu">
                    <p style="margin-bottom: 0;">Maaf, saat ini belum ada produk buket yang aktif untuk dipesan.</p>
                </div>
            <?php else: ?>
                <form method="post" action="" id="formPesanBuket">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars((string) $_SESSION['csrf_token_pesan'], ENT_QUOTES, 'UTF-8') ?>"
                    >

                    <div class="tata-letak-pesan">
                        <!-- Kolom Kiri: Formulir Kustomisasi & Data Penerima -->
                        <div class="kolom-formulir">
                            <!-- Bagian 1: Produk Dasar & Kustomisasi (KF-02) -->
                            <section class="kartu" aria-label="Pilihan Produk dan Kustomisasi">
                                <h2 class="judul-bagian-form">1. Pilih Produk &amp; Kustomisasi Buket</h2>

                                <span class="sublabel-grup">Produk Dasar</span>
                                <div class="daftar-produk-pesan">
                                    <?php foreach ($daftar_produk as $p): ?>
                                        <?php
                                            $idp       = (int) $p['id_produk'];
                                            $terpilih  = ($isian['id_produk'] === $idp);
                                            $label_jns = $p['jenis'] === 'uang' ? 'Buket Uang' : 'Buket Bunga';
                                        ?>
                                        <label class="pilihan-kartu">
                                            <input
                                                type="radio"
                                                name="id_produk"
                                                value="<?= $idp ?>"
                                                data-harga="<?= (int) $p['harga_dasar'] ?>"
                                                data-jenis="<?= htmlspecialchars((string) $p['jenis'], ENT_QUOTES, 'UTF-8') ?>"
                                                <?= $terpilih ? 'checked' : '' ?>
                                                required
                                            >
                                            <span class="pilihan-info">
                                                <span class="pilihan-nama"><?= htmlspecialchars((string) $p['nama'], ENT_QUOTES, 'UTF-8') ?></span>
                                                <span class="pilihan-meta">
                                                    <?= htmlspecialchars($label_jns, ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars(format_rupiah_pesan((int) $p['harga_dasar']), ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                                <?php if (!empty($p['deskripsi'])): ?>
                                                    <span class="pilihan-desk"><?= htmlspecialchars((string) $p['deskripsi'], ENT_QUOTES, 'UTF-8') ?></span>
                                                <?php endif; ?>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>

                                <!-- Nominal Uang (khusus produk jenis 'uang') -->
                                <div class="grup-input" id="blokNominalUang" style="margin-top: 16px;">
                                    <label class="label-input" for="nominal_uang">Nominal Uang dalam Buket (Rp)</label>
                                    <input
                                        type="number"
                                        id="nominal_uang"
                                        name="nominal_uang"
                                        class="kolom-input"
                                        min="0"
                                        max="<?= MAX_NOMINAL_UANG ?>"
                                        step="1000"
                                        placeholder="Contoh: 500000"
                                        value="<?= htmlspecialchars((string) $isian['nominal_uang'], ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                    <span class="bantuan-input">
                                        Khusus produk <strong>Buket Uang</strong> (maksimal <?= htmlspecialchars(format_rupiah_pesan(MAX_NOMINAL_UANG), ENT_QUOTES, 'UTF-8') ?>). Produk Buket Bunga otomatis Rp 0.
                                    </span>
                                </div>

                                <!-- Bunga -->
                                <?php if (!empty($komponen_per_tipe['bunga'])): ?>
                                    <span class="sublabel-grup">Tambahan Bunga (opsional, maksimal <?= MAX_JUMLAH_KOMPONEN ?> per jenis)</span>
                                    <div class="daftar-bunga">
                                        <?php foreach ($komponen_per_tipe['bunga'] as $k): ?>
                                            <?php
                                                $idk = (int) $k['id_komponen'];
                                                $jml = (int) ($isian['bunga_jumlah'][$idk] ?? 0);
                                            ?>
                                            <div class="baris-bunga">
                                                <div class="baris-bunga-info">
                                                    <span class="pilihan-nama"><?= htmlspecialchars((string) $k['nama'], ENT_QUOTES, 'UTF-8') ?></span>
                                                    <span class="pilihan-meta">+ <?= htmlspecialchars(format_rupiah_pesan((int) $k['tambahan_harga']), ENT_QUOTES, 'UTF-8') ?></span>
                                                </div>
                                                <input
                                                    type="number"
                                                    name="bunga[<?= $idk ?>]"
                                                    class="input-jumlah-kecil input-komponen-bunga"
                                                    min="0"
                                                    max="<?= MAX_JUMLAH_KOMPONEN ?>"
                                                    value="<?= $jml ?>"
                                                    data-harga="<?= (int) $k['tambahan_harga'] ?>"
                                                    aria-label="Jumlah <?= htmlspecialchars((string) $k['nama'], ENT_QUOTES, 'UTF-8') ?>"
                                                >
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <!-- Hiasan -->
                                <?php if (!empty($komponen_per_tipe['hiasan'])): ?>
                                    <span class="sublabel-grup">Hiasan Tambahan (opsional)</span>
                                    <div class="daftar-produk-pesan">
                                        <?php foreach ($komponen_per_tipe['hiasan'] as $k): ?>
                                            <?php
                                                $idk = (int) $k['id_komponen'];
                                                $cek = in_array($idk, $isian['hiasan_terpilih'], true);
                                            ?>
                                            <label class="pilihan-kartu">
                                                <input
                                                    type="checkbox"
                                                    name="hiasan[]"
                                                    value="<?= $idk ?>"
                                                    class="input-komponen-hiasan"
                                                    data-harga="<?= (int) $k['tambahan_harga'] ?>"
                                                    <?= $cek ? 'checked' : '' ?>
                                                >
                                                <span class="pilihan-info">
                                                    <span class="pilihan-nama"><?= htmlspecialchars((string) $k['nama'], ENT_QUOTES, 'UTF-8') ?></span>
                                                    <span class="pilihan-meta">+ <?= htmlspecialchars(format_rupiah_pesan((int) $k['tambahan_harga']), ENT_QUOTES, 'UTF-8') ?></span>
                                                </span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <!-- Ukuran -->
                                <?php if (!empty($komponen_per_tipe['ukuran'])): ?>
                                    <span class="sublabel-grup">Ukuran Buket (pilih salah satu)</span>
                                    <div class="daftar-produk-pesan">
                                        <label class="pilihan-kartu">
                                            <input
                                                type="radio"
                                                name="ukuran_id"
                                                value=""
                                                class="input-komponen-ukuran"
                                                data-harga="0"
                                                <?= $isian['ukuran_id'] === '' ? 'checked' : '' ?>
                                            >
                                            <span class="pilihan-info">
                                                <span class="pilihan-nama">Standar</span>
                                                <span class="pilihan-meta">+ Rp 0</span>
                                            </span>
                                        </label>
                                        <?php foreach ($komponen_per_tipe['ukuran'] as $k): ?>
                                            <?php $idk = (string) (int) $k['id_komponen']; ?>
                                            <label class="pilihan-kartu">
                                                <input
                                                    type="radio"
                                                    name="ukuran_id"
                                                    value="<?= htmlspecialchars($idk, ENT_QUOTES, 'UTF-8') ?>"
                                                    class="input-komponen-ukuran"
                                                    data-harga="<?= (int) $k['tambahan_harga'] ?>"
                                                    <?= $isian['ukuran_id'] === $idk ? 'checked' : '' ?>
                                                >
                                                <span class="pilihan-info">
                                                    <span class="pilihan-nama"><?= htmlspecialchars((string) $k['nama'], ENT_QUOTES, 'UTF-8') ?></span>
                                                    <span class="pilihan-meta">+ <?= htmlspecialchars(format_rupiah_pesan((int) $k['tambahan_harga']), ENT_QUOTES, 'UTF-8') ?></span>
                                                </span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <!-- Pembungkus -->
                                <?php if (!empty($komponen_per_tipe['pembungkus'])): ?>
                                    <span class="sublabel-grup">Warna / Jenis Pembungkus (pilih salah satu)</span>
                                    <div class="daftar-produk-pesan">
                                        <label class="pilihan-kartu">
                                            <input
                                                type="radio"
                                                name="pembungkus_id"
                                                value=""
                                                class="input-komponen-pembungkus"
                                                data-harga="0"
                                                <?= $isian['pembungkus_id'] === '' ? 'checked' : '' ?>
                                            >
                                            <span class="pilihan-info">
                                                <span class="pilihan-nama">Pembungkus Standar</span>
                                                <span class="pilihan-meta">+ Rp 0</span>
                                            </span>
                                        </label>
                                        <?php foreach ($komponen_per_tipe['pembungkus'] as $k): ?>
                                            <?php $idk = (string) (int) $k['id_komponen']; ?>
                                            <label class="pilihan-kartu">
                                                <input
                                                    type="radio"
                                                    name="pembungkus_id"
                                                    value="<?= htmlspecialchars($idk, ENT_QUOTES, 'UTF-8') ?>"
                                                    class="input-komponen-pembungkus"
                                                    data-harga="<?= (int) $k['tambahan_harga'] ?>"
                                                    <?= $isian['pembungkus_id'] === $idk ? 'checked' : '' ?>
                                                >
                                                <span class="pilihan-info">
                                                    <span class="pilihan-nama"><?= htmlspecialchars((string) $k['nama'], ENT_QUOTES, 'UTF-8') ?></span>
                                                    <span class="pilihan-meta">+ <?= htmlspecialchars(format_rupiah_pesan((int) $k['tambahan_harga']), ENT_QUOTES, 'UTF-8') ?></span>
                                                </span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <!-- Kartu Ucapan & Catatan -->
                                <div class="grup-input" style="margin-top: 16px;">
                                    <label class="label-input" for="kartu_ucapan">Kartu Ucapan (opsional)</label>
                                    <textarea
                                        id="kartu_ucapan"
                                        name="kartu_ucapan"
                                        class="kolom-textarea"
                                        maxlength="<?= MAX_PANJANG_KARTU_UCAPAN ?>"
                                        placeholder="Tulis pesan untuk kartu ucapan..."
                                    ><?= htmlspecialchars((string) $isian['kartu_ucapan'], ENT_QUOTES, 'UTF-8') ?></textarea>
                                    <span class="bantuan-input">Maksimal <?= MAX_PANJANG_KARTU_UCAPAN ?> karakter.</span>
                                </div>

                                <div class="grup-input">
                                    <label class="label-input" for="catatan">Catatan Tambahan untuk Toko (opsional)</label>
                                    <textarea
                                        id="catatan"
                                        name="catatan"
                                        class="kolom-textarea"
                                        maxlength="<?= MAX_PANJANG_CATATAN ?>"
                                        placeholder="Misal: warna pita senada atau jam pengambilan..."
                                    ><?= htmlspecialchars((string) $isian['catatan'], ENT_QUOTES, 'UTF-8') ?></textarea>
                                    <span class="bantuan-input">Maksimal <?= MAX_PANJANG_CATATAN ?> karakter.</span>
                                </div>
                            </section>

                            <!-- Bagian 2: Data Pemesan, Pengiriman & Jadwal (KF-03 & KF-06) -->
                            <section class="kartu" aria-label="Data Pemesan dan Pengiriman">
                                <h2 class="judul-bagian-form">2. Data Pemesan, Penerima &amp; Jadwal</h2>

                                <div class="grup-input">
                                    <label class="label-input" for="nama_pemesan">Nama Pemesan</label>
                                    <input
                                        type="text"
                                        id="nama_pemesan"
                                        name="nama_pemesan"
                                        class="kolom-input"
                                        maxlength="<?= MAX_PANJANG_NAMA ?>"
                                        value="<?= htmlspecialchars((string) $isian['nama_pemesan'], ENT_QUOTES, 'UTF-8') ?>"
                                        required
                                    >
                                </div>

                                <div class="grup-input">
                                    <label class="label-input" for="no_hp">Nomor HP / WhatsApp</label>
                                    <input
                                        type="tel"
                                        id="no_hp"
                                        name="no_hp"
                                        class="kolom-input"
                                        maxlength="<?= MAX_PANJANG_NO_HP ?>"
                                        placeholder="Contoh: 0812-3456-7890"
                                        value="<?= htmlspecialchars((string) $isian['no_hp'], ENT_QUOTES, 'UTF-8') ?>"
                                        required
                                    >
                                    <span class="bantuan-input">4 digit terakhir nomor HP ini dipakai untuk mengecek status pesanan.</span>
                                </div>

                                <div class="grup-input">
                                    <label class="label-input" for="nama_penerima">Nama Penerima</label>
                                    <input
                                        type="text"
                                        id="nama_penerima"
                                        name="nama_penerima"
                                        class="kolom-input"
                                        maxlength="<?= MAX_PANJANG_NAMA ?>"
                                        value="<?= htmlspecialchars((string) $isian['nama_penerima'], ENT_QUOTES, 'UTF-8') ?>"
                                        required
                                    >
                                </div>

                                <div class="grup-input">
                                    <span class="label-input">Metode Pengambilan / Pengiriman</span>
                                    <div class="opsi-baris">
                                        <label class="opsi-pilihan-radio">
                                            <input
                                                type="radio"
                                                name="metode"
                                                value="ambil"
                                                <?= $isian['metode'] === 'ambil' ? 'checked' : '' ?>
                                            >
                                            <span>Ambil di toko</span>
                                        </label>
                                        <label class="opsi-pilihan-radio">
                                            <input
                                                type="radio"
                                                name="metode"
                                                value="kirim"
                                                <?= $isian['metode'] === 'kirim' ? 'checked' : '' ?>
                                            >
                                            <span>Kirim ke alamat</span>
                                        </label>
                                    </div>
                                </div>

                                <div class="grup-input <?= $isian['metode'] === 'kirim' ? '' : 'tersembunyi' ?>" id="blokAlamat">
                                    <label class="label-input" for="alamat">Alamat Pengiriman Lengkap</label>
                                    <textarea
                                        id="alamat"
                                        name="alamat"
                                        class="kolom-textarea"
                                        placeholder="Tulis alamat lengkap beserta patokan..."
                                    ><?= htmlspecialchars((string) $isian['alamat'], ENT_QUOTES, 'UTF-8') ?></textarea>
                                </div>

                                <div class="grup-input">
                                    <label class="label-input" for="tanggal_pengerjaan">Tanggal Pengerjaan / Ambil / Kirim</label>
                                    <input
                                        type="date"
                                        id="tanggal_pengerjaan"
                                        name="tanggal_pengerjaan"
                                        class="kolom-input"
                                        min="<?= htmlspecialchars($tanggal_min, ENT_QUOTES, 'UTF-8') ?>"
                                        value="<?= htmlspecialchars((string) $isian['tanggal_pengerjaan'], ENT_QUOTES, 'UTF-8') ?>"
                                        required
                                    >
                                    <span class="bantuan-input">
                                        Pemesanan minimal H-<?= (int) $lead_time_hari ?> (paling cepat <?= htmlspecialchars(format_tanggal_pesan_id($tanggal_min), ENT_QUOTES, 'UTF-8') ?>). Kuota maksimal <?= (int) $kuota_harian ?> pesanan per hari.
                                    </span>
                                </div>
                            </section>
                        </div>

                        <!-- Kolom Kanan: Pratinjau Estimasi Harga Langsung -->
                        <aside class="kartu panel-ringkasan" aria-label="Ringkasan Estimasi Harga">
                            <h2 class="judul-bagian-form">Ringkasan Estimasi Harga</h2>

                            <div class="baris-ringkasan">
                                <span>Harga Dasar Produk</span>
                                <strong id="ringkasHargaDasar">Rp 0</strong>
                            </div>
                            <div class="baris-ringkasan">
                                <span>Subtotal Komponen</span>
                                <strong id="ringkasKomponen">Rp 0</strong>
                            </div>
                            <div class="baris-ringkasan" id="barisRingkasUang">
                                <span>Nominal Uang Buket</span>
                                <strong id="ringkasNominalUang">Rp 0</strong>
                            </div>
                            <div class="baris-ringkasan">
                                <span>Biaya Kemasan</span>
                                <strong id="ringkasKemasan"><?= htmlspecialchars(format_rupiah_pesan($biaya_kemasan), ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                            <div class="baris-ringkasan total-utama">
                                <span>Estimasi Total</span>
                                <span id="ringkasTotal">Rp 0</span>
                            </div>

                            <div class="kotak-dp-ringkasan">
                                <div>Estimasi DP (<?= (int) $persen_dp ?>%): <strong id="ringkasDp">Rp 0</strong></div>
                                <div class="bantuan-input" style="margin-top: 4px;">
                                    Batas bayar DP <?= (int) $batas_bayar_jam ?> jam setelah pesanan dibuat. Harga resmi dihitung ulang oleh server.
                                </div>
                            </div>

                            <button type="submit" class="tombol tombol-utama tombol-penuh">
                                Kirim Pesanan
                            </button>
                        </aside>
                    </div>
                </form>

                <script>
                (function () {
                    var biayaKemasan = <?= (int) $biaya_kemasan ?>;
                    var persenDp = <?= (int) $persen_dp ?>;

                    var radioProduk = document.querySelectorAll('input[name="id_produk"]');
                    var blokNominal = document.getElementById('blokNominalUang');
                    var inputNominal = document.getElementById('nominal_uang');
                    var radioMetode = document.querySelectorAll('input[name="metode"]');
                    var blokAlamat = document.getElementById('blokAlamat');
                    var inputAlamat = document.getElementById('alamat');

                    var elDasar = document.getElementById('ringkasHargaDasar');
                    var elKomp = document.getElementById('ringkasKomponen');
                    var elBarisUang = document.getElementById('barisRingkasUang');
                    var elUang = document.getElementById('ringkasNominalUang');
                    var elTotal = document.getElementById('ringkasTotal');
                    var elDp = document.getElementById('ringkasDp');

                    function formatRp(angka) {
                        return 'Rp ' + Math.max(0, Math.round(angka)).toLocaleString('id-ID');
                    }

                    function perbaruiTampilanMetode() {
                        var metode = 'ambil';
                        radioMetode.forEach(function (r) {
                            if (r.checked) {
                                metode = r.value;
                            }
                        });
                        if (metode === 'kirim') {
                            blokAlamat.classList.remove('tersembunyi');
                            inputAlamat.required = true;
                        } else {
                            blokAlamat.classList.add('tersembunyi');
                            inputAlamat.required = false;
                        }
                    }

                    function hitungEstimasi() {
                        var hargaDasar = 0;
                        var jenisProduk = 'bunga';

                        radioProduk.forEach(function (r) {
                            if (r.checked) {
                                hargaDasar = parseInt(r.getAttribute('data-harga') || '0', 10);
                                jenisProduk = r.getAttribute('data-jenis') || 'bunga';
                            }
                        });

                        if (jenisProduk === 'uang') {
                            blokNominal.classList.remove('tersembunyi');
                            elBarisUang.classList.remove('tersembunyi');
                            inputNominal.required = true;
                        } else {
                            blokNominal.classList.add('tersembunyi');
                            elBarisUang.classList.add('tersembunyi');
                            inputNominal.required = false;
                            inputNominal.value = '';
                        }

                        var subtotalKomponen = 0;
                        document.querySelectorAll('.input-komponen-bunga').forEach(function (el) {
                            var jml = parseInt(el.value || '0', 10);
                            var hrg = parseInt(el.getAttribute('data-harga') || '0', 10);
                            if (jml > 0) {
                                subtotalKomponen += jml * hrg;
                            }
                        });
                        document.querySelectorAll('.input-komponen-hiasan:checked').forEach(function (el) {
                            subtotalKomponen += parseInt(el.getAttribute('data-harga') || '0', 10);
                        });
                        document.querySelectorAll('.input-komponen-ukuran:checked, .input-komponen-pembungkus:checked').forEach(function (el) {
                            subtotalKomponen += parseInt(el.getAttribute('data-harga') || '0', 10);
                        });

                        var nominalUang = 0;
                        if (jenisProduk === 'uang') {
                            nominalUang = parseInt(inputNominal.value || '0', 10);
                            if (isNaN(nominalUang) || nominalUang < 0) {
                                nominalUang = 0;
                            }
                        }

                        var total = hargaDasar + subtotalKomponen + nominalUang + biayaKemasan;
                        var dp = Math.round((total * persenDp) / 100);

                        elDasar.textContent = formatRp(hargaDasar);
                        elKomp.textContent = formatRp(subtotalKomponen);
                        elUang.textContent = formatRp(nominalUang);
                        elTotal.textContent = formatRp(total);
                        elDp.textContent = formatRp(dp);

                        // Sorot kartu pilihan aktif & baris bunga terisi (fallback selain :has())
                        document.querySelectorAll('.pilihan-kartu, .opsi-pilihan-radio').forEach(function (label) {
                            var inp = label.querySelector('input');
                            if (inp) {
                                label.classList.toggle('terpilih', !!inp.checked);
                            }
                        });
                        document.querySelectorAll('.baris-bunga').forEach(function (baris) {
                            var inp = baris.querySelector('.input-komponen-bunga');
                            var jml = inp ? parseInt(inp.value || '0', 10) : 0;
                            baris.classList.toggle('terisi', jml > 0);
                        });
                    }

                    radioProduk.forEach(function (r) {
                        r.addEventListener('change', hitungEstimasi);
                    });
                    if (inputNominal) {
                        inputNominal.addEventListener('input', hitungEstimasi);
                    }
                    document.querySelectorAll('.input-komponen-bunga').forEach(function (el) {
                        el.addEventListener('input', hitungEstimasi);
                    });
                    document.querySelectorAll('.input-komponen-hiasan, .input-komponen-ukuran, .input-komponen-pembungkus').forEach(function (el) {
                        el.addEventListener('change', hitungEstimasi);
                    });
                    radioMetode.forEach(function (r) {
                        r.addEventListener('change', perbaruiTampilanMetode);
                    });

                    var formPesan = document.getElementById('formPesanBuket');
                    if (formPesan) {
                        formPesan.addEventListener('submit', function () {
                            var btn = formPesan.querySelector('button[type="submit"]');
                            if (btn) {
                                btn.disabled = true;
                                btn.textContent = 'Mengirim...';
                            }
                        });
                    }

                    perbaruiTampilanMetode();
                    hitungEstimasi();
                })();
                </script>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer_publik.php'; ?>
