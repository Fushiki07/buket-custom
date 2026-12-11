<?php
/**
 * Header Publik (Dapat Dipakai Ulang)
 * Bagian pembuka HTML dan bilah navigasi untuk pengunjung pelanggan.
 * 
 * Penggunaan di halaman:
 *   $akar = '../'; // Jalur relatif ke direktori utama proyek
 *   $judul_halaman = 'Nama Halaman';
 *   require_once __DIR__ . '/../includes/header_publik.php';
 */

// Pastikan variabel akar tersedia
if (!isset($akar)) {
    $akar = '';
}

require_once __DIR__ . '/lib_auth_pelanggan.php';
mulai_sesi_pelanggan();
$pelanggan_aktif = pelanggan_login();
if ($pelanggan_aktif !== null && empty($_SESSION['csrf_token_pelanggan'])) {
    $_SESSION['csrf_token_pelanggan'] = bin2hex(random_bytes(32));
}

// Ambil konfigurasi toko (disimpan di satu tempat)
$konfig_toko = require __DIR__ . '/../config/toko.php';
$nama_toko = $konfig_toko['nama_toko'] ?? 'Buket Impian';
$teks_pengumuman = $konfig_toko['teks_pengumuman'] ?? 'Pemesanan buket custom minimal H-3.';
$judul_tampil = isset($judul_halaman) ? $judul_halaman . ' - ' . $nama_toko : $nama_toko;

// Deteksi keberadaan berkas logo toko (mendukung format .png, .jpg, .jpeg, .webp)
$url_logo = null;
foreach (['logo.png', 'logo.jpg', 'logo.jpeg', 'logo.webp'] as $berkas_logo) {
    if (file_exists(__DIR__ . '/../assets/img/' . $berkas_logo)) {
        $url_logo = $akar . 'assets/img/' . $berkas_logo;
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($judul_tampil, ENT_QUOTES, 'UTF-8') ?></title>
    
    <!-- Google Fonts: Playfair Display (serif) & Plus Jakarta Sans (sans-serif) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<?php if (!empty($css_tambahan) && is_array($css_tambahan)): ?>
        <?php foreach ($css_tambahan as $berkas_css): ?>
            <?php $versi_css = @filemtime(__DIR__ . '/../' . $berkas_css) ?: time(); ?>
            <link rel="stylesheet" href="<?= htmlspecialchars($akar . $berkas_css, ENT_QUOTES, 'UTF-8') ?>?v=<?= $versi_css ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- Gaya Utama Proyek (Palet Warna & Tata Letak) -->
    <link rel="stylesheet" href="<?= htmlspecialchars($akar, ENT_QUOTES, 'UTF-8') ?>assets/css/tema.css?v=4">
    <?php if (!empty($css_tambahan) && is_array($css_tambahan)): ?>
        <?php foreach ($css_tambahan as $berkas_css): ?>
            <link rel="stylesheet" href="<?= htmlspecialchars($akar . $berkas_css, ENT_QUOTES, 'UTF-8') ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body>

    <!-- Pita Pengumuman -->
    <aside class="pita-pengumuman">
        <div class="wadah">
            <?= htmlspecialchars($teks_pengumuman, ENT_QUOTES, 'UTF-8') ?>
        </div>
    </aside>

    <!-- Header & Navigasi Publik -->
    <header class="header-publik">
        <div class="wadah header-publik-bar">
            <!-- Logo / Nama Toko -->
            <a href="<?= htmlspecialchars($akar, ENT_QUOTES, 'UTF-8') ?>public/index.php" class="logo-area">
                <?php if (!empty($url_logo)): ?>
                    <img src="<?= htmlspecialchars($url_logo, ENT_QUOTES, 'UTF-8') ?>" alt="" class="logo-navbar-img" width="36" height="36">
                <?php endif; ?>
                <span class="logo-teks"><?= htmlspecialchars($nama_toko, ENT_QUOTES, 'UTF-8') ?></span>
            </a>

            <!-- Tombol Navigasi Mobile -->
            <button type="button" class="tombol-menu-ponsel" id="tombolMenuPonsel" aria-label="Buka menu navigasi" aria-expanded="false">
                ☰
            </button>

            <!-- Menu Navigasi -->
            <nav class="nav-publik" id="navPublik" aria-label="Navigasi Utama">
                <a href="<?= htmlspecialchars($akar, ENT_QUOTES, 'UTF-8') ?>public/index.php" class="nav-link <?= (isset($menu_aktif) && $menu_aktif === 'beranda') ? 'aktif' : '' ?>">Beranda</a>
                <a href="<?= htmlspecialchars($akar, ENT_QUOTES, 'UTF-8') ?>public/katalog.php" class="nav-link <?= (isset($menu_aktif) && $menu_aktif === 'katalog') ? 'aktif' : '' ?>">Katalog</a>
                <a href="<?= htmlspecialchars($akar, ENT_QUOTES, 'UTF-8') ?>public/pesan.php" class="nav-link <?= (isset($menu_aktif) && $menu_aktif === 'pesan') ? 'aktif' : '' ?>">Pesan Buket</a>
                <a href="<?= htmlspecialchars($akar, ENT_QUOTES, 'UTF-8') ?>public/cara_pesan.php" class="nav-link <?= (isset($menu_aktif) && $menu_aktif === 'cara_pesan') ? 'aktif' : '' ?>">Cara Pesan</a>
                <a href="<?= htmlspecialchars($akar, ENT_QUOTES, 'UTF-8') ?>public/cek_status.php" class="nav-link <?= (isset($menu_aktif) && $menu_aktif === 'cek_status') ? 'aktif' : '' ?>">Cek Status Pesanan</a>
                <?php if ($pelanggan_aktif !== null): ?>
                    <a href="<?= htmlspecialchars($akar, ENT_QUOTES, 'UTF-8') ?>public/riwayat_pesanan.php" class="nav-link <?= (isset($menu_aktif) && $menu_aktif === 'riwayat') ? 'aktif' : '' ?>">Riwayat Pesanan</a>
                    <form method="POST" action="<?= htmlspecialchars($akar, ENT_QUOTES, 'UTF-8') ?>public/logout.php" class="form-nav-keluar">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token_pelanggan'], ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="nav-keluar">Keluar</button>
                    </form>
                <?php else: ?>
                    <a href="<?= htmlspecialchars($akar, ENT_QUOTES, 'UTF-8') ?>public/login.php" class="nav-link <?= (isset($menu_aktif) && $menu_aktif === 'login') ? 'aktif' : '' ?>">Masuk</a>
                    <a href="<?= htmlspecialchars($akar, ENT_QUOTES, 'UTF-8') ?>public/daftar.php" class="nav-link <?= (isset($menu_aktif) && $menu_aktif === 'daftar') ? 'aktif' : '' ?>">Daftar</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
