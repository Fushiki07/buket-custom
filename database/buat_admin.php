<?php
// Jalankan SEKALI lewat Terminal Laragon: php database/buat_admin.php
if (PHP_SAPI !== 'cli') { exit('Jalankan lewat terminal.'); }
require __DIR__ . '/../config/koneksi.php';

echo 'Kata sandi admin baru (minimal 8 karakter): ';
$password = trim(fgets(STDIN));
if (strlen($password) < 8) { exit("Terlalu pendek.\n"); }

$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare('INSERT INTO admin (username, password_hash) VALUES (?, ?)');
$stmt->execute(['admin', $hash]);
echo "Admin dibuat (username: admin).\n";
