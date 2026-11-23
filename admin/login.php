<?php
/**
 * admin/login.php — Formulir Login Admin
 *
 * Halaman ini TIDAK menyertakan auth_admin.php (akan membuat redirect
 * tak berujung). Session dimulai di sini sendiri.
 *
 * Fitur keamanan yang diterapkan:
 * - Token CSRF: token acak disimpan di sesi, disematkan di formulir sebagai
 *   hidden field, dan diverifikasi saat POST diterima.
 *   → Mencegah situs lain memaksa admin submit formulir tanpa sepengetahuannya
 * - password_verify() terhadap hash di tabel admin
 * - session_regenerate_id(true) setelah login berhasil
 *   → Mencegah session fixation (penyerang yang sudah tahu ID sesi lama
 *      tidak bisa memanfaatkannya setelah login)
 * - Pembatasan percobaan login: setelah MAX_COBA kali gagal berturut-turut,
 *   semua percobaan berikutnya ditolak selama TUNDA_DETIK detik.
 *   Data percobaan disimpan di sesi (sederhana, cukup untuk satu admin).
 * - Pesan galat generik — tidak menyebut apakah username atau sandi yang salah
 * - Semua keluaran HTML dibungkus htmlspecialchars()
 * - Query database memakai prepared statement
 */

// Jumlah percobaan gagal sebelum kunci sementara
define('MAX_COBA', 5);
// Lama kunci sementara dalam detik (5 menit)
define('TUNDA_DETIK', 300);

// --- Mulai Sesi (satu tempat, opsi cookie aman) ---
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Strict');
session_start();

// Jika sudah login, langsung masuk ke dasbor
if (!empty($_SESSION['id_admin'])) {
    header('Location: index.php');
    exit;
}

// --- Inisialisasi Pelacak Percobaan Login ---
// Struktur sesi: $_SESSION['login_coba'], $_SESSION['login_terkunci_sampai']
if (!isset($_SESSION['login_coba'])) {
    $_SESSION['login_coba'] = 0;
}

// --- Koneksi Database (hanya dibutuhkan saat POST) ---
// Dideklarasikan di sini agar tersedia saat proses login
$pdo = null;

$galat       = '';  // Pesan galat yang ditampilkan ke pengguna
$berhasil    = false;

// --- Proses Formulir Login (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. Periksa apakah akun sedang terkunci sementara
    $sekarang = time();
    if (
        isset($_SESSION['login_terkunci_sampai']) &&
        $sekarang < $_SESSION['login_terkunci_sampai']
    ) {
        $sisa_detik = $_SESSION['login_terkunci_sampai'] - $sekarang;
        $sisa_menit = ceil($sisa_detik / 60);
        $galat = 'Terlalu banyak percobaan gagal. Coba lagi dalam ' .
                 htmlspecialchars((string)$sisa_menit, ENT_QUOTES, 'UTF-8') .
                 ' menit.';
    } else {
        // Reset kunci jika sudah lewat batas waktu
        if (isset($_SESSION['login_terkunci_sampai'])) {
            unset($_SESSION['login_terkunci_sampai']);
            $_SESSION['login_coba'] = 0;
        }

        // 2. Verifikasi Token CSRF
        // Token disimpan di sesi saat halaman GET ditampilkan.
        // Saat POST, token dari formulir harus cocok dengan yang di sesi.
        $token_form = $_POST['csrf_token'] ?? '';
        $token_sesi = $_SESSION['csrf_token_login'] ?? '';

        if (
            empty($token_form) ||
            empty($token_sesi) ||
            !hash_equals($token_sesi, $token_form)
        ) {
            // Token tidak cocok → permintaan mencurigakan, tolak
            $galat = 'Permintaan tidak valid. Muat ulang halaman dan coba lagi.';
        } else {
            // 3. Ambil dan bersihkan input
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            if ($username === '' || $password === '') {
                $galat = 'Username dan kata sandi wajib diisi.';
            } else {
                // 4. Koneksi ke database
                require_once __DIR__ . '/../config/koneksi.php';

                // 5. Cari admin berdasarkan username (prepared statement)
                $stmt = $pdo->prepare(
                    'SELECT id_admin, username, password_hash FROM admin WHERE username = ? LIMIT 1'
                );
                $stmt->execute([$username]);
                $admin = $stmt->fetch();

                // 6. Verifikasi kata sandi dengan password_verify()
                if ($admin && password_verify($password, $admin['password_hash'])) {
                    // ✓ Login berhasil

                    // Regenerasi ID sesi untuk mencegah session fixation
                    session_regenerate_id(true);

                    // Simpan info admin ke sesi
                    $_SESSION['id_admin']       = $admin['id_admin'];
                    $_SESSION['username_admin'] = $admin['username'];

                    // Reset penghitung percobaan
                    $_SESSION['login_coba'] = 0;
                    unset($_SESSION['csrf_token_login']);

                    // Alihkan ke dasbor
                    header('Location: index.php');
                    exit;

                } else {
                    // ✗ Login gagal — pesan generik, tidak menyebut mana yang salah
                    $_SESSION['login_coba']++;

                    if ($_SESSION['login_coba'] >= MAX_COBA) {
                        // Kunci sementara
                        $_SESSION['login_terkunci_sampai'] = time() + TUNDA_DETIK;
                        $sisa_menit = ceil(TUNDA_DETIK / 60);
                        $galat = 'Terlalu banyak percobaan gagal. Akun dikunci sementara selama ' .
                                 htmlspecialchars((string)$sisa_menit, ENT_QUOTES, 'UTF-8') .
                                 ' menit.';
                    } else {
                        $sisa = MAX_COBA - $_SESSION['login_coba'];
                        $galat = 'Username atau kata sandi salah.' .
                                 ' Sisa percobaan: ' .
                                 htmlspecialchars((string)$sisa, ENT_QUOTES, 'UTF-8') . '.';
                    }
                }
            }
        }
    }
}

// --- Buat Token CSRF Baru untuk Formulir (GET atau setelah galat) ---
// Fungsi random_bytes() menghasilkan byte acak kriptografis yang aman,
// lalu diubah ke format hex agar bisa dimasukkan ke HTML.
if (empty($_SESSION['csrf_token_login'])) {
    $_SESSION['csrf_token_login'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token_login'];

// --- Ambil Konfigurasi Toko untuk Judul ---
$konfig_toko = require __DIR__ . '/../config/toko.php';
$nama_toko   = $konfig_toko['nama_toko'] ?? 'Buket Impian';
$akar        = '../';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin — <?= htmlspecialchars($nama_toko, ENT_QUOTES, 'UTF-8') ?></title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Gaya Utama -->
    <link rel="stylesheet" href="<?= htmlspecialchars($akar, ENT_QUOTES, 'UTF-8') ?>assets/css/tema.css">

    <style>
        /* Gaya tambahan khusus halaman login — tidak mengubah tema.css */
        .latar-login {
            min-height: 100vh;
            background-color: var(--warna-admin-latar);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
        }

        .kartu-login {
            background-color: var(--warna-putih);
            border-radius: var(--radius-kartu);
            box-shadow: var(--bayangan-tegas);
            border: 1px solid rgba(169, 183, 198, 0.3);
            padding: 36px 32px;
            width: 100%;
            max-width: 400px;
        }

        .login-brand {
            text-align: center;
            margin-bottom: 28px;
        }

        .login-brand-nama {
            font-family: var(--font-judul);
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--warna-utama);
            display: block;
        }

        .login-brand-label {
            display: inline-block;
            margin-top: 6px;
            font-size: 0.78rem;
            font-weight: 600;
            background-color: var(--warna-aksen);
            color: var(--warna-teks);
            padding: 2px 10px;
            border-radius: var(--radius-kecil);
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .login-judul {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--warna-teks);
            text-align: center;
            margin-bottom: 24px;
            font-family: var(--font-isi);
        }

        /* Kelompok isian */
        .grup-isian {
            margin-bottom: 18px;
        }

        .grup-isian label {
            display: block;
            font-size: 0.88rem;
            font-weight: 600;
            color: var(--warna-teks);
            margin-bottom: 6px;
        }

        .input-teks {
            width: 100%;
            padding: 10px 14px;
            font-size: 0.95rem;
            font-family: var(--font-isi);
            color: var(--warna-teks);
            background-color: var(--warna-latar);
            border: 1.5px solid var(--warna-dingin);
            border-radius: var(--radius-input);
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .input-teks:focus {
            border-color: var(--warna-utama);
            box-shadow: 0 0 0 3px rgba(180, 106, 114, 0.15);
        }

        /* Pesan galat */
        .kotak-galat {
            background-color: #FEE2E2;
            border: 1px solid #FECACA;
            color: #991B1B;
            border-radius: var(--radius-kecil);
            padding: 10px 14px;
            font-size: 0.88rem;
            margin-bottom: 18px;
            line-height: 1.5;
        }

        /* Tombol submit */
        .tombol-login {
            width: 100%;
            padding: 12px;
            font-size: 1rem;
            font-weight: 600;
            font-family: var(--font-isi);
            background-color: var(--warna-utama);
            color: var(--warna-putih);
            border: none;
            border-radius: var(--radius-tombol);
            cursor: pointer;
            transition: background-color 0.2s ease, transform 0.15s;
            min-height: 44px;
        }

        .tombol-login:hover {
            background-color: #9f5b62;
            transform: translateY(-1px);
        }

        .tombol-login:active {
            transform: translateY(0);
        }

        .tombol-login:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
    </style>
</head>
<body>
<div class="latar-login">
    <div class="kartu-login">

        <!-- Merek / Brand -->
        <div class="login-brand">
            <span class="login-brand-nama"><?= htmlspecialchars($nama_toko, ENT_QUOTES, 'UTF-8') ?></span>
            <span class="login-brand-label">Panel Admin</span>
        </div>

        <p class="login-judul">Masuk ke Akun Admin</p>

        <!-- Pesan Galat (hanya tampil jika ada) -->
        <?php if ($galat !== ''): ?>
            <div class="kotak-galat" role="alert">
                <?= htmlspecialchars($galat, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <!--
            Formulir Login
            Token CSRF disematkan sebagai hidden field.
            Cara kerja CSRF token:
            - Saat halaman ini dibuka, server membuat token acak dan menyimpannya di sesi.
            - Token yang sama disisipkan ke formulir sebagai input tersembunyi.
            - Ketika formulir dikirim, server membandingkan token dari formulir dengan
              token di sesi. Jika cocok, permintaan dianggap sah.
            - Tanpa token ini, situs lain bisa "memaksa" browser admin mengirim
              permintaan login palsu (serangan CSRF).
        -->
        <form method="POST" action="login.php" novalidate>
            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">

            <div class="grup-isian">
                <label for="username">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    class="input-teks"
                    autocomplete="username"
                    maxlength="50"
                    required
                    <?php if (isset($_SESSION['login_terkunci_sampai']) && time() < $_SESSION['login_terkunci_sampai']): ?>
                        disabled
                    <?php endif; ?>
                >
            </div>

            <div class="grup-isian">
                <label for="password">Kata Sandi</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="input-teks"
                    autocomplete="current-password"
                    required
                    <?php if (isset($_SESSION['login_terkunci_sampai']) && time() < $_SESSION['login_terkunci_sampai']): ?>
                        disabled
                    <?php endif; ?>
                >
            </div>

            <button
                type="submit"
                class="tombol-login"
                <?php if (isset($_SESSION['login_terkunci_sampai']) && time() < $_SESSION['login_terkunci_sampai']): ?>
                    disabled
                <?php endif; ?>
            >
                Masuk
            </button>
        </form>

    </div>
</div>
</body>
</html>
