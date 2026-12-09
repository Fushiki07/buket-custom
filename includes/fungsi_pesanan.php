<?php
/**
 * Penyimpanan Pesanan (KF-07)
 *
 * Menyediakan satu fungsi publik: simpan_pesanan()
 *
 * Yang dikerjakan fungsi ini:
 *   1. Hitung harga (memanggil fungsi_harga.php) → TIDAK menerima harga dari formulir.
 *   2. Periksa tanggal & kuota (memanggil fungsi_kuota.php).
 *   3. BUKA TRANSAKSI + kunci baris kuota (SELECT … FOR UPDATE) → cegah race condition.
 *   4. Periksa ulang kuota di dalam transaksi (aman dari dua pelanggan bersamaan).
 *   5. Buat nomor pesanan unik (format BKT-YYYYMMDD-XXXX, coba ulang jika bentrok).
 *   6. INSERT pesanan + detail_pesanan dalam SATU transaksi → COMMIT atau ROLLBACK.
 *   7. Kembalikan array ringkasan pesanan (nomor, DP, batas bayar, dsb.).
 *
 * File ini TIDAK mencetak HTML. Pemanggil bertanggung jawab menampilkan hasilnya.
 *
 * Ketergantungan:
 *   - includes/fungsi_harga.php  (hitung_harga_pesanan, GalatHarga)
 *   - includes/fungsi_kuota.php  (periksa_tanggal_pesanan, GalatKuota)
 */

require_once __DIR__ . '/fungsi_harga.php';
require_once __DIR__ . '/fungsi_kuota.php';

// ============================================================================
// KONSTANTA BATAS PANJANG ISIAN
// ============================================================================

// Sesuai skema kolom VARCHAR(100) dan VARCHAR(20) pada tabel pesanan
const MAX_PANJANG_NAMA  = 100;
const MAX_PANJANG_NO_HP = 20;

// ASUMSI SIMULASI (belum dikonfirmasi pemilik usaha): batas wajar panjang kartu ucapan dan catatan
const MAX_PANJANG_KARTU_UCAPAN = 500;
const MAX_PANJANG_CATATAN      = 500;

/**
 * Pengecualian khusus untuk proses penyimpanan pesanan (KF-07).
 * Pesan berbahasa Indonesia, ramah pengguna, tanpa bocoran internal sistem.
 */
class GalatPesanan extends Exception
{
}

/**
 * Membuat nomor pesanan unik berformat BKT-YYYYMMDD-XXXX.
 *
 * Mencoba hingga $maks_coba kali dengan angka acak di akhir.
 * Jika setelah semua percobaan masih bentrok, lempar GalatPesanan.
 *
 * @param PDO    $pdo       Koneksi basis data (dalam transaksi)
 * @param string $tanggal   Tanggal format Y-m-d
 * @param int    $maks_coba Jumlah maksimal percobaan (bawaan 5)
 * @return string Nomor pesanan unik, mis. BKT-20261205-3741
 * @throws GalatPesanan Jika gagal mendapat nomor unik setelah semua percobaan
 */
function buat_nomor_pesanan(PDO $pdo, string $tanggal, int $maks_coba = 5): string
{
    // Format tanggal untuk nomor: YYYYMMDD
    $bagian_tanggal = str_replace('-', '', $tanggal);

    $stmt_cek = $pdo->prepare(
        'SELECT COUNT(*) FROM pesanan WHERE nomor_pesanan = ?'
    );

    for ($i = 0; $i < $maks_coba; $i++) {
        // 4 digit acak: 1000–9999
        $acak  = str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
        $nomor = "BKT-{$bagian_tanggal}-{$acak}";

        $stmt_cek->execute([$nomor]);
        if ((int) $stmt_cek->fetchColumn() === 0) {
            return $nomor;
        }
    }

    throw new GalatPesanan(
        'Sistem gagal membuat nomor pesanan unik. Silakan coba lagi dalam beberapa saat.'
    );
}

/**
 * Menyimpan satu pesanan lengkap ke basis data dalam satu transaksi atomik.
 *
 * DATA YANG DITERIMA dari formulir (semua harus sudah disanitasi oleh pemanggil):
 *   $data = [
 *     'id_produk'       => int,    // ID produk dari tabel produk
 *     'komponen'        => array,  // [['id_komponen'=>int,'jumlah'=>int], ...]
 *     'nominal_uang'    => int,    // 0 untuk buket bunga
 *     'nama_pemesan'    => string,
 *     'no_hp'           => string,
 *     'nama_penerima'   => string,
 *     'metode'          => string, // 'ambil' atau 'kirim'
 *     'alamat'          => string|null, // wajib jika metode='kirim'
 *     'tanggal_pengerjaan' => string, // Y-m-d
 *     'kartu_ucapan'    => string|null,
 *     'catatan'         => string|null,
 *   ]
 *
 * CATATAN KEAMANAN:
 *   - Harga TIDAK diambil dari $data; selalu dihitung ulang dari basis data.
 *   - Kuota diperiksa DUA KALI: sekali sebelum transaksi (ramah pengguna),
 *     sekali di dalam transaksi dengan FOR UPDATE (aman dari race condition).
 *
 * @param PDO   $pdo  Koneksi basis data
 * @param array $data Data pesanan dari formulir
 * @return array Ringkasan pesanan:
 *   ['nomor_pesanan', 'total_harga', 'jumlah_dp', 'batas_bayar', 'id_pesanan']
 * @throws GalatPesanan  Jika validasi gagal atau kuota habis
 * @throws GalatHarga    Jika kalkulasi harga gagal (produk nonaktif, komponen salah, dsb.)
 * @throws GalatKuota    Jika pengaturan kuota/lead_time tidak ada di basis data
 * @throws PDOException  Jika terjadi kesalahan basis data yang tidak terduga
 */
function simpan_pesanan(PDO $pdo, array $data): array
{
    // -------------------------------------------------------------------------
    // 1. Validasi isian wajib (sisi server, KF-04)
    // -------------------------------------------------------------------------
    $wajib = ['id_produk', 'nama_pemesan', 'no_hp', 'nama_penerima', 'metode', 'tanggal_pengerjaan'];
    foreach ($wajib as $kunci) {
        if (empty($data[$kunci])) {
            throw new GalatPesanan("Isian '{$kunci}' tidak boleh kosong.");
        }
    }

    $id_produk         = (int) $data['id_produk'];
    $komponen          = isset($data['komponen']) && is_array($data['komponen'])
                         ? $data['komponen'] : [];
    $nominal_uang      = isset($data['nominal_uang']) ? (int) $data['nominal_uang'] : 0;
    $nama_pemesan      = trim((string) $data['nama_pemesan']);
    $no_hp             = trim((string) $data['no_hp']);
    $nama_penerima     = trim((string) $data['nama_penerima']);
    $metode            = (string) $data['metode'];
    $alamat            = isset($data['alamat']) ? trim((string) $data['alamat']) : null;
    $tanggal           = trim((string) $data['tanggal_pengerjaan']);
    $kartu_ucapan      = isset($data['kartu_ucapan']) ? trim((string) $data['kartu_ucapan']) : null;
    $catatan           = isset($data['catatan']) ? trim((string) $data['catatan']) : null;

    // Normalisasi string kosong menjadi null
    $alamat       = ($alamat === '') ? null : $alamat;
    $kartu_ucapan = ($kartu_ucapan === '') ? null : $kartu_ucapan;
    $catatan      = ($catatan === '') ? null : $catatan;

    // Pastikan isian teks wajib tidak hanya berisi spasi
    if ($nama_pemesan === '' || $no_hp === '' || $nama_penerima === '' || $tanggal === '') {
        throw new GalatPesanan('Data pemesan, nomor HP, penerima, dan tanggal pengerjaan wajib diisi.');
    }

    // Validasi panjang nama_pemesan & nama_penerima (maksimal 100 karakter)
    if (mb_strlen($nama_pemesan, 'UTF-8') > MAX_PANJANG_NAMA) {
        throw new GalatPesanan('Nama pemesan maksimal ' . MAX_PANJANG_NAMA . ' karakter.');
    }
    if (mb_strlen($nama_penerima, 'UTF-8') > MAX_PANJANG_NAMA) {
        throw new GalatPesanan('Nama penerima maksimal ' . MAX_PANJANG_NAMA . ' karakter.');
    }

    // Validasi format & panjang no_hp (hanya angka, spasi, +, -, maksimal 20 karakter)
    if (!preg_match('/^[0-9+\-\s]+$/', $no_hp)) {
        throw new GalatPesanan('Nomor HP hanya boleh berisi angka, spasi, tanda +, dan tanda -.');
    }
    if (mb_strlen($no_hp, 'UTF-8') > MAX_PANJANG_NO_HP) {
        throw new GalatPesanan('Nomor HP maksimal ' . MAX_PANJANG_NO_HP . ' karakter.');
    }

    // Validasi panjang wajar kartu_ucapan & catatan (asumsi simulasi)
    if ($kartu_ucapan !== null && mb_strlen($kartu_ucapan, 'UTF-8') > MAX_PANJANG_KARTU_UCAPAN) {
        throw new GalatPesanan('Kartu ucapan maksimal ' . MAX_PANJANG_KARTU_UCAPAN . ' karakter.');
    }
    if ($catatan !== null && mb_strlen($catatan, 'UTF-8') > MAX_PANJANG_CATATAN) {
        throw new GalatPesanan('Catatan pesanan maksimal ' . MAX_PANJANG_CATATAN . ' karakter.');
    }

    // Validasi metode
    if (!in_array($metode, ['ambil', 'kirim'], true)) {
        throw new GalatPesanan("Metode pengiriman harus 'ambil' atau 'kirim'.");
    }

    // Alamat wajib jika metode kirim
    if ($metode === 'kirim' && empty($alamat)) {
        throw new GalatPesanan('Alamat pengiriman wajib diisi untuk metode kirim.');
    }

    // -------------------------------------------------------------------------
    // 2. Kalkulasi harga dari basis data (TIDAK menerima harga dari formulir)
    // -------------------------------------------------------------------------
    $rincian = hitung_harga_pesanan($pdo, $id_produk, $komponen, $nominal_uang);

    // -------------------------------------------------------------------------
    // 3. Pra-pemeriksaan tanggal & kuota (untuk pesan ramah pengguna sebelum kunci DB)
    // -------------------------------------------------------------------------
    $hasil_periksa = periksa_tanggal_pesanan($pdo, $tanggal);
    if (!$hasil_periksa['boleh']) {
        throw new GalatPesanan($hasil_periksa['pesan']);
    }

    // -------------------------------------------------------------------------
    // 4. Ambil pengaturan batas_bayar_jam
    // -------------------------------------------------------------------------
    // Gunakan ambil_pengaturan() dari fungsi_harga.php dan pastikan bernilai > 0
    $batas_bayar_jam = ambil_pengaturan($pdo, 'batas_bayar_jam');
    if ($batas_bayar_jam <= 0) {
        throw new GalatPesanan("Pengaturan 'batas_bayar_jam' harus bernilai lebih dari 0.");
    }

    // -------------------------------------------------------------------------
    // 5. BUKA TRANSAKSI (dengan 1 kali coba ulang bila terjadi deadlock / lock wait)
    // -------------------------------------------------------------------------
    $maks_percobaan_lock = 2; // 1 percobaan awal + 1 kali coba ulang
    for ($percobaan_lock = 0; $percobaan_lock < $maks_percobaan_lock; $percobaan_lock++) {
        $pdo->beginTransaction();

        try {
            // -----------------------------------------------------------------
            // 6. Kunci baris kuota dengan SELECT … FOR UPDATE (cegah race condition)
            //    Hitung ulang pesanan aktif di dalam transaksi — aman dari dua
            //    pelanggan yang memesan slot terakhir bersamaan.
            // -----------------------------------------------------------------
            $kuota_harian = _ambil_pengaturan_kuota($pdo, 'kuota_harian');

            $stmt_kunci = $pdo->prepare(
                "SELECT COUNT(*) FROM pesanan
                 WHERE tanggal_pengerjaan = ?
                   AND status NOT IN ('dibatalkan', 'kedaluwarsa')
                 FOR UPDATE"
            );
            $stmt_kunci->execute([$tanggal]);
            $terpakai = (int) $stmt_kunci->fetchColumn();

            if ($terpakai >= $kuota_harian) {
                // Kuota baru saja habis (race condition terjadi) → tolak
                $pdo->rollBack();
                throw new GalatPesanan(
                    "Maaf, kuota untuk tanggal {$tanggal} baru saja habis dipesan oleh pelanggan lain. "
                    . "Silakan pilih tanggal lain."
                );
            }

            // -----------------------------------------------------------------
            // 7-9. Buat nomor pesanan unik, hitung batas bayar, lalu INSERT pesanan
            //      Jika INSERT bentrok UNIQUE nomor_pesanan (SQLSTATE 23000),
            //      coba ulang dengan nomor baru hingga maksimal 5 kali.
            // -----------------------------------------------------------------
            $tz          = new DateTimeZone('Asia/Jakarta');
            $sekarang    = new DateTime('now', $tz);
            $batas_bayar = (clone $sekarang)
                ->modify("+{$batas_bayar_jam} hours")
                ->format('Y-m-d H:i:s');

            $id_pelanggan = null;
            if (!empty($data['id_pelanggan'])) {
                $id_pelanggan = (int) $data['id_pelanggan'];
            } elseif (!empty($_SESSION['id_pelanggan'])) {
                $id_pelanggan = (int) $_SESSION['id_pelanggan'];
            }

            $stmt_pesanan = $pdo->prepare(
                "INSERT INTO pesanan
                    (nomor_pesanan, id_pelanggan, id_produk, nama_pemesan, no_hp, nama_penerima,
                     metode, alamat, tanggal_pengerjaan, nominal_uang,
                     kartu_ucapan, catatan,
                     biaya_kemasan, total_harga, jumlah_dp, batas_bayar,
                     status, dp_terverifikasi)
                 VALUES
                    (?, ?, ?, ?, ?, ?,
                     ?, ?, ?, ?,
                     ?, ?,
                     ?, ?, ?, ?,
                     'menunggu_pembayaran', 0)"
            );

            $nomor_pesanan = '';
            $maks_coba_insert = 5;
            $berhasil_insert = false;

            for ($percobaan = 0; $percobaan < $maks_coba_insert; $percobaan++) {
                $nomor_pesanan = buat_nomor_pesanan($pdo, $tanggal);
                try {
                    $stmt_pesanan->execute([
                        $nomor_pesanan,
                        $id_pelanggan,
                        $rincian['id_produk'],
                        $nama_pemesan,
                        $no_hp,
                        $nama_penerima,
                        $metode,
                        $alamat,
                        $tanggal,
                        $rincian['nominal_uang'],
                        $kartu_ucapan,
                        $catatan,
                        $rincian['biaya_kemasan'],
                        $rincian['total'],
                        $rincian['jumlah_dp'],
                        $batas_bayar,
                    ]);
                    $berhasil_insert = true;
                    break;
                } catch (PDOException $e) {
                    // Jika bentrok UNIQUE nomor_pesanan (23000 / 1062), coba ulang nomor baru
                    if ($e->getCode() === '23000' && strpos($e->getMessage(), 'nomor_pesanan') !== false) {
                        continue;
                    }
                    throw $e;
                }
            }

            if (!$berhasil_insert) {
                throw new GalatPesanan(
                    'Sistem gagal membuat nomor pesanan unik. Silakan coba lagi dalam beberapa saat.'
                );
            }

            $id_pesanan = (int) $pdo->lastInsertId();

            // -----------------------------------------------------------------
            // 10. INSERT baris-baris detail_pesanan (komponen terpilih)
            //     Nama dan harga disalin dari basis data (bukan dari formulir)
            //     agar perubahan harga katalog tidak mempengaruhi pesanan lama.
            // -----------------------------------------------------------------
            if (!empty($rincian['detail_pesanan'])) {
                $stmt_detail = $pdo->prepare(
                    "INSERT INTO detail_pesanan
                        (id_pesanan, id_komponen, tipe, nama_komponen, jumlah, harga_satuan)
                     VALUES (?, ?, ?, ?, ?, ?)"
                );
                foreach ($rincian['detail_pesanan'] as $baris) {
                    $stmt_detail->execute([
                        $id_pesanan,
                        $baris['id_komponen'],
                        $baris['tipe'],
                        $baris['nama_komponen'],
                        $baris['jumlah'],
                        $baris['harga_satuan'],
                    ]);
                }
            }

            // -----------------------------------------------------------------
            // 11. COMMIT — semua berhasil
            // -----------------------------------------------------------------
            $pdo->commit();
            break; // keluar dari loop percobaan lock

        } catch (GalatPesanan $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            // Tangani deadlock (SQLSTATE 40001 / MySQL 1213) dan lock wait timeout (MySQL 1205)
            $kode_mysql = (int) ($e->errorInfo[1] ?? 0);
            $adalah_lock_error = ($e->getCode() === '40001') || in_array($kode_mysql, [1213, 1205], true);

            if ($adalah_lock_error) {
                if ($percobaan_lock < $maks_percobaan_lock - 1) {
                    // Rollback sudah dilakukan; lakukan 1 kali coba ulang
                    continue;
                }
                throw new GalatPesanan('Server sedang sibuk, silakan coba lagi.');
            }

            throw $e;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    // -------------------------------------------------------------------------
    // 12. Kembalikan ringkasan hasil yang dibutuhkan halaman konfirmasi (KF-07)
    // -------------------------------------------------------------------------
    return [
        'id_pesanan'    => $id_pesanan,
        'nomor_pesanan' => $nomor_pesanan,
        'total_harga'   => $rincian['total'],
        'jumlah_dp'     => $rincian['jumlah_dp'],
        'sisa_pelunasan'=> $rincian['sisa_pelunasan'],
        'batas_bayar'   => $batas_bayar,
        'metode'        => $metode,
        'tanggal_pengerjaan' => $tanggal,
    ];
}
