<?php
/**
 * Footer Admin (Dapat Dipakai Ulang)
 * Bagian penutup HTML khusus panel pengelola (admin).
 */

if (!isset($konfig_toko)) {
    $konfig_toko = require __DIR__ . '/../config/toko.php';
}
$nama_toko = $konfig_toko['nama_toko'] ?? 'Buket Impian';
?>
    <!-- Footer Panel Admin -->
    <footer class="footer-admin">
        <div class="wadah">
            <p>&copy; <?= date('Y') ?> Panel Pengelola <?= htmlspecialchars($nama_toko, ENT_QUOTES, 'UTF-8') ?> &bull; Rekayasa Perangkat Lunak</p>
        </div>
    </footer>
</body>
</html>
