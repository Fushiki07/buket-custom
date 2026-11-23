<?php
/**
 * auth_admin.php — Pemeriksa Sesi Admin
 *
 * Sertakan file ini di AWAL setiap halaman dalam folder admin/,
 * SEBELUM header_admin.php, dan SESUDAH require koneksi.php jika halaman
 * tersebut membutuhkan koneksi. Contoh penggunaan:
 *
 *   require_once __DIR__ . '/../includes/auth_admin.php';
 *
 * Cara kerja:
 * 1. Session dimulai di sini (satu tempat) dengan opsi cookie yang aman.
 * 2. Jika admin belum login (variabel sesi 'id_admin' tidak ada),
 *    pengunjung langsung dialihkan ke halaman login — tidak ada konten yang
 *    ditampilkan lebih dulu.
 * 3. Halaman login itu sendiri TIDAK menyertakan file ini (akan membuat
 *    pengalihan tak berujung).
 */

// --- Konfigurasi Cookie Sesi yang Aman ---
// httponly : JavaScript di peramban tidak bisa membaca cookie ini
//            → mengurangi risiko pencurian cookie lewat XSS
// samesite : Cookie hanya dikirim ke permintaan dari situs yang sama
//            → mengurangi risiko CSRF pada pengiriman cookie itu sendiri
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Strict');
// Hanya kirim cookie lewat HTTPS jika server mendukungnya
// (di Laragon lokal biasanya HTTP, jadi dimatikan agar tidak gagal)
// ini_set('session.cookie_secure', '1');  // Aktifkan di produksi HTTPS

session_start();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// --- Periksa Status Login ---
// Jika 'id_admin' tidak ada di sesi, berarti belum login → alihkan
if (empty($_SESSION['id_admin'])) {
    header('Location: ' . (defined('AKAR_PROYEK') ? AKAR_PROYEK : '../') . 'admin/login.php');
    exit;
}
