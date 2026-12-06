<?php
/**
 * Header Publik Varian B (Desain Hangat & Ekspresif)
 * Memuat assets/css/tema.css dan assets/css/beranda-b.css dengan aksen gelombang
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
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,400;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Lembar Gaya Utama & Gaya Khusus Desain B -->
    <link rel="stylesheet" href="<?= htmlspecialchars($akar, ENT_QUOTES, 'UTF-8') ?>assets/css/tema.css">
    <link rel="stylesheet" href="<?= htmlspecialchars($akar, ENT_QUOTES, 'UTF-8') ?>assets/css/beranda-b.css">
</head>
<body class="tema-b">

    <!-- Pita Pengumuman dengan Dasar Bergelombang (Pola Acuan-Beranda & Referensi-1) -->
    <aside class="pita-pengumuman-b">
        <div class="wadah">
            <?= htmlspecialchars($teks_pengumuman, ENT_QUOTES, 'UTF-8') ?>
        </div>
        <!-- Gelombang SVG Pembatas Pita -->
        <svg class="gelombang-pita-svg" viewBox="0 0 1200 24" preserveAspectRatio="none">
            <path d="M0,0 C150,20 350,24 600,10 C850,-4 1050,22 1200,8 L1200,0 L0,0 Z" fill="var(--warna-aksen)"></path>
        </svg>
    </aside>

    <!-- Header Publik Desain B -->
    <header class="header-publik header-b">
        <div class="wadah header-publik-bar">
            <!-- Logo / Nama Toko Sentral -->
            <a href="<?= htmlspecialchars($akar, ENT_QUOTES, 'UTF-8') ?>public/beranda-b.php" class="logo-area logo-area-b">
                <span class="logo-teks"><?= htmlspecialchars($nama_toko, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="logo-subteks">Studio Buket Custom & Hadiah</span>
            </a>

            <!-- Tombol Navigasi Mobile -->
            <button type="button" class="tombol-menu-ponsel" id="tombolMenuPonsel" aria-label="Buka menu navigasi" aria-expanded="false">
                ☰
            </button>

            <!-- Navigasi Publik (Tanpa Keranjang & Tanpa Akun Pelanggan Sesuai SRS) -->
            <nav class="nav-publik" id="navPublik" aria-label="Navigasi Utama">
                <a href="<?= htmlspecialchars($akar, ENT_QUOTES, 'UTF-8') ?>public/beranda-b.php" class="nav-link aktif">Beranda</a>
                <!-- TODO: KF-01 Katalog Pelanggan -->
                <a href="C:\laragon\www\buket-custom\public\katalog.php" class="nav-link">Katalog</a>
                <!-- TODO: KF-08 Cek Status Pesanan -->
                <a href="C:\laragon\www\buket-custom\public\cek_status.php" class="nav-link">Cek Status Pesanan</a>
            </nav>
        </div>
    </header>
