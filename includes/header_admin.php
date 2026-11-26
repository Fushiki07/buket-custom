<?php
/**
 * Header Admin (Dapat Dipakai Ulang)
 * Bagian pembuka HTML dan bilah navigasi khusus panel pengelola (admin).
 *
 * Penggunaan di halaman admin:
 *   $akar = '../'; // Jalur relatif ke direktori utama proyek
 *   $judul_halaman = 'Daftar Pesanan';
 *   require_once __DIR__ . '/../includes/auth_admin.php'; // wajib sebelum header
 *   require_once __DIR__ . '/../includes/header_admin.php';
 *
 * Catatan: auth_admin.php sudah menjalankan session_start(). Jangan panggil
 * session_start() lagi di halaman admin yang menggunakan header ini.
 */

// Pastikan variabel akar tersedia
if (!isset($akar)) {
    $akar = '';
}

// Ambil konfigurasi toko
$konfig_toko = require __DIR__ . '/../config/toko.php';
$nama_toko   = $konfig_toko['nama_toko'] ?? 'Buket Impian';
$judul_tampil = isset($judul_halaman)
    ? $judul_halaman . ' - Admin ' . $nama_toko
    : 'Admin ' . $nama_toko;

// Buat token CSRF untuk formulir logout jika belum ada.
// Token ini dipakai oleh formulir Keluar di bawah.
if (empty($_SESSION['csrf_token_logout'])) {
    $_SESSION['csrf_token_logout'] = bin2hex(random_bytes(32));
}
$csrf_token_logout = $_SESSION['csrf_token_logout'];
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
<body class="halaman-admin" style="background-color: var(--warna-admin-latar);">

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
                <!--
                    Tombol Keluar menggunakan formulir POST + token CSRF,
                    bukan link biasa. Tujuannya: mencegah situs lain memaksa
                    admin keluar hanya dengan menyematkan URL logout di
                    halaman mereka (serangan CSRF logout).
                -->
                <form method="POST"
                      action="<?= htmlspecialchars($akar, ENT_QUOTES, 'UTF-8') ?>admin/logout.php"
                      style="display:inline;">
                    <input type="hidden" name="csrf_token_logout"
                           value="<?= htmlspecialchars($csrf_token_logout, ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="nav-admin-link keluar"
                            style="background:none;border:none;cursor:pointer;font:inherit;">
                        Keluar
                    </button>
                </form>
            </nav>
        </div>
    </header>
