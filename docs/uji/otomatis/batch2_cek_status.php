<?php
/**
 * Batch 2 bagian 3: TC-25 s/d TC-31 (Cek Status Pesanan)
 */
require_once __DIR__ . '/helper_uji.php';

date_default_timezone_set('Asia/Jakarta');

$countAwal = (int) $pdo->query("SELECT COUNT(*) FROM pesanan")->fetchColumn();
$createdIds = [];
$hasil = [];

function ambil_pesan_galat_cek(string $html): string {
    if (preg_match('/<div[^>]*class=["\'][^"\']*pesan-galat[^"\']*["\'][^>]*>(.*?)<\/div>/is', $html, $m)) {
        return trim(preg_replace('/\s+/', ' ', strip_tags($m[1])));
    }
    if (preg_match('/<p[^>]*class=["\'][^"\']*galat[^"\']*["\'][^>]*>(.*?)<\/p>/is', $html, $m)) {
        return trim(preg_replace('/\s+/', ' ', strip_tags($m[1])));
    }
    // Fallback: cari kalimat "tidak ditemukan" atau "terlalu banyak" atau "percobaan"
    if (preg_match('/([^.<>]*?(?:tidak ditemukan|tidak cocok|percobaan|tunggu|coba lagi)[^.<>]*\.)/i', strip_tags($html), $m)) {
        return trim(preg_replace('/\s+/', ' ', $m[1]));
    }
    return '';
}

try {
    $c = new HttpClient('b2_cek');
    // Buat 1 pesanan uji untuk bahan cek status
    $rForm = $c->get('/public/pesan.php');
    $csrf = extract_csrf($rForm['body']) ?? '';
    $tglUji = (new DateTimeImmutable('today'))->modify('+5 days')->format('Y-m-d');
    $c->post('/public/pesan.php', [
        'csrf_token'         => $csrf,
        'id_produk'          => 1,
        'nama_pemesan'       => 'UJI-AGEN TC25',
        'no_hp'              => '080011100025',
        'nama_penerima'      => 'Penerima Rahasia TC28',
        'metode'             => 'kirim',
        'alamat'             => 'Jl. Rahasia No. 99 Jakarta',
        'kartu_ucapan'       => 'Ucapan Rahasia TC28',
        'tanggal_pengerjaan' => $tglUji,
    ]);
    $row = $pdo->query("SELECT * FROM pesanan WHERE nama_pemesan='UJI-AGEN TC25' ORDER BY id_pesanan DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        throw new RuntimeException('Gagal membuat pesanan uji untuk TC-25..31');
    }
    $createdIds[] = (int) $row['id_pesanan'];
    $nomor = $row['nomor_pesanan'];

    // --- TC-25: Nomor + 4 digit HP benar ---
    $r25 = $c->post('/public/cek_status.php', [
        'nomor_pesanan'  => $nomor,
        'hp_empat_digit' => '0025',
    ]);
    $adaNomor = str_contains($r25['body'], $nomor);
    $adaStatus = stripos($r25['body'], 'Menunggu Pembayaran') !== false;
    $adaTgl = str_contains($r25['body'], $tglUji) || str_contains($r25['body'], date('d', strtotime($tglUji)));
    $adaTotal = str_contains($r25['body'], '260.000'); // 250rb + 10rb kemasan
    $adaDp = str_contains($r25['body'], '130.000');
    tulis_log('TC-25', "Nomor=$nomor, HP=0025 => HTTP {$r25['status']}\nnomor=$adaNomor, status_label=$adaStatus, tgl=$adaTgl, total=$adaTotal, dp=$adaDp");
    $hasil['TC-25'] = ($adaNomor && $adaStatus && $adaTgl && $adaTotal && $adaDp) ? 'Lulus' : 'Gagal';

    // --- TC-26: Nomor benar, 4 digit HP salah ---
    $r26 = $c->post('/public/cek_status.php', [
        'nomor_pesanan'  => $nomor,
        'hp_empat_digit' => '9999',
    ]);
    $msg26 = ambil_pesan_galat_cek($r26['body']);
    tulis_log('TC-26', "Nomor=$nomor, HP=9999 => pesan='$msg26'");
    $hasil['TC-26'] = (!empty($msg26) && !str_contains($r26['body'], '260.000')) ? 'Lulus' : 'Gagal';

    // --- TC-27: Nomor tidak ada => pesan SAMA persis dengan TC-26 ---
    $r27 = $c->post('/public/cek_status.php', [
        'nomor_pesanan'  => 'BKT-20261209-0000',
        'hp_empat_digit' => '0025',
    ]);
    $msg27 = ambil_pesan_galat_cek($r27['body']);
    tulis_log('TC-27', "Nomor=BKT-20261209-0000, HP=0025 => pesan='$msg27'\nSama dengan TC-26: " . ($msg26 === $msg27 ? 'YA' : 'TIDAK'));
    $hasil['TC-27'] = (!empty($msg27) && $msg26 === $msg27) ? 'Lulus' : 'Gagal';

    // --- TC-28: Data sensitif tidak tampil pada hasil TC-25 ---
    $bocorAlamat = str_contains($r25['body'], 'Jl. Rahasia No. 99 Jakarta');
    $bocorHp = str_contains($r25['body'], '080011100025');
    $bocorPenerima = str_contains($r25['body'], 'Penerima Rahasia TC28');
    $bocorKartu = str_contains($r25['body'], 'Ucapan Rahasia TC28');
    tulis_log('TC-28', "Bocor alamat=$bocorAlamat, hp_lengkap=$bocorHp, penerima=$bocorPenerima, kartu=$bocorKartu");
    $hasil['TC-28'] = (!$bocorAlamat && !$bocorHp && !$bocorPenerima && !$bocorKartu) ? 'Lulus' : 'Gagal';

    // --- TC-29: SQLi pada kolom nomor ---
    $r29 = $c->post('/public/cek_status.php', [
        'nomor_pesanan'  => "' OR 1=1 --",
        'hp_empat_digit' => '0025',
    ]);
    $msg29 = ambil_pesan_galat_cek($r29['body']);
    $noSqlErr = stripos($r29['body'], 'SQLSTATE') === false && stripos($r29['body'], 'Fatal error') === false;
    tulis_log('TC-29', "Input=\"' OR 1=1 --\" => HTTP {$r29['status']}, noSqlErr=$noSqlErr, pesan='$msg29'");
    $hasil['TC-29'] = ($r29['status'] === 200 && $noSqlErr && !empty($msg29) && !str_contains($r29['body'], '260.000')) ? 'Lulus' : 'Gagal';

    // --- TC-30: Huruf kecil dan spasi di depan ---
    $nomorKecil = '  ' . strtolower($nomor) . '  ';
    $r30 = $c->post('/public/cek_status.php', [
        'nomor_pesanan'  => $nomorKecil,
        'hp_empat_digit' => '0025',
    ]);
    $ketemu30 = str_contains($r30['body'], $nomor) && stripos($r30['body'], 'Menunggu Pembayaran') !== false;
    tulis_log('TC-30', "Input='$nomorKecil' => ditemukan=" . ($ketemu30?'YA':'TIDAK'));
    $hasil['TC-30'] = $ketemu30 ? 'Lulus' : 'Gagal';

    // --- TC-31: Rate limit setelah gagal beberapa kali + cek sesi baru (Incognito) ---
    $cRL = new HttpClient('b2_rl');
    $log31 = "";
    $terkunci = false;
    for ($i = 1; $i <= 7; $i++) {
        $rRL = $cRL->post('/public/cek_status.php', [
            'nomor_pesanan'  => $nomor,
            'hp_empat_digit' => '9999',
        ]);
        $msgRL = ambil_pesan_galat_cek($rRL['body']);
        $log31 .= "Percobaan gagal #$i => $msgRL\n";
        if (stripos($msgRL, 'terlalu banyak') !== false || stripos($msgRL, 'tunggu') !== false || stripos($msgRL, 'batas') !== false || stripos($msgRL, 'detik') !== false || stripos($msgRL, 'menit') !== false) {
            $terkunci = true;
            break;
        }
    }
    // Cek dengan sesi baru (simulasi Incognito)
    $cIncog = new HttpClient('b2_incog');
    $rIncog = $cIncog->post('/public/cek_status.php', [
        'nomor_pesanan'  => $nomor,
        'hp_empat_digit' => '0025',
    ]);
    $incogBerhasil = str_contains($rIncog['body'], $nomor);
    $log31 .= "Terkunci pada sesi yang sama: " . ($terkunci?'YA':'TIDAK') . "\n";
    $log31 .= "Sesi baru (simulasi Incognito) tetap bisa cek (hitungan reset per sesi): " . ($incogBerhasil?'YA':'TIDAK') . "\n";
    tulis_log('TC-31', $log31);
    $hasil['TC-31'] = $terkunci ? 'Lulus' : 'Gagal';

} finally {
    if (count($createdIds) > 0) {
        $in = implode(',', array_map('intval', $createdIds));
        $pdo->exec("DELETE FROM pesanan WHERE id_pesanan IN ($in)");
    }
    $countAkhir = (int) $pdo->query("SELECT COUNT(*) FROM pesanan")->fetchColumn();
}

echo json_encode([
    'hasil' => $hasil,
    'pesanan_sebelum' => $countAwal,
    'pesanan_sesudah' => $countAkhir,
], JSON_PRETTY_PRINT) . PHP_EOL;
