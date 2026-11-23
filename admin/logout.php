<?php
/**
 * admin/logout.php — Proses Keluar Admin
 *
 * Halaman ini memproses permintaan keluar (logout) dengan aman.
 *
 * Cara kerja token CSRF pada logout:
 * - Tombol "Keluar" di header admin diarahkan ke halaman ini bukan langsung
 *   menghapus sesi, karena jika logout bisa dipicu cukup dengan membuka URL,
 *   situs lain bisa memaksa admin keluar sewaktu-waktu (CSRF logout).
 * - Solusinya: halaman ini HANYA memproses logout jika permintaan POST
 *   disertai token CSRF yang valid. Token dibuat di header_admin.php dan
 *   disematkan ke formulir tersembunyi di dalam tombol Keluar.
 *
 * Jika permintaan bukan POST atau token tidak valid, pengguna dialihkan
 * kembali ke dasbor tanpa melakukan apa-apa.
 */

// Muat pemeriksa sesi (sekaligus menjalankan session_start dengan opsi aman)
require_once __DIR__ . '/../includes/auth_admin.php';

// Hanya proses jika metode POST dan token CSRF cocok
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token_form = $_POST['csrf_token_logout'] ?? '';
    $token_sesi = $_SESSION['csrf_token_logout'] ?? '';

    if (
        !empty($token_form) &&
        !empty($token_sesi) &&
        hash_equals($token_sesi, $token_form)
    ) {
        // Token valid → proses logout

        // 1. Hapus semua variabel sesi
        $_SESSION = [];

        // 2. Hapus cookie sesi di peramban agar sesi benar-benar bersih
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        // 3. Hancurkan sesi di server
        session_destroy();

        // Alihkan ke halaman login
        header('Location: login.php');
        exit;
    }
}

// Jika bukan POST atau token tidak valid → kembali ke dasbor
header('Location: index.php');
exit;
