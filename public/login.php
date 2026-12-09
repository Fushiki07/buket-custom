<?php
/**
 * Halaman Login Pelanggan (KF-17)
 */

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/lib_auth_pelanggan.php';

mulai_sesi_pelanggan();

if (pelanggan_login() !== null) {
    header('Location: riwayat_pesanan.php');
    exit;
}

if (empty($_SESSION['csrf_token_pelanggan'])) {
    $_SESSION['csrf_token_pelanggan'] = bin2hex(random_bytes(32));
}

$pesan_galat = '';
$email_isian = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['csrf_token_pelanggan'], $token)) {
        $pesan_galat = 'Permintaan tidak valid. Silakan muat ulang halaman.';
    } else {
        $email_isian = trim((string) ($_POST['email'] ?? ''));
        $password    = (string) ($_POST['password'] ?? '');

        $hasil = login_pelanggan($pdo, $email_isian, $password);
        if ($hasil['sukses']) {
            header('Location: riwayat_pesanan.php');
            exit;
        }
        $pesan_galat = $hasil['pesan'];
    }
}

$akar          = '../';
$judul_halaman = 'Masuk Pelanggan';
$menu_aktif    = 'login';
require_once __DIR__ . '/../includes/header_publik.php';
?>

<main class="bagian-halaman">
    <div class="wadah">
        <div class="wadah-form-akun">
            <div class="kartu">
                <span class="label-editorial">Akun Pelanggan</span>
                <h1 style="margin-bottom: 6px;">Masuk Pelanggan</h1>
                <p class="teks-redup" style="margin-bottom: 20px;">Masuk untuk melihat riwayat pesanan buket Anda.</p>

                <?php if ($pesan_galat !== ''): ?>
                    <div class="kotak-galat-akun" role="alert">
                        <?= htmlspecialchars($pesan_galat, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token_pelanggan'], ENT_QUOTES, 'UTF-8') ?>">

                    <div class="grup-isian">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" class="input-teks" required
                               value="<?= htmlspecialchars($email_isian, ENT_QUOTES, 'UTF-8') ?>"
                               placeholder="nama@email.com">
                    </div>

                    <div class="grup-isian">
                        <label for="password">Kata Sandi</label>
                        <input type="password" id="password" name="password" class="input-teks" required
                               placeholder="Masukkan kata sandi">
                    </div>

                    <button type="submit" class="tombol tombol-utama" style="width: 100%; margin-top: 4px;">
                        Masuk
                    </button>
                </form>

                <p class="teks-redup" style="margin-top: 18px; margin-bottom: 0; text-align: center; font-size: 0.92rem;">
                    Belum punya akun? <a href="daftar.php" style="font-weight: 600;">Daftar di sini</a>
                </p>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer_publik.php'; ?>
