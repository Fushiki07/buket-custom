<?php
/**
 * Logika Pengelolaan Pesanan oleh Admin: Konfirmasi DP (KF-11) & Ubah Status (KF-12)
 *
 * Berisi fungsi backend murni tanpa keluaran HTML dan tanpa ketergantungan
 * pada sesi HTTP agar dapat dipanggil dari halaman admin maupun skrip uji CLI.
 *
 * ATURAN BISNIS TERKAIT (docs/SRS.md):
 *   - AB-05: Pesanan pasti dan masuk jadwal setelah admin memverifikasi DP manual.
 *   - AB-07: Urutan status: menunggu_pembayaran -> dikonfirmasi -> diproses -> siap -> selesai;
 *            serta status akhir dibatalkan dan kedaluwarsa.
 *   - KNF-06: Perubahan status dilakukan dalam transaksi database dengan penguncian baris
 *             (SELECT ... FOR UPDATE) agar terhindar dari race condition.
 */

/**
 * Pengecualian khusus untuk kesalahan pengelolaan status atau DP pesanan oleh admin.
 * Menyimpan pesan berbahasa Indonesia yang jelas tanpa detail internal SQL.
 */
class GalatAdminPesanan extends Exception
{
}

// Daftar seluruh nilai ENUM kolom `status` pada tabel `pesanan` (database/db_buket.sql)
const STATUS_PESANAN_VALID = [
    'menunggu_pembayaran',
    'dikonfirmasi',
    'diproses',
    'siap',
    'selesai',
    'dibatalkan',
    'kedaluwarsa',
];

// Peta transisi status yang diizinkan oleh ubah_status_pesanan() sesuai AB-07.
// Catatan: transisi 'menunggu_pembayaran' -> 'dikonfirmasi' sengaja TIDAK ada di sini
// karena wajib melalui fungsi konfirmasi_dp() agar dp_terverifikasi ikut diperbarui.
const TRANSISI_STATUS_AB07 = [
    'menunggu_pembayaran' => ['dibatalkan', 'kedaluwarsa'],
    'dikonfirmasi'        => ['diproses', 'dibatalkan'],
    'diproses'            => ['siap', 'dibatalkan'],
    'siap'                => ['selesai', 'dibatalkan'],
    'selesai'             => [],
    'dibatalkan'          => [],
    'kedaluwarsa'         => [],
];

/**
 * Memeriksa apakah perpindahan dari $status_lama ke $status_baru sah
 * menurut aturan alur status AB-07 (untuk fungsi ubah_status_pesanan).
 *
 * @param string $status_lama Status pesanan saat ini
 * @param string $status_baru Status tujuan yang diinginkan
 * @return bool True jika transisi diizinkan, false jika tidak
 */
function transisi_status_sah(string $status_lama, string $status_baru): bool
{
    if (!isset(TRANSISI_STATUS_AB07[$status_lama])) {
        return false;
    }

    return in_array($status_baru, TRANSISI_STATUS_AB07[$status_lama], true);
}

/**
 * Mencatat konfirmasi pembayaran DP manual oleh admin (KF-11).
 *
 * Mengubah `dp_terverifikasi` menjadi 1 dan `status` menjadi `'dikonfirmasi'`
 * dalam satu transaksi atomik dengan penguncian baris (FOR UPDATE).
 *
 * @param PDO      $pdo        Koneksi basis data
 * @param int      $id_pesanan ID pesanan yang akan dikonfirmasi DP-nya
 * @param int|null $id_admin   ID admin yang melakukan konfirmasi (opsional, untuk pencatatan pemanggil)
 * @return array Ringkasan hasil konfirmasi:
 *   ['id_pesanan', 'nomor_pesanan', 'status_lama', 'status_baru', 'dp_terverifikasi']
 * @throws GalatAdminPesanan Jika pesanan tidak ditemukan, DP sudah terverifikasi, atau status tidak sah
 */
function konfirmasi_dp(PDO $pdo, int $id_pesanan, ?int $id_admin = null): array
{
    if ($id_pesanan <= 0) {
        throw new GalatAdminPesanan('Pesanan tidak ditemukan.');
    }

    // Parameter $id_admin disiapkan untuk pencatatan oleh pemanggil bila diperlukan di masa depan.
    unset($id_admin);

    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare(
            'SELECT id_pesanan, nomor_pesanan, status, dp_terverifikasi
             FROM pesanan
             WHERE id_pesanan = ?
             FOR UPDATE'
        );
        $stmt->execute([$id_pesanan]);
        $baris = $stmt->fetch();

        if ($baris === false) {
            $pdo->rollBack();
            throw new GalatAdminPesanan('Pesanan tidak ditemukan.');
        }

        if ((int) $baris['dp_terverifikasi'] === 1) {
            $pdo->rollBack();
            throw new GalatAdminPesanan('DP untuk pesanan ini sudah terverifikasi sebelumnya.');
        }

        $status_lama = (string) $baris['status'];
        if ($status_lama !== 'menunggu_pembayaran') {
            $pdo->rollBack();
            throw new GalatAdminPesanan(
                "Konfirmasi DP ditolak karena status pesanan saat ini adalah '{$status_lama}'."
            );
        }

        $stmt_update = $pdo->prepare(
            "UPDATE pesanan
             SET dp_terverifikasi = 1, status = 'dikonfirmasi'
             WHERE id_pesanan = ?"
        );
        $stmt_update->execute([$id_pesanan]);

        $pdo->commit();

        return [
            'id_pesanan'       => (int) $baris['id_pesanan'],
            'nomor_pesanan'    => (string) $baris['nomor_pesanan'],
            'status_lama'      => $status_lama,
            'status_baru'      => 'dikonfirmasi',
            'dp_terverifikasi' => 1,
        ];
    } catch (GalatAdminPesanan $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw new GalatAdminPesanan('Gagal memproses konfirmasi DP. Silakan coba lagi.');
    }
}

/**
 * Memperbarui status pesanan secara bertahap sesuai aturan AB-07 (KF-12).
 *
 * Menggunakan transaksi dan SELECT ... FOR UPDATE. Menolak perubahan ke
 * `'dikonfirmasi'` (harus melalui konfirmasi_dp) serta menolak lompatan,
 * kemunduran, atau perubahan pada status final.
 *
 * @param PDO    $pdo         Koneksi basis data
 * @param int    $id_pesanan  ID pesanan yang akan diperbarui
 * @param string $status_baru Status tujuan
 * @return array Ringkasan perubahan:
 *   ['id_pesanan', 'nomor_pesanan', 'status_lama', 'status_baru']
 * @throws GalatAdminPesanan Jika pesanan tidak ada, status tidak valid, atau transisi ditolak
 */
function ubah_status_pesanan(PDO $pdo, int $id_pesanan, string $status_baru): array
{
    if ($id_pesanan <= 0) {
        throw new GalatAdminPesanan('Pesanan tidak ditemukan.');
    }

    if (!in_array($status_baru, STATUS_PESANAN_VALID, true)) {
        throw new GalatAdminPesanan('Status pesanan tujuan tidak valid.');
    }

    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare(
            'SELECT id_pesanan, nomor_pesanan, status
             FROM pesanan
             WHERE id_pesanan = ?
             FOR UPDATE'
        );
        $stmt->execute([$id_pesanan]);
        $baris = $stmt->fetch();

        if ($baris === false) {
            $pdo->rollBack();
            throw new GalatAdminPesanan('Pesanan tidak ditemukan.');
        }

        if ($status_baru === 'dikonfirmasi') {
            $pdo->rollBack();
            throw new GalatAdminPesanan(
                "Status tidak dapat diubah ke 'dikonfirmasi' secara langsung. Gunakan konfirmasi_dp() agar verifikasi DP tercatat."
            );
        }

        $status_lama = (string) $baris['status'];
        if (!transisi_status_sah($status_lama, $status_baru)) {
            $pdo->rollBack();
            throw new GalatAdminPesanan(
                "Perubahan status dari '{$status_lama}' ke '{$status_baru}' tidak diizinkan."
            );
        }

        $stmt_update = $pdo->prepare(
            'UPDATE pesanan
             SET status = ?
             WHERE id_pesanan = ?'
        );
        $stmt_update->execute([$status_baru, $id_pesanan]);

        $pdo->commit();

        return [
            'id_pesanan'    => (int) $baris['id_pesanan'],
            'nomor_pesanan' => (string) $baris['nomor_pesanan'],
            'status_lama'   => $status_lama,
            'status_baru'   => $status_baru,
        ];
    } catch (GalatAdminPesanan $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw new GalatAdminPesanan('Gagal memperbarui status pesanan. Silakan coba lagi.');
    }
}

/**
 * Mengambil daftar pesanan untuk halaman admin (KF-10) dengan filter opsional.
 *
 * Filter yang didukung:
 *   - 'status'  : salah satu nilai pada STATUS_PESANAN_VALID
 *   - 'tanggal' : tanggal pengerjaan format YYYY-MM-DD
 *
 * @param PDO   $pdo    Koneksi basis data
 * @param array $filter Filter pencarian ['status' => string, 'tanggal' => string]
 * @return array Daftar baris pesanan beserta nama produk
 */
function ambil_daftar_pesanan(PDO $pdo, array $filter = []): array
{
    $syarat = [];
    $param  = [];

    $status = trim((string) ($filter['status'] ?? ''));
    if ($status !== '' && in_array($status, STATUS_PESANAN_VALID, true)) {
        $syarat[] = 'p.status = ?';
        $param[]  = $status;
    }

    $tanggal = trim((string) ($filter['tanggal'] ?? ''));
    if ($tanggal !== '') {
        $obj = DateTime::createFromFormat('Y-m-d', $tanggal);
        if ($obj !== false && $obj->format('Y-m-d') === $tanggal) {
            $syarat[] = 'p.tanggal_pengerjaan = ?';
            $param[]  = $tanggal;
        }
    }

    $cari = trim((string) ($filter['cari'] ?? ''));
    if ($cari !== '') {
        $pola     = '%' . $cari . '%';
        $syarat[] = '(p.nomor_pesanan LIKE ? OR p.nama_pemesan LIKE ?)';
        $param[]  = $pola;
        $param[]  = $pola;
    }

    $sql = 'SELECT p.id_pesanan, p.nomor_pesanan, p.nama_pemesan, p.no_hp,
                   p.nama_penerima, p.metode, p.tanggal_pengerjaan,
                   p.total_harga, p.jumlah_dp, p.batas_bayar,
                   p.status, p.dp_terverifikasi, p.dibuat_pada,
                   pr.nama AS nama_produk
            FROM pesanan p
            LEFT JOIN produk pr ON pr.id_produk = p.id_produk';

    if ($syarat !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $syarat);
    }

    $sql .= ' ORDER BY p.dibuat_pada DESC, p.id_pesanan DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($param);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
