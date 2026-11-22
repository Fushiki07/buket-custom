<?php
/**
 * Footer Publik (Dapat Dipakai Ulang)
 * Berisi informasi kontak simulasi, jam operasional, alamat, dan hak cipta.
 */

// Pastikan konfigurasi toko tersedia jika footer dipanggil terpisah
if (!isset($konfig_toko)) {
    $konfig_toko = require __DIR__ . '/../config/toko.php';
}
$nama_toko = $konfig_toko['nama_toko'] ?? 'Buket Impian';
$telepon = $konfig_toko['telepon'] ?? '08xx-xxxx-xxxx (Data Contoh)';
$jam_operasional = $konfig_toko['jam_operasional'] ?? 'Senin - Sabtu: 09.00 - 17.00 WIB (Data Contoh)';
$alamat = $konfig_toko['alamat'] ?? 'Jl. Contoh Buket No. 123 (Data Contoh)';
?>
    <!-- Footer Publik -->
    <footer class="footer-publik">
        <div class="wadah">
            <div class="footer-grid">
                <!-- Kolom 1: Tentang Toko -->
                <div class="footer-kolom">
                    <h3><?= htmlspecialchars($nama_toko, ENT_QUOTES, 'UTF-8') ?></h3>
                    <p><?= htmlspecialchars($konfig_toko['slogan'] ?? 'Pemesanan Buket Custom', ENT_QUOTES, 'UTF-8') ?></p>
                    <p><em>*Catatan: Sistem ini merupakan prototype simulasi tugas Rekayasa Perangkat Lunak.</em></p>
                </div>

                <!-- Kolom 2: Jam Kerja & Layanan -->
                <div class="footer-kolom">
                    <h4>Jam Operasional</h4>
                    <p><?= htmlspecialchars($jam_operasional, ENT_QUOTES, 'UTF-8') ?></p>
                    <p>Pemesanan online dibuka 24 jam dengan batas kuota harian.</p>
                </div>

                <!-- Kolom 3: Kontak & Alamat Simulasi -->
                <div class="footer-kolom">
                    <h4>Hubungi Kami</h4>
                    <ul>
                        <li><strong>Telepon/WA:</strong> <?= htmlspecialchars($telepon, ENT_QUOTES, 'UTF-8') ?></li>
                        <li><strong>Alamat:</strong> <?= htmlspecialchars($alamat, ENT_QUOTES, 'UTF-8') ?></li>
                    </ul>
                </div>
            </div>

            <!-- Bagian Bawah Hak Cipta -->
            <div class="footer-bawah">
                <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($nama_toko, ENT_QUOTES, 'UTF-8') ?>. Seluruh hak cipta dilindungi.</p>
            </div>
        </div>
    </footer>

    <!-- JavaScript Minimal untuk Menu Ponsel -->
    <script>
    (function () {
        var tombol = document.getElementById('tombolMenuPonsel');
        var nav = document.getElementById('navPublik');
        if (tombol && nav) {
            tombol.addEventListener('click', function () {
                var terbuka = nav.classList.toggle('terbuka');
                tombol.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
            });
        }
    })();
    </script>
</body>
</html>
