<?php
/**
 * lib_auth_pelanggan.php — Pustaka Autentikasi Pelanggan (KF-17)
 *
 * Menyediakan fungsi reusable untuk sesi, registrasi, login, logout,
 * dan proteksi halaman pelanggan.
 * Kunci sesi pelanggan ($_SESSION['id_pelanggan']) terpisah total dari
 * kunci sesi admin ($_SESSION['id_admin']).
 */

/**
 * Memulai sesi PHP dengan pengaturan cookie yang aman.
 */
function mulai_sesi_pelanggan(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Strict');
        // ini_set('session.cookie_secure', '1'); // Aktifkan di produksi HTTPS
        session_start();
    }
}

/**
 * Mendaftarkan pelanggan baru dan langsung membuat sesi login.
 *
 * @param PDO   $pdo  Koneksi PDO
 * @param array $data Data input: nama, email, no_hp, password, konfirmasi_password
 * @return array ['sukses' => bool, 'pesan' => string, 'id_pelanggan' => int|null]
 */
function daftar_pelanggan(PDO $pdo, array $data): array
{
    mulai_sesi_pelanggan();

    $nama       = trim((string) ($data['nama'] ?? ''));
    $email      = strtolower(trim((string) ($data['email'] ?? '')));
    $no_hp      = trim((string) ($data['no_hp'] ?? ''));
    $password   = (string) ($data['password'] ?? '');
    $konfirmasi = (string) ($data['konfirmasi_password'] ?? '');

    if ($nama === '' || $email === '' || $no_hp === '' || $password === '') {
        return ['sukses' => false, 'pesan' => 'Semua kolom wajib diisi.'];
    }

    if (mb_strlen($nama) > 100) {
        return ['sukses' => false, 'pesan' => 'Nama maksimal 100 karakter.'];
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) {
        return ['sukses' => false, 'pesan' => 'Format email tidak valid.'];
    }

    if (!preg_match('/^[0-9+\-\s]{8,20}$/', $no_hp)) {
        return ['sukses' => false, 'pesan' => 'Format nomor HP tidak valid (8–20 digit).'];
    }

    if (strlen($password) < 6) {
        return ['sukses' => false, 'pesan' => 'Kata sandi minimal 6 karakter.'];
    }

    if ($password !== $konfirmasi) {
        return ['sukses' => false, 'pesan' => 'Konfirmasi kata sandi tidak cocok.'];
    }

    // Cek apakah email sudah terdaftar
    $stmt_cek = $pdo->prepare('SELECT id_pelanggan FROM pelanggan WHERE email = ? LIMIT 1');
    $stmt_cek->execute([$email]);
    if ($stmt_cek->fetch()) {
        return ['sukses' => false, 'pesan' => 'Email sudah terdaftar. Silakan masuk.'];
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt_ins = $pdo->prepare(
        'INSERT INTO pelanggan (nama, email, no_hp, password_hash) VALUES (?, ?, ?, ?)'
    );
    $stmt_ins->execute([$nama, $email, $no_hp, $hash]);
    $id_pelanggan = (int) $pdo->lastInsertId();

    session_regenerate_id(true);
    $_SESSION['id_pelanggan']    = $id_pelanggan;
    $_SESSION['nama_pelanggan']  = $nama;
    $_SESSION['email_pelanggan'] = $email;
    $_SESSION['no_hp_pelanggan'] = $no_hp;
    $_SESSION['gagal_login_pelanggan'] = 0;

    return [
        'sukses'       => true,
        'pesan'        => 'Pendaftaran berhasil.',
        'id_pelanggan' => $id_pelanggan,
    ];
}

/**
 * Memproses login pelanggan dengan pembatasan 5x gagal per sesi.
 *
 * @param PDO    $pdo
 * @param string $email
 * @param string $password
 * @return array ['sukses' => bool, 'pesan' => string]
 */
function login_pelanggan(PDO $pdo, string $email, string $password): array
{
    mulai_sesi_pelanggan();

    $gagal = (int) ($_SESSION['gagal_login_pelanggan'] ?? 0);
    if ($gagal >= 5) {
        return [
            'sukses' => false,
            'pesan'  => 'Terlalu banyak percobaan gagal. Silakan coba lagi nanti.',
        ];
    }

    $email_bersih = strtolower(trim($email));
    if ($email_bersih === '' || $password === '') {
        return ['sukses' => false, 'pesan' => 'Email atau kata sandi salah.'];
    }

    $stmt = $pdo->prepare(
        'SELECT id_pelanggan, nama, email, no_hp, password_hash
         FROM pelanggan
         WHERE email = ?
         LIMIT 1'
    );
    $stmt->execute([$email_bersih]);
    $pelanggan = $stmt->fetch();

    if (!$pelanggan || !password_verify($password, (string) $pelanggan['password_hash'])) {
        $_SESSION['gagal_login_pelanggan'] = $gagal + 1;
        return ['sukses' => false, 'pesan' => 'Email atau kata sandi salah.'];
    }

    session_regenerate_id(true);
    $_SESSION['gagal_login_pelanggan'] = 0;
    $_SESSION['id_pelanggan']          = (int) $pelanggan['id_pelanggan'];
    $_SESSION['nama_pelanggan']        = (string) $pelanggan['nama'];
    $_SESSION['email_pelanggan']       = (string) $pelanggan['email'];
    $_SESSION['no_hp_pelanggan']       = (string) $pelanggan['no_hp'];

    return ['sukses' => true, 'pesan' => 'Login berhasil.'];
}

/**
 * Menghapus kunci sesi pelanggan tanpa menghancurkan sesi admin jika aktif.
 */
function logout_pelanggan(): void
{
    mulai_sesi_pelanggan();
    unset(
        $_SESSION['id_pelanggan'],
        $_SESSION['nama_pelanggan'],
        $_SESSION['email_pelanggan'],
        $_SESSION['no_hp_pelanggan'],
        $_SESSION['gagal_login_pelanggan']
    );
}

/**
 * Mengembalikan data pelanggan yang sedang login, atau null jika belum login.
 */
function pelanggan_login(): ?array
{
    mulai_sesi_pelanggan();
    if (empty($_SESSION['id_pelanggan'])) {
        return null;
    }

    return [
        'id_pelanggan' => (int) $_SESSION['id_pelanggan'],
        'nama'         => (string) ($_SESSION['nama_pelanggan'] ?? ''),
        'email'        => (string) ($_SESSION['email_pelanggan'] ?? ''),
        'no_hp'        => (string) ($_SESSION['no_hp_pelanggan'] ?? ''),
    ];
}

/**
 * Mewajibkan pelanggan login; jika belum, alihkan ke halaman login.
 */
function wajib_login_pelanggan(string $redirect = 'login.php'): void
{
    mulai_sesi_pelanggan();
    if (empty($_SESSION['id_pelanggan'])) {
        header('Location: ' . $redirect);
        exit;
    }
}
