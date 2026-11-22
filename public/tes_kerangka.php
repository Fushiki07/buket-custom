<?php
/**
 * Halaman Uji Sementara: Kerangka Dasar Publik
 * Memuat header_publik.php dan footer_publik.php untuk menguji tema.css,
 * font stack, variabel CSS, responsivitas (360px dan desktop), serta tata letak.
 */

$akar = '../';
$judul_halaman = 'Uji Kerangka Dasar';
$menu_aktif = 'beranda';

require_once __DIR__ . '/../includes/header_publik.php';
?>

<main class="wadah" style="padding-top: 32px; padding-bottom: 32px;">
    <!-- Bagian Pengantar -->
    <section class="kartu" style="margin-bottom: 24px; text-align: center;">
        <h1 style="margin-bottom: 12px;">Halaman Uji Kerangka Dasar</h1>
        <p style="max-width: 680px; margin: 0 auto 20px; color: var(--warna-teks);">
            Halaman ini adalah halaman uji sementara (<strong>public/tes_kerangka.php</strong>) untuk memverifikasi potongan 
            <em>header_publik.php</em>, <em>footer_publik.php</em>, dan berkas <em>assets/css/tema.css</em>.
        </p>
        <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
            <a href="#uji-palet" class="tombol tombol-utama">Lihat Palet Warna</a>
            <a href="#uji-tombol" class="tombol tombol-sekunder">Uji Tombol</a>
            <a href="#uji-font" class="tombol tombol-garis">Uji Tipografi</a>
        </div>
    </section>

    <!-- Uji Palet Warna Resmi (docs/DESIGN.md) -->
    <section id="uji-palet" class="kartu" style="margin-bottom: 24px;">
        <h2 style="margin-bottom: 16px;">1. Uji Palet Warna Resmi (docs/DESIGN.md)</h2>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(115px, 1fr)); gap: 10px;">
            <div style="background-color: var(--warna-latar); border: 1px solid var(--warna-dingin); padding: 12px 8px; border-radius: var(--radius-tombol); text-align: center;">
                <strong>Vanilla Cream</strong><br>
                <small>#FFF7E6</small>
            </div>
            <div style="background-color: var(--warna-aksen); padding: 12px 8px; border-radius: var(--radius-tombol); text-align: center;">
                <strong>Blush Petal</strong><br>
                <small>#F7C8D3</small>
            </div>
            <div style="background-color: var(--warna-utama); color: var(--warna-putih); padding: 12px 8px; border-radius: var(--radius-tombol); text-align: center;">
                <strong>Rosewood</strong><br>
                <small>#B46A72</small>
            </div>
            <div style="background-color: var(--warna-pendukung); color: var(--warna-putih); padding: 12px 8px; border-radius: var(--radius-tombol); text-align: center;">
                <strong>Sage Leaf</strong><br>
                <small>#A8B58A</small>
            </div>
            <div style="background-color: var(--warna-dingin); color: var(--warna-teks); padding: 12px 8px; border-radius: var(--radius-tombol); text-align: center;">
                <strong>Misty Sky</strong><br>
                <small>#A9B7C6</small>
            </div>
            <div style="background-color: var(--warna-teks); color: var(--warna-putih); padding: 12px 8px; border-radius: var(--radius-tombol); text-align: center;">
                <strong>Midnight Lagoon</strong><br>
                <small>#2D3A47</small>
            </div>
        </div>
    </section>

    <!-- Uji Tombol & Interaksi -->
    <section id="uji-tombol" class="kartu" style="margin-bottom: 24px;">
        <h2 style="margin-bottom: 16px;">2. Uji Komponen Tombol</h2>
        <p>Tombol telah diatur dengan tinggi sentuh minimal 44 px untuk kenyamanan navigasi di layar ponsel (KNF-04).</p>
        <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
            <button type="button" class="tombol tombol-utama">Tombol Utama</button>
            <button type="button" class="tombol tombol-sekunder">Tombol Sekunder</button>
            <button type="button" class="tombol tombol-garis">Tombol Garis</button>
        </div>
    </section>

    <!-- Uji Tipografi & Cadangan Font Sistem -->
    <section id="uji-font" class="kartu">
        <h2 style="margin-bottom: 16px;">3. Uji Tipografi & Font Stack</h2>
        <p>
            <strong>Font Judul:</strong> Menggunakan <em>'Playfair Display'</em> dengan cadangan sistem (<em>Georgia, 'Times New Roman', serif</em>) jika Google Fonts tidak dapat dimuat offline.
        </p>
        <p>
            <strong>Font Isi:</strong> Menggunakan <em>'Plus Jakarta Sans'</em> dengan cadangan sans-serif sistem (<em>Segoe UI, Roboto, Helvetica, Arial</em>).
        </p>
        <blockquote style="border-left: 4px solid var(--warna-utama); padding-left: 14px; margin-top: 14px; color: var(--warna-teks); font-style: italic;">
            "Kustomisasi buket bunga dan buket uang untuk momen istimewa Anda dengan pilihan kustomisasi praktis tanpa repot."
        </blockquote>
    </section>
</main>

<?php
require_once __DIR__ . '/../includes/footer_publik.php';
?>
