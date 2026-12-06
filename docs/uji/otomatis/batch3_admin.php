<?php
/**
 * Batch 3: TC-32 s/d TC-47, kecuali TC-38 (Sisi Admin)
 */
require_once __DIR__ . '/helper_uji.php';

date_default_timezone_set('Asia/Jakarta');

$countAwal = (int) $pdo->query("SELECT COUNT(*) FROM pesanan")->fetchColumn();
$createdIds = [];
$hasil = [];

$tempFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'uji_agen_cred.txt';
if (!file_exists($tempFile)) {
    throw new RuntimeException('Berkas sementara akun uji_agen tidak ditemukan.');
}
$passUji = trim((string) file_get_contents($tempFile));

function extract_galat_login(string $html): string {
    if (preg_match('/<div[^>]*class=["\'][^"\']*(?:pesan-galat|galat|alert)[^"\']*["\'][^>]*>(.*?)<\/div>/is', $html, $m)) {
        return trim(preg_replace('/\s+/', ' ', strip_tags($m[1])));
    }
    return '';
}

function extract_phpsessid(array $headers): ?string {
    if (empty($headers['set-cookie'])) return null;
    foreach ($headers['set-cookie'] as $sc) {
        if (preg_match('/PHPSESSID=([^;]+)/i', $sc, $m)) {
            return $m[1];
        }
    }
    return null;
}

function extract_set_cookie_line(array $headers): string {
    if (empty($headers['set-cookie'])) return '';
    foreach ($headers['set-cookie'] as $sc) {
        if (stripos($sc, 'PHPSESSID=') !== false) {
            return $sc;
        }
    }
    return '';
}

function buat_pesanan_uji(HttpClient $c, PDO $pdo, array &$createdIds, string $suffix, int $hariPlus = 11): array {
    $r = $c->get('/public/pesan.php');
    $csrf = extract_csrf($r['body']) ?? '';
    $tgl = (new DateTimeImmutable('today'))->modify("+$hariPlus days")->format('Y-m-d');
    $nama = 'UJI-AGEN ' . $suffix;
    $c->post('/public/pesan.php', [
        'csrf_token'         => $csrf,
        'id_produk'          => 1,
        'bunga'              => [1 => 1],
        'nama_pemesan'       => $nama,
        'no_hp'              => '080022200099',
        'nama_penerima'      => 'Penerima ' . $suffix,
        'metode'             => 'kirim',
        'alamat'             => 'Jl. Uji Admin No. 1',
        'tanggal_pengerjaan' => $tgl,
    ]);
    $stmt = $pdo->prepare("SELECT * FROM pesanan WHERE nama_pemesan = ? ORDER BY id_pesanan DESC LIMIT 1");
    $stmt->execute([$nama]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        throw new RuntimeException("Gagal membuat pesanan uji $suffix");
    }
    $createdIds[] = (int) $row['id_pesanan'];
    return $row;
}

try {
    // --- TC-32 & TC-37: Login admin benar + cek Set-Cookie PHPSESSID, HttpOnly, SameSite ---
    $c32 = new HttpClient('b3_32');
    $rGetLogin = $c32->get('/admin/login.php', false);
    $sidSebelum = extract_phpsessid($rGetLogin['headers']);
    $scSebelum = extract_set_cookie_line($rGetLogin['headers']);
    $csrfLogin = extract_csrf($rGetLogin['body']) ?? '';

    // POST login tanpa followLocation dulu untuk menangkap header Set-Cookie saat login
    $rPostLogin = $c32->post('/admin/login.php', [
        'csrf_token' => $csrfLogin,
        'username'   => 'uji_agen',
        'password'   => $passUji,
    ], false);
    $sidSesudah = extract_phpsessid($rPostLogin['headers']);
    $scSesudah = extract_set_cookie_line($rPostLogin['headers']);
    $locLogin = $rPostLogin['headers']['location'][0] ?? '';

    // Ikuti ke dasbor
    $rDasbor = $c32->get('/admin/index.php');
    $masukDasbor = ($rDasbor['status'] === 200 && (str_contains($rDasbor['body'], 'Daftar Pesanan') || str_contains($rDasbor['body'], 'Pesanan')));

    tulis_log('TC-32', "GET /admin/login.php => HTTP {$rGetLogin['status']}\nPOST /admin/login.php (uji_agen) => HTTP {$rPostLogin['status']}, Location=$locLogin\nGET /admin/index.php => HTTP {$rDasbor['status']}, masukDasbor=" . ($masukDasbor?'YA':'TIDAK'));
    $hasil['TC-32'] = ($rPostLogin['status'] === 302 && $masukDasbor) ? 'Lulus' : 'Gagal';

    $sidBerubah = ($sidSebelum !== null && $sidSesudah !== null && $sidSebelum !== $sidSesudah);
    $adaHttpOnly = (stripos($scSesudah, 'HttpOnly') !== false || stripos($scSebelum, 'HttpOnly') !== false);
    $adaSameSite = (stripos($scSesudah, 'SameSite=Strict') !== false || stripos($scSebelum, 'SameSite=Strict') !== false || stripos($scSebelum, 'SameSite=') !== false);
    tulis_log('TC-37', "Set-Cookie sebelum: $scSebelum\nSet-Cookie sesudah: $scSesudah\nPHPSESSID berubah=" . ($sidBerubah?'YA':'TIDAK') . ", HttpOnly=" . ($adaHttpOnly?'YA':'TIDAK') . ", SameSite=" . ($adaSameSite?'YA':'TIDAK'));
    $hasil['TC-37'] = ($sidBerubah && $adaHttpOnly && $adaSameSite) ? 'Lulus' : 'Gagal';

    // --- TC-33: Password salah vs Username tidak ada => pesan galat sama ---
    $c33a = new HttpClient('b3_33a');
    $g33a = $c33a->get('/admin/login.php');
    $p33a = $c33a->post('/admin/login.php', [
        'csrf_token' => extract_csrf($g33a['body']) ?? '',
        'username'   => 'uji_agen',
        'password'   => 'salah_total_12345',
    ]);
    $msg33a = extract_galat_login($p33a['body']);

    $c33b = new HttpClient('b3_33b');
    $g33b = $c33b->get('/admin/login.php');
    $p33b = $c33b->post('/admin/login.php', [
        'csrf_token' => extract_csrf($g33b['body']) ?? '',
        'username'   => 'user_tidak_ada_xyz',
        'password'   => 'salah_total_12345',
    ]);
    $msg33b = extract_galat_login($p33b['body']);

    tulis_log('TC-33', "Username benar + sandi salah => '$msg33a'\nUsername tidak ada => '$msg33b'\nSama persis=" . ($msg33a === $msg33b ? 'YA' : 'TIDAK'));
    $hasil['TC-33'] = (!empty($msg33a) && $msg33a === $msg33b) ? 'Lulus' : 'Gagal';

    // --- TC-34: Akses halaman admin tanpa login => redirect ke login, isi admin tidak tampil ---
    $c34 = new HttpClient('b3_34');
    $urls34 = ['/admin/index.php', '/admin/pesanan.php', '/admin/detail_pesanan.php?id=1'];
    $log34 = "";
    $ok34 = true;
    foreach ($urls34 as $u34) {
        $r34 = $c34->get($u34, false);
        $loc34 = $r34['headers']['location'][0] ?? '';
        $isRedir = ($r34['status'] === 302 && stripos($loc34, 'login.php') !== false);
        $noLeak = (!str_contains($r34['body'], 'Daftar Pesanan') && !str_contains($r34['body'], 'Detail Pesanan'));
        $log34 .= "GET $u34 => HTTP {$r34['status']}, Location=$loc34, noLeak=" . ($noLeak?'YA':'TIDAK') . "\n";
        if (!$isRedir || !$noLeak) $ok34 = false;
    }
    tulis_log('TC-34', $log34);
    $hasil['TC-34'] = $ok34 ? 'Lulus' : 'Gagal';

    // --- TC-35: Logout (POST + csrf_token_logout) lalu akses kembali admin/index.php + cek Cache-Control ---
    $c35 = new HttpClient('b3_35');
    login_admin_uji($c35);
    $rAdm35 = $c35->get('/admin/index.php');
    $ccHeader = implode('; ', $rAdm35['headers']['cache-control'] ?? []);
    $csrfLogout35 = extract_csrf($rAdm35['body'], 'csrf_token_logout') ?? '';
    $rOut35 = $c35->post('/admin/logout.php', ['csrf_token_logout' => $csrfLogout35], false);
    $locOut35 = $rOut35['headers']['location'][0] ?? '';
    $rBack35 = $c35->get('/admin/index.php', false);
    $locBack35 = $rBack35['headers']['location'][0] ?? '';
    $ok35 = ($rOut35['status'] === 302 && stripos($locOut35, 'login.php') !== false && $rBack35['status'] === 302 && stripos($locBack35, 'login.php') !== false && stripos($ccHeader, 'no-store') !== false);
    tulis_log('TC-35', "Cache-Control admin/index.php: $ccHeader\nPOST /admin/logout.php => HTTP {$rOut35['status']}, Location=$locOut35\nAkses ulang admin/index.php => HTTP {$rBack35['status']}, Location=$locBack35");
    $hasil['TC-35'] = $ok35 ? 'Lulus' : 'Gagal';

    // --- TC-36: Gagal login 5 kali, lalu kirim kata sandi benar (simulasi hapus disabled) ---
    $c36 = new HttpClient('b3_36');
    $log36 = "";
    for ($i = 1; $i <= 5; $i++) {
        $g36 = $c36->get('/admin/login.php');
        $p36 = $c36->post('/admin/login.php', [
            'csrf_token' => extract_csrf($g36['body']) ?? '',
            'username'   => 'uji_agen',
            'password'   => 'sandi_salah_' . $i,
        ]);
        $log36 .= "Gagal #$i => " . extract_galat_login($p36['body']) . "\n";
    }
    // Sekarang saat terkunci, kirim password BENAR
    $g36Lock = $c36->get('/admin/login.php');
    $p36Benar = $c36->post('/admin/login.php', [
        'csrf_token' => extract_csrf($g36Lock['body']) ?? '',
        'username'   => 'uji_agen',
        'password'   => $passUji,
    ], false);
    $ditolakSaatKunci = ($p36Benar['status'] === 200 && !str_contains($p36Benar['effective'], 'index.php') && empty($p36Benar['headers']['location']));
    $msgLock = extract_galat_login($p36Benar['body']);
    $log36 .= "Kirim password BENAR saat terkunci => HTTP {$p36Benar['status']}, ditolak=" . ($ditolakSaatKunci?'YA':'TIDAK') . ", pesan='$msgLock'\n";
    tulis_log('TC-36', $log36);
    $hasil['TC-36'] = $ditolakSaatKunci ? 'Lulus' : 'Gagal';

    // --- Buat pesanan uji untuk TC-39 s/d TC-47 ---
    $cPub = new HttpClient('b3_pub');
    $pA = buat_pesanan_uji($cPub, $pdo, $createdIds, 'B3-ALUR', 11); // untuk TC-41, TC-42, TC-44, TC-45, TC-46
    $pB = buat_pesanan_uji($cPub, $pdo, $createdIds, 'B3-BATAL', 11); // untuk dibatalkan -> TC-43
    $pC = buat_pesanan_uji($cPub, $pdo, $createdIds, 'B3-EXP', 11);   // untuk kedaluwarsa -> TC-43
    // Set pC kedaluwarsa lewat DB khusus untuk skenario TC-43
    $pdo->prepare("UPDATE pesanan SET status='kedaluwarsa' WHERE id_pesanan=?")->execute([$pC['id_pesanan']]);

    // Login admin baru yang bersih untuk TC-39..47
    $cAdm = new HttpClient('b3_adm');
    if (!login_admin_uji($cAdm)) {
        throw new RuntimeException('Gagal login admin uji_agen untuk TC-39..47');
    }

    // --- TC-39: Daftar pesanan admin/pesanan.php vs SELECT COUNT(*) ---
    $r39 = $cAdm->get('/admin/pesanan.php');
    $dbCount39 = (int) $pdo->query("SELECT COUNT(*) FROM pesanan")->fetchColumn();
    preg_match_all('/detail_pesanan\.php\?id=(\d+)/', $r39['body'], $mIds39);
    $tampilIds39 = $mIds39[1];
    $terbaruDiAtas = (!empty($tampilIds39) && (int)$tampilIds39[0] === (int)$pC['id_pesanan']);
    tulis_log('TC-39', "DB COUNT=$dbCount39, jumlah baris detail link di admin/pesanan.php=" . count($tampilIds39) . ", id teratas=" . ($tampilIds39[0]??'NULL') . " (expected {$pC['id_pesanan']})");
    $hasil['TC-39'] = ($r39['status'] === 200 && count($tampilIds39) === $dbCount39 && $terbaruDiAtas) ? 'Lulus' : 'Gagal';

    // --- TC-40: Filter 7 status & cek apakah ada pencarian nomor/nama ---
    $statuses = ['menunggu_pembayaran', 'dikonfirmasi', 'diproses', 'siap', 'selesai', 'dibatalkan', 'kedaluwarsa'];
    $log40 = "";
    $filterStatusOk = true;
    foreach ($statuses as $st) {
        $r40 = $cAdm->get('/admin/pesanan.php?status=' . urlencode($st));
        $dbSt = (int) $pdo->query("SELECT COUNT(*) FROM pesanan WHERE status=" . $pdo->quote($st))->fetchColumn();
        preg_match_all('/detail_pesanan\.php\?id=(\d+)/', $r40['body'], $mSt);
        $cntTampil = count($mSt[1]);
        $log40 .= "Filter status=$st => tampil=$cntTampil (DB=$dbSt)\n";
        if ($cntTampil !== $dbSt) $filterStatusOk = false;
    }
    // Cek filter tanggal tanpa hasil
    $r40Empty = $cAdm->get('/admin/pesanan.php?tanggal=2099-01-01');
    $adaPesanKosong = (stripos($r40Empty['body'], 'tidak ada') !== false || stripos($r40Empty['body'], 'belum ada') !== false);
    // Cek apakah form pencarian nomor atau nama ada di halaman dan berfungsi
    $adaInputCari = (preg_match('/name=["\'](?:cari|q|search|keyword|nomor)["\']/i', $r39['body']) === 1);
    $r40CariAda = $cAdm->get('/admin/pesanan.php?cari=' . urlencode($pA['nomor_pesanan']));
    preg_match_all('/detail_pesanan\.php\?id=(\d+)/', $r40CariAda['body'], $mCariAda);
    $cariAdaOk = (count($mCariAda[1]) === 1 && (int)$mCariAda[1][0] === (int)$pA['id_pesanan']);

    $r40CariKosong = $cAdm->get('/admin/pesanan.php?cari=TIDAK_ADA_XYZ_999');
    preg_match_all('/detail_pesanan\.php\?id=(\d+)/', $r40CariKosong['body'], $mCariKosong);
    $cariKosongOk = (count($mCariKosong[1]) === 0 && (stripos($r40CariKosong['body'], 'tidak ada') !== false));

    $log40 .= "Filter tanggal=2099-01-01 => pesan tidak ada data=$adaPesanKosong\n";
    $log40 .= "Input cari tersedia=" . ($adaInputCari ? 'YA' : 'TIDAK') . ", cari nomor={$pA['nomor_pesanan']} ketemu_tepat=$cariAdaOk, cari tanpa hasil pesan_kosong=$cariKosongOk\n";
    tulis_log('TC-40', $log40);
    $hasil['TC-40'] = ($filterStatusOk && $adaPesanKosong && $adaInputCari && $cariAdaOk && $cariKosongOk) ? 'Lulus' : 'Gagal';

    // --- TC-41: Detail pesanan ---
    $r41 = $cAdm->get('/admin/detail_pesanan.php?id=' . $pA['id_pesanan']);
    $ok41 = ($r41['status'] === 200)
        && str_contains($r41['body'], $pA['nomor_pesanan'])
        && str_contains($r41['body'], 'Penerima B3-ALUR')
        && str_contains($r41['body'], 'Jl. Uji Admin No. 1')
        && str_contains($r41['body'], 'Mawar (per tangkai)')
        && str_contains($r41['body'], '275.000'); // 250rb + 15rb + 10rb kemasan
    tulis_log('TC-41', "GET /admin/detail_pesanan.php?id={$pA['id_pesanan']} => HTTP {$r41['status']}, nomor={$pA['nomor_pesanan']}, semua rincian tampil=" . ($ok41?'YA':'TIDAK'));
    $hasil['TC-41'] = $ok41 ? 'Lulus' : 'Gagal';

    // --- TC-46: Hapus/ubah nilai CSRF token pada konfirmasi DP & ubah status ---
    $r46Konf = $cAdm->post('/admin/detail_pesanan.php?id=' . $pA['id_pesanan'], [
        'csrf_token' => 'token_palsu_12345',
        'id_pesanan' => $pA['id_pesanan'],
        'aksi'       => 'konfirmasi_dp',
    ]);
    $st46a = $pdo->query("SELECT status FROM pesanan WHERE id_pesanan={$pA['id_pesanan']}")->fetchColumn();
    $r46Ubah = $cAdm->post('/admin/detail_pesanan.php?id=' . $pA['id_pesanan'], [
        'csrf_token'  => '',
        'id_pesanan'  => $pA['id_pesanan'],
        'aksi'        => 'ubah_status',
        'status_baru' => 'dibatalkan',
    ]);
    $st46b = $pdo->query("SELECT status FROM pesanan WHERE id_pesanan={$pA['id_pesanan']}")->fetchColumn();
    $ok46 = ($st46a === 'menunggu_pembayaran' && $st46b === 'menunggu_pembayaran');
    tulis_log('TC-46', "POST konfirmasi_dp CSRF palsu => status=$st46a\nPOST ubah_status CSRF kosong => status=$st46b");
    $hasil['TC-46'] = $ok46 ? 'Lulus' : 'Gagal';

    // --- TC-45 bagian 1: Lompat status dari menunggu_pembayaran langsung ke selesai ---
    $r45Get = $cAdm->get('/admin/detail_pesanan.php?id=' . $pA['id_pesanan']);
    $csrf45 = extract_csrf($r46Ubah['body']) ?: (extract_csrf($r45Get['body']) ?? '');
    $r45Lompat = $cAdm->post('/admin/detail_pesanan.php?id=' . $pA['id_pesanan'], [
        'csrf_token'  => $csrf45,
        'id_pesanan'  => $pA['id_pesanan'],
        'aksi'        => 'ubah_status',
        'status_baru' => 'selesai',
    ]);
    $st45Lompat = $pdo->query("SELECT status FROM pesanan WHERE id_pesanan={$pA['id_pesanan']}")->fetchColumn();

    // --- TC-42: Konfirmasi DP pada pA ---
    $r42Get = $cAdm->get('/admin/detail_pesanan.php?id=' . $pA['id_pesanan']);
    $csrf42 = extract_csrf($r42Get['body']) ?? '';
    $r42 = $cAdm->post('/admin/detail_pesanan.php?id=' . $pA['id_pesanan'], [
        'csrf_token' => $csrf42,
        'id_pesanan' => $pA['id_pesanan'],
        'aksi'       => 'konfirmasi_dp',
    ]);
    $row42 = $pdo->query("SELECT status, dp_terverifikasi FROM pesanan WHERE id_pesanan={$pA['id_pesanan']}")->fetch(PDO::FETCH_ASSOC);
    $r42Cek = $cPub->post('/public/cek_status.php', [
        'nomor_pesanan'  => $pA['nomor_pesanan'],
        'hp_empat_digit' => '0099',
    ]);
    $ok42 = ($row42['status'] === 'dikonfirmasi' && (int)$row42['dp_terverifikasi'] === 1 && stripos($r42Cek['body'], 'Dikonfirmasi') !== false);
    tulis_log('TC-42', "Setelah konfirmasi_dp => status={$row42['status']}, dp_terverifikasi={$row42['dp_terverifikasi']}\nCek status pelanggan tampil 'Dikonfirmasi'=" . (stripos($r42Cek['body'],'Dikonfirmasi')!==false?'YA':'TIDAK'));
    $hasil['TC-42'] = $ok42 ? 'Lulus' : 'Gagal';

    // --- TC-43: Konfirmasi DP pada pesanan dibatalkan & kedaluwarsa ---
    // Batalkan pB dulu lewat admin
    $rPBGet = $cAdm->get('/admin/detail_pesanan.php?id=' . $pB['id_pesanan']);
    $cAdm->post('/admin/detail_pesanan.php?id=' . $pB['id_pesanan'], [
        'csrf_token'  => extract_csrf($rPBGet['body']) ?? '',
        'id_pesanan'  => $pB['id_pesanan'],
        'aksi'        => 'ubah_status',
        'status_baru' => 'dibatalkan',
    ]);
    // Coba konfirmasi DP pada pB (dibatalkan) dan pC (kedaluwarsa)
    $r43aGet = $cAdm->get('/admin/detail_pesanan.php?id=' . $pB['id_pesanan']);
    $r43a = $cAdm->post('/admin/detail_pesanan.php?id=' . $pB['id_pesanan'], [
        'csrf_token' => extract_csrf($r43aGet['body']) ?? '',
        'id_pesanan' => $pB['id_pesanan'],
        'aksi'       => 'konfirmasi_dp',
    ]);
    $st43a = $pdo->query("SELECT status, dp_terverifikasi FROM pesanan WHERE id_pesanan={$pB['id_pesanan']}")->fetch(PDO::FETCH_ASSOC);

    $r43bGet = $cAdm->get('/admin/detail_pesanan.php?id=' . $pC['id_pesanan']);
    $r43b = $cAdm->post('/admin/detail_pesanan.php?id=' . $pC['id_pesanan'], [
        'csrf_token' => extract_csrf($r43bGet['body']) ?? '',
        'id_pesanan' => $pC['id_pesanan'],
        'aksi'       => 'konfirmasi_dp',
    ]);
    $st43b = $pdo->query("SELECT status, dp_terverifikasi FROM pesanan WHERE id_pesanan={$pC['id_pesanan']}")->fetch(PDO::FETCH_ASSOC);

    $ok43 = ($st43a['status'] === 'dibatalkan' && (int)$st43a['dp_terverifikasi'] === 0 && $st43b['status'] === 'kedaluwarsa' && (int)$st43b['dp_terverifikasi'] === 0);
    tulis_log('TC-43', "Konfirmasi DP pada dibatalkan => " . json_encode($st43a) . "\nKonfirmasi DP pada kedaluwarsa => " . json_encode($st43b));
    $hasil['TC-43'] = $ok43 ? 'Lulus' : 'Gagal';

    // --- TC-44: Ubah status berurutan: dikonfirmasi -> diproses -> siap -> selesai + cek_status tiap tahap ---
    $tahap44 = [
        'diproses' => 'Diproses',
        'siap'     => 'Siap',
        'selesai'  => 'Selesai',
    ];
    $log44 = "";
    $ok44 = true;
    foreach ($tahap44 as $stBaru => $labelId) {
        $g44 = $cAdm->get('/admin/detail_pesanan.php?id=' . $pA['id_pesanan']);
        $cAdm->post('/admin/detail_pesanan.php?id=' . $pA['id_pesanan'], [
            'csrf_token'  => extract_csrf($g44['body']) ?? '',
            'id_pesanan'  => $pA['id_pesanan'],
            'aksi'        => 'ubah_status',
            'status_baru' => $stBaru,
        ]);
        $stDb = $pdo->query("SELECT status FROM pesanan WHERE id_pesanan={$pA['id_pesanan']}")->fetchColumn();
        $rCek44 = $cPub->post('/public/cek_status.php', [
            'nomor_pesanan'  => $pA['nomor_pesanan'],
            'hp_empat_digit' => '0099',
        ]);
        $terlihat = stripos($rCek44['body'], $labelId) !== false;
        $log44 .= "Ubah ke $stBaru => DB=$stDb, cek_status tampil '$labelId'=" . ($terlihat?'YA':'TIDAK') . "\n";
        if ($stDb !== $stBaru || !$terlihat) $ok44 = false;
    }
    tulis_log('TC-44', $log44);
    $hasil['TC-44'] = $ok44 ? 'Lulus' : 'Gagal';

    // --- TC-45 bagian 2: Mundur dari selesai ke diproses ---
    $g45b = $cAdm->get('/admin/detail_pesanan.php?id=' . $pA['id_pesanan']);
    $r45Mundur = $cAdm->post('/admin/detail_pesanan.php?id=' . $pA['id_pesanan'], [
        'csrf_token'  => extract_csrf($g45b['body']) ?? '',
        'id_pesanan'  => $pA['id_pesanan'],
        'aksi'        => 'ubah_status',
        'status_baru' => 'diproses',
    ]);
    $st45Mundur = $pdo->query("SELECT status FROM pesanan WHERE id_pesanan={$pA['id_pesanan']}")->fetchColumn();
    $ok45 = ($st45Lompat === 'menunggu_pembayaran' && $st45Mundur === 'selesai');
    tulis_log('TC-45', "Lompat menunggu_pembayaran->selesai => status tetap '$st45Lompat'\nMundur selesai->diproses => status tetap '$st45Mundur'");
    $hasil['TC-45'] = $ok45 ? 'Lulus' : 'Gagal';

    // --- TC-47: detail_pesanan.php?id=999999 dan ?id=abc ---
    $r47a = $cAdm->get('/admin/detail_pesanan.php?id=999999');
    $r47b = $cAdm->get('/admin/detail_pesanan.php?id=abc');
    $ok47a = ($r47a['status'] === 200 && stripos($r47a['body'], 'tidak ditemukan') !== false && stripos($r47a['body'], 'Fatal error') === false && stripos($r47a['body'], 'SQLSTATE') === false);
    $ok47b = ($r47b['status'] === 200 && stripos($r47b['body'], 'tidak ditemukan') !== false && stripos($r47b['body'], 'Fatal error') === false && stripos($r47b['body'], 'SQLSTATE') === false);
    tulis_log('TC-47', "?id=999999 => HTTP {$r47a['status']}, tidak ditemukan=$ok47a\n?id=abc => HTTP {$r47b['status']}, tidak ditemukan=$ok47b");
    $hasil['TC-47'] = ($ok47a && $ok47b) ? 'Lulus' : 'Gagal';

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
