<?php
// Keamanan: pastikan admin sudah login sebelum halaman ditampilkan.
require_once __DIR__ . '/../includes/auth_admin.php';
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/fungsi_status.php';

$akar = '../';
$judul_halaman = 'Daftar Pesanan';
$menu_aktif = 'pesanan';

// Daftar status pesanan yang diperbolehkan.
$daftar_status = [
    'menunggu_pembayaran' => 'Menunggu Pembayaran',
    'dikonfirmasi' => 'Dikonfirmasi',
    'diproses' => 'Diproses',
    'siap' => 'Siap',
    'selesai' => 'Selesai',
    'dibatalkan' => 'Dibatalkan',
    'kedaluwarsa' => 'Kedaluwarsa',
];

// Mengambil filter status dari URL.
$status_filter = $_GET['status'] ?? '';

if (!array_key_exists($status_filter, $daftar_status)) {
    $status_filter = '';
}

// Mengambil kata pencarian.
$kata_kunci = trim($_GET['cari'] ?? '');

// Menyusun query berdasarkan filter dan pencarian.
$sql = "
    SELECT
        p.id_pesanan,
        p.nomor_pesanan,
        p.nama_pemesan,
        p.no_hp,
        pr.nama AS nama_produk,
        p.tanggal_pengerjaan,
        p.metode,
        p.total_harga,
        p.dp_terverifikasi,
        p.status,
        p.dibuat_pada
    FROM pesanan p
    LEFT JOIN produk pr ON p.id_produk = pr.id_produk
";

$kondisi = [];
$parameter = [];

if ($status_filter !== '') {
    $kondisi[] = 'p.status = ?';
    $parameter[] = $status_filter;
}

if ($kata_kunci !== '') {
    $kondisi[] = '(p.nomor_pesanan LIKE ? OR p.nama_pemesan LIKE ?)';
    $parameter[] = '%' . $kata_kunci . '%';
    $parameter[] = '%' . $kata_kunci . '%';
}

if (!empty($kondisi)) {
    $sql .= ' WHERE ' . implode(' AND ', $kondisi);
}

$sql .= ' ORDER BY p.dibuat_pada DESC';

// Menjalankan query menggunakan prepared statement.
$stmt = $pdo->prepare($sql);
$stmt->execute($parameter);
$daftar_pesanan = $stmt->fetchAll();

// Memanggil header admin.
require_once __DIR__ . '/../includes/header_admin.php';
?>

<main style="padding: 32px 0;">
    <div class="wadah">

        <div style="margin-bottom: 24px;">
            <span class="label-editorial">Panel Admin</span>
            <h1>Daftar Pesanan</h1>
            <p>Kelola dan pantau seluruh pesanan buket pelanggan.</p>
        </div>

        <div class="kartu">

            <!-- Form pencarian dan filter -->
            <form method="GET" action="pesanan.php"
                  style="display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 24px;">

                <input
                    type="text"
                    name="cari"
                    placeholder="Cari nomor pesanan atau nama..."
                    value="<?= htmlspecialchars($kata_kunci, ENT_QUOTES, 'UTF-8') ?>"
                    style="flex: 1; min-width: 200px; padding: 11px; border: 1px solid var(--warna-dingin); border-radius: var(--radius-input);"
                >

                <select
                    name="status"
                    style="flex: 1; min-width: 180px; padding: 11px; border: 1px solid var(--warna-dingin); border-radius: var(--radius-input);"
                >
                    <option value="">Semua Status</option>

                    <?php foreach ($daftar_status as $kode => $nama): ?>
                        <option
                            value="<?= htmlspecialchars($kode, ENT_QUOTES, 'UTF-8') ?>"
                            <?= $status_filter === $kode ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" class="tombol tombol-utama">
                    Cari
                </button>

                <a href="pesanan.php" class="tombol tombol-garis">
                    Reset
                </a>
            </form>

            <p>
                Jumlah pesanan ditemukan:
                <strong><?= count($daftar_pesanan) ?></strong>
            </p>

            <!-- Tabel pesanan -->
            <div style="width: 100%; overflow-x: auto;">
                <table style="width: 100%; min-width: 1000px; border-collapse: collapse; text-align: left;">

                    <thead>
                        <tr style="background-color: var(--warna-admin-bar); color: var(--warna-putih);">
                            <th style="padding: 12px;">Nomor Pesanan</th>
                            <th style="padding: 12px;">Pemesan</th>
                            <th style="padding: 12px;">Produk</th>
                            <th style="padding: 12px;">Tanggal Pengerjaan</th>
                            <th style="padding: 12px;">Metode</th>
                            <th style="padding: 12px;">Total Harga</th>
                            <th style="padding: 12px;">Status DP</th>
                            <th style="padding: 12px;">Status Pesanan</th>
                            <th style="padding: 12px;">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (empty($daftar_pesanan)): ?>
                            <tr>
                                <td colspan="9" style="padding: 24px; text-align: center;">
                                    Belum ada pesanan yang sesuai.
                                </td>
                            </tr>
                        <?php else: ?>

                            <?php foreach ($daftar_pesanan as $row): ?>
                                <tr style="border-bottom: 1px solid var(--warna-dingin);">

                                    <td style="padding: 12px;">
                                        <?= htmlspecialchars($row['nomor_pesanan'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td style="padding: 12px;">
                                        <strong>
                                            <?= htmlspecialchars($row['nama_pemesan'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                        </strong>
                                        <br>
                                        <small>
                                            <?= htmlspecialchars($row['no_hp'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                        </small>
                                    </td>

                                    <td style="padding: 12px;">
                                        <?= htmlspecialchars($row['nama_produk'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td style="padding: 12px;">
                                        <?php
                                        if (!empty($row['tanggal_pengerjaan'])) {
                                            echo htmlspecialchars(
                                                date('d-m-Y', strtotime($row['tanggal_pengerjaan'])),
                                                ENT_QUOTES,
                                                'UTF-8'
                                            );
                                        } else {
                                            echo '-';
                                        }
                                        ?>
                                    </td>

                                    <td style="padding: 12px;">
                                        <?php if ($row['metode'] === 'ambil'): ?>
                                            Ambil
                                        <?php elseif ($row['metode'] === 'kirim'): ?>
                                            Kirim
                                        <?php else: ?>
                                            <?= htmlspecialchars($row['metode'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                        <?php endif; ?>
                                    </td>

                                    <td style="padding: 12px;">
                                        Rp<?= number_format((float) $row['total_harga'], 0, ',', '.') ?>
                                    </td>

                                    <td style="padding: 12px;">
                                        <?php if ((int) $row['dp_terverifikasi'] === 1): ?>
                                            <span style="color: var(--warna-pendukung); font-weight: 700;">
                                                Terverifikasi
                                            </span>
                                        <?php else: ?>
                                            <span style="color: var(--warna-utama); font-weight: 700;">
                                                Belum Terverifikasi
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <td style="padding: 12px;">
                                        <?= htmlspecialchars(label_status($row['status']), ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td style="padding: 12px;">
                                        <a
                                            href="detail_pesanan.php?id=<?= (int) $row['id_pesanan'] ?>"
                                            class="tombol tombol-garis"
                                        >
                                            Detail
                                        </a>
                                    </td>

                                </tr>
                            <?php endforeach; ?>

                        <?php endif; ?>
                    </tbody>

                </table>
            </div>

        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer_admin.php'; ?>