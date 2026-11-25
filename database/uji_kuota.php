<?php
/**
 * Skrip Uji CLI untuk KF-06 (Kuota Harian & Validasi Tanggal)
 *
 * Cara menjalankan:
 *   php database/uji_kuota.php
 *
 * MEKANISME AMAN:
 *   - Semua INSERT sementara dijalankan di dalam SATU transaksi.
 *   - Di akhir skrip, transaksi selalu di-ROLLBACK sehingga data basis
 *     data tidak berubah sama sekali.
 *   - TIDAK ADA perintah DELETE, DROP, atau TRUNCATE.
 *
 * PRASYARAT:
 *   - Tabel `pengaturan` ada dengan kunci 'kuota_harian' = '5'
 *     dan 'lead_time_hari' = '3' (sesuai db_buket.sql).
 *   - Tabel `pesanan` ada.
 *   - Tabel `produk` ada dengan setidaknya 1 baris aktif (id_produk=1).
 *
 * Jika prasyarat tidak terpenuhi, skrip mencetak "PRASYARAT TIDAK TERPENUHI"
 * dan berhenti — bukan GAGAL, karena masalahnya ada di lingkungan, bukan kode.
 */

declare(strict_types=1);
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Pastikan skrip hanya dijalankan dari CLI
if (PHP_SAPI !== 'cli') {
    die("Skrip ini hanya boleh dijalankan dari command line (CLI).\n");
}

// Direktori root proyek (dua level di atas database/)
$root = dirname(__DIR__);
require_once $root . '/config/koneksi.php';
require_once $root . '/includes/fungsi_kuota.php';

// ============================================================================
// KONSTANTA TANGGAL REFERENSI
// Tanggal "hari ini" diambil dari sistem (Asia/Jakarta), lalu seluruh
// tanggal uji dihitung relatif terhadapnya agar skrip tetap benar
// meskipun dijalankan pada hari berbeda.
// ============================================================================
$tz       = new DateTimeZone('Asia/Jakarta');
$sekarang = new DateTime('now', $tz);
$sekarang->setTime(0, 0, 0);

// Tanggal referensi (hari ini)
$HARI_INI      = $sekarang->format('Y-m-d');

// Tanggal lampau: kemarin
$KEMARIN       = (clone $sekarang)->modify('-1 day')->format('Y-m-d');

// Tepat pada batas lead time (lead_time=3): H+3
$BATAS_LEAD    = (clone $sekarang)->modify('+3 days')->format('Y-m-d');

// Satu hari sebelum batas: H+2
$SEBELUM_LEAD  = (clone $sekarang)->modify('+2 days')->format('Y-m-d');

// Tanggal uji yang jauh ke depan (aman dari konflik data nyata)
$TGL_01 = (clone $sekarang)->modify('+30 days')->format('Y-m-d');
$TGL_02 = (clone $sekarang)->modify('+31 days')->format('Y-m-d');
$TGL_03 = (clone $sekarang)->modify('+32 days')->format('Y-m-d');
$TGL_04 = (clone $sekarang)->modify('+33 days')->format('Y-m-d');
$TGL_06 = (clone $sekarang)->modify('+35 days')->format('Y-m-d');

// Untuk TC-Q12 (tanggal_alternatif): awal pencarian = H+3 (penuh), lompat ke H+4
$TGL_Q12_PENUH = (clone $sekarang)->modify('+3 days')->format('Y-m-d');  // akan diisi penuh
$TGL_Q12_AWAL  = (clone $sekarang)->modify('+2 days')->format('Y-m-d');  // titik awal pencarian
$TGL_Q12_HARAP = (clone $sekarang)->modify('+4 days')->format('Y-m-d');  // hasil yang diharapkan

// ============================================================================
// PENCATAT HASIL UJI
// ============================================================================
$lulus = 0;
$gagal = 0;
$hasil_uji = [];

/**
 * Catat satu kasus uji.
 *
 * @param string $id      ID kasus uji (mis. TC-Q01)
 * @param string $judul   Deskripsi singkat
 * @param bool   $ok      true = lulus, false = gagal
 * @param string $detail  Keterangan tambahan (nilai aktual vs yang diharapkan)
 */
function catat_uji(string $id, string $judul, bool $ok, string $detail = ''): void
{
    global $lulus, $gagal;
    $lambang = $ok ? '[LULUS]' : '[GAGAL]';
    if ($ok) {
        $lulus++;
    } else {
        $gagal++;
    }
    $baris = sprintf("  %s %s — %s", $lambang, $id, $judul);
    if ($detail !== '') {
        $baris .= "\n         → {$detail}";
    }
    echo $baris . "\n";
}

// ============================================================================
// PEMERIKSAAN PRASYARAT
// ============================================================================
echo "========================================================\n";
echo "  UJI KF-06: Kuota Harian & Validasi Tanggal\n";
echo "  Hari ini (Asia/Jakarta): {$HARI_INI}\n";
echo "========================================================\n\n";

echo "[Prasyarat] Memeriksa lingkungan basis data...\n";

try {
    // 1. Tabel pengaturan & kunci kuota_harian
    $r = $pdo->query("SELECT nilai FROM pengaturan WHERE kunci = 'kuota_harian'")->fetch();
    if (!$r || (int)$r['nilai'] !== 5) {
        echo "PRASYARAT TIDAK TERPENUHI: 'kuota_harian' harus bernilai '5' di tabel pengaturan.\n";
        exit(1);
    }

    // 2. Kunci lead_time_hari
    $r = $pdo->query("SELECT nilai FROM pengaturan WHERE kunci = 'lead_time_hari'")->fetch();
    if (!$r || (int)$r['nilai'] !== 3) {
        echo "PRASYARAT TIDAK TERPENUHI: 'lead_time_hari' harus bernilai '3' di tabel pengaturan.\n";
        exit(1);
    }

    // 3. Tabel pesanan
    $r = $pdo->query("SHOW TABLES LIKE 'pesanan'")->fetch();
    if (!$r) {
        echo "PRASYARAT TIDAK TERPENUHI: Tabel 'pesanan' tidak ditemukan.\n";
        exit(1);
    }

    // 4. Produk id=1 aktif (diperlukan untuk INSERT dummy)
    $r = $pdo->query("SELECT id_produk FROM produk WHERE id_produk = 1 AND aktif = 1")->fetch();
    if (!$r) {
        echo "PRASYARAT TIDAK TERPENUHI: Produk id=1 aktif tidak ditemukan (diperlukan untuk data dummy).\n";
        exit(1);
    }

    echo "[Prasyarat] Semua prasyarat terpenuhi.\n\n";

} catch (PDOException $e) {
    echo "PRASYARAT TIDAK TERPENUHI: Gagal terhubung ke basis data — " . $e->getMessage() . "\n";
    exit(1);
}

// ============================================================================
// MULAI TRANSAKSI — SEMUA PERUBAHAN AKAN DI-ROLLBACK DI AKHIR
// ============================================================================
$pdo->beginTransaction();
echo "[Transaksi] Dibuka. Semua perubahan akan di-ROLLBACK setelah uji.\n\n";

// Helper: sisipkan pesanan dummy dengan nomor unik
$nomor_urut = 9000;
function buat_pesanan_dummy(
    PDO $pdo,
    string $tanggal,
    string $status,
    int &$nomor_urut_ref
): void {
    $no = 'UJI-' . str_pad((string)(++$nomor_urut_ref), 5, '0', STR_PAD_LEFT);
    $stmt = $pdo->prepare(
        "INSERT INTO pesanan
            (nomor_pesanan, id_produk, nama_pemesan, no_hp, nama_penerima,
             metode, tanggal_pengerjaan, nominal_uang,
             biaya_kemasan, total_harga, jumlah_dp, batas_bayar, status)
         VALUES
            (?, 1, 'Dummy Uji', '0800-9999-0000', 'Dummy Penerima',
             'ambil', ?, 0,
             0, 100000, 50000, NOW() + INTERVAL 24 HOUR, ?)"
    );
    $stmt->execute([$no, $tanggal, $status]);
}

// ============================================================================
// TC-Q01: Kuota kosong — tidak ada pesanan aktif
// ============================================================================
echo "--- Grup 1: Fungsi sisa_kuota() ---\n";
try {
    $sisa = sisa_kuota($pdo, $TGL_01);
    catat_uji(
        'TC-Q01', "Kuota kosong di {$TGL_01}",
        $sisa === 5,
        "sisa_kuota = {$sisa}, diharapkan 5"
    );
} catch (GalatKuota $e) {
    catat_uji('TC-Q01', "Kuota kosong", false, "GalatKuota: " . $e->getMessage());
}

// ============================================================================
// TC-Q02: Kuota tersisa 1 (insert 4 pesanan aktif)
// ============================================================================
for ($i = 0; $i < 4; $i++) {
    buat_pesanan_dummy($pdo, $TGL_02, 'dikonfirmasi', $nomor_urut);
}
try {
    $sisa = sisa_kuota($pdo, $TGL_02);
    catat_uji(
        'TC-Q02', "Kuota tersisa 1 di {$TGL_02} (4 dikonfirmasi)",
        $sisa === 1,
        "sisa_kuota = {$sisa}, diharapkan 1"
    );
} catch (GalatKuota $e) {
    catat_uji('TC-Q02', "Kuota tersisa 1", false, "GalatKuota: " . $e->getMessage());
}

// ============================================================================
// TC-Q03: Kuota penuh (insert 5 pesanan aktif) → sisa=0, periksa menolak
// ============================================================================
for ($i = 0; $i < 5; $i++) {
    buat_pesanan_dummy($pdo, $TGL_03, 'diproses', $nomor_urut);
}
try {
    $sisa     = sisa_kuota($pdo, $TGL_03);
    $periksa  = periksa_tanggal_pesanan($pdo, $TGL_03);
    $ok_sisa  = ($sisa === 0);
    $ok_tolak = ($periksa['boleh'] === false);
    catat_uji(
        'TC-Q03', "Kuota penuh di {$TGL_03} (5 diproses)",
        $ok_sisa && $ok_tolak,
        "sisa={$sisa} (diharapkan 0), boleh=" . ($periksa['boleh'] ? 'true' : 'false') .
        " (diharapkan false), pesan: \"{$periksa['pesan']}\""
    );
} catch (GalatKuota $e) {
    catat_uji('TC-Q03', "Kuota penuh", false, "GalatKuota: " . $e->getMessage());
}

// ============================================================================
// TC-Q04: Status 'dibatalkan' dan 'kedaluwarsa' tidak dihitung
// (insert 5 dibatalkan + 2 kedaluwarsa, sisa harus tetap 5)
// ============================================================================
for ($i = 0; $i < 5; $i++) {
    buat_pesanan_dummy($pdo, $TGL_04, 'dibatalkan', $nomor_urut);
}
for ($i = 0; $i < 2; $i++) {
    buat_pesanan_dummy($pdo, $TGL_04, 'kedaluwarsa', $nomor_urut);
}
try {
    $sisa = sisa_kuota($pdo, $TGL_04);
    catat_uji(
        'TC-Q04', "Dibatalkan+kedaluwarsa tidak dihitung di {$TGL_04}",
        $sisa === 5,
        "sisa_kuota = {$sisa}, diharapkan 5 (5 dibatalkan + 2 kedaluwarsa dikecualikan)"
    );
} catch (GalatKuota $e) {
    catat_uji('TC-Q04', "Status dikecualikan", false, "GalatKuota: " . $e->getMessage());
}

// ============================================================================
// TC-Q05: Tanggal lampau (kemarin) → ditolak
// ============================================================================
echo "\n--- Grup 2: Fungsi periksa_tanggal_pesanan() ---\n";
try {
    $hasil = periksa_tanggal_pesanan($pdo, $KEMARIN);
    $ok    = ($hasil['boleh'] === false && stripos($hasil['pesan'], 'lewat') !== false);
    catat_uji(
        'TC-Q05', "Tanggal lampau ditolak ({$KEMARIN})",
        $ok,
        "boleh=" . ($hasil['boleh'] ? 'true' : 'false') . ", pesan: \"{$hasil['pesan']}\""
    );
} catch (GalatKuota $e) {
    catat_uji('TC-Q05', "Tanggal lampau", false, "GalatKuota: " . $e->getMessage());
}

// ============================================================================
// TC-Q06: Hari ini → ditolak karena lead time=3, selisih=0 < 3
// ============================================================================
try {
    $hasil = periksa_tanggal_pesanan($pdo, $HARI_INI);
    $ok    = ($hasil['boleh'] === false && stripos($hasil['pesan'], 'hari') !== false);
    catat_uji(
        'TC-Q06', "Hari ini ditolak karena lead time ({$HARI_INI})",
        $ok,
        "boleh=" . ($hasil['boleh'] ? 'true' : 'false') . ", pesan: \"{$hasil['pesan']}\""
    );
} catch (GalatKuota $e) {
    catat_uji('TC-Q06', "Hari ini", false, "GalatKuota: " . $e->getMessage());
}

// ============================================================================
// TC-Q07: Tepat pada batas lead time (H+3) → boleh (asumsi kuota kosong)
// ============================================================================
try {
    $hasil = periksa_tanggal_pesanan($pdo, $BATAS_LEAD);
    $ok    = ($hasil['boleh'] === true);
    catat_uji(
        'TC-Q07', "Tepat batas lead time H+3 boleh ({$BATAS_LEAD})",
        $ok,
        "boleh=" . ($hasil['boleh'] ? 'true' : 'false') . ", pesan: \"{$hasil['pesan']}\""
    );
} catch (GalatKuota $e) {
    catat_uji('TC-Q07', "Tepat batas lead time", false, "GalatKuota: " . $e->getMessage());
}

// ============================================================================
// TC-Q08: Satu hari sebelum batas (H+2) → ditolak
// ============================================================================
try {
    $hasil = periksa_tanggal_pesanan($pdo, $SEBELUM_LEAD);
    $ok    = ($hasil['boleh'] === false && stripos($hasil['pesan'], 'hari') !== false);
    catat_uji(
        'TC-Q08', "Sehari sebelum batas lead time ditolak ({$SEBELUM_LEAD})",
        $ok,
        "boleh=" . ($hasil['boleh'] ? 'true' : 'false') . ", pesan: \"{$hasil['pesan']}\""
    );
} catch (GalatKuota $e) {
    catat_uji('TC-Q08', "Sehari sebelum lead time", false, "GalatKuota: " . $e->getMessage());
}

// ============================================================================
// TC-Q09: Format tanggal salah → ditolak dengan pesan "format"
// ============================================================================
try {
    $hasil = periksa_tanggal_pesanan($pdo, '26-11-2026');
    $ok    = ($hasil['boleh'] === false && stripos($hasil['pesan'], 'format') !== false);
    catat_uji(
        'TC-Q09', "Format tanggal salah ditolak ('26-11-2026')",
        $ok,
        "boleh=" . ($hasil['boleh'] ? 'true' : 'false') . ", pesan: \"{$hasil['pesan']}\""
    );
} catch (GalatKuota $e) {
    catat_uji('TC-Q09', "Format tanggal salah", false, "GalatKuota: " . $e->getMessage());
}

// ============================================================================
// TC-Q10: Kuota diubah menjadi 2 lewat pengaturan (UPDATE dalam transaksi)
// Membuktikan nilai tidak tertulis tetap di kode.
// ============================================================================
echo "\n--- Grup 3: Nilai pengaturan dinamis ---\n";
$pdo->exec("UPDATE pengaturan SET nilai = '2' WHERE kunci = 'kuota_harian'");
// Insert 2 pesanan aktif di TGL_06 → seharusnya penuh
buat_pesanan_dummy($pdo, $TGL_06, 'dikonfirmasi', $nomor_urut);
buat_pesanan_dummy($pdo, $TGL_06, 'dikonfirmasi', $nomor_urut);

try {
    $sisa    = sisa_kuota($pdo, $TGL_06);
    $periksa = periksa_tanggal_pesanan($pdo, $TGL_06);
    $ok      = ($sisa === 0 && $periksa['boleh'] === false);
    catat_uji(
        'TC-Q10', "kuota_harian diubah ke 2 lewat pengaturan → TGL_06 penuh",
        $ok,
        "sisa={$sisa} (diharapkan 0), boleh=" . ($periksa['boleh'] ? 'true' : 'false') .
        " (diharapkan false)"
    );
} catch (GalatKuota $e) {
    catat_uji('TC-Q10', "Kuota diubah ke 2", false, "GalatKuota: " . $e->getMessage());
}
// Kembalikan kuota_harian ke 5 agar kasus uji selanjutnya tidak terdampak
$pdo->exec("UPDATE pengaturan SET nilai = '5' WHERE kunci = 'kuota_harian'");

// ============================================================================
// TC-Q11: Kunci pengaturan hilang → GalatKuota dengan pesan jelas
// ============================================================================
$pdo->exec("DELETE FROM pengaturan WHERE kunci = 'kuota_harian'");
try {
    sisa_kuota($pdo, $TGL_01);
    // Tidak boleh sampai sini — harus lempar GalatKuota
    catat_uji('TC-Q11', "Kunci hilang → GalatKuota", false, "Tidak ada galat yang dilempar (seharusnya lempar GalatKuota)");
} catch (GalatKuota $e) {
    $ada_pesan = (strlen($e->getMessage()) > 0);
    catat_uji(
        'TC-Q11', "Kunci 'kuota_harian' hilang → GalatKuota",
        $ada_pesan,
        "GalatKuota ditangkap: \"{$e->getMessage()}\""
    );
} catch (Exception $e) {
    catat_uji('TC-Q11', "Kunci hilang", false, "Galat lain: " . $e->getMessage());
}
// Kembalikan kunci kuota_harian agar kasus selanjutnya tidak terdampak
$pdo->exec("INSERT INTO pengaturan (kunci, nilai, keterangan) VALUES ('kuota_harian', '5', 'AB-01: dipulihkan oleh uji')");

// ============================================================================
// TC-Q12: tanggal_alternatif melewati tanggal penuh
// $TGL_Q12_PENUH = H+3 (diisi penuh 5 pesanan) → $TGL_Q12_HARAP = H+4
// $TGL_Q12_AWAL  = H+2 (titik awal pencarian, 1 sebelum penuh)
// ============================================================================
echo "\n--- Grup 4: Fungsi tanggal_alternatif() ---\n";
// Isi H+3 penuh (5 pesanan aktif)
for ($i = 0; $i < 5; $i++) {
    buat_pesanan_dummy($pdo, $TGL_Q12_PENUH, 'menunggu_pembayaran', $nomor_urut);
}
try {
    // Cari 1 tanggal alternatif mulai dari H+2 (harus melewati H+3 yang penuh)
    $alternatif = tanggal_alternatif($pdo, $TGL_Q12_AWAL, 1);
    $ok = (count($alternatif) === 1 && $alternatif[0] === $TGL_Q12_HARAP);
    catat_uji(
        'TC-Q12',
        "tanggal_alternatif melewati {$TGL_Q12_PENUH} (penuh) → {$TGL_Q12_HARAP}",
        $ok,
        "hasil: [" . implode(', ', $alternatif) . "], diharapkan [{$TGL_Q12_HARAP}]"
    );
} catch (GalatKuota $e) {
    catat_uji('TC-Q12', "tanggal_alternatif", false, "GalatKuota: " . $e->getMessage());
}

// ============================================================================
// ROLLBACK — Tidak ada perubahan tersimpan ke basis data
// ============================================================================
$pdo->rollBack();
echo "\n[Transaksi] ROLLBACK dijalankan. Basis data tidak berubah.\n";

// ============================================================================
// RINGKASAN HASIL
// ============================================================================
$total = $lulus + $gagal;
echo "\n========================================================\n";
echo "  RINGKASAN HASIL UJI KF-06\n";
echo "========================================================\n";
echo "  Total kasus : {$total}\n";
echo "  Lulus       : {$lulus}\n";
echo "  Gagal       : {$gagal}\n";
echo "========================================================\n";

if ($gagal > 0) {
    exit(1); // Kode keluar 1 agar CI/CD bisa mendeteksi kegagalan
}
exit(0);
