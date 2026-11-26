<?php
/**
 * Skrip Uji CLI untuk KF-07 (Simpan Pesanan, DP, Nomor Pesanan, Transaksi)
 *
 * Cara menjalankan:
 *   php database/uji_pesanan.php
 *
 * MEKANISME AMAN:
 *   - Seluruh tanggal uji dihitung relatif terhadap tanggal hari ini
 *     (Asia/Jakarta), tanpa tanggal tetap.
 *   - Grup 1-3 (uji sukses): memanggil simpan_pesanan() lalu membersihkan
 *     baris uji dengan DELETE berdasarkan id_pesanan yang baru dibuat.
 *   - Grup 4 (penolakan): galat dilempar sebelum INSERT; tidak ada data masuk.
 *   - Grup 5 (kuota penuh berurutan): dummy sementara diinsert lalu dihapus
 *     kembali berdasarkan id_pesanan masing-masing.
 *   - TIDAK ADA DROP atau TRUNCATE.
 *
 * PRASYARAT:
 *   - Produk id=1 (bunga, aktif), id=3 (uang, aktif).
 *   - Komponen id=3 (pita satin, aktif, tambahan_harga=5000).
 *   - Pengaturan: kuota_harian=5, lead_time_hari=3,
 *     persen_dp=50, batas_bayar_jam=24, biaya_kemasan=10000.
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

// ============================================================================
// KONSTANTA WAKTU (semua relatif terhadap hari ini di Asia/Jakarta)
// ============================================================================
$tz       = new DateTimeZone('Asia/Jakarta');
$sekarang = new DateTime('now', $tz);
$sekarang->setTime(0, 0, 0);

$HARI_INI   = $sekarang->format('Y-m-d');
$TGL_VALID  = (clone $sekarang)->modify('+3 days')->format('Y-m-d');
$TGL_VALID2 = (clone $sekarang)->modify('+4 days')->format('Y-m-d');
$TGL_MEPET  = (clone $sekarang)->modify('+2 days')->format('Y-m-d');
$TGL_LAMPAU = (clone $sekarang)->modify('-1 day')->format('Y-m-d');
$TGL_PENUH  = (clone $sekarang)->modify('+40 days')->format('Y-m-d');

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
    $baris = "  {$lambang} {$id} — {$judul}";
    if ($detail !== '') {
        $baris .= "\n         → {$detail}";
    }
    echo $baris . "\n";
}

/**
 * Menghapus baris pesanan uji berdasarkan id_pesanan yang dibuat skrip ini.
 * Tidak menyentuh baris lain selain ID yang diberikan.
 */
function bersihkan_berdasarkan_id(PDO $pdo, int $id_pesanan): void
{
    $stmt = $pdo->prepare('DELETE FROM pesanan WHERE id_pesanan = ?');
    $stmt->execute([$id_pesanan]);
}

// ============================================================================
// PEMERIKSAAN PRASYARAT
// ============================================================================
echo "========================================================\n";
echo "  UJI KF-07: Simpan Pesanan, DP, Nomor Pesanan\n";
echo "  Hari ini (Asia/Jakarta): {$HARI_INI}\n";
echo "========================================================\n\n";

echo "[Prasyarat] Memeriksa lingkungan basis data...\n";

$prasyarat_pengaturan = [
    'kuota_harian'    => 5,
    'lead_time_hari'  => 3,
    'persen_dp'       => 50,
    'batas_bayar_jam' => 24,
    'biaya_kemasan'   => 10000,
];
foreach ($prasyarat_pengaturan as $kunci => $nilai_harapan) {
    $r = $pdo->prepare("SELECT nilai FROM pengaturan WHERE kunci = ?");
    $r->execute([$kunci]);
    $baris = $r->fetch();
    if (!$baris || (int)$baris['nilai'] !== $nilai_harapan) {
        echo "PRASYARAT TIDAK TERPENUHI: Pengaturan '{$kunci}' harus bernilai {$nilai_harapan}.\n";
        exit(1);
    }
}

foreach ([
    [1, 'bunga', 'Produk id=1 (bunga, aktif)'],
    [3, 'uang',  'Produk id=3 (uang, aktif)'],
] as [$id_p, $jenis, $label]) {
    $r = $pdo->prepare("SELECT id_produk FROM produk WHERE id_produk=? AND aktif=1 AND jenis=?");
    $r->execute([$id_p, $jenis]);
    if (!$r->fetch()) {
        echo "PRASYARAT TIDAK TERPENUHI: {$label} tidak ditemukan.\n";
        exit(1);
    }
}
$r = $pdo->prepare("SELECT id_komponen FROM komponen WHERE id_komponen=3 AND aktif=1");
$r->execute();
if (!$r->fetch()) {
    echo "PRASYARAT TIDAK TERPENUHI: Komponen id=3 (aktif) tidak ditemukan.\n";
    exit(1);
}

echo "[Prasyarat] Semua prasyarat terpenuhi.\n\n";

// ============================================================================
// GRUP 1: Simpan pesanan berhasil — buket bunga
// Hitungan manual:
//   produk id=1: harga_dasar = 250.000
//   komponen id=3 jumlah=1: 5.000
//   biaya_kemasan = 10.000
//   total = 250.000 + 5.000 + 0 + 10.000 = 265.000
//   dp    = intdiv(265000 * 50 + 50, 100) = 132.500
// ============================================================================
echo "--- Grup 1: Simpan pesanan berhasil (buket bunga) ---\n";
try {
    $data_bunga = [
        'id_produk'          => 1,
        'komponen'           => [['id_komponen' => 3, 'jumlah' => 1]],
        'nominal_uang'       => 0,
        'nama_pemesan'       => 'Uji Pesanan Bunga',
        'no_hp'              => '0811-9999-0001',
        'nama_penerima'      => 'Penerima Uji 1',
        'metode'             => 'ambil',
        'alamat'             => null,
        'tanggal_pengerjaan' => $TGL_VALID,
        'kartu_ucapan'       => 'Selamat dari uji',
        'catatan'            => null,
    ];
    $hasil = simpan_pesanan($pdo, $data_bunga);

    $r = $pdo->prepare("SELECT total_harga,jumlah_dp,status,nomor_pesanan FROM pesanan WHERE id_pesanan=?");
    $r->execute([$hasil['id_pesanan']]);
    $baris = $r->fetch();

    $ok = $baris
        && (int)$baris['total_harga'] === 265000
        && (int)$baris['jumlah_dp']   === 132500
        && $baris['status']           === 'menunggu_pembayaran'
        && str_starts_with($baris['nomor_pesanan'], 'BKT-');

    catat('TC-P01', "Simpan buket bunga berhasil ({$TGL_VALID})", $ok,
        "nomor={$hasil['nomor_pesanan']}, total={$hasil['total_harga']}, " .
        "dp={$hasil['jumlah_dp']}, diharapkan total=265000 dp=132500");

    $stmt_cnt = $pdo->prepare("SELECT COUNT(*) FROM detail_pesanan WHERE id_pesanan=?");
    $stmt_cnt->execute([$hasil['id_pesanan']]);
    $cnt = (int)$stmt_cnt->fetchColumn();
    catat('TC-P02', 'detail_pesanan tersimpan (1 baris)', $cnt === 1, "baris={$cnt}");

    $r2 = $pdo->prepare("SELECT batas_bayar FROM pesanan WHERE id_pesanan=?");
    $r2->execute([$hasil['id_pesanan']]);
    $bb = $r2->fetchColumn();
    catat('TC-P03', 'batas_bayar tersimpan (tidak null)', !empty($bb), "batas_bayar={$bb}");

    bersihkan_berdasarkan_id($pdo, (int)$hasil['id_pesanan']);

} catch (Exception $e) {
    catat('TC-P01', 'Simpan buket bunga berhasil', false, get_class($e).': '.$e->getMessage());
    catat('TC-P02', 'detail_pesanan tersimpan',    false, 'Tidak dijalankan');
    catat('TC-P03', 'batas_bayar tersimpan',       false, 'Tidak dijalankan');
}

// ============================================================================
// GRUP 2: Simpan pesanan buket uang berhasil
// Hitungan manual:
//   produk id=3: harga_dasar = 100.000
//   nominal_uang = 200.000
//   komponen = []
//   biaya_kemasan = 10.000
//   total = 100.000 + 0 + 200.000 + 10.000 = 310.000
//   dp    = intdiv(310000 * 50 + 50, 100) = 155.000
// ============================================================================
echo "\n--- Grup 2: Simpan pesanan buket uang ---\n";
try {
    $data_uang = [
        'id_produk'          => 3,
        'komponen'           => [],
        'nominal_uang'       => 200000,
        'nama_pemesan'       => 'Uji Pesanan Uang',
        'no_hp'              => '0811-9999-0002',
        'nama_penerima'      => 'Penerima Uji 2',
        'metode'             => 'kirim',
        'alamat'             => 'Jl. Uji No. 1, Palembang',
        'tanggal_pengerjaan' => $TGL_VALID2,
        'kartu_ucapan'       => null,
        'catatan'            => null,
    ];
    $hasil = simpan_pesanan($pdo, $data_uang);

    $r = $pdo->prepare("SELECT total_harga,jumlah_dp FROM pesanan WHERE id_pesanan=?");
    $r->execute([$hasil['id_pesanan']]);
    $baris = $r->fetch();

    $ok = $baris && (int)$baris['total_harga'] === 310000 && (int)$baris['jumlah_dp'] === 155000;
    catat('TC-P04', 'Simpan buket uang berhasil (nominal 200rb)', $ok,
        "total={$hasil['total_harga']}, dp={$hasil['jumlah_dp']}, diharapkan total=310000 dp=155000");

    bersihkan_berdasarkan_id($pdo, (int)$hasil['id_pesanan']);

} catch (Exception $e) {
    catat('TC-P04', 'Simpan buket uang berhasil', false, get_class($e).': '.$e->getMessage());
}

// ============================================================================
// GRUP 3: Format nomor pesanan (pola diturunkan dari $TGL_VALID2)
// ============================================================================
echo "\n--- Grup 3: Format nomor pesanan ---\n";
try {
    $data3 = [
        'id_produk'          => 1,
        'komponen'           => [],
        'nominal_uang'       => 0,
        'nama_pemesan'       => 'Uji Format Nomor',
        'no_hp'              => '+62 811-9999-0003',
        'nama_penerima'      => 'Penerima Uji 3',
        'metode'             => 'ambil',
        'alamat'             => null,
        'tanggal_pengerjaan' => $TGL_VALID2,
    ];
    $hasil = simpan_pesanan($pdo, $data3);
    $bagian_tgl = str_replace('-', '', $TGL_VALID2);
    $pola_ok = (bool) preg_match('/^BKT-' . preg_quote($bagian_tgl, '/') . '-\d{4}$/', $hasil['nomor_pesanan']);
    catat('TC-P05', "Format nomor pesanan BKT-{$bagian_tgl}-XXXX", $pola_ok,
        "nomor={$hasil['nomor_pesanan']}");

    bersihkan_berdasarkan_id($pdo, (int)$hasil['id_pesanan']);

} catch (Exception $e) {
    catat('TC-P05', 'Format nomor pesanan', false, get_class($e).': '.$e->getMessage());
}

// ============================================================================
// GRUP 4: Penolakan — data tidak valid & validasi panjang/format
// ============================================================================
echo "\n--- Grup 4: Penolakan data tidak valid ---\n";

$dasar_valid = [
    'id_produk'          => 1,
    'komponen'           => [],
    'nominal_uang'       => 0,
    'nama_pemesan'       => 'Uji',
    'no_hp'              => '0811-0001',
    'nama_penerima'      => 'Penerima',
    'metode'             => 'ambil',
    'tanggal_pengerjaan' => $TGL_VALID,
];

// TC-P06: Tanggal lampau
try {
    simpan_pesanan($pdo, array_merge($dasar_valid, ['tanggal_pengerjaan' => $TGL_LAMPAU]));
    catat('TC-P06', 'Tanggal lampau ditolak', false, 'Tidak ada galat');
} catch (GalatPesanan|GalatKuota $e) {
    catat('TC-P06', 'Tanggal lampau ditolak', true, $e->getMessage());
}

// TC-P07: Lead time tidak terpenuhi (H+2)
try {
    simpan_pesanan($pdo, array_merge($dasar_valid, ['tanggal_pengerjaan' => $TGL_MEPET]));
    catat('TC-P07', 'Lead time tidak terpenuhi ditolak (H+2)', false, 'Tidak ada galat');
} catch (GalatPesanan|GalatKuota $e) {
    catat('TC-P07', 'Lead time tidak terpenuhi ditolak (H+2)', true, $e->getMessage());
}

// TC-P08: Metode kirim tanpa alamat
try {
    simpan_pesanan($pdo, array_merge($dasar_valid, ['metode' => 'kirim', 'alamat' => '']));
    catat('TC-P08', 'Kirim tanpa alamat ditolak', false, 'Tidak ada galat');
} catch (GalatPesanan $e) {
    catat('TC-P08', 'Kirim tanpa alamat ditolak', true, $e->getMessage());
}

// TC-P09: Nominal 0 untuk buket uang
try {
    simpan_pesanan($pdo, array_merge($dasar_valid, ['id_produk' => 3, 'nominal_uang' => 0]));
    catat('TC-P09', 'Nominal 0 buket uang ditolak', false, 'Tidak ada galat');
} catch (GalatHarga|GalatPesanan $e) {
    catat('TC-P09', 'Nominal 0 buket uang ditolak', true, $e->getMessage());
}

// TC-P10: Isian wajib kosong
try {
    simpan_pesanan($pdo, array_merge($dasar_valid, ['nama_pemesan' => '']));
    catat('TC-P10', 'Nama pemesan kosong ditolak', false, 'Tidak ada galat');
} catch (GalatPesanan $e) {
    catat('TC-P10', 'Nama pemesan kosong ditolak', true, $e->getMessage());
}

// TC-P11: Isian wajib hanya berisi spasi
try {
    simpan_pesanan($pdo, array_merge($dasar_valid, ['nama_pemesan' => '   ']));
    catat('TC-P11', 'Nama pemesan spasi saja ditolak', false, 'Tidak ada galat');
} catch (GalatPesanan $e) {
    catat('TC-P11', 'Nama pemesan spasi saja ditolak', true, $e->getMessage());
}

// TC-P13: Panjang nama_pemesan > 100 karakter
try {
    simpan_pesanan($pdo, array_merge($dasar_valid, ['nama_pemesan' => str_repeat('A', 101)]));
    catat('TC-P13', 'Nama pemesan > 100 karakter ditolak', false, 'Tidak ada galat');
} catch (GalatPesanan $e) {
    catat('TC-P13', 'Nama pemesan > 100 karakter ditolak', true, $e->getMessage());
}

// TC-P14: Panjang nama_penerima > 100 karakter
try {
    simpan_pesanan($pdo, array_merge($dasar_valid, ['nama_penerima' => str_repeat('B', 101)]));
    catat('TC-P14', 'Nama penerima > 100 karakter ditolak', false, 'Tidak ada galat');
} catch (GalatPesanan $e) {
    catat('TC-P14', 'Nama penerima > 100 karakter ditolak', true, $e->getMessage());
}

// TC-P15: Format no_hp mengandung karakter terlarang (huruf)
try {
    simpan_pesanan($pdo, array_merge($dasar_valid, ['no_hp' => '0811abc9999']));
    catat('TC-P15', 'Format no_hp dengan huruf ditolak', false, 'Tidak ada galat');
} catch (GalatPesanan $e) {
    catat('TC-P15', 'Format no_hp dengan huruf ditolak', true, $e->getMessage());
}

// TC-P16: Panjang no_hp > 20 karakter
try {
    simpan_pesanan($pdo, array_merge($dasar_valid, ['no_hp' => str_repeat('8', 21)]));
    catat('TC-P16', 'Panjang no_hp > 20 karakter ditolak', false, 'Tidak ada galat');
} catch (GalatPesanan $e) {
    catat('TC-P16', 'Panjang no_hp > 20 karakter ditolak', true, $e->getMessage());
}

// TC-P17: Panjang kartu_ucapan > batas wajar (500 karakter)
try {
    simpan_pesanan($pdo, array_merge($dasar_valid, ['kartu_ucapan' => str_repeat('K', MAX_PANJANG_KARTU_UCAPAN + 1)]));
    catat('TC-P17', 'Kartu ucapan > ' . MAX_PANJANG_KARTU_UCAPAN . ' karakter ditolak', false, 'Tidak ada galat');
} catch (GalatPesanan $e) {
    catat('TC-P17', 'Kartu ucapan > ' . MAX_PANJANG_KARTU_UCAPAN . ' karakter ditolak', true, $e->getMessage());
}

// TC-P18: Panjang catatan > batas wajar (500 karakter)
try {
    simpan_pesanan($pdo, array_merge($dasar_valid, ['catatan' => str_repeat('C', MAX_PANJANG_CATATAN + 1)]));
    catat('TC-P18', 'Catatan > ' . MAX_PANJANG_CATATAN . ' karakter ditolak', false, 'Tidak ada galat');
} catch (GalatPesanan $e) {
    catat('TC-P18', 'Catatan > ' . MAX_PANJANG_CATATAN . ' karakter ditolak', true, $e->getMessage());
}

// ============================================================================
// GRUP 5: Kuota penuh (berurutan)
// Catatan: Ini adalah uji berurutan (mengisi kuota lalu mengirim pesanan ke-6).
// Uji konkurensi sungguhan (dua proses paralel bersamaan) belum ada.
// ============================================================================
echo "\n--- Grup 5: Kuota penuh (berurutan) ---\n";

$id_dummy_penuh = [];
$stmt_dummy = $pdo->prepare(
    "INSERT INTO pesanan
        (nomor_pesanan,id_produk,nama_pemesan,no_hp,nama_penerima,
         metode,tanggal_pengerjaan,nominal_uang,
         biaya_kemasan,total_harga,jumlah_dp,batas_bayar,status)
     VALUES (?,1,'Dummy Kuota','0800-0000','Dummy Penerima',
             'ambil',?,0,0,100000,50000,NOW() + INTERVAL 24 HOUR,'dikonfirmasi')"
);

$bagian_tgl_penuh = str_replace('-', '', $TGL_PENUH);
for ($i = 0; $i < 5; $i++) {
    $no = 'UJI-' . $bagian_tgl_penuh . '-' . str_pad((string)random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
    $stmt_dummy->execute([$no, $TGL_PENUH]);
    $id_dummy_penuh[] = (int) $pdo->lastInsertId();
}

try {
    simpan_pesanan($pdo, array_merge($dasar_valid, [
        'nama_pemesan'       => 'Uji Kuota Penuh',
        'no_hp'              => '0811-9999-9999',
        'nama_penerima'      => 'Penerima Kuota',
        'tanggal_pengerjaan' => $TGL_PENUH,
    ]));
    catat('TC-P12', "Kuota penuh (berurutan) ditolak ({$TGL_PENUH})", false, 'Tidak ada galat');
} catch (GalatPesanan $e) {
    $ada_pesan = stripos($e->getMessage(), 'kuota') !== false
              || stripos($e->getMessage(), 'habis') !== false
              || stripos($e->getMessage(), 'penuh') !== false;
    catat('TC-P12', "Kuota penuh (berurutan) ditolak ({$TGL_PENUH})", $ada_pesan, $e->getMessage());
}

// Hapus hanya ID yang dibuat oleh skrip uji ini
foreach ($id_dummy_penuh as $id_hapus) {
    bersihkan_berdasarkan_id($pdo, $id_hapus);
}

// ============================================================================
// RINGKASAN
// ============================================================================
$total = $lulus + $gagal;
echo "\n========================================================\n";
echo "  RINGKASAN HASIL UJI KF-07\n";
echo "========================================================\n";
echo "  Total kasus : {$total}\n";
echo "  Lulus       : {$lulus}\n";
echo "  Gagal       : {$gagal}\n";
echo "========================================================\n";

exit($gagal > 0 ? 1 : 0);
