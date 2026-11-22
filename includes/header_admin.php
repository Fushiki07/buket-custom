<?php
/**
 * Header Admin (Dapat Dipakai Ulang)
 * Bagian pembuka HTML dan bilah navigasi khusus panel pengelola (admin).
 * 
 * Penggunaan di halaman admin:
 *   $akar = '../'; // Jalur relatif ke direktori utama proyek
 *   $judul_halaman = 'Daftar Pesanan';
 *   require_once __DIR__ . '/../includes/header_admin.php';
 */

// Pastikan variabel akar tersedia
if (!isset($akar)) {
    $akar = '';
}

// Ambil konfigurasi toko
$konfig_toko = require __DIR__ . '/../config/toko.php';
$nama_toko = $konfig_toko['nama_toko'] ?? 'Buket Impian';
$judul_tampil = isset($judul_halaman) ? $judul_halaman . ' - Admin ' . $nama_toko : 'Admin ' . $nama_toko;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($judul_tampil, ENT_QUOTES, 'UTF-8') ?></title>
    
    <!-- Google Fonts: Playfair Display & Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Gaya Utama Proyek -->
    <link rel="stylesheet" href="<?= htmlspecialchars($akar, ENT_QUOTES, 'UTF-8') ?>assets/css/tema.css">
</head>
<body style="background-color: var(--warna-admin-latar);">

    <!-- Header Panel Admin -->
    <header class="header-admin">
        <div class="wadah header-admin-bar">
            <!-- Brand Admin -->
            <div class="admin-brand">
                <span><?= htmlspecialchars($nama_toko, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="admin-badge">Admin</span>
            </div>

            <!-- Menu Admin (Hanya Pesanan dan Keluar Sesuai Arahan) -->
            <nav class="nav-admin" aria-label="Navigasi Pengelola">
                <a href="<?= htmlspecialchars($akar, ENT_QUOTES, 'UTF-8') ?>admin/pesanan.php" class="nav-admin-link <?= (isset($menu_aktif) && $menu_aktif === 'pesanan') ? 'aktif' : '' ?>">Pesanan</a>
                <a href="<?= htmlspecialchars($akar, ENT_QUOTES, 'UTF-8') ?>admin/logout.php" class="nav-admin-link keluar">Keluar</a>
            </nav>
        </div>
    </header>
