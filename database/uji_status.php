<?php
/**
 * Skrip Uji CLI untuk KF-08 (Cek Status Pesanan)
 *
 * Cara menjalankan:
 *   php database/uji_status.php
 *
 * MEKANISME AMAN:
 *   - Seluruh tanggal uji dihitung relatif terhadap tanggal hari ini
 *     (Asia/Jakarta), tanpa tanggal tetap.
 *   - Membuat pesanan uji melalui simpan_pesanan(), lalu membersihkannya di
 *     blok finally menggunakan DELETE yang dibatasi HANYA pada id_pesanan
 *     yang dibuat oleh skrip ini sendiri.
 *   - TIDAK ADA DROP atau TRUNCATE.
 *
 * PRASYARAT:
 *   - Produk id=1 (bunga, aktif) dan komponen id=3 (pita satin, aktif).
 *   - Tabel pengaturan lengkap (kuota_harian, lead_time_hari, persen_dp,
 *     batas_bayar_jam, biaya_kemasan).
 */

declare(strict_types=1);
error_reporting(E_ALL);
ini_set('display_errors', '1');

if (PHP_SAPI !== 'cli') {
    die("Skrip ini hanya boleh dijalankan dari command line (CLI).\n");
}

$root = dirname(__DIR__);
require_once $root . '/config/koneksi.php';
require_once $root . '/includes/fungsi_pesanan.php';
require_once $root . '/includes/fungsi_status.php';

// ============================================================================
// KONSTANTA WAKTU (semua relatif terhadap hari ini di Asia/Jakarta)
// ============================================================================
$tz       = new DateTimeZone('Asia/Jakarta');
$sekarang = new DateTime('now', $tz);
$sekarang->setTime(0, 0, 0);

$HARI_INI        = $sekarang->format('Y-m-d');
$TGL_PESAN_UJI   = (clone $sekarang)->modify('+5 days')->format('Y-m-d');
$BAGIAN_TGL_UJI  = (clone $sekarang)->modify('+5 days')->format('Ymd');
$BAGIAN_TGL_LAIN = (clone $sekarang)->modify('+60 days')->format('Ymd');

// ============================================================================
// PENCATAT HASIL & PEMBERSIHAN BERBASIS ID
// ============================================================================
$lulus = 0;
$gagal = 0;

function catat(string $id, string $judul, bool $ok, string $detail = ''): void
{
    global $lulus, $gagal;
    $ok ? $lulus++ : $gagal++;
    $lambang = $ok ? '[LULUS]' : '[GAGAL]';
    $baris   = "  {$lambang} {$id} — {$judul}";
    if ($detail !== '') {
        $baris .= "\n         → {$detail}";
    }
    echo $baris . "\n";
}

// ============================================================================
// PEMERIKSAAN PRASYARAT
// ============================================================================
echo "========================================================\n";
echo "  UJI KF-08: Cek Status Pesanan\n";
echo "  Hari ini (Asia/Jakarta): {$HARI_INI}\n";
echo "========================================================\n\n";

$stmt_prod = $pdo->prepare('SELECT id_produk FROM produk WHERE id_produk = 1 AND aktif = 1');
$stmt_prod->execute();
if (!$stmt_prod->fetch()) {
    echo "PRASYARAT TIDAK TERPENUHI: Produk id=1 (aktif) tidak ditemukan.\n";
    exit(1);
}

$stmt_komp = $pdo->prepare('SELECT id_komponen FROM komponen WHERE id_komponen = 3 AND aktif = 1');
$stmt_komp->execute();
if (!$stmt_komp->fetch()) {
    echo "PRASYARAT TIDAK TERPENUHI: Komponen id=3 (aktif) tidak ditemukan.\n";
    exit(1);
}

$daftar_id_dibuat = [];

try {
    // ========================================================================
    // GRUP 1: Normalisasi Nomor Pesanan
    // ========================================================================
    echo "[Grup 1] Normalisasi nomor pesanan (normalisasi_nomor)\n";

    $contoh_baku  = "BKT-{$BAGIAN_TGL_UJI}-1234";
    $contoh_kecil = "bkt-{$BAGIAN_TGL_UJI}-1234";
    $contoh_spasi = "  bkt - {$BAGIAN_TGL_UJI} - 1234 \t";

    catat(
        'U1-01',
        'Huruf kecil dinormalisasi ke huruf besar',
        normalisasi_nomor($contoh_kecil) === $contoh_baku
    );
    catat(
        'U1-02',
        'Spasi di awal/tengah/akhir dibuang dan dinormalisasi',
        normalisasi_nomor($contoh_spasi) === $contoh_baku
    );
    catat(
        'U1-03',
        'Format salah ditolak (mengembalikan null)',
        normalisasi_nomor("BKT-2026-1234") === null
            && normalisasi_nomor("XYZ-{$BAGIAN_TGL_UJI}-1234") === null
            && normalisasi_nomor("BKT-{$BAGIAN_TGL_UJI}-123") === null
            && normalisasi_nomor('') === null
    );
    catat(
        'U1-04',
        'Percobaan injeksi SQL ditolak pada normalisasi',
        normalisasi_nomor("' OR 1=1 --") === null
    );

    // ========================================================================
    // GRUP 2: Persiapan Pesanan Uji via simpan_pesanan()
    // ========================================================================
    echo "\n[Grup 2] Cek status pesanan dengan nomor dan 4 digit HP\n";

    $pesanan_uji = simpan_pesanan($pdo, [
        'id_produk'          => 1,
        'komponen'           => [
            ['id_komponen' => 3, 'jumlah' => 2],
        ],
        'nominal_uang'       => 0,
        'nama_pemesan'       => 'Pemesan Uji Status',
        'no_hp'              => '0812-3456-7890', // 4 digit terakhir: 7890
        'nama_penerima'      => 'Penerima Rahasia',
        'metode'             => 'kirim',
        'alamat'             => 'Jl. Rahasia Uji No. 99',
        'tanggal_pengerjaan' => $TGL_PESAN_UJI,
        'kartu_ucapan'       => 'Pesan pribadi rahasia',
        'catatan'            => 'Catatan internal',
    ]);
    $id_uji    = (int) $pesanan_uji['id_pesanan'];
    $nomor_uji = (string) $pesanan_uji['nomor_pesanan'];
    $daftar_id_dibuat[] = $id_uji;

    $hasil_benar = cek_status_pesanan($pdo, $nomor_uji, '7890');
    catat(
        'U2-01',
        'Kasus benar (nomor valid + 4 digit HP cocok) ditemukan',
        ($hasil_benar['ditemukan'] ?? false) === true
            && ($hasil_benar['pesanan']['nomor_pesanan'] ?? '') === $nomor_uji
            && ($hasil_benar['pesanan']['status']['kode'] ?? '') === 'menunggu_pembayaran'
            && ($hasil_benar['pesanan']['status']['label'] ?? '') === 'Menunggu Pembayaran DP'
            && ($hasil_benar['pesanan']['metode'] ?? '') === 'kirim'
            && ($hasil_benar['pesanan']['tanggal_pengerjaan'] ?? '') === $TGL_PESAN_UJI
            && ($hasil_benar['pesanan']['dp_terverifikasi'] ?? true) === false
            && count($hasil_benar['pesanan']['ringkasan_komponen'] ?? []) === 1
            && ($hasil_benar['pesanan']['ringkasan_komponen'][0]['jumlah'] ?? 0) === 2
    );

    $nomor_kecil_spasi = '  ' . strtolower($nomor_uji) . '  ';
    $hasil_normalisasi = cek_status_pesanan($pdo, $nomor_kecil_spasi, '7890');
    catat(
        'U2-02',
        'Input nomor huruf kecil + spasi dinormalisasi dan tetap ditemukan',
        ($hasil_normalisasi['ditemukan'] ?? false) === true
            && ($hasil_normalisasi['pesanan']['nomor_pesanan'] ?? '') === $nomor_uji
    );

    // ========================================================================
    // GRUP 3: Kasus Penolakan & Kerahasiaan Hasil Gagal (KNF-02)
    // ========================================================================
    echo "\n[Grup 3] Penolakan seragam & perlindungan data sensitif (KNF-02)\n";

    $hasil_hp_salah     = cek_status_pesanan($pdo, $nomor_uji, '0000');
    $hasil_tidak_ada    = cek_status_pesanan($pdo, "BKT-{$BAGIAN_TGL_LAIN}-9999", '7890');
    $hasil_format_salah = cek_status_pesanan($pdo, 'FORMAT-SALAH', '7890');
    $hasil_sqli         = cek_status_pesanan($pdo, "' OR 1=1 --", '7890');
    $hasil_hp_bukan_4   = cek_status_pesanan($pdo, $nomor_uji, '789');

    catat(
        'U3-01',
        '4 digit HP salah ditolak',
        ($hasil_hp_salah['ditemukan'] ?? true) === false
    );
    catat(
        'U3-02',
        'Nomor pesanan tidak ada ditolak',
        ($hasil_tidak_ada['ditemukan'] ?? true) === false
    );
    catat(
        'U3-03',
        'Format nomor salah ditolak',
        ($hasil_format_salah['ditemukan'] ?? true) === false
    );
    catat(
        'U3-04',
        "Percobaan injeksi SQL (' OR 1=1 --) ditolak tanpa galat SQL",
        ($hasil_sqli['ditemukan'] ?? true) === false
    );
    catat(
        'U3-05',
        'Hasil gagal IDENTIK untuk HP salah, nomor tidak ada, format salah, SQLi, dan HP bukan 4 digit',
        $hasil_hp_salah === $hasil_tidak_ada
            && $hasil_tidak_ada === $hasil_format_salah
            && $hasil_format_salah === $hasil_sqli
            && $hasil_sqli === $hasil_hp_bukan_4
    );

    // Periksa kunci array yang dikembalikan agar tidak ada data sensitif bocor
    $kunci_diizinkan = [
        'nomor_pesanan',
        'status',
        'tanggal_pengerjaan',
        'metode',
        'total_harga',
        'jumlah_dp',
        'batas_bayar',
        'dp_terverifikasi',
        'ringkasan_komponen',
    ];
    $kunci_aktual = array_keys($hasil_benar['pesanan']);
    sort($kunci_diizinkan);
    sort($kunci_aktual);

    $kunci_sensitif = ['alamat', 'no_hp', 'nama_pemesan', 'nama_penerima', 'kartu_ucapan', 'catatan', 'id_pesanan'];
    $ada_sensitif = false;
    foreach ($kunci_sensitif as $k) {
        if (array_key_exists($k, $hasil_benar['pesanan'])) {
            $ada_sensitif = true;
        }
    }
    $komponen_ok = isset($hasil_benar['pesanan']['ringkasan_komponen'][0])
        && array_keys($hasil_benar['pesanan']['ringkasan_komponen'][0]) === ['nama', 'jumlah'];

    catat(
        'U3-06',
        'Data sensitif (alamat, no_hp, nama penerima, kartu_ucapan) TIDAK ada di hasil',
        !$ada_sensitif && $kunci_aktual === $kunci_diizinkan && $komponen_ok,
        'Kunci aktual: ' . implode(', ', $kunci_aktual)
    );

    // ========================================================================
    // GRUP 4: Ketujuh Status AB-07 & Pesanan Kedaluwarsa
    // ========================================================================
    echo "\n[Grup 4] Ketujuh status AB-07 & visibilitas pesanan kedaluwarsa\n";

    $tujuh_status = [
        'menunggu_pembayaran' => 'Menunggu Pembayaran DP',
        'dikonfirmasi'        => 'Pesanan Dikonfirmasi',
        'diproses'            => 'Sedang Diproses',
        'siap'                => 'Siap Diambil / Dikirim',
        'selesai'             => 'Selesai',
        'dibatalkan'          => 'Dibatalkan',
        'kedaluwarsa'         => 'Kedaluwarsa (Melewati Batas Bayar)',
    ];

    $stmt_ubah_status = $pdo->prepare('UPDATE pesanan SET status = ? WHERE id_pesanan = ?');
    $semua_status_ok  = true;
    $kedaluwarsa_ok   = false;

    foreach ($tujuh_status as $kode => $label_harapan) {
        $stmt_ubah_status->execute([$kode, $id_uji]);
        $cek = cek_status_pesanan($pdo, $nomor_uji, '7890');

        $cocok = ($cek['ditemukan'] ?? false) === true
            && ($cek['pesanan']['status']['kode'] ?? '') === $kode
            && ($cek['pesanan']['status']['label'] ?? '') === $label_harapan
            && label_status($kode) === $label_harapan;

        if (!$cocok) {
            $semua_status_ok = false;
        }
        if ($kode === 'kedaluwarsa' && $cocok) {
            $kedaluwarsa_ok = true;
        }
    }

    catat('U4-01', 'Ketujuh status AB-07 tampil dengan label Indonesia yang benar', $semua_status_ok);
    catat('U4-02', 'Pesanan berstatus kedaluwarsa tetap dapat dilihat oleh pelanggan', $kedaluwarsa_ok);

    // ========================================================================
    // GRUP 5: Pembatasan Percobaan Per Sesi
    // ========================================================================
    echo "\n[Grup 5] Pembatasan percobaan sederhana per sesi\n";

    $sesi_uji   = [];
    $waktu_awal = 1700000000;

    $awal = cek_batas_percobaan_status($sesi_uji, 5, 300, $waktu_awal);
    catat(
        'U5-01',
        'Awal sesi diizinkan dengan sisa 5 percobaan',
        $awal['diizinkan'] === true && $awal['sisa_percobaan'] === 5 && $awal['tunggu_detik'] === 0
    );

    // Simulasi 5 kali percobaan gagal
    for ($i = 0; $i < 5; $i++) {
        catat_percobaan_status($sesi_uji, false, 300, $waktu_awal + $i);
    }

    $terblokir = cek_batas_percobaan_status($sesi_uji, 5, 300, $waktu_awal + 10);
    catat(
        'U5-02',
        'Setelah 5 kali gagal, sesi ditolak sementara (tunggu_detik > 0)',
        $terblokir['diizinkan'] === false
            && $terblokir['sisa_percobaan'] === 0
            && $terblokir['tunggu_detik'] === 290
    );

    // Setelah melewati jendela 300 detik, otomatis terbuka kembali
    $setelah_lewat = cek_batas_percobaan_status($sesi_uji, 5, 300, $waktu_awal + 301);
    catat(
        'U5-03',
        'Setelah jendela waktu lewat, percobaan diizinkan kembali',
        $setelah_lewat['diizinkan'] === true && $setelah_lewat['sisa_percobaan'] === 5
    );

    // Uji reset saat percobaan berhasil
    catat_percobaan_status($sesi_uji, false, 300, $waktu_awal + 400);
    catat_percobaan_status($sesi_uji, false, 300, $waktu_awal + 401);
    catat_percobaan_status($sesi_uji, true, 300, $waktu_awal + 402);
    $setelah_sukses = cek_batas_percobaan_status($sesi_uji, 5, 300, $waktu_awal + 403);
    catat(
        'U5-04',
        'Pencarian berhasil me-reset penghitung gagal menjadi 5 sisa percobaan',
        $setelah_sukses['diizinkan'] === true && $setelah_sukses['sisa_percobaan'] === 5
    );
} finally {
    // Bersihkan HANYA baris pesanan yang dibuat oleh skrip ini
    if (!empty($daftar_id_dibuat)) {
        $stmt_hapus = $pdo->prepare('DELETE FROM pesanan WHERE id_pesanan = ?');
        foreach ($daftar_id_dibuat as $id_hapus) {
            $stmt_hapus->execute([$id_hapus]);
        }
    }
}

echo "\n========================================================\n";
echo "  RINGKASAN: {$lulus} lulus, {$gagal} gagal\n";
echo "========================================================\n";

exit($gagal > 0 ? 1 : 0);
