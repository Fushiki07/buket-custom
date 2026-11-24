<?php
/**
 * Logika dan Perhitungan Harga Buket (KF-05)
 *
 * Berisi fungsi murni perhitungan total & DP, fungsi pembaca pengaturan,
 * serta fungsi kalkulasi pesanan berbasis basis data dengan validasi ketat.
 */

// ============================================================================
// KONSTANTA ATURAN VALIDASI (ASUMSI SIMULASI)
// ============================================================================

// ASUMSI SIMULASI (belum dikonfirmasi pemilik usaha): batas minimal jumlah per komponen
const MIN_JUMLAH_KOMPONEN = 1;

// ASUMSI SIMULASI (belum dikonfirmasi pemilik usaha): batas maksimal jumlah per komponen
const MAX_JUMLAH_KOMPONEN = 20;

// ASUMSI SIMULASI (belum dikonfirmasi pemilik usaha): batas maksimal nominal uang untuk buket uang (Rp10.000.000)
const MAX_NOMINAL_UANG = 10000000;

// Batas nilai maksimum kolom DECIMAL(12,0) pada skema tabel MySQL db_buket
const MAX_TOTAL_DECIMAL12 = 999999999999;

/**
 * Pengecualian khusus untuk kesalahan validasi atau kalkulasi harga.
 * Menyimpan pesan kesalahan berbahasa Indonesia yang ramah pengguna
 * tanpa menampilkan detail kueri SQL maupun informasi internal sistem.
 */
class GalatHarga extends Exception
{
}

/**
 * Mengonversi nilai dari PDO (string/int) ke bilangan bulat integer murni.
 *
 * @param mixed $nilai Nilai yang akan dikonversi
 * @param string $nama_bidang Nama bidang untuk pesan galat
 * @return int Nilai integer yang valid
 * @throws GalatHarga Jika nilai bukan angka bulat yang valid
 */
function konversi_ke_int($nilai, string $nama_bidang): int
{
    if (is_int($nilai)) {
        return $nilai;
    }

    if (is_string($nilai)) {
        $nilai_bersih = trim($nilai);
        if (preg_match('/^-?\d+$/', $nilai_bersih)) {
            return (int) $nilai_bersih;
        }
    }

    throw new GalatHarga("Nilai {$nama_bidang} harus berupa bilangan bulat yang valid.");
}

/**
 * Menghitung total harga buket (fungsi murni).
 *
 * Rumus AB-06:
 * Total = harga_dasar + subtotal_komponen + nominal_uang + biaya_kemasan
 *
 * @param int $harga_dasar Harga dasar produk buket (rupiah)
 * @param int|array $komponen Total subtotal komponen (int) atau array daftar item komponen
 * @param int $nominal_uang Nominal uang lembaran khusus buket uang (rupiah)
 * @param int $biaya_kemasan Biaya kemasan dari pengaturan (rupiah)
 * @return int Total harga pesanan dalam rupiah
 * @throws GalatHarga Jika total melebihi kapasitas kolom basis data
 */
function hitung_total(int $harga_dasar, $komponen, int $nominal_uang, int $biaya_kemasan): int
{
    if ($harga_dasar < 0) {
        throw new GalatHarga('Harga dasar produk tidak boleh bernilai negatif.');
    }
    if ($nominal_uang < 0) {
        throw new GalatHarga('Nominal uang tidak boleh bernilai negatif.');
    }
    if ($biaya_kemasan < 0) {
        throw new GalatHarga('Biaya kemasan tidak boleh bernilai negatif.');
    }

    if (is_array($komponen)) {
        $subtotal_komponen = 0;
        foreach ($komponen as $item) {
            if (is_array($item)) {
                if (isset($item['subtotal'])) {
                    $subtotal_komponen += (int) $item['subtotal'];
                } elseif (isset($item['harga_satuan'], $item['jumlah'])) {
                    $subtotal_komponen += ((int) $item['harga_satuan']) * ((int) $item['jumlah']);
                }
            } elseif (is_numeric($item)) {
                $subtotal_komponen += (int) $item;
            }
        }
    } else {
        $subtotal_komponen = (int) $komponen;
    }

    if ($subtotal_komponen < 0) {
        throw new GalatHarga('Subtotal komponen tidak boleh bernilai negatif.');
    }

    $total = $harga_dasar + $subtotal_komponen + $nominal_uang + $biaya_kemasan;

    if ($total > MAX_TOTAL_DECIMAL12) {
        throw new GalatHarga('Total harga pesanan melebihi batas maksimum sistem.');
    }

    return $total;
}

/**
 * Menghitung besaran Uang Muka (DP) dengan pembulatan setengah ke atas (fungsi murni).
 *
 * Menggunakan aritmetika integer murni: intdiv(($total * $persen_dp) + 50, 100).
 * Pilihan metode ini menghindari ketidakakuratan bilangan pecahan (float) biner
 * pada sistem komputer, menghasilkan pembulatan tepat ke rupiah penuh terdekat
 * (desimal >= 0.5 membulat ke atas, desimal < 0.5 membulat ke bawah).
 *
 * @param int $total Total harga pesanan (rupiah)
 * @param int $persen_dp Persentase DP (0 sampai 100)
 * @return int Besaran DP dalam rupiah penuh
 * @throws GalatHarga Jika total negatif atau persen_dp di luar rentang 0 s.d. 100
 */
function hitung_dp(int $total, int $persen_dp): int
{
    if ($total < 0) {
        throw new GalatHarga('Total harga pesanan tidak boleh bernilai negatif.');
    }

    if ($persen_dp < 0 || $persen_dp > 100) {
        throw new GalatHarga('Persentase DP harus berada di antara rentang 0 sampai 100 persen.');
    }

    return intdiv(($total * $persen_dp) + 50, 100);
}

/**
 * Mengambil nilai pengaturan dari basis data secara dinamis.
 *
 * JANGAN PERNAH memakai nilai bawaan diam-diam. Jika kunci tidak ada, bernilai negatif,
 * atau persen di luar 0-100, fungsi ini wajib melempar GalatHarga.
 *
 * @param PDO $pdo Koneksi basis data
 * @param string $kunci Kunci pengaturan yang dicari
 * @return int Nilai pengaturan dalam integer
 * @throws GalatHarga Jika pengaturan tidak ada atau tidak valid
 */
function ambil_pengaturan(PDO $pdo, string $kunci): int
{
    $stmt = $pdo->prepare('SELECT nilai FROM pengaturan WHERE kunci = ?');
    $stmt->execute([$kunci]);
    $baris = $stmt->fetch();

    if ($baris === false || !isset($baris['nilai'])) {
        throw new GalatHarga("Pengaturan '{$kunci}' tidak ditemukan pada basis data.");
    }

    $nilai_int = konversi_ke_int($baris['nilai'], "pengaturan '{$kunci}'");

    if ($kunci === 'biaya_kemasan' && $nilai_int < 0) {
        throw new GalatHarga('Pengaturan biaya kemasan tidak boleh bernilai negatif.');
    }

    if ($kunci === 'persen_dp' && ($nilai_int < 0 || $nilai_int > 100)) {
        throw new GalatHarga('Pengaturan persentase DP harus berada di antara 0 sampai 100.');
    }

    if ($nilai_int < 0) {
        throw new GalatHarga("Pengaturan '{$kunci}' tidak boleh bernilai negatif.");
    }

    return $nilai_int;
}

/**
 * Menghitung harga pesanan lengkap berdasarkan data tepercaya dari basis data.
 *
 * TIDAK MENERIMA harga dari kiriman formulir/luar dalam bentuk apa pun.
 * Hanya menerima ID produk, daftar (ID komponen, jumlah), dan nominal uang.
 *
 * @param PDO $pdo Koneksi basis data PDO
 * @param int $id_produk ID produk dari tabel produk
 * @param array $komponen_pilihan Daftar komponen, format: [['id_komponen' => int, 'jumlah' => int], ...]
 * @param int $nominal_uang Nominal uang (hanya untuk buket jenis 'uang')
 * @return array Rincian harga siap pakai untuk KF-07
 * @throws GalatHarga Jika terdapat ketidaksesuaian data atau aturan bisnis
 */
function hitung_harga_pesanan(PDO $pdo, int $id_produk, array $komponen_pilihan = [], int $nominal_uang = 0): array
{
    if ($id_produk <= 0) {
        throw new GalatHarga('ID produk tidak valid.');
    }

    // 1. Ambil data produk asli dari basis data
    $stmt_produk = $pdo->prepare('SELECT id_produk, nama, jenis, harga_dasar, aktif FROM produk WHERE id_produk = ?');
    $stmt_produk->execute([$id_produk]);
    $produk = $stmt_produk->fetch();

    if (!$produk) {
        throw new GalatHarga('Produk yang dipilih tidak ditemukan.');
    }

    if ((int) $produk['aktif'] !== 1) {
        throw new GalatHarga("Produk '{$produk['nama']}' sedang tidak aktif dan tidak dapat dipesan.");
    }

    $harga_dasar = konversi_ke_int($produk['harga_dasar'], 'harga dasar produk');
    $jenis_produk = (string) $produk['jenis'];

    // 2. Validasi nominal uang sesuai jenis produk
    if ($jenis_produk === 'bunga') {
        if ($nominal_uang !== 0) {
            throw new GalatHarga('Produk buket bunga tidak boleh memiliki nominal uang.');
        }
    } elseif ($jenis_produk === 'uang') {
        if ($nominal_uang <= 0) {
            throw new GalatHarga('Nominal uang untuk buket uang wajib lebih dari 0.');
        }
        if ($nominal_uang > MAX_NOMINAL_UANG) {
            throw new GalatHarga('Nominal uang melebihi batas maksimal Rp' . number_format(MAX_NOMINAL_UANG, 0, ',', '.') . '.');
        }
    } else {
        throw new GalatHarga('Jenis produk tidak dikenal oleh sistem.');
    }

    // 3. Validasi komponen terpilih dan ambil harga asli dari basis data
    $detail_pesanan = [];
    $subtotal_komponen = 0;
    $id_komponen_terpilih = [];
    $jumlah_tipe_ukuran = 0;
    $jumlah_tipe_pembungkus = 0;

    $stmt_komponen = $pdo->prepare('SELECT id_komponen, tipe, nama, tambahan_harga, aktif FROM komponen WHERE id_komponen = ?');

    foreach ($komponen_pilihan as $kunci => $item) {
        // Mendukung format asosiatif maupun list: ['id_komponen' => x, 'jumlah' => y] atau [x => y]
        if (is_array($item)) {
            $id_komp = isset($item['id_komponen']) ? (int) $item['id_komponen'] : (isset($item['id']) ? (int) $item['id'] : 0);
            $jumlah = isset($item['jumlah']) ? (int) $item['jumlah'] : 0;
        } else {
            $id_komp = (int) $kunci;
            $jumlah = (int) $item;
        }

        if ($id_komp <= 0) {
            throw new GalatHarga('ID komponen tidak valid.');
        }

        // Aturan: ID komponen kembar dalam satu pesanan ditolak
        if (in_array($id_komp, $id_komponen_terpilih, true)) {
            throw new GalatHarga('Komponen tidak boleh dipilih lebih dari satu kali dalam satu pesanan.');
        }
        $id_komponen_terpilih[] = $id_komp;

        // Aturan: Batas jumlah komponen 1 s.d. 20 (konstanta asumsi simulasi)
        if ($jumlah < MIN_JUMLAH_KOMPONEN || $jumlah > MAX_JUMLAH_KOMPONEN) {
            throw new GalatHarga(
                "Jumlah komponen harus berupa bilangan bulat antara " . MIN_JUMLAH_KOMPONEN . " sampai " . MAX_JUMLAH_KOMPONEN . "."
            );
        }

        $stmt_komponen->execute([$id_komp]);
        $komp = $stmt_komponen->fetch();

        if (!$komp) {
            throw new GalatHarga("Komponen dengan ID {$id_komp} tidak ditemukan.");
        }

        if ((int) $komp['aktif'] !== 1) {
            throw new GalatHarga("Komponen '{$komp['nama']}' sedang tidak aktif dan tidak dapat dipilih.");
        }

        $tipe = (string) $komp['tipe'];

        // Aturan: paling banyak 1 bertipe 'ukuran' dan paling banyak 1 bertipe 'pembungkus'
        if ($tipe === 'ukuran') {
            $jumlah_tipe_ukuran++;
            if ($jumlah_tipe_ukuran > 1) {
                throw new GalatHarga('Pesanan hanya boleh memilih maksimal 1 komponen ukuran.');
            }
        } elseif ($tipe === 'pembungkus') {
            $jumlah_tipe_pembungkus++;
            if ($jumlah_tipe_pembungkus > 1) {
                throw new GalatHarga('Pesanan hanya boleh memilih maksimal 1 komponen pembungkus.');
            }
        }

        $harga_satuan = konversi_ke_int($komp['tambahan_harga'], "tambahan harga komponen '{$komp['nama']}'");
        $subtotal = $harga_satuan * $jumlah;
        $subtotal_komponen += $subtotal;

        // Nama kunci sesuai dengan kolom detail_pesanan di database
        $detail_pesanan[] = [
            'id_komponen'   => $id_komp,
            'tipe'          => $tipe,
            'nama_komponen' => (string) $komp['nama'],
            'jumlah'        => $jumlah,
            'harga_satuan'  => $harga_satuan,
            'subtotal'      => $subtotal,
        ];
    }

    // 4. Baca nilai pengaturan terkini dari basis data
    $biaya_kemasan = ambil_pengaturan($pdo, 'biaya_kemasan');
    $persen_dp = ambil_pengaturan($pdo, 'persen_dp');

    // 5. Kalkulasi total harga dan uang muka (DP)
    $total = hitung_total($harga_dasar, $subtotal_komponen, $nominal_uang, $biaya_kemasan);
    $jumlah_dp = hitung_dp($total, $persen_dp);
    $sisa_pelunasan = $total - $jumlah_dp;

    // 6. Kembalikan rincian siap pakai untuk transaksi KF-07
    return [
        'id_produk'      => $id_produk,
        'jenis'          => $jenis_produk,
        'harga_dasar'    => $harga_dasar,
        'detail_pesanan' => $detail_pesanan,
        'nominal_uang'   => $nominal_uang,
        'biaya_kemasan'  => $biaya_kemasan,
        'total'          => $total,
        'persen_dp'      => $persen_dp,
        'jumlah_dp'      => $jumlah_dp,
        'sisa_pelunasan' => $sisa_pelunasan,
    ];
}
