<?php
/**
 * admin/index.php — Halaman Daftar Pesanan Admin (KF-10)
 *
 * Menampilkan seluruh pesanan yang masuk beserta filter status dan tanggal
 * pengerjaan. Setiap baris memiliki tautan ke detail_pesanan.php?id=...
 * untuk konfirmasi DP (KF-11) dan pembaruan status (KF-12).
 */

require_once __DIR__ . '/../includes/auth_admin.php';
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/fungsi_admin_pesanan.php';
require_once __DIR__ . '/../includes/fungsi_status.php';

/**
 * Memformat bilangan bulat menjadi format Rupiah.
 */
function format_rupiah_daftar(int $nominal): string
{
    return 'Rp ' . number_format($nominal, 0, ',', '.');
}

/**
 * Memformat tanggal Y-m-d menjadi format ringkas Indonesia (contoh: 12 Mei 2026).
 */
function format_tanggal_daftar(string $tanggal): string
{
    $bulan = [
        1  => 'Jan', 2  => 'Feb', 3  => 'Mar', 4  => 'Apr',
        5  => 'Mei', 6  => 'Jun', 7  => 'Jul', 8  => 'Agu',
        9  => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $obj = DateTime::createFromFormat('Y-m-d', $tanggal);
    if ($obj === false) {
        return $tanggal;
    }
    return (int) $obj->format('j') . ' ' . ($bulan[(int) $obj->format('n')] ?? $obj->format('m')) . ' ' . $obj->format('Y');
}

/**
 * Menentukan kelas CSS badge status sesuai palet docs/DESIGN.md.
 */
function kelas_badge_daftar(string $kode): string
{
    switch ($kode) {
        case 'siap':
        case 'selesai':
            return 'badge-sukses';
        case 'dikonfirmasi':
        case 'diproses':
            return 'badge-info';
        case 'dibatalkan':
        case 'kedaluwarsa':
            return 'badge-batal';
        case 'menunggu_pembayaran':
        default:
            return 'badge-menunggu';
    }
}

// Baca dan validasi filter dari query string (GET)
$filter_status = '';
if (isset($_GET['status']) && is_string($_GET['status'])) {
    $kandidat_status = trim($_GET['status']);
    if ($kandidat_status !== '' && in_array($kandidat_status, STATUS_PESANAN_VALID, true)) {
        $filter_status = $kandidat_status;
    }
}

$filter_tanggal = '';
if (isset($_GET['tanggal']) && is_string($_GET['tanggal'])) {
    $kandidat_tanggal = trim($_GET['tanggal']);
    if ($kandidat_tanggal !== '') {
        $obj_tgl = DateTime::createFromFormat('Y-m-d', $kandidat_tanggal);
        if ($obj_tgl !== false && $obj_tgl->format('Y-m-d') === $kandidat_tanggal) {
            $filter_tanggal = $kandidat_tanggal;
        }
    }
}

$filter_cari = '';
if (isset($_GET['cari']) && is_string($_GET['cari'])) {
    $filter_cari = mb_substr(trim($_GET['cari']), 0, 100, 'UTF-8');
}

$ada_filter     = ($filter_status !== '' || $filter_tanggal !== '' || $filter_cari !== '');
$daftar_pesanan = [];
$galat_data     = '';

try {
    $daftar_pesanan = ambil_daftar_pesanan($pdo, [
        'status'  => $filter_status,
        'tanggal' => $filter_tanggal,
        'cari'    => $filter_cari,
    ]);
} catch (Throwable $e) {
    $galat_data = 'Gagal memuat daftar pesanan. Silakan coba beberapa saat lagi.';
}

$akar          = '../';
$judul_halaman = 'Daftar Pesanan';
$menu_aktif    = 'pesanan';

require_once __DIR__ . '/../includes/header_admin.php';
?>
<style>
    .bagian-admin-daftar {
        padding: 24px 0 48px;
    }

    .kepala-daftar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 18px;
    }

    .judul-daftar {
        font-family: var(--font-judul);
        font-size: 1.55rem;
        color: var(--warna-teks);
        margin: 0;
    }

    .jumlah-daftar {
        font-size: 0.9rem;
        color: var(--warna-teks-sekunder);
    }

    .kartu-filter {
        margin-bottom: 18px;
    }

    .form-filter-daftar {
        display: grid;
        grid-template-columns: 1fr;
        gap: 12px;
        align-items: end;
    }

    @media (min-width: 680px) {
        .form-filter-daftar {
            grid-template-columns: 1fr 1fr auto;
        }
    }

    .kolom-filter label {
        display: block;
        font-size: 0.86rem;
        font-weight: 600;
        color: var(--warna-teks);
        margin-bottom: 6px;
    }

    .kolom-filter select,
    .kolom-filter input[type="date"] {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid rgba(169, 183, 198, 0.7);
        border-radius: 10px;
        font-family: var(--font-isi);
        font-size: 0.92rem;
        color: var(--warna-teks);
        background-color: #FFFFFF;
    }

    .aksi-filter {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        align-items: center;
    }

    .bungkus-tabel-admin {
        width: 100%;
        overflow-x: auto;
    }

    .tabel-pesanan-admin {
        width: 100%;
        border-collapse: collapse;
        min-width: 720px;
        font-size: 0.9rem;
    }

    .tabel-pesanan-admin th,
    .tabel-pesanan-admin td {
        padding: 12px 10px;
        text-align: left;
        vertical-align: top;
        border-bottom: 1px solid rgba(169, 183, 198, 0.35);
    }

    .tabel-pesanan-admin th {
        font-size: 0.8rem;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: var(--warna-teks-sekunder);
        font-weight: 700;
        background-color: rgba(169, 183, 198, 0.14);
    }

    .tabel-pesanan-admin tbody tr:hover {
        background-color: rgba(247, 200, 211, 0.14);
    }

    .teks-sekunder-tabel {
        display: block;
        font-size: 0.82rem;
        color: var(--warna-teks-sekunder);
        margin-top: 2px;
    }

    .nomor-pesanan-teks {
        font-weight: 700;
        color: var(--warna-teks);
        white-space: nowrap;
    }

    .badge-status {
        display: inline-block;
        padding: 5px 12px;
        border-radius: 999px;
        font-size: 0.8rem;
        font-weight: 600;
        line-height: 1.3;
        white-space: nowrap;
    }

    .badge-menunggu {
        background-color: rgba(247, 200, 211, 0.45);
        color: #7A3B42;
        border: 1px solid rgba(180, 106, 114, 0.35);
    }

    .badge-info {
        background-color: rgba(169, 183, 198, 0.32);
        color: var(--warna-teks);
        border: 1px solid rgba(169, 183, 198, 0.55);
    }

    .badge-sukses {
        background-color: rgba(168, 181, 138, 0.28);
        color: #3F4D2A;
        border: 1px solid rgba(168, 181, 138, 0.55);
    }

    .badge-batal {
        background-color: rgba(180, 106, 114, 0.18);
        color: #8B424A;
        border: 1px solid rgba(180, 106, 114, 0.4);
    }

    .tombol-detail-kecil {
        display: inline-block;
        padding: 7px 14px;
        font-size: 0.84rem;
        white-space: nowrap;
    }

    .pesan-kosong-daftar {
        text-align: center;
        padding: 28px 16px;
        color: var(--warna-teks-sekunder);
    }

    .kotak-galat-daftar {
        padding: 14px 16px;
        border-radius: 12px;
        background-color: rgba(180, 106, 114, 0.16);
        border: 1px solid rgba(180, 106, 114, 0.45);
        color: #7A3B42;
        margin-bottom: 16px;
    }
</style>

<main class="bagian-admin-daftar">
    <div class="wadah">
        <div class="kepala-daftar">
            <div>
                <h1 class="judul-daftar">Daftar Pesanan</h1>
                <p class="jumlah-daftar">
                    Menampilkan <?= htmlspecialchars((string) count($daftar_pesanan), ENT_QUOTES, 'UTF-8') ?> pesanan<?= $ada_filter ? ' (terfilter)' : '' ?>.
                </p>
            </div>
        </div>

        <?php if ($galat_data !== ''): ?>
            <div class="kotak-galat-daftar" role="alert">
                <?= htmlspecialchars($galat_data, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <!-- Formulir Filter Status & Tanggal Pengerjaan (KF-10) -->
        <section class="kartu kartu-filter" aria-label="Filter Daftar Pesanan">
            <form method="GET" action="index.php" class="form-filter-daftar">
                <div class="kolom-filter">
                    <label for="filter-status">Status Pesanan</label>
                    <select id="filter-status" name="status">
                        <option value="">Semua Status</option>
                        <?php foreach (STATUS_PESANAN_VALID as $kode_opsi): ?>
                            <option value="<?= htmlspecialchars($kode_opsi, ENT_QUOTES, 'UTF-8') ?>"
                                <?= ($filter_status === $kode_opsi) ? 'selected' : '' ?>>
                                <?= htmlspecialchars(label_status($kode_opsi), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="kolom-filter">
                    <label for="filter-tanggal">Tanggal Pengerjaan</label>
                    <input type="date"
                           id="filter-tanggal"
                           name="tanggal"
                           value="<?= htmlspecialchars($filter_tanggal, ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="kolom-filter">
                    <label for="filter-cari">Cari Nomor / Nama</label>
                    <input type="search"
                           id="filter-cari"
                           name="cari"
                           placeholder="Nomor pesanan atau nama..."
                           maxlength="100"
                           value="<?= htmlspecialchars($filter_cari, ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="aksi-filter">
                    <button type="submit" class="tombol tombol-utama">Terapkan Filter</button>
                    <?php if ($ada_filter): ?>
                        <a href="index.php" class="tombol tombol-sekunder">Reset</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <!-- Tabel Daftar Pesanan -->
        <section class="kartu" aria-label="Tabel Pesanan">
            <?php if ($daftar_pesanan === []): ?>
                <div class="pesan-kosong-daftar">
                    <?php if ($ada_filter): ?>
                        <p>Tidak ada pesanan yang sesuai dengan filter yang dipilih.</p>
                    <?php else: ?>
                        <p>Belum ada pesanan masuk.</p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="bungkus-tabel-admin">
                    <table class="tabel-pesanan-admin">
                        <thead>
                            <tr>
                                <th>No. Pesanan</th>
                                <th>Pemesan</th>
                                <th>Produk &amp; Metode</th>
                                <th>Tgl. Pengerjaan</th>
                                <th>Total &amp; DP</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($daftar_pesanan as $item): ?>
                                <?php
                                $id_psn        = (int) $item['id_pesanan'];
                                $kode_status   = (string) $item['status'];
                                $nama_produk   = ($item['nama_produk'] !== null && $item['nama_produk'] !== '')
                                    ? (string) $item['nama_produk']
                                    : '(Produk tidak tersedia)';
                                $metode_label  = ((string) $item['metode'] === 'kirim') ? 'Kirim' : 'Ambil';
                                $dp_status_txt = ((int) $item['dp_terverifikasi'] === 1)
                                    ? 'DP terverifikasi'
                                    : 'DP belum verifikasi';
                                ?>
                                <tr>
                                    <td>
                                        <span class="nomor-pesanan-teks">
                                            <?= htmlspecialchars((string) $item['nomor_pesanan'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars((string) $item['nama_pemesan'], ENT_QUOTES, 'UTF-8') ?>
                                        <span class="teks-sekunder-tabel">
                                            <?= htmlspecialchars((string) $item['no_hp'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($nama_produk, ENT_QUOTES, 'UTF-8') ?>
                                        <span class="teks-sekunder-tabel">
                                            Metode: <?= htmlspecialchars($metode_label, ENT_QUOTES, 'UTF-8') ?>
                                            &middot; Penerima: <?= htmlspecialchars((string) $item['nama_penerima'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars(format_tanggal_daftar((string) $item['tanggal_pengerjaan']), ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars(format_rupiah_daftar((int) $item['total_harga']), ENT_QUOTES, 'UTF-8') ?></strong>
                                        <span class="teks-sekunder-tabel">
                                            DP <?= htmlspecialchars(format_rupiah_daftar((int) $item['jumlah_dp']), ENT_QUOTES, 'UTF-8') ?>
                                            (<?= htmlspecialchars($dp_status_txt, ENT_QUOTES, 'UTF-8') ?>)
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge-status <?= htmlspecialchars(kelas_badge_daftar($kode_status), ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars(label_status($kode_status), ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="detail_pesanan.php?id=<?= htmlspecialchars((string) $id_psn, ENT_QUOTES, 'UTF-8') ?>"
                                           class="tombol tombol-utama tombol-detail-kecil">
                                            Detail
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer_admin.php'; ?>
