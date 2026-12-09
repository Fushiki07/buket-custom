<?php
/**
 * Proses Logout Pelanggan (KF-17)
 * Hanya menerima metode POST dengan CSRF token yang valid.
 */

require_once __DIR__ . '/../includes/lib_auth_pelanggan.php';

mulai_sesi_pelanggan();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!empty($_SESSION['csrf_token_pelanggan']) && hash_equals($_SESSION['csrf_token_pelanggan'], $token)) {
        logout_pelanggan();
    }
}

header('Location: index.php');
exit;
