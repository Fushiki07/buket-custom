<?php
/**
 * Skrip Uji CLI untuk KF-11 (Konfirmasi DP) & KF-12 (Pembaruan Status Pesanan)
 *
 * Cara menjalankan:
 *   php database/uji_admin_pesanan.php
 *
 * MEKANISME AMAN:
 *   - Seluruh tanggal uji dihitung relatif terhadap tanggal hari ini
 *     (Asia/Jakarta), tanpa tanggal tetap.
 *   - Pesanan uji dibuat lewat simpan_pesanan() pada tanggal yang tersebar
 *     agar tidak membentur kuota harian.
 *   - Seluruh data uji dibersihkan di blok finally menggunakan DELETE yang
 *     dibatasi HANYA pada id_pesanan yang dibuat skrip ini sendiri.
 *   - Memeriksa jumlah baris tabel `pesanan` sebelum dan sesudah uji agar tetap sama.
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
require_once $root . '/includes/fungsi_admin_pesanan.php';

// ============================================================================
// KONSTANTA WAKTU (semua relatif terhadap hari ini di Asia/Jakarta)
// ============================================================================
$tz       = new DateTimeZone('Asia/Jakarta');
$sekarang = new DateTime('now', $tz);
$sekarang->setTime(0, 0, 0);

$HARI_INI = $sekarang->format('Y-m-d');

// ============================================================================
// PENCATAT HASIL & PEMBANTU UJI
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

function buat_pesanan_uji(PDO $pdo, DateTime $dasar, int $offset_hari, array &$daftar_id): int
{
    $tgl = (clone $dasar)->modify("+{$offset_hari} days")->format('Y-m-d');
    $hasil = simpan_pesanan($pdo, [
        'id_produk'          => 1,
        'komponen'           => [
            ['id_komponen' => 3, 'jumlah' => 1],
        ],
        'nominal_uang'       => 0,
        'nama_pemesan'       => 'Pemesan Uji Admin',
        'no_hp'              => '081200001234',
        'nama_penerima'      => 'Penerima Uji Admin',
        'metode'             => 'ambil',
        'alamat'             => null,
        'tanggal_pengerjaan' => $tgl,
        'kartu_ucapan'       => null,
        'catatan'            => null,
    ]);
    $id = (int) $hasil['id_pesanan'];
    $daftar_id[] = $id;
    return $id;
}

function ambil_status_db(PDO $pdo, int $id_pesanan): ?array
{
    $stmt = $pdo->prepare('SELECT status, dp_terverifikasi FROM pesanan WHERE id_pesanan = ?');
    $stmt->execute([$id_pesanan]);
    $baris = $stmt->fetch();
    return $baris === false ? null : $baris;
}

function uji_harus_galat(callable $aksi): array
{
    try {
        $aksi();
        return [false, 'Tidak melempar GalatAdminPesanan'];
    } catch (GalatAdminPesanan $e) {
        return [true, $e->getMessage()];
    }
}

// ============================================================================
// PEMERIKSAAN PRASYARAT
// ============================================================================
echo "========================================================\n";
echo "  UJI KF-11 & KF-12: Konfirmasi DP & Ubah Status Admin\n";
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

$jumlah_awal = (int) $pdo->query('SELECT COUNT(*) FROM pesanan')->fetchColumn();
$daftar_id_dibuat = [];

try {
    // ========================================================================
    // GRUP 1: Konfirmasi DP (KF-11)
    // ========================================================================
    echo "[Grup 1] Konfirmasi DP (konfirmasi_dp)\n";

    $id_dp = buat_pesanan_uji($pdo, $sekarang, 6, $daftar_id_dibuat);
    $res_dp = konfirmasi_dp($pdo, $id_dp, 1);
    $db_dp  = ambil_status_db($pdo, $id_dp);

    catat(
        'K1-01',
        'Konfirmasi DP berhasil pada pesanan menunggu_pembayaran',
        $res_dp['status_baru'] === 'dikonfirmasi'
            && $res_dp['dp_terverifikasi'] === 1
            && $db_dp !== null
            && $db_dp['status'] === 'dikonfirmasi'
            && (int) $db_dp['dp_terverifikasi'] === 1
    );

    [$ditolak_ganda, $pesan_ganda] = uji_harus_galat(
        fn () => konfirmasi_dp($pdo, $id_dp, 1)
    );
    catat(
        'K1-02',
        'Konfirmasi DP ditolak jika dilakukan dua kali pada pesanan yang sama',
        $ditolak_ganda,
        $pesan_ganda
    );

    // Pesanan dibatalkan -> konfirmasi DP harus ditolak
    $id_batal = buat_pesanan_uji($pdo, $sekarang, 6, $daftar_id_dibuat);
    ubah_status_pesanan($pdo, $id_batal, 'dibatalkan');
    [$ditolak_batal, $pesan_batal] = uji_harus_galat(
        fn () => konfirmasi_dp($pdo, $id_batal, 1)
    );
    catat(
        'K1-03',
        'Konfirmasi DP ditolak pada pesanan berstatus dibatalkan',
        $ditolak_batal,
        $pesan_batal
    );

    // Pesanan kedaluwarsa -> konfirmasi DP harus ditolak
    $id_kedaluwarsa = buat_pesanan_uji($pdo, $sekarang, 6, $daftar_id_dibuat);
    ubah_status_pesanan($pdo, $id_kedaluwarsa, 'kedaluwarsa');
    [$ditolak_kedaluwarsa, $pesan_kedaluwarsa] = uji_harus_galat(
        fn () => konfirmasi_dp($pdo, $id_kedaluwarsa, 1)
    );
    catat(
        'K1-04',
        'Konfirmasi DP ditolak pada pesanan berstatus kedaluwarsa',
        $ditolak_kedaluwarsa,
        $pesan_kedaluwarsa
    );

    // ========================================================================
    // GRUP 2: Alur Normal & Penolakan Transisi Tidak Sah (KF-12)
    // ========================================================================
    echo "\n[Grup 2] Alur status AB-07 & penolakan lompat/mundur\n";

    // Uji langsung ubah ke 'dikonfirmasi' pada pesanan menunggu_pembayaran -> harus ditolak
    $id_alur = buat_pesanan_uji($pdo, $sekarang, 7, $daftar_id_dibuat);
    [$ditolak_ke_konfirmasi, $pesan_ke_konfirmasi] = uji_harus_galat(
        fn () => ubah_status_pesanan($pdo, $id_alur, 'dikonfirmasi')
    );
    catat(
        'K2-01',
        "Mengubah ke 'dikonfirmasi' lewat ubah_status_pesanan ditolak (wajib konfirmasi_dp)",
        $ditolak_ke_konfirmasi && str_contains($pesan_ke_konfirmasi, 'konfirmasi_dp'),
        $pesan_ke_konfirmasi
    );

    // Konfirmasi DP dulu agar masuk 'dikonfirmasi'
    konfirmasi_dp($pdo, $id_alur, 1);

    // Lompat status dari 'dikonfirmasi' -> 'siap' dan 'dikonfirmasi' -> 'selesai' ditolak
    [$lompat_siap, $pesan_lompat_siap] = uji_harus_galat(
        fn () => ubah_status_pesanan($pdo, $id_alur, 'siap')
    );
    [$lompat_selesai, $pesan_lompat_selesai] = uji_harus_galat(
        fn () => ubah_status_pesanan($pdo, $id_alur, 'selesai')
    );
    catat(
        'K2-02',
        "Lompat status dari 'dikonfirmasi' ke 'siap' atau 'selesai' ditolak",
        $lompat_siap && $lompat_selesai
    );

    // Tahap normal: dikonfirmasi -> diproses
    $t1 = ubah_status_pesanan($pdo, $id_alur, 'diproses');
    // Mundur: diproses -> dikonfirmasi ditolak
    [$mundur_konf, $pesan_mundur] = uji_harus_galat(
        fn () => ubah_status_pesanan($pdo, $id_alur, 'dikonfirmasi')
    );
    catat(
        'K2-03',
        "Mundur status dari 'diproses' ke 'dikonfirmasi' ditolak",
        $mundur_konf,
        $pesan_mundur
    );

    // Lanjut tahap normal: diproses -> siap -> selesai
    $t2 = ubah_status_pesanan($pdo, $id_alur, 'siap');
    $t3 = ubah_status_pesanan($pdo, $id_alur, 'selesai');
    $db_alur = ambil_status_db($pdo, $id_alur);
    catat(
        'K2-04',
        'Alur normal bertahap lulus: dikonfirmasi -> diproses -> siap -> selesai',
        $t1['status_baru'] === 'diproses'
            && $t2['status_baru'] === 'siap'
            && $t3['status_baru'] === 'selesai'
            && $db_alur !== null
            && $db_alur['status'] === 'selesai'
    );

    // ========================================================================
    // GRUP 3: Pembatalan dari Semua Status Aktif
    // ========================================================================
    echo "\n[Grup 3] Pembatalan dari status aktif\n";

    // 1) dari menunggu_pembayaran
    $id_b1 = buat_pesanan_uji($pdo, $sekarang, 8, $daftar_id_dibuat);
    $r_b1  = ubah_status_pesanan($pdo, $id_b1, 'dibatalkan');

    // 2) dari dikonfirmasi
    $id_b2 = buat_pesanan_uji($pdo, $sekarang, 8, $daftar_id_dibuat);
    konfirmasi_dp($pdo, $id_b2, 1);
    $r_b2 = ubah_status_pesanan($pdo, $id_b2, 'dibatalkan');

    // 3) dari diproses
    $id_b3 = buat_pesanan_uji($pdo, $sekarang, 8, $daftar_id_dibuat);
    konfirmasi_dp($pdo, $id_b3, 1);
    ubah_status_pesanan($pdo, $id_b3, 'diproses');
    $r_b3 = ubah_status_pesanan($pdo, $id_b3, 'dibatalkan');

    // 4) dari siap
    $id_b4 = buat_pesanan_uji($pdo, $sekarang, 9, $daftar_id_dibuat);
    konfirmasi_dp($pdo, $id_b4, 1);
    ubah_status_pesanan($pdo, $id_b4, 'diproses');
    ubah_status_pesanan($pdo, $id_b4, 'siap');
    $r_b4 = ubah_status_pesanan($pdo, $id_b4, 'dibatalkan');

    catat(
        'K3-01',
        'Pembatalan berhasil dari menunggu_pembayaran, dikonfirmasi, diproses, dan siap',
        $r_b1['status_baru'] === 'dibatalkan'
            && $r_b2['status_baru'] === 'dibatalkan'
            && $r_b3['status_baru'] === 'dibatalkan'
            && $r_b4['status_baru'] === 'dibatalkan'
    );

    // ========================================================================
    // GRUP 4: Status Final & ID Tidak Ditemukan
    // ========================================================================
    echo "\n[Grup 4] Status final & ID tidak ditemukan\n";

    $final_semua_ditolak = true;
    foreach ([$id_alur, $id_batal, $id_kedaluwarsa] as $id_final) {
        foreach (STATUS_PESANAN_VALID as $tujuan) {
            [$ditolak] = uji_harus_galat(
                fn () => ubah_status_pesanan($pdo, $id_final, $tujuan)
            );
            if (!$ditolak) {
                $final_semua_ditolak = false;
            }
        }
    }
    catat(
        'K4-01',
        "Status final ('selesai', 'dibatalkan', 'kedaluwarsa') menolak semua perubahan status",
        $final_semua_ditolak
    );

    [$hilang_dp, $pesan_hilang_dp] = uji_harus_galat(
        fn () => konfirmasi_dp($pdo, 999999999, 1)
    );
    [$hilang_status, $pesan_hilang_status] = uji_harus_galat(
        fn () => ubah_status_pesanan($pdo, 999999999, 'diproses')
    );
    catat(
        'K4-02',
        'ID pesanan tidak ditemukan ditolak dengan pesan aman pada konfirmasi_dp dan ubah_status_pesanan',
        $hilang_dp && $hilang_status
            && $pesan_hilang_dp === 'Pesanan tidak ditemukan.'
            && $pesan_hilang_status === 'Pesanan tidak ditemukan.',
        $pesan_hilang_dp
    );
} finally {
    // Bersihkan HANYA baris pesanan yang dibuat oleh skrip uji ini
    if (!empty($daftar_id_dibuat)) {
        $stmt_hapus = $pdo->prepare('DELETE FROM pesanan WHERE id_pesanan = ?');
        foreach ($daftar_id_dibuat as $id_hapus) {
            $stmt_hapus->execute([$id_hapus]);
        }
    }
}

$jumlah_akhir = (int) $pdo->query('SELECT COUNT(*) FROM pesanan')->fetchColumn();
catat(
    'K5-01',
    'Jumlah baris tabel pesanan sebelum dan sesudah uji tetap sama',
    $jumlah_awal === $jumlah_akhir,
    "Sebelum: {$jumlah_awal}, Sesudah: {$jumlah_akhir}"
);

echo "\n========================================================\n";
echo "  RINGKASAN: {$lulus} lulus, {$gagal} gagal\n";
echo "========================================================\n";

exit($gagal > 0 ? 1 : 0);
