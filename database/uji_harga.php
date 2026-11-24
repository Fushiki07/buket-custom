<?php
/**
 * Skrip Uji Mandiri CLI: Fitur Perhitungan Harga (KF-05)
 *
 * Menjalankan minimal 8 kasus uji (total 16 skenario komprehensif)
 * dengan hitungan manual tertera di komentar setiap kasus.
 *
 * Mengikuti data pada database/db_buket.sql dan database/data_contoh.sql.
 * Memeriksa prasyarat data sebelum menjalankan pengujian; jika prasyarat belum ada,
 * mencetak "PRASYARAT TIDAK TERPENUHI: ..." dan bukan GAGAL.
 *
 * Jalankan dari terminal:
 * php database/uji_harga.php
 */

require_once __DIR__ . '/../includes/fungsi_harga.php';

echo "====================================================================\n";
echo "   PENGUJIAN FITUR PERHITUNGAN HARGA (KF-05) - BUKET CUSTOM\n";
echo "====================================================================\n\n";

// ============================================================================
// 1. PEMERIKSAAN KONEKSI & PRASYARAT BASIS DATA
// ============================================================================

$config_file = __DIR__ . '/../config/config.php';
if (!file_exists($config_file)) {
    echo "PRASYARAT TIDAK TERPENUHI: Berkas config/config.php tidak ditemukan.\n";
    echo "Salin config/config.example.php menjadi config/config.php terlebih dahulu.\n";
    exit(0);
}

$config = require $config_file;
$dsn = "mysql:host={$config['db_host']};dbname={$config['db_nama']};charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    echo "PRASYARAT TIDAK TERPENUHI: Gagal terhubung ke MySQL: " . $e->getMessage() . "\n";
    echo "Pastikan servis MySQL di Laragon/XAMPP menyala dan database db_buket telah dibuat.\n";
    exit(0);
}

// Periksa keberadaan data produk dasar dari database/db_buket.sql
$prasyarat_produk_dasar = [
    1 => ['nama' => 'Buket Mawar Pink',  'jenis' => 'bunga', 'harga_dasar' => 250000, 'aktif' => 1],
    2 => ['nama' => 'Buket Matahari',    'jenis' => 'bunga', 'harga_dasar' => 200000, 'aktif' => 1],
    3 => ['nama' => 'Buket Uang Wisuda', 'jenis' => 'uang',  'harga_dasar' => 100000, 'aktif' => 1],
];

foreach ($prasyarat_produk_dasar as $id => $syarat) {
    $stmt = $pdo->prepare('SELECT id_produk, nama, jenis, harga_dasar, aktif FROM produk WHERE id_produk = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        echo "PRASYARAT TIDAK TERPENUHI: Produk ID {$id} ({$syarat['nama']}) tidak ditemukan di tabel produk.\n";
        echo "Pastikan database/db_buket.sql sudah diimpor.\n";
        exit(0);
    }
    if ((int)$row['harga_dasar'] !== $syarat['harga_dasar'] || (int)$row['aktif'] !== $syarat['aktif'] || $row['jenis'] !== $syarat['jenis']) {
        echo "PRASYARAT TIDAK TERPENUHI: Data produk ID {$id} di tabel produk tidak sesuai spesifikasi awal db_buket.sql.\n";
        exit(0);
    }
}

// Periksa keberadaan data komponen dasar dari database/db_buket.sql
$prasyarat_komponen_dasar = [
    1  => ['nama' => 'Mawar (per tangkai)', 'tipe' => 'bunga',      'tambahan_harga' => 15000, 'aktif' => 1],
    3  => ['nama' => 'Pita satin',          'tipe' => 'hiasan',     'tambahan_harga' => 5000,  'aktif' => 1],
    4  => ['nama' => 'Boneka kecil',        'tipe' => 'hiasan',     'tambahan_harga' => 25000, 'aktif' => 1],
    5  => ['nama' => 'Kecil',               'tipe' => 'ukuran',     'tambahan_harga' => 0,     'aktif' => 1],
    6  => ['nama' => 'Sedang',              'tipe' => 'ukuran',     'tambahan_harga' => 50000, 'aktif' => 1],
    8  => ['nama' => 'Kertas putih',        'tipe' => 'pembungkus', 'tambahan_harga' => 0,     'aktif' => 1],
    10 => ['nama' => 'Kertas cokelat',      'tipe' => 'pembungkus', 'tambahan_harga' => 5000,  'aktif' => 1],
];

foreach ($prasyarat_komponen_dasar as $id => $syarat) {
    $stmt = $pdo->prepare('SELECT id_komponen, nama, tipe, tambahan_harga, aktif FROM komponen WHERE id_komponen = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        echo "PRASYARAT TIDAK TERPENUHI: Komponen ID {$id} ({$syarat['nama']}) tidak ditemukan di tabel komponen.\n";
        echo "Pastikan database/db_buket.sql sudah diimpor.\n";
        exit(0);
    }
    if ((int)$row['tambahan_harga'] !== $syarat['tambahan_harga'] || (int)$row['aktif'] !== $syarat['aktif'] || $row['tipe'] !== $syarat['tipe']) {
        echo "PRASYARAT TIDAK TERPENUHI: Data komponen ID {$id} di tabel komponen tidak sesuai spesifikasi awal db_buket.sql.\n";
        exit(0);
    }
}

// Periksa pengaturan biaya_kemasan dan persen_dp dari db_buket.sql
$prasyarat_pengaturan = [
    'biaya_kemasan' => 10000,
    'persen_dp'      => 50,
];

foreach ($prasyarat_pengaturan as $kunci => $nilai_harapan) {
    $stmt = $pdo->prepare('SELECT nilai FROM pengaturan WHERE kunci = ?');
    $stmt->execute([$kunci]);
    $row = $stmt->fetch();
    if (!$row) {
        echo "PRASYARAT TIDAK TERPENUHI: Pengaturan '{$kunci}' tidak ditemukan di tabel pengaturan.\n";
        exit(0);
    }
    if ((int)$row['nilai'] !== $nilai_harapan) {
        echo "PRASYARAT TIDAK TERPENUHI: Nilai pengaturan '{$kunci}' diharapkan {$nilai_harapan}, ditemukan {$row['nilai']}.\n";
        exit(0);
    }
}

echo "[OK] Seluruh data prasyarat dasar terverifikasi pada basis data.\n\n";

// ============================================================================
// 2. EKSEKUSI KASUS UJI
// ============================================================================

$total_lulus = 0;
$total_gagal = 0;
$total_prasyarat_belum = 0;

function laporkan_hasil(string $nama_kasus, bool $lulus, string $keterangan = '')
{
    global $total_lulus, $total_gagal;
    if ($lulus) {
        $total_lulus++;
        echo sprintf("[LULUS] %-48s %s\n", $nama_kasus, $keterangan);
    } else {
        $total_gagal++;
        echo sprintf("[GAGAL] %-48s %s\n", $nama_kasus, $keterangan);
    }
}

function laporkan_prasyarat(string $nama_kasus, string $alasan)
{
    global $total_prasyarat_belum;
    $total_prasyarat_belum++;
    echo sprintf("[PRASYARAT TIDAK TERPENUHI] %-30s %s\n", $nama_kasus, $alasan);
}

// ----------------------------------------------------------------------------
// KASUS UJI 1: Buket Bunga Normal (Bunga + Hiasan)
// ----------------------------------------------------------------------------
// Masukan:
//   - Produk: ID 1 (Buket Mawar Pink: jenis 'bunga', harga dasar = 250.000)
//   - Komponen: ID 3 (Pita satin, hiasan: tambahan_harga = 5.000, jumlah = 2)
//   - Nominal Uang: 0 (produk bunga)
// Hitungan Manual:
//   - Harga Dasar        : Rp250.000
//   - Subtotal Komponen  : 2 x Rp5.000 = Rp10.000
//   - Nominal Uang       : Rp0
//   - Biaya Kemasan      : Rp10.000 (dari tabel pengaturan)
//   - Total Harga        : 250.000 + 10.000 + 0 + 10.000 = Rp270.000
//   - Persen DP          : 50% (dari tabel pengaturan)
//   - Jumlah DP          : intdiv(270.000 * 50 + 50, 100) = Rp135.000
//   - Sisa Pelunasan     : 270.000 - 135.000 = Rp135.000
// Harapan: Total 270.000, DP 135.000, Sisa 135.000
// ----------------------------------------------------------------------------
try {
    $res = hitung_harga_pesanan($pdo, 1, [['id_komponen' => 3, 'jumlah' => 2]], 0);
    $ok = ($res['total'] === 270000 && $res['jumlah_dp'] === 135000 && $res['sisa_pelunasan'] === 135000);
    laporkan_hasil("Kasus 1: Buket Bunga Normal", $ok, "(Total: Rp270.000, DP: Rp135.000)");
} catch (Exception $e) {
    laporkan_hasil("Kasus 1: Buket Bunga Normal", false, "Galat: " . $e->getMessage());
}

// ----------------------------------------------------------------------------
// KASUS UJI 2: Buket Uang Normal (Uang + Hiasan + Nominal Uang Valid)
// ----------------------------------------------------------------------------
// Masukan:
//   - Produk: ID 3 (Buket Uang Wisuda: jenis 'uang', harga dasar = 100.000)
//   - Komponen: ID 4 (Boneka kecil, hiasan: tambahan_harga = 25.000, jumlah = 1)
//   - Nominal Uang: Rp200.000 (> 0, produk uang)
// Hitungan Manual:
//   - Harga Dasar        : Rp100.000
//   - Subtotal Komponen  : 1 x Rp25.000 = Rp25.000
//   - Nominal Uang       : Rp200.000
//   - Biaya Kemasan      : Rp10.000 (dari tabel pengaturan)
//   - Total Harga        : 100.000 + 25.000 + 200.000 + 10.000 = Rp335.000
//   - Persen DP          : 50% (dari tabel pengaturan)
//   - Jumlah DP          : intdiv(335.000 * 50 + 50, 100) = Rp167.500
//   - Sisa Pelunasan     : 335.000 - 167.500 = Rp167.500
// Harapan: Total 335.000, DP 167.500, Sisa 167.500
// ----------------------------------------------------------------------------
try {
    $res = hitung_harga_pesanan($pdo, 3, [['id_komponen' => 4, 'jumlah' => 1]], 200000);
    $ok = ($res['total'] === 335000 && $res['jumlah_dp'] === 167500 && $res['sisa_pelunasan'] === 167500);
    laporkan_hasil("Kasus 2: Buket Uang Normal", $ok, "(Total: Rp335.000, DP: Rp167.500)");
} catch (Exception $e) {
    laporkan_hasil("Kasus 2: Buket Uang Normal", false, "Galat: " . $e->getMessage());
}

// ----------------------------------------------------------------------------
// KASUS UJI 3: Buket Bunga Tanpa Komponen Tambahan
// ----------------------------------------------------------------------------
// Masukan:
//   - Produk: ID 2 (Buket Matahari: jenis 'bunga', harga dasar = 200.000)
//   - Komponen: [] (kosong)
//   - Nominal Uang: 0
// Hitungan Manual:
//   - Harga Dasar        : Rp200.000
//   - Subtotal Komponen  : Rp0
//   - Nominal Uang       : Rp0
//   - Biaya Kemasan      : Rp10.000 (dari tabel pengaturan)
//   - Total Harga        : 200.000 + 0 + 0 + 10.000 = Rp210.000
//   - Persen DP          : 50% (dari tabel pengaturan)
//   - Jumlah DP          : intdiv(210.000 * 50 + 50, 100) = Rp105.000
//   - Sisa Pelunasan     : 210.000 - 105.000 = Rp105.000
// Harapan: Total 210.000, DP 105.000, detail_pesanan kosong
// ----------------------------------------------------------------------------
try {
    $res = hitung_harga_pesanan($pdo, 2, [], 0);
    $ok = ($res['total'] === 210000 && $res['jumlah_dp'] === 105000 && count($res['detail_pesanan']) === 0);
    laporkan_hasil("Kasus 3: Tanpa Komponen Tambahan", $ok, "(Total: Rp210.000, DP: Rp105.000)");
} catch (Exception $e) {
    laporkan_hasil("Kasus 3: Tanpa Komponen Tambahan", false, "Galat: " . $e->getMessage());
}

// ----------------------------------------------------------------------------
// KASUS UJI 4 (a): Kombinasi Lengkap Bunga + Hiasan + Ukuran + Pembungkus
// ----------------------------------------------------------------------------
// Masukan:
//   - Produk: ID 1 (Buket Mawar Pink: jenis 'bunga', harga dasar = 250.000)
//   - Komponen:
//       1. ID 1  (Mawar per tangkai, bunga: 15.000, jumlah = 2) -> Subtotal = 30.000
//       2. ID 3  (Pita satin, hiasan: 5.000, jumlah = 1)        -> Subtotal = 5.000
//       3. ID 6  (Sedang, ukuran: 50.000, jumlah = 1)          -> Subtotal = 50.000
//       4. ID 10 (Kertas cokelat, pembungkus: 5.000, jumlah = 1)-> Subtotal = 5.000
//   - Nominal Uang: 0
// Hitungan Manual:
//   - Harga Dasar        : Rp250.000
//   - Subtotal Komponen  : 30.000 + 5.000 + 50.000 + 5.000 = Rp90.000
//   - Nominal Uang       : Rp0
//   - Biaya Kemasan      : Rp10.000 (dari tabel pengaturan)
//   - Total Harga        : 250.000 + 90.000 + 0 + 10.000 = Rp350.000
//   - Persen DP          : 50% (dari tabel pengaturan)
//   - Jumlah DP          : intdiv(350.000 * 50 + 50, 100) = Rp175.000
//   - Sisa Pelunasan     : 350.000 - 175.000 = Rp175.000
// Harapan: 4 baris detail_pesanan, Total 350.000, DP 175.000
// ----------------------------------------------------------------------------
try {
    $komp_lengkap = [
        ['id_komponen' => 1,  'jumlah' => 2],
        ['id_komponen' => 3,  'jumlah' => 1],
        ['id_komponen' => 6,  'jumlah' => 1],
        ['id_komponen' => 10, 'jumlah' => 1],
    ];
    $res = hitung_harga_pesanan($pdo, 1, $komp_lengkap, 0);
    $ok = ($res['total'] === 350000 && $res['jumlah_dp'] === 175000 && count($res['detail_pesanan']) === 4);
    laporkan_hasil("Kasus 4 (a): Kombinasi Lengkap 4 Tipe", $ok, "(Total: Rp350.000, DP: Rp175.000, 4 baris)");
} catch (Exception $e) {
    laporkan_hasil("Kasus 4 (a): Kombinasi Lengkap 4 Tipe", false, "Galat: " . $e->getMessage());
}

// ----------------------------------------------------------------------------
// KASUS UJI 5 (b): Batas Komponen Jumlah 1 dan 20 Keduanya Lulus
// ----------------------------------------------------------------------------
// Masukan:
//   - Bagian 1: Jumlah = 1
//     Produk ID 1 (250.000), Komponen ID 1 (Mawar: 15.000, jumlah = 1)
//     Hitungan Manual: Total = 250.000 + 15.000 + 10.000 = Rp275.000, DP = Rp137.500
//   - Bagian 2: Jumlah = 20
//     Produk ID 1 (250.000), Komponen ID 1 (Mawar: 15.000, jumlah = 20)
//     Hitungan Manual: Subtotal = 20 x 15.000 = Rp300.000
//     Total = 250.000 + 300.000 + 10.000 = Rp560.000, DP = Rp280.000
// Harapan: Keduanya lulus validasi dan perhitungan tepat
// ----------------------------------------------------------------------------
try {
    $res1 = hitung_harga_pesanan($pdo, 1, [['id_komponen' => 1, 'jumlah' => 1]], 0);
    $res20 = hitung_harga_pesanan($pdo, 1, [['id_komponen' => 1, 'jumlah' => 20]], 0);
    $ok1 = ($res1['total'] === 275000 && $res1['jumlah_dp'] === 137500);
    $ok20 = ($res20['total'] === 560000 && $res20['jumlah_dp'] === 280000);
    laporkan_hasil("Kasus 5 (b): Batas Jumlah Komponen 1 & 20", ($ok1 && $ok20), "(Jml 1: Rp275.000, Jml 20: Rp560.000)");
} catch (Exception $e) {
    laporkan_hasil("Kasus 5 (b): Batas Jumlah Komponen 1 & 20", false, "Galat: " . $e->getMessage());
}

// ----------------------------------------------------------------------------
// KASUS UJI 6 (c): Dua Komponen Bertipe 'ukuran' Ditolak
// ----------------------------------------------------------------------------
// Masukan:
//   - Produk: ID 1
//   - Komponen: ID 5 (Kecil, ukuran) dan ID 6 (Sedang, ukuran) dalam satu pesanan
// Harapan: Melempar GalatHarga ("maksimal 1 komponen ukuran")
// ----------------------------------------------------------------------------
try {
    $dua_ukuran = [
        ['id_komponen' => 5, 'jumlah' => 1],
        ['id_komponen' => 6, 'jumlah' => 1],
    ];
    hitung_harga_pesanan($pdo, 1, $dua_ukuran, 0);
    laporkan_hasil("Kasus 6 (c): Dua Ukuran Ditolak", false, "Tidak melempar pengecualian");
} catch (GalatHarga $e) {
    laporkan_hasil("Kasus 6 (c): Dua Ukuran Ditolak", true, "(" . $e->getMessage() . ")");
} catch (Exception $e) {
    laporkan_hasil("Kasus 6 (c): Dua Ukuran Ditolak", false, "Tipe galat salah: " . get_class($e));
}

// ----------------------------------------------------------------------------
// KASUS UJI 7 (d): Komponen Kembar dalam Satu Pesanan Ditolak
// ----------------------------------------------------------------------------
// Masukan:
//   - Produk: ID 1
//   - Komponen: ID 3 (Pita satin) dimasukkan 2 kali dalam daftar komponen
// Harapan: Melempar GalatHarga ("tidak boleh dipilih lebih dari satu kali")
// ----------------------------------------------------------------------------
try {
    $komp_kembar = [
        ['id_komponen' => 3, 'jumlah' => 1],
        ['id_komponen' => 3, 'jumlah' => 2],
    ];
    hitung_harga_pesanan($pdo, 1, $komp_kembar, 0);
    laporkan_hasil("Kasus 7 (d): Komponen Kembar Ditolak", false, "Tidak melempar pengecualian");
} catch (GalatHarga $e) {
    laporkan_hasil("Kasus 7 (d): Komponen Kembar Ditolak", true, "(" . $e->getMessage() . ")");
} catch (Exception $e) {
    laporkan_hasil("Kasus 7 (d): Komponen Kembar Ditolak", false, "Tipe galat salah: " . get_class($e));
}

// ----------------------------------------------------------------------------
// KASUS UJI 8 (e): Fungsi Murni dengan Pengaturan Dinamis Berbeda
// ----------------------------------------------------------------------------
// Masukan:
//   - Harga Dasar        : Rp200.000
//   - Subtotal Komponen  : Rp20.000
//   - Nominal Uang       : Rp0
//   - Biaya Kemasan      : Rp15.000 (parameter dinamis, bukan bawaan 10.000)
//   - Persen DP          : 30% (parameter dinamis, bukan bawaan 50%)
// Hitungan Manual:
//   - Total Harga = 200.000 + 20.000 + 0 + 15.000 = Rp235.000
//   - DP          = intdiv(235.000 * 30 + 50, 100) = intdiv(7.050.050, 100) = Rp70.500
// Harapan: Total 235.000, DP 70.500
// ----------------------------------------------------------------------------
try {
    $total_uji = hitung_total(200000, 20000, 0, 15000);
    $dp_uji = hitung_dp($total_uji, 30);
    $ok = ($total_uji === 235000 && $dp_uji === 70500);
    laporkan_hasil("Kasus 8 (e): Pengaturan Dinamis (15rb, 30%)", $ok, "(Total: Rp235.000, DP: Rp70.500)");
} catch (Exception $e) {
    laporkan_hasil("Kasus 8 (e): Pengaturan Dinamis (15rb, 30%)", false, "Galat: " . $e->getMessage());
}

// ----------------------------------------------------------------------------
// KASUS UJI 9 (f): Pengaturan Hilang Menghasilkan Galat
// ----------------------------------------------------------------------------
// Masukan:
//   - ambil_pengaturan($pdo, 'kunci_palsu_tidak_ada')
// Harapan: Melempar GalatHarga ("tidak ditemukan pada basis data")
// ----------------------------------------------------------------------------
try {
    ambil_pengaturan($pdo, 'kunci_palsu_tidak_ada');
    laporkan_hasil("Kasus 9 (f): Pengaturan Hilang Ditolak", false, "Tidak melempar pengecualian");
} catch (GalatHarga $e) {
    laporkan_hasil("Kasus 9 (f): Pengaturan Hilang Ditolak", true, "(" . $e->getMessage() . ")");
} catch (Exception $e) {
    laporkan_hasil("Kasus 9 (f): Pengaturan Hilang Ditolak", false, "Tipe galat salah: " . get_class($e));
}

// ----------------------------------------------------------------------------
// KASUS UJI 10 (g): Nominal Uang 0 pada Produk Buket Uang Ditolak
// ----------------------------------------------------------------------------
// Masukan:
//   - Produk: ID 3 (Buket Uang Wisuda: jenis 'uang')
//   - Nominal Uang: 0
// Harapan: Melempar GalatHarga ("wajib lebih dari 0")
// ----------------------------------------------------------------------------
try {
    hitung_harga_pesanan($pdo, 3, [], 0);
    laporkan_hasil("Kasus 10 (g): Nominal 0 Buket Uang Ditolak", false, "Tidak melempar pengecualian");
} catch (GalatHarga $e) {
    laporkan_hasil("Kasus 10 (g): Nominal 0 Buket Uang Ditolak", true, "(" . $e->getMessage() . ")");
} catch (Exception $e) {
    laporkan_hasil("Kasus 10 (g): Nominal 0 Buket Uang Ditolak", false, "Tipe galat salah: " . get_class($e));
}

// ----------------------------------------------------------------------------
// KASUS UJI 11: Kasus Tepi - Nominal Uang Negatif Ditolak
// ----------------------------------------------------------------------------
// Masukan:
//   - Produk: ID 3 (Buket Uang Wisuda)
//   - Nominal Uang: -50000
// Harapan: Melempar GalatHarga
// ----------------------------------------------------------------------------
try {
    hitung_harga_pesanan($pdo, 3, [], -50000);
    laporkan_hasil("Kasus 11: Nominal Negatif Ditolak", false, "Tidak melempar pengecualian");
} catch (GalatHarga $e) {
    laporkan_hasil("Kasus 11: Nominal Negatif Ditolak", true, "(" . $e->getMessage() . ")");
} catch (Exception $e) {
    laporkan_hasil("Kasus 11: Nominal Negatif Ditolak", false, "Tipe galat salah: " . get_class($e));
}

// ----------------------------------------------------------------------------
// KASUS UJI 12: Kasus Tepi - Nominal Uang pada Buket Bunga Ditolak
// ----------------------------------------------------------------------------
// Masukan:
//   - Produk: ID 1 (Buket Mawar Pink: jenis 'bunga')
//   - Nominal Uang: 50000
// Harapan: Melempar GalatHarga ("tidak boleh memiliki nominal uang")
// ----------------------------------------------------------------------------
try {
    hitung_harga_pesanan($pdo, 1, [], 50000);
    laporkan_hasil("Kasus 12: Nominal pada Buket Bunga Ditolak", false, "Tidak melempar pengecualian");
} catch (GalatHarga $e) {
    laporkan_hasil("Kasus 12: Nominal pada Buket Bunga Ditolak", true, "(" . $e->getMessage() . ")");
} catch (Exception $e) {
    laporkan_hasil("Kasus 12: Nominal pada Buket Bunga Ditolak", false, "Tipe galat salah: " . get_class($e));
}

// ----------------------------------------------------------------------------
// KASUS UJI 13: Kasus Tepi - Jumlah Komponen 0 dan 21 Ditolak
// ----------------------------------------------------------------------------
// Masukan:
//   - Bagian 1: Jumlah = 0
//   - Bagian 2: Jumlah = 21
// Harapan: Keduanya melempar GalatHarga
// ----------------------------------------------------------------------------
$tolak_0 = false;
$tolak_21 = false;
try {
    hitung_harga_pesanan($pdo, 1, [['id_komponen' => 1, 'jumlah' => 0]], 0);
} catch (GalatHarga $e) {
    $tolak_0 = true;
}
try {
    hitung_harga_pesanan($pdo, 1, [['id_komponen' => 1, 'jumlah' => 21]], 0);
} catch (GalatHarga $e) {
    $tolak_21 = true;
}
laporkan_hasil("Kasus 13: Jumlah Komponen 0 & 21 Ditolak", ($tolak_0 && $tolak_21), "(Jumlah 0 dan 21 berhasil dicegah)");

// ----------------------------------------------------------------------------
// KASUS UJI 14: Kasus Tepi - Produk Nonaktif Ditolak
// ----------------------------------------------------------------------------
// Masukan:
//   - Produk nonaktif (misal ID 8 dari data_contoh.sql)
// Harapan: Melempar GalatHarga ("sedang tidak aktif")
// ----------------------------------------------------------------------------
$stmt_nonaktif = $pdo->query('SELECT id_produk, nama FROM produk WHERE aktif = 0 LIMIT 1');
$prod_nonaktif = $stmt_nonaktif->fetch();

if (!$prod_nonaktif) {
    laporkan_prasyarat("Kasus 14: Produk Nonaktif Ditolak", "(Belum ada baris produk aktif=0 di DB. Impor database/data_contoh.sql)");
} else {
    try {
        hitung_harga_pesanan($pdo, (int)$prod_nonaktif['id_produk'], [], 0);
        laporkan_hasil("Kasus 14: Produk Nonaktif Ditolak", false, "Tidak melempar pengecualian");
    } catch (GalatHarga $e) {
        laporkan_hasil("Kasus 14: Produk Nonaktif Ditolak", true, "(" . $e->getMessage() . ")");
    } catch (Exception $e) {
        laporkan_hasil("Kasus 14: Produk Nonaktif Ditolak", false, "Tipe galat salah: " . get_class($e));
    }
}

// ----------------------------------------------------------------------------
// KASUS UJI 15: Kasus Tepi - Dua Komponen Bertipe 'pembungkus' Ditolak
// ----------------------------------------------------------------------------
// Masukan:
//   - Produk: ID 1
//   - Komponen: ID 8 (Kertas putih, pembungkus) dan ID 10 (Kertas cokelat, pembungkus)
// Harapan: Melempar GalatHarga ("maksimal 1 komponen pembungkus")
// ----------------------------------------------------------------------------
try {
    $dua_pembungkus = [
        ['id_komponen' => 8,  'jumlah' => 1],
        ['id_komponen' => 10, 'jumlah' => 1],
    ];
    hitung_harga_pesanan($pdo, 1, $dua_pembungkus, 0);
    laporkan_hasil("Kasus 15: Dua Pembungkus Ditolak", false, "Tidak melempar pengecualian");
} catch (GalatHarga $e) {
    laporkan_hasil("Kasus 15: Dua Pembungkus Ditolak", true, "(" . $e->getMessage() . ")");
} catch (Exception $e) {
    laporkan_hasil("Kasus 15: Dua Pembungkus Ditolak", false, "Tipe galat salah: " . get_class($e));
}

// ----------------------------------------------------------------------------
// KASUS UJI 16: Kasus Tepi - Pembulatan Setengah ke Atas (Round Half Up)
// ----------------------------------------------------------------------------
// Masukan ke fungsi murni hitung_dp():
//   - Uji 1: Total = 175.725, Persen = 50%
//     Hitungan Manual: 175.725 x 0.5 = 87.862,5 -> dibulatkan menjadi 87.863
//     Rumus: intdiv(175725 * 50 + 50, 100) = intdiv(8786300, 100) = 87.863
//   - Uji 2: Total = 101, Persen = 33%
//     Hitungan Manual: 101 x 0.33 = 33,33 -> dibulatkan menjadi 33
//     Rumus: intdiv(101 * 33 + 50, 100) = intdiv(3383, 100) = 33
//   - Uji 3: Total = 103, Persen = 33%
//     Hitungan Manual: 103 x 0.33 = 33,99 -> dibulatkan menjadi 34
//     Rumus: intdiv(103 * 33 + 50, 100) = intdiv(3449, 100) = 34
// Harapan: Hasil bulat tepat 87863, 33, dan 34
// ----------------------------------------------------------------------------
try {
    $dp_ganjil = hitung_dp(175725, 50);
    $dp_bawah = hitung_dp(101, 33);
    $dp_atas = hitung_dp(103, 33);
    $ok_pembulatan = ($dp_ganjil === 87863 && $dp_bawah === 33 && $dp_atas === 34);
    laporkan_hasil(
        "Kasus 16: Pembulatan Integer Half-Up",
        $ok_pembulatan,
        "(175.725@50%->87.863, 101@33%->33, 103@33%->34)"
    );
} catch (Exception $e) {
    laporkan_hasil("Kasus 16: Pembulatan Integer Half-Up", false, "Galat: " . $e->getMessage());
}

// ============================================================================
// 3. REKAPITULASI HASIL AKHIR
// ============================================================================
echo "\n--------------------------------------------------------------------\n";
echo "REKAPITULASI PENGUJIAN: Total {$total_lulus} LULUS, {$total_gagal} GAGAL";
if ($total_prasyarat_belum > 0) {
    echo ", {$total_prasyarat_belum} PRASYARAT BELUM TERPENUHI";
}
echo " dari " . ($total_lulus + $total_gagal + $total_prasyarat_belum) . " skenario.\n";
echo "--------------------------------------------------------------------\n";

if ($total_gagal === 0) {
    echo "STATUS: SELURUH PENGUJIAN YANG DIJALANKAN BERHASIL LULUS.\n";
    exit(0);
} else {
    echo "STATUS: TERDAPAT KASUS UJI YANG GAGAL.\n";
    exit(1);
}
