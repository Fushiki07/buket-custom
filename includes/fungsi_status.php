<?php
/**
 * Logika Cek Status Pesanan (KF-08)
 *
 * KEPUTUSAN KF-08 (KNF-02):
 *   Pelanggan tanpa akun. Untuk melihat status pesanan, pelanggan wajib
 *   memasukkan NOMOR PESANAN dan 4 DIGIT TERAKHIR NOMOR HP yang dipakai
 *   saat memesan. Hasil "tidak ditemukan" dibuat seragam untuk nomor tidak
 *   ada, format salah, maupun 4 digit HP salah agar tidak membocorkan
 *   bagian mana yang keliru.
 *
 * File ini TIDAK mencetak HTML. Pemanggil bertanggung jawab menampilkan hasilnya.
 */

// Pesan seragam saat pesanan tidak ditemukan atau verifikasi gagal (KNF-02)
const PESAN_STATUS_TIDAK_DITEMUKAN =
    'Pesanan tidak ditemukan. Periksa kembali nomor pesanan dan 4 digit terakhir nomor HP Anda.';

// ASUMSI SIMULASI (belum dikonfirmasi pemilik usaha): batas percobaan cek status per sesi
const BATAS_PERCOBAAN_STATUS = 5;
const JENDELA_BLOKIR_STATUS_DETIK = 300; // 5 menit

/**
 * Menormalisasi input nomor pesanan menjadi format baku huruf besar tanpa spasi.
 *
 * Menolak (mengembalikan null) jika setelah dibersihkan tidak sesuai pola
 * resmi nomor pesanan: ^BKT-\d{8}-\d{4}$.
 *
 * @param string $teks Nomor pesanan mentah dari masukan pengguna
 * @return string|null Nomor pesanan ter-normalisasi, atau null jika format tidak valid
 */
function normalisasi_nomor(string $teks): ?string
{
    // Hapus seluruh spasi/karakter whitespace lalu ubah ke huruf besar
    $tanpa_spasi = preg_replace('/\s+/', '', $teks);
    if ($tanpa_spasi === null) {
        return null;
    }

    $nomor = strtoupper($tanpa_spasi);

    if (preg_match('/^BKT-\d{8}-\d{4}$/', $nomor) !== 1) {
        return null;
    }

    return $nomor;
}

/**
 * Memetakan kode status pesanan (AB-07) ke label bahasa Indonesia yang ramah.
 *
 * @param string $kode Kode status dari kolom pesanan.status
 * @return string Label ramah dalam bahasa Indonesia
 */
function label_status(string $kode): string
{
    $peta = [
        'menunggu_pembayaran' => 'Menunggu Pembayaran DP',
        'dikonfirmasi'        => 'Pesanan Dikonfirmasi',
        'diproses'            => 'Sedang Diproses',
        'siap'                => 'Siap Diambil / Dikirim',
        'selesai'             => 'Selesai',
        'dibatalkan'          => 'Dibatalkan',
        'kedaluwarsa'         => 'Kedaluwarsa (Melewati Batas Bayar)',
    ];

    return $peta[$kode] ?? 'Status Tidak Diketahui';
}

/**
 * Membentuk respons standar "tidak ditemukan" yang identik untuk semua kasus gagal.
 *
 * @return array{ditemukan: false, pesan: string}
 */
function _hasil_status_tidak_ditemukan(): array
{
    return [
        'ditemukan' => false,
        'pesan'     => PESAN_STATUS_TIDAK_DITEMUKAN,
    ];
}

/**
 * Memeriksa status pesanan berdasarkan nomor pesanan dan 4 digit terakhir nomor HP.
 *
 * Perubahan KF-08:
 *   - Memakai prepared statement PDO untuk mencegah SQL injection.
 *   - Membuang karakter non-angka dari no_hp tersimpan sebelum mengambil
 *     4 digit terakhir, lalu membandingkannya dengan hash_equals().
 *   - Mengembalikan hasil "tidak ditemukan" yang sama untuk nomor tidak ada,
 *     format salah, maupun HP salah.
 *   - Mengembalikan HANYA data status non-sensitif (tanpa alamat, no_hp,
 *     nama pemesan/penerima, atau kartu ucapan).
 *   - Pesanan berstatus kedaluwarsa maupun dibatalkan tetap dapat dilihat.
 *
 * @param PDO    $pdo            Koneksi basis data
 * @param string $nomor          Nomor pesanan dari masukan pengguna
 * @param string $hp_empat_digit 4 digit terakhir nomor HP pemesan
 * @return array Hasil pencarian status:
 *   - Jika gagal: ['ditemukan' => false, 'pesan' => string]
 *   - Jika cocok: ['ditemukan' => true, 'pesanan' => [...]]
 */
function cek_status_pesanan(PDO $pdo, string $nomor, string $hp_empat_digit): array
{
    $nomor_bersih = normalisasi_nomor($nomor);
    if ($nomor_bersih === null) {
        return _hasil_status_tidak_ditemukan();
    }

    // Bersihkan spasi pada input 4 digit HP dan pastikan tepat 4 digit angka
    $hp_input = preg_replace('/\s+/', '', $hp_empat_digit);
    if ($hp_input === null || preg_match('/^\d{4}$/', $hp_input) !== 1) {
        return _hasil_status_tidak_ditemukan();
    }

    // Ambil hanya kolom yang dibutuhkan (no_hp hanya dipakai untuk verifikasi, tidak dikembalikan)
    $stmt = $pdo->prepare(
        'SELECT id_pesanan, nomor_pesanan, no_hp, status, tanggal_pengerjaan,
                metode, total_harga, jumlah_dp, batas_bayar, dp_terverifikasi
         FROM pesanan
         WHERE nomor_pesanan = ?
         LIMIT 1'
    );
    $stmt->execute([$nomor_bersih]);
    $baris = $stmt->fetch();

    if ($baris === false) {
        return _hasil_status_tidak_ditemukan();
    }

    // Buang seluruh karakter non-angka pada no_hp tersimpan (mis. tanda hubung/spasi/+62)
    $hp_tersimpan_angka = preg_replace('/\D+/', '', (string) $baris['no_hp']);
    if ($hp_tersimpan_angka === null || strlen($hp_tersimpan_angka) < 4) {
        return _hasil_status_tidak_ditemukan();
    }

    $empat_digit_tersimpan = substr($hp_tersimpan_angka, -4);
    if (!hash_equals($empat_digit_tersimpan, $hp_input)) {
        return _hasil_status_tidak_ditemukan();
    }

    // Ambil ringkasan komponen (hanya nama dan jumlah)
    $stmt_detail = $pdo->prepare(
        'SELECT nama_komponen, jumlah
         FROM detail_pesanan
         WHERE id_pesanan = ?
         ORDER BY id_detail ASC'
    );
    $stmt_detail->execute([(int) $baris['id_pesanan']]);

    $ringkasan_komponen = [];
    foreach ($stmt_detail->fetchAll() as $item) {
        $ringkasan_komponen[] = [
            'nama'   => (string) $item['nama_komponen'],
            'jumlah' => (int) $item['jumlah'],
        ];
    }

    $kode_status = (string) $baris['status'];

    // Kembalikan HANYA data yang diizinkan (tanpa alamat, no_hp, nama penerima, kartu ucapan)
    return [
        'ditemukan' => true,
        'pesanan'   => [
            'nomor_pesanan'      => (string) $baris['nomor_pesanan'],
            'status'             => [
                'kode'  => $kode_status,
                'label' => label_status($kode_status),
            ],
            'tanggal_pengerjaan' => (string) $baris['tanggal_pengerjaan'],
            'metode'             => (string) $baris['metode'],
            'total_harga'        => (int) $baris['total_harga'],
            'jumlah_dp'          => (int) $baris['jumlah_dp'],
            'batas_bayar'        => (string) $baris['batas_bayar'],
            'dp_terverifikasi'   => ((int) $baris['dp_terverifikasi']) === 1,
            'ringkasan_komponen' => $ringkasan_komponen,
        ],
    ];
}

/**
 * Memeriksa apakah sesi saat ini masih diizinkan mencoba cek status pesanan.
 *
 * Menerima array sesi secara langsung (mis. $_SESSION) sebagai argumen
 * referensi agar mudah diuji tanpa harus memulai sesi HTTP.
 *
 * KETERBATASAN KEAMANAN:
 *   Pembatasan ini hanya memakai penghitung di dalam sesi PHP yang bergantung
 *   pada cookie PHPSESSID di peramban pengguna. Pengguna atau skrip otomatis
 *   dapat melewatinya dengan membuang/menghapus cookie sesi atau membuka sesi
 *   baru. Ini hanya pengamanan ringan untuk mencegah tebak-tebakan santai,
 *   bukan pengganti rate-limiting di tingkat server web / IP.
 *
 * @param array    $sesi           Array sesi (mis. $_SESSION) yang dimutasi jika jendela kedaluwarsa
 * @param int      $batas          Maksimal percobaan gagal berturut-turut dalam satu jendela
 * @param int      $jendela_detik  Durasi jendela pembatasan dalam detik
 * @param int|null $waktu_sekarang Timestamp saat ini (opsional, untuk pengujian)
 * @return array{diizinkan: bool, sisa_percobaan: int, tunggu_detik: int}
 */
function cek_batas_percobaan_status(
    array &$sesi,
    int $batas = BATAS_PERCOBAAN_STATUS,
    int $jendela_detik = JENDELA_BLOKIR_STATUS_DETIK,
    ?int $waktu_sekarang = null
): array {
    $sekarang = $waktu_sekarang ?? time();

    if (!isset($sesi['status_percobaan']) || !is_array($sesi['status_percobaan'])) {
        return [
            'diizinkan'      => true,
            'sisa_percobaan' => $batas,
            'tunggu_detik'   => 0,
        ];
    }

    $data = $sesi['status_percobaan'];
    $jumlah = (int) ($data['jumlah'] ?? 0);
    $pertama_gagal = (int) ($data['pertama_gagal'] ?? 0);

    // Jika jendela waktu sudah lewat, reset penghitung
    if (($pertama_gagal + $jendela_detik) <= $sekarang) {
        unset($sesi['status_percobaan']);
        return [
            'diizinkan'      => true,
            'sisa_percobaan' => $batas,
            'tunggu_detik'   => 0,
        ];
    }

    if ($jumlah >= $batas) {
        return [
            'diizinkan'      => false,
            'sisa_percobaan' => 0,
            'tunggu_detik'   => ($pertama_gagal + $jendela_detik) - $sekarang,
        ];
    }

    return [
        'diizinkan'      => true,
        'sisa_percobaan' => $batas - $jumlah,
        'tunggu_detik'   => 0,
    ];
}

/**
 * Mencatat hasil percobaan cek status ke dalam array sesi.
 *
 * Jika berhasil ditemukan, penghitung gagal di-reset.
 * Jika gagal, penghitung gagal ditambah dalam jendela waktu aktif.
 *
 * @param array    $sesi           Array sesi (mis. $_SESSION)
 * @param bool     $berhasil       True jika pesanan ditemukan dan cocok, false jika gagal
 * @param int      $jendela_detik  Durasi jendela pembatasan dalam detik
 * @param int|null $waktu_sekarang Timestamp saat ini (opsional, untuk pengujian)
 * @return void
 */
function catat_percobaan_status(
    array &$sesi,
    bool $berhasil,
    int $jendela_detik = JENDELA_BLOKIR_STATUS_DETIK,
    ?int $waktu_sekarang = null
): void {
    if ($berhasil) {
        unset($sesi['status_percobaan']);
        return;
    }

    $sekarang = $waktu_sekarang ?? time();

    if (
        !isset($sesi['status_percobaan']) ||
        !is_array($sesi['status_percobaan']) ||
        (((int) ($sesi['status_percobaan']['pertama_gagal'] ?? 0) + $jendela_detik) <= $sekarang)
    ) {
        $sesi['status_percobaan'] = [
            'jumlah'        => 1,
            'pertama_gagal' => $sekarang,
        ];
        return;
    }

    $sesi['status_percobaan']['jumlah'] = (int) ($sesi['status_percobaan']['jumlah'] ?? 0) + 1;
}
