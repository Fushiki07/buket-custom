<?php
/**
 * admin/index.php — Dasbor Admin (Sementara)
 *
 * Halaman ini adalah titik masuk utama panel admin setelah login berhasil.
 * Konten "Daftar Pesanan" akan diisi pada KF berikutnya.
 */

// Pemeriksa sesi: redirect ke login.php jika belum masuk
// Ini juga menjalankan session_start() dengan opsi cookie aman
require_once __DIR__ . '/../includes/auth_admin.php';

$akar          = '../';
$judul_halaman = 'Dasbor';
$menu_aktif    = 'pesanan';

require_once __DIR__ . '/../includes/header_admin.php';
?>
<main style="padding: 32px 0;">
    <div class="wadah">
        <div class="kartu">
            <h1 style="font-size:1.3rem; margin-bottom:12px;">Selamat Datang,
                <?= htmlspecialchars($_SESSION['username_admin'] ?? 'Admin', ENT_QUOTES, 'UTF-8') ?>
            </h1>
            <p style="color: #555; margin-bottom: 0;">
                Daftar pesanan (belum dibuat)
            </p>
        </div>
    </div>
</main>
<?php require_once __DIR__ . '/../includes/footer_admin.php'; ?>
