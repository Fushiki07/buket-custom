<?php
/**
 * Header Publik Varian A (Desain Rapi & Fokus Katalog)
 * Memuat assets/css/tema.css dan assets/css/beranda-a.css
 */

if (!isset($akar)) {
    $akar = '../';
}

$konfig_toko = require __DIR__ . '/../../config/toko.php';
$nama_toko = $konfig_toko['nama_toko'] ?? 'Buket Impian';
$teks_pengumuman = $konfig_toko['teks_pengumuman'] ?? 'Pemesanan buket custom minimal H-3.';
$judul_tampil = isset($judul_halaman) ? $judul_halaman . ' - ' . $nama_toko : $nama_toko;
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
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Lembar Gaya Utama & Gaya Khusus Desain A -->
    <link rel="stylesheet" href="<?= htmlspecialchars($akar, ENT_QUOTES, 'UTF-8') ?>assets/css/tema.css">
    <link rel="stylesheet" href="<?= htmlspecialchars($akar, ENT_QUOTES, 'UTF-8') ?>assets/css/beranda-a.css">
</head>
<body>

    <!-- Pita Pengumuman -->
    <aside class="pita-pengumuman">
        <div class="wadah">
            <?= htmlspecialchars($teks_pengumuman, ENT_QUOTES, 'UTF-8') ?>
        </div>
    </aside>

    <!-- Header & Navigasi Publik Desain A -->
    <header class="header-publik">
        <div class="wadah header-publik-bar">
            <!-- Logo / Nama Toko di Tengah (Pola Acuan Beranda) -->
            <a href="<?= htmlspecialchars($akar, ENT_QUOTES, 'UTF-8') ?>public/beranda-a.php" class="logo-area">
                <span class="logo-teks"><?= htmlspecialchars($nama_toko, ENT_QUOTES, 'UTF-8') ?></span>
            </a>

            <!-- Tombol Navigasi Mobile -->
            <button type="button" class="tombol-menu-ponsel" id="tombolMenuPonsel" aria-label="Buka menu navigasi" aria-expanded="false">
                ☰
            </button>

            <!-- Navigasi Publik (Tanpa Keranjang & Tanpa Akun Pelanggan Sesuai SRS) -->
            <nav class="nav-publik" id="navPublik" aria-label="Navigasi Utama">
                <a href="<?= htmlspecialchars($akar, ENT_QUOTES, 'UTF-8') ?>public/beranda-a.php" class="nav-link aktif">Beranda</a>
                <!-- TODO: KF-01 Katalog Pelanggan -->
                <a href="#" class="nav-link">Katalog</a>
                <!-- TODO: KF-08 Cek Status Pesanan -->
                <a href="#" class="nav-link">Cek Status Pesanan</a>
            </nav>
        </div>
    </header>
