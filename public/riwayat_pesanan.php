<?php
/**
 * Halaman Riwayat Pesanan Pelanggan (KF-17)
 */

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/lib_auth_pelanggan.php';

wajib_login_pelanggan('login.php');
$pelanggan = pelanggan_login();

$stmt = $pdo->prepare(
    'SELECT p.nomor_pesanan, pr.nama AS nama_produk, p.tanggal_pengerjaan,
            p.metode, p.total_harga, p.jumlah_dp, p.batas_bayar, p.status
     FROM pesanan p
     LEFT JOIN produk pr ON p.id_produk = pr.id_produk
     WHERE p.id_pelanggan = ?
     ORDER BY p.dibuat_pada DESC, p.id_pesanan DESC'
);
$stmt->execute([$pelanggan['id_pelanggan']]);
$daftar_pesanan = $stmt->fetchAll();

function label_status_riwayat(string $status): string
{
    $peta = [
        'menunggu_pembayaran' => 'Menunggu Pembayaran',
        'dikonfirmasi'        => 'Dikonfirmasi',
        'diproses'            => 'Diproses',
        'siap'                => 'Siap Diambil / Dikirim',
        'selesai'             => 'Selesai',
        'dibatalkan'          => 'Dibatalkan',
        'kedaluwarsa'         => 'Kedaluwarsa',
    ];
    return $peta[$status] ?? $status;
}

function kelas_badge_riwayat(string $status): string
{
    $peta = [
        'menunggu_pembayaran' => 'badge-menunggu',
        'dikonfirmasi'        => 'badge-info',
        'diproses'            => 'badge-info',
        'siap'                => 'badge-sukses',
        'selesai'             => 'badge-sukses',
        'dibatalkan'          => 'badge-batal',
        'kedaluwarsa'         => 'badge-batal',
    ];
    return $peta[$status] ?? 'badge-info';
}

$akar          = '../';
$judul_halaman = 'Riwayat Pesanan';
$menu_aktif    = 'riwayat';
require_once __DIR__ . '/../includes/header_publik.php';
?>

<main class="bagian-halaman">
    <div class="wadah" style="padding-top: 28px; padding-bottom: 28px;">
        <div class="kartu">
            <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem; margin-bottom: 1.5rem;">
                <div>
                    <h1 style="color: var(--warna-utama); margin-bottom: 4px;">Riwayat Pesanan</h1>
                    <p class="teks-redup" style="margin-bottom: 0;">Halo, <?= htmlspecialchars($pelanggan['nama'], ENT_QUOTES, 'UTF-8') ?>. Berikut daftar pesanan Anda.</p>
                </div>
                <div style="display: flex; flex-wrap: wrap; gap: 10px;">
                    <a href="cek_status.php" class="tombol tombol-sekunder">Cek Status Pesanan</a>
                    <a href="pesan.php" class="tombol tombol-utama">+ Pesan Buket Baru</a>
                </div>
            </div>

            <?php if (empty($daftar_pesanan)): ?>
                <p class="teks-redup" style="margin-bottom: 0;">Anda belum memiliki riwayat pesanan.</p>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table class="tabel-riwayat">
                        <thead>
                            <tr>
                                <th>Nomor Pesanan</th>
                                <th>Produk</th>
                                <th>Tanggal Pengerjaan</th>
                                <th>Metode</th>
                                <th>Total</th>
                                <th>DP</th>
                                <th>Batas Bayar</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($daftar_pesanan as $row): ?>
                                <tr>
                                    <td class="kolom-nowrap">
                                        <a href="cek_status.php?nomor=<?= urlencode((string) $row['nomor_pesanan']) ?>">
                                            <strong><?= htmlspecialchars((string) $row['nomor_pesanan'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        </a>
                                    </td>
                                    <td><?= htmlspecialchars((string) ($row['nama_produk'] ?? 'Buket Custom'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="kolom-nowrap"><?= htmlspecialchars((string) $row['tanggal_pengerjaan'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= $row['metode'] === 'kirim' ? 'Kirim' : 'Ambil' ?></td>
                                    <td class="kolom-nowrap">Rp <?= number_format((int) $row['total_harga'], 0, ',', '.') ?></td>
                                    <td class="kolom-nowrap">Rp <?= number_format((int) $row['jumlah_dp'], 0, ',', '.') ?></td>
                                    <td class="kolom-nowrap"><?= htmlspecialchars((string) $row['batas_bayar'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="kolom-nowrap">
                                        <span class="badge-status <?= htmlspecialchars(kelas_badge_riwayat((string) $row['status']), ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars(label_status_riwayat((string) $row['status']), ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer_publik.php'; ?>
