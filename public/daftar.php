<?php
/**
 * Halaman Pendaftaran Akun Pelanggan (KF-17)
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
$isian = [
    'nama'  => '',
    'email' => '',
    'no_hp' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['csrf_token_pelanggan'], $token)) {
        $pesan_galat = 'Permintaan tidak valid. Silakan muat ulang halaman.';
    } else {
        $isian['nama']  = trim((string) ($_POST['nama'] ?? ''));
        $isian['email'] = trim((string) ($_POST['email'] ?? ''));
        $isian['no_hp'] = trim((string) ($_POST['no_hp'] ?? ''));

        $hasil = daftar_pelanggan($pdo, $_POST);
        if ($hasil['sukses']) {
            header('Location: riwayat_pesanan.php');
            exit;
        }
        $pesan_galat = $hasil['pesan'];
    }
}

$akar          = '../';
$judul_halaman = 'Daftar Akun Pelanggan';
$menu_aktif    = 'daftar';
require_once __DIR__ . '/../includes/header_publik.php';
?>

<main class="bagian-halaman">
    <div class="wadah">
        <div class="wadah-form-akun">
            <div class="kartu">
                <span class="label-editorial">Akun Pelanggan</span>
                <h1 style="margin-bottom: 6px;">Daftar Akun</h1>
                <p class="teks-redup" style="margin-bottom: 20px;">Simpan dan pantau riwayat pesanan buket Anda dengan mudah.</p>

                <?php if ($pesan_galat !== ''): ?>
                    <div class="kotak-galat-akun" role="alert">
                        <?= htmlspecialchars($pesan_galat, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="daftar.php" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token_pelanggan'], ENT_QUOTES, 'UTF-8') ?>">

                    <div class="grup-isian">
                        <label for="nama">Nama Lengkap</label>
                        <input type="text" id="nama" name="nama" class="input-teks" required maxlength="100"
                               value="<?= htmlspecialchars($isian['nama'], ENT_QUOTES, 'UTF-8') ?>"
                               placeholder="Contoh: Siti Rahmawati">
                    </div>

                    <div class="grup-isian">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" class="input-teks" required maxlength="120"
                               value="<?= htmlspecialchars($isian['email'], ENT_QUOTES, 'UTF-8') ?>"
                               placeholder="nama@email.com">
                    </div>

                    <div class="grup-isian">
                        <label for="no_hp">Nomor HP / WhatsApp</label>
                        <input type="text" id="no_hp" name="no_hp" class="input-teks" required maxlength="20"
                               value="<?= htmlspecialchars($isian['no_hp'], ENT_QUOTES, 'UTF-8') ?>"
                               placeholder="081234567890">
                    </div>

                    <div class="grup-isian">
                        <label for="password">Kata Sandi</label>
                        <input type="password" id="password" name="password" class="input-teks" required minlength="6"
                               placeholder="Minimal 6 karakter">
                    </div>

                    <div class="grup-isian">
                        <label for="konfirmasi_password">Konfirmasi Kata Sandi</label>
                        <input type="password" id="konfirmasi_password" name="konfirmasi_password" class="input-teks" required minlength="6"
                               placeholder="Ulangi kata sandi">
                    </div>

                    <button type="submit" class="tombol tombol-utama" style="width: 100%; margin-top: 4px;">
                        Daftar Sekarang
                    </button>
                </form>

                <p class="teks-redup" style="margin-top: 18px; margin-bottom: 0; text-align: center; font-size: 0.92rem;">
                    Sudah punya akun? <a href="login.php" style="font-weight: 600;">Masuk di sini</a>
                </p>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer_publik.php'; ?>
