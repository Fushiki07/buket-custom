<?php
/**
 * Logika Kuota Harian & Validasi Tanggal Pesanan (KF-06)
 *
 * Berisi fungsi murni tanpa keluaran HTML untuk:
 *   - Menghitung sisa kuota pada suatu tanggal.
 *   - Memeriksa apakah tanggal boleh dipilih pelanggan.
 *   - Mengusulkan tanggal alternatif terdekat yang masih tersedia.
 *
 * Semua nilai aturan bisnis (kuota_harian, lead_time_hari) dibaca dari
 * tabel `pengaturan` di basis data. TIDAK ADA nilai bawaan diam-diam.
 * Jika kunci hilang atau nilainya bukan bilangan bulat positif, fungsi
 * akan melempar GalatKuota dengan pesan yang jelas.
 *
 * Zona waktu: setiap fungsi membuat objek DateTimeZone('Asia/Jakarta')
 * secara lokal. Pengaturan zona waktu global PHP tidak diubah.
 *
 * -------------------------------------------------------------------------
 * PERHATIAN UNTUK KF-07 — RACE CONDITION (Dua pelanggan memesan bersamaan):
 * -------------------------------------------------------------------------
 * Fungsi periksa_tanggal_pesanan() hanya untuk TAMPILAN (pra-validasi di
 * sisi formulir). Pemeriksaannya tidak aman terhadap kondisi balapan
 * (race condition): dua pelanggan yang membuka formulir bersamaan bisa
 * sama-sama lolos pra-validasi meski hanya tersisa satu slot.
 *
 * Saat KF-07 menyimpan pesanan, pemeriksaan kuota WAJIB diulang di dalam
 * transaksi database dengan penguncian baris, contoh:
 *
 *   $pdo->beginTransaction();
 *   $stmt = $pdo->prepare(
 *       "SELECT COUNT(*) FROM pesanan
 *        WHERE tanggal_pengerjaan = ?
 *          AND status NOT IN ('dibatalkan','kedaluwarsa')
 *        FOR UPDATE"           ← kunci baris yang terhitung
 *   );
 *   $stmt->execute([$tanggal]);
 *   $terpakai = (int) $stmt->fetchColumn();
 *   if ($terpakai >= $kuota_harian) {
 *       $pdo->rollBack();
 *       // beri pesan ke pelanggan: "Kuota baru saja habis …"
 *   } else {
 *       // INSERT pesanan …
 *       $pdo->commit();
 *   }
 *
 * Pendekatan ini memastikan hanya satu dari dua permintaan bersamaan
 * yang berhasil memesan slot terakhir.
 * -------------------------------------------------------------------------
 */

/**
 * Pengecualian khusus untuk kesalahan kuota atau validasi tanggal.
 * Menyimpan pesan berbahasa Indonesia yang ramah pengguna
 * tanpa menampilkan detail kueri SQL maupun informasi internal sistem.
 */
class GalatKuota extends Exception
{
}

// ============================================================================
// FUNGSI PEMBANTU INTERNAL (tidak untuk dipanggil dari luar file ini)
// ============================================================================

/**
 * Mengambil nilai pengaturan dari basis data dan memvalidasinya sebagai
 * bilangan bulat positif (> 0).
 *
 * Fungsi ini TIDAK memakai nilai bawaan diam-diam. Jika kunci tidak ada,
 * nilainya bukan bilangan bulat, atau nilainya nol/negatif, GalatKuota
 * dilempar dengan pesan yang jelas.
 *
 * @param PDO    $pdo   Koneksi basis data
 * @param string $kunci Kunci pengaturan yang dicari
 * @return int Nilai pengaturan sebagai bilangan bulat positif
 * @throws GalatKuota Jika pengaturan tidak ada atau tidak valid
 */
function _ambil_pengaturan_kuota(PDO $pdo, string $kunci): int
{
    $stmt = $pdo->prepare('SELECT nilai FROM pengaturan WHERE kunci = ?');
    $stmt->execute([$kunci]);
    $baris = $stmt->fetch();

    if ($baris === false || !isset($baris['nilai'])) {
        throw new GalatKuota("Pengaturan '{$kunci}' tidak ditemukan pada basis data.");
    }

    $nilai_str = trim((string) $baris['nilai']);

    // Harus berupa bilangan bulat murni (tanpa koma, tanpa titik desimal)
    if (!preg_match('/^\d+$/', $nilai_str)) {
        throw new GalatKuota(
            "Pengaturan '{$kunci}' harus berupa bilangan bulat yang valid. " .
            "Nilai saat ini: '{$nilai_str}'."
        );
    }

    $nilai_int = (int) $nilai_str;

    if ($nilai_int <= 0) {
        throw new GalatKuota(
            "Pengaturan '{$kunci}' harus berupa bilangan bulat positif (lebih dari 0). " .
            "Nilai saat ini: {$nilai_int}."
        );
    }

    return $nilai_int;
}

// ============================================================================
// FUNGSI PUBLIK KF-06
// ============================================================================

/**
 * Menghitung jumlah sisa slot kuota pada satu tanggal pengerjaan.
 *
 * Kuota dihitung dari pesanan yang statusnya BUKAN 'dibatalkan' dan BUKAN
 * 'kedaluwarsa' (sesuai SRS Catatan AB-01).
 *
 * @param PDO    $pdo     Koneksi basis data
 * @param string $tanggal Tanggal format Y-m-d (mis. '2026-12-05')
 * @return int Jumlah sisa kuota (0 berarti penuh, tidak pernah negatif)
 * @throws GalatKuota Jika pengaturan 'kuota_harian' tidak ada atau tidak valid
 */
function sisa_kuota(PDO $pdo, string $tanggal): int
{
    // 1. Baca kuota maksimal dari tabel pengaturan
    $kuota_harian = _ambil_pengaturan_kuota($pdo, 'kuota_harian');

    // 2. Hitung pesanan aktif (bukan dibatalkan dan bukan kedaluwarsa)
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM pesanan
         WHERE tanggal_pengerjaan = ?
           AND status NOT IN ('dibatalkan', 'kedaluwarsa')"
    );
    $stmt->execute([$tanggal]);
    $terpakai = (int) $stmt->fetchColumn();

    // 3. Sisa kuota tidak boleh negatif
    return max(0, $kuota_harian - $terpakai);
}

/**
 * Memeriksa apakah tanggal yang dipilih pelanggan memenuhi semua syarat.
 *
 * Urutan pemeriksaan (berhenti di kegagalan pertama):
 *   1. Format tanggal harus Y-m-d yang valid.
 *   2. Tanggal tidak boleh lampau (harus >= hari ini, zona waktu Asia/Jakarta).
 *   3. Selisih hari >= lead_time_hari (AB-02, dihitung eksklusif/penuh).
 *   4. Kuota pada tanggal itu belum penuh (AB-01).
 *
 * CATATAN: Fungsi ini hanya untuk pra-validasi tampilan. Lihat catatan
 * race condition KF-07 di bagian atas file ini.
 *
 * @param PDO    $pdo     Koneksi basis data
 * @param string $tanggal Tanggal yang ingin diperiksa
 * @return array ['boleh' => bool, 'pesan' => string]
 *               'boleh' true  → tanggal boleh dipilih
 *               'boleh' false → 'pesan' berisi alasan ramah pengguna
 * @throws GalatKuota Jika pengaturan basis data tidak ada atau tidak valid
 */
function periksa_tanggal_pesanan(PDO $pdo, string $tanggal): array
{
    $tz = new DateTimeZone('Asia/Jakarta');

    // ---- Pemeriksaan 1: Format tanggal ----
    $dt_pesanan = DateTime::createFromFormat('Y-m-d', $tanggal, $tz);
    $ok = $dt_pesanan !== false
        && $dt_pesanan->format('Y-m-d') === $tanggal;

    if (!$ok) {
        return [
            'boleh' => false,
            'pesan' => 'Format tanggal tidak valid. Gunakan format YYYY-MM-DD (contoh: 2026-12-05).',
        ];
    }

    // Ambil "hari ini" di zona waktu Asia/Jakarta (hanya bagian tanggal)
    $hari_ini = new DateTime('now', $tz);
    $hari_ini->setTime(0, 0, 0);
    $dt_pesanan->setTime(0, 0, 0);

    // ---- Pemeriksaan 2: Bukan tanggal lampau ----
    if ($dt_pesanan < $hari_ini) {
        return [
            'boleh' => false,
            'pesan' => 'Tanggal yang dipilih sudah lewat. Silakan pilih tanggal hari ini atau yang akan datang.',
        ];
    }

    // ---- Pemeriksaan 3: Lead time (AB-02) ----
    // Selisih dihitung dalam hari kalender penuh (eksklusif):
    // jika hari ini 26 Nov dan lead_time=3, tanggal paling cepat = 29 Nov (selisih ≥ 3).
    $lead_time = _ambil_pengaturan_kuota($pdo, 'lead_time_hari');
    $selisih_hari = (int) $hari_ini->diff($dt_pesanan)->days;

    if ($selisih_hari < $lead_time) {
        // Hitung tanggal paling cepat yang boleh dipilih untuk ditampilkan ke pelanggan
        $tanggal_min = (clone $hari_ini)->modify("+{$lead_time} days")->format('Y-m-d');
        return [
            'boleh' => false,
            'pesan' => "Pesanan harus dibuat minimal {$lead_time} hari sebelum tanggal pengerjaan. "
                     . "Tanggal paling cepat yang dapat dipilih adalah {$tanggal_min}.",
        ];
    }

    // ---- Pemeriksaan 4: Kuota belum penuh (AB-01) ----
    $sisa = sisa_kuota($pdo, $tanggal);
    if ($sisa <= 0) {
        return [
            'boleh' => false,
            'pesan' => "Maaf, kuota untuk tanggal {$tanggal} sudah penuh. "
                     . "Silakan pilih tanggal lain.",
        ];
    }

    return [
        'boleh' => true,
        'pesan' => 'Tanggal tersedia.',
    ];
}

/**
 * Mengusulkan tanggal-tanggal terdekat setelah $tanggal_awal yang masih
 * memenuhi semua syarat (format, bukan lampau, lead time, kuota).
 *
 * Digunakan saat pelanggan memilih tanggal yang ditolak (kuota penuh atau
 * terlalu mepet) agar sistem dapat mengarahkan ke tanggal alternatif (KF-06).
 *
 * @param PDO    $pdo          Koneksi basis data
 * @param string $tanggal_awal Tanggal awal pencarian (Y-m-d); kandidat dimulai +1 hari
 * @param int    $jumlah       Jumlah tanggal alternatif yang diinginkan
 * @return string[] Daftar tanggal Y-m-d yang tersedia (bisa kosong jika tidak ada)
 * @throws GalatKuota Jika pengaturan basis data tidak ada atau tidak valid
 */
function tanggal_alternatif(PDO $pdo, string $tanggal_awal, int $jumlah): array
{
    // Batas iterasi: 60 hari ke depan dari tanggal_awal untuk mencegah loop tak terbatas
    // jika hampir semua tanggal penuh atau lead_time sangat besar.
    $batas_iterasi = 60;

    $tz       = new DateTimeZone('Asia/Jakarta');
    $kandidat = DateTime::createFromFormat('Y-m-d', $tanggal_awal, $tz);

    // Jika format awal tidak valid, kembalikan array kosong (tidak melempar galat)
    if ($kandidat === false || $kandidat->format('Y-m-d') !== $tanggal_awal) {
        return [];
    }

    $hasil      = [];
    $iterasi    = 0;

    while (count($hasil) < $jumlah && $iterasi < $batas_iterasi) {
        $kandidat->modify('+1 day');
        $iterasi++;

        $tgl_str = $kandidat->format('Y-m-d');
        $hasil_periksa = periksa_tanggal_pesanan($pdo, $tgl_str);

        if ($hasil_periksa['boleh'] === true) {
            $hasil[] = $tgl_str;
        }
    }

    return $hasil;
}
