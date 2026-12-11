<?php
/**
 * Batch 2 bagian 2: TC-07 s/d TC-24 dan TC-53 (Formulir pesan, validasi, harga, kuota, penyimpanan)
 */
require_once __DIR__ . '/helper_uji.php';

date_default_timezone_set('Asia/Jakarta');

$countAwal = (int) $pdo->query("SELECT COUNT(*) FROM pesanan")->fetchColumn();
$pengAwal = $pdo->query("SELECT kunci, nilai FROM pengaturan")->fetchAll(PDO::FETCH_KEY_PAIR);

$createdIds = [];
$hasil = [];

function ambil_csrf_pesan(HttpClient $c): string {
    $r = $c->get('/public/pesan.php');
    $tok = extract_csrf($r['body']);
    return $tok ?? '';
}

function kirim_pesanan(HttpClient $c, array $data, ?string $csrfOverride = null): array {
    $csrf = $csrfOverride ?? ambil_csrf_pesan($c);
    $payload = array_merge(['csrf_token' => $csrf], $data);
    $resp = $c->post('/public/pesan.php', $payload, true);
    return [$resp, $csrf];
}

function catat_pesanan_baru(PDO $pdo, array &$createdIds, string $namaPrefix = 'UJI-AGEN'): ?array {
    $placeholders = count($createdIds) > 0 ? implode(',', array_map('intval', $createdIds)) : '0';
    $stmt = $pdo->prepare("SELECT * FROM pesanan WHERE nama_pemesan LIKE ? AND id_pesanan NOT IN ($placeholders) ORDER BY id_pesanan DESC LIMIT 1");
    $stmt->execute([$namaPrefix . '%']);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $createdIds[] = (int) $row['id_pesanan'];
        return $row;
    }
    return null;
}

function tgl_relatif(int $hari): string {
    return (new DateTimeImmutable('today'))->modify(($hari >= 0 ? '+' : '') . $hari . ' days')->format('Y-m-d');
}

try {
    $c = new HttpClient('b2_pesan');

    // --- TC-07: Pesan buket bunga (produk=1 Rp250.000, bunga[1]=1 Rp15.000, hiasan[]=3 Rp5.000, kemasan Rp10.000 => total 280.000, dp 140.000) ---
    [$r07, ] = kirim_pesanan($c, [
        'id_produk'          => 1,
        'bunga'              => [1 => 1],
        'hiasan'             => [3],
        'nama_pemesan'       => 'UJI-AGEN TC07',
        'no_hp'              => '080011100007',
        'nama_penerima'      => 'Penerima TC07',
        'metode'             => 'ambil',
        'tanggal_pengerjaan' => tgl_relatif(5),
    ]);
    $p07 = catat_pesanan_baru($pdo, $createdIds);
    $ok07 = ($p07 !== null)
        && str_contains($r07['effective'], 'berhasil=1')
        && preg_match('/BKT-\d{8}-\d{4}/', $p07['nomor_pesanan'])
        && (int)$p07['total_harga'] === 280000
        && (int)$p07['jumlah_dp'] === 140000
        && str_contains($r07['body'], $p07['nomor_pesanan']);
    tulis_log('TC-07', "HTTP {$r07['status']} -> {$r07['effective']}\nDB: " . json_encode($p07));
    $hasil['TC-07'] = $ok07 ? 'Lulus' : 'Gagal';

    // --- TC-08: Pesan buket uang (produk=3 Rp100.000, nominal=200.000, hiasan[]=3 Rp5.000, kemasan Rp10.000 => total 315.000, dp 157.500) ---
    [$r08, ] = kirim_pesanan($c, [
        'id_produk'          => 3,
        'nominal_uang'       => 200000,
        'hiasan'             => [3],
        'nama_pemesan'       => 'UJI-AGEN TC08',
        'no_hp'              => '080011100008',
        'nama_penerima'      => 'Penerima TC08',
        'metode'             => 'ambil',
        'tanggal_pengerjaan' => tgl_relatif(5),
    ]);
    $p08 = catat_pesanan_baru($pdo, $createdIds);
    $ok08 = ($p08 !== null)
        && (int)$p08['total_harga'] === 315000
        && (int)$p08['jumlah_dp'] === 157500
        && str_contains($r08['body'], '315.000')
        && str_contains($r08['body'], '157.500');
    tulis_log('TC-08', "HTTP {$r08['status']} -> {$r08['effective']}\nTotal layar 315.000=" . (str_contains($r08['body'], '315.000')?'YA':'TIDAK') . ", DP 157.500=" . (str_contains($r08['body'], '157.500')?'YA':'TIDAK') . "\nDB: " . json_encode($p08));
    $hasil['TC-08'] = $ok08 ? 'Lulus' : 'Gagal';

    // --- TC-09: Kosongkan setiap kolom wajib satu per satu ---
    $wajibFields = ['nama_pemesan', 'no_hp', 'nama_penerima', 'tanggal_pengerjaan'];
    $log09 = "";
    $ok09 = true;
    foreach ($wajibFields as $wf) {
        $data09 = [
            'id_produk'          => 1,
            'nama_pemesan'       => 'UJI-AGEN TC09',
            'no_hp'              => '080011100009',
            'nama_penerima'      => 'Penerima TC09',
            'metode'             => 'ambil',
            'tanggal_pengerjaan' => tgl_relatif(5),
        ];
        $data09[$wf] = '';
        [$r09, ] = kirim_pesanan($c, $data09);
        $p09 = catat_pesanan_baru($pdo, $createdIds);
        $ditolak = ($p09 === null && !str_contains($r09['effective'], 'berhasil=1'));
        // Cek isian lain dipertahankan
        $isianLainAda = ($wf === 'nama_pemesan' || str_contains($r09['body'], 'UJI-AGEN TC09'))
                     && ($wf === 'no_hp' || str_contains($r09['body'], '080011100009'));
        $log09 .= "Kosongkan $wf => ditolak=" . ($ditolak?'YA':'TIDAK') . ", isianLainAda=" . ($isianLainAda?'YA':'TIDAK') . "\n";
        if (!$ditolak || !$isianLainAda) $ok09 = false;
    }
    tulis_log('TC-09', $log09);
    $hasil['TC-09'] = $ok09 ? 'Lulus' : 'Gagal';

    // --- TC-10: Tanggal kemarin, lalu hari ini ---
    $log10 = "";
    $ok10 = true;
    foreach (['kemarin' => tgl_relatif(-1), 'hari_ini' => tgl_relatif(0)] as $lbl => $tgl) {
        [$r10, ] = kirim_pesanan($c, [
            'id_produk'          => 1,
            'nama_pemesan'       => 'UJI-AGEN TC10',
            'no_hp'              => '080011100010',
            'nama_penerima'      => 'Penerima TC10',
            'metode'             => 'ambil',
            'tanggal_pengerjaan' => $tgl,
        ]);
        $p10 = catat_pesanan_baru($pdo, $createdIds);
        $ditolak = ($p10 === null && !str_contains($r10['effective'], 'berhasil=1'));
        $adaPesan = (stripos($r10['body'], 'lewat') !== false || stripos($r10['body'], 'minimal 3 hari') !== false || stripos($r10['body'], 'lead') !== false);
        $log10 .= "$lbl ($tgl) => ditolak=" . ($ditolak?'YA':'TIDAK') . ", pesanJelas=" . ($adaPesan?'YA':'TIDAK') . "\n";
        if (!$ditolak || !$adaPesan) $ok10 = false;
    }
    tulis_log('TC-10', $log10);
    $hasil['TC-10'] = $ok10 ? 'Lulus' : 'Gagal';

    // --- TC-11: Tanggal tepat H+3 diterima, H+2 ditolak ---
    [$r11a, ] = kirim_pesanan($c, [
        'id_produk'          => 1,
        'nama_pemesan'       => 'UJI-AGEN TC11',
        'no_hp'              => '080011100011',
        'nama_penerima'      => 'Penerima TC11',
        'metode'             => 'ambil',
        'tanggal_pengerjaan' => tgl_relatif(3),
    ]);
    $p11a = catat_pesanan_baru($pdo, $createdIds);

    [$r11b, ] = kirim_pesanan($c, [
        'id_produk'          => 1,
        'nama_pemesan'       => 'UJI-AGEN TC11B',
        'no_hp'              => '080011100011',
        'nama_penerima'      => 'Penerima TC11B',
        'metode'             => 'ambil',
        'tanggal_pengerjaan' => tgl_relatif(2),
    ]);
    $p11b = catat_pesanan_baru($pdo, $createdIds);

    $ok11 = ($p11a !== null && str_contains($r11a['effective'], 'berhasil=1'))
         && ($p11b === null && !str_contains($r11b['effective'], 'berhasil=1'));
    tulis_log('TC-11', "H+3 (" . tgl_relatif(3) . ") => diterima=" . ($p11a ? 'YA' : 'TIDAK') . "\nH+2 (" . tgl_relatif(2) . ") => ditolak=" . ($p11b === null ? 'YA' : 'TIDAK'));
    $hasil['TC-11'] = $ok11 ? 'Lulus' : 'Gagal';

    // --- TC-12: Nominal uang negatif, 0, dan bunga dengan nominal > 0 ---
    $kasus12 = [
        ['label' => 'uang_negatif', 'id_produk' => 3, 'nominal_uang' => -50000],
        ['label' => 'uang_nol',     'id_produk' => 3, 'nominal_uang' => 0],
        ['label' => 'bunga_nominal','id_produk' => 1, 'nominal_uang' => 50000],
    ];
    $log12 = "";
    $ok12 = true;
    foreach ($kasus12 as $k12) {
        [$r12, ] = kirim_pesanan($c, [
            'id_produk'          => $k12['id_produk'],
            'nominal_uang'       => $k12['nominal_uang'],
            'nama_pemesan'       => 'UJI-AGEN TC12',
            'no_hp'              => '080011100012',
            'nama_penerima'      => 'Penerima TC12',
            'metode'             => 'ambil',
            'tanggal_pengerjaan' => tgl_relatif(5),
        ]);
        $p12 = catat_pesanan_baru($pdo, $createdIds);
        $ditolak = ($p12 === null && !str_contains($r12['effective'], 'berhasil=1'));
        $log12 .= "{$k12['label']} => ditolak=" . ($ditolak?'YA':'TIDAK') . ($p12 ? " (tersimpan id={$p12['id_pesanan']}, nominal_uang={$p12['nominal_uang']}, total={$p12['total_harga']})" : "") . "\n";
        if (!$ditolak) $ok12 = false;
    }
    tulis_log('TC-12', $log12);
    $hasil['TC-12'] = $ok12 ? 'Lulus' : 'Gagal';

    // --- TC-13: Metode kirim, alamat kosong ---
    [$r13, ] = kirim_pesanan($c, [
        'id_produk'          => 1,
        'nama_pemesan'       => 'UJI-AGEN TC13',
        'no_hp'              => '080011100013',
        'nama_penerima'      => 'Penerima TC13',
        'metode'             => 'kirim',
        'alamat'             => '',
        'tanggal_pengerjaan' => tgl_relatif(5),
    ]);
    $p13 = catat_pesanan_baru($pdo, $createdIds);
    $ok13 = ($p13 === null && stripos($r13['body'], 'alamat') !== false);
    tulis_log('TC-13', "Metode kirim alamat kosong => ditolak=" . ($p13===null?'YA':'TIDAK') . ", pesan alamat ada=" . (stripos($r13['body'],'alamat')!==false?'YA':'TIDAK'));
    $hasil['TC-13'] = $ok13 ? 'Lulus' : 'Gagal';

    // --- TC-14: No HP huruf, >20 char, nama >100 char ---
    $kasus14 = [
        ['label' => 'hp_huruf',   'nama_pemesan' => 'UJI-AGEN TC14', 'no_hp' => '0800abc'],
        ['label' => 'hp_gt20',    'nama_pemesan' => 'UJI-AGEN TC14', 'no_hp' => '08001234567890123456789'],
        ['label' => 'nama_gt100', 'nama_pemesan' => 'UJI-AGEN ' . str_repeat('A', 100), 'no_hp' => '080011100014'],
    ];
    $log14 = "";
    $ok14 = true;
    foreach ($kasus14 as $k14) {
        [$r14, ] = kirim_pesanan($c, [
            'id_produk'          => 1,
            'nama_pemesan'       => $k14['nama_pemesan'],
            'no_hp'              => $k14['no_hp'],
            'nama_penerima'      => 'Penerima TC14',
            'metode'             => 'ambil',
            'tanggal_pengerjaan' => tgl_relatif(5),
        ]);
        $p14 = catat_pesanan_baru($pdo, $createdIds);
        $ditolak = ($p14 === null && $r14['status'] === 200 && !str_contains($r14['effective'], 'berhasil=1'));
        $noFatal = (stripos($r14['body'], 'Fatal error') === false && stripos($r14['body'], 'SQLSTATE') === false);
        $log14 .= "{$k14['label']} => HTTP {$r14['status']}, ditolak=" . ($ditolak?'YA':'TIDAK') . ", noFatal=" . ($noFatal?'YA':'TIDAK') . "\n";
        if (!$ditolak || !$noFatal) $ok14 = false;
    }
    tulis_log('TC-14', $log14);
    $hasil['TC-14'] = $ok14 ? 'Lulus' : 'Gagal';

    // --- TC-15: XSS payload di nama_pemesan & kartu_ucapan ---
    $xss = "<script>alert('x')</script>";
    [$r15, ] = kirim_pesanan($c, [
        'id_produk'          => 1,
        'nama_pemesan'       => 'UJI-AGEN ' . $xss,
        'no_hp'              => '080011100015',
        'nama_penerima'      => 'Penerima TC15',
        'kartu_ucapan'       => $xss,
        'metode'             => 'ambil',
        'tanggal_pengerjaan' => tgl_relatif(5),
    ]);
    $p15 = catat_pesanan_baru($pdo, $createdIds);
    $xssEscKonf = !str_contains($r15['body'], $xss);
    // Cek di admin detail_pesanan
    $cAdm = new HttpClient('b2_adm15');
    $admLogged = login_admin_uji($cAdm);
    $r15Adm = $admLogged && $p15 ? $cAdm->get('/admin/detail_pesanan.php?id=' . $p15['id_pesanan']) : ['body' => ''];
    $xssEscAdm = $p15 && !str_contains($r15Adm['body'], $xss) && str_contains($r15Adm['body'], '&lt;script&gt;');
    // Cek di cek_status.php
    $r15Cek = $p15 ? $c->post('/public/cek_status.php', ['nomor_pesanan' => $p15['nomor_pesanan'], 'hp_empat_digit' => '0015']) : ['body' => ''];
    $xssEscCek = $p15 && !str_contains($r15Cek['body'], $xss);

    $ok15 = ($p15 !== null && $xssEscKonf && $xssEscAdm && $xssEscCek);
    tulis_log('TC-15', "DB tersimpan id={$p15['id_pesanan']}\nKonf escaped=$xssEscKonf, Admin escaped=$xssEscAdm (login=$admLogged), CekStatus escaped=$xssEscCek");
    $hasil['TC-15'] = $ok15 ? 'Lulus' : 'Gagal';

    // --- TC-16: SQL Injection di nama_pemesan ---
    $sqli = "UJI-AGEN ' OR '1'='1";
    [$r16, ] = kirim_pesanan($c, [
        'id_produk'          => 1,
        'nama_pemesan'       => $sqli,
        'no_hp'              => '080011100016',
        'nama_penerima'      => 'Penerima TC16',
        'metode'             => 'ambil',
        'tanggal_pengerjaan' => tgl_relatif(10),
    ]);
    $p16 = catat_pesanan_baru($pdo, $createdIds);
    $ok16 = ($p16 !== null && $p16['nama_pemesan'] === $sqli && stripos($r16['body'], 'SQLSTATE') === false);
    tulis_log('TC-16', "Input nama_pemesan=$sqli pada tanggal " . tgl_relatif(10) . "\nHTTP {$r16['status']} -> {$r16['effective']}\nDB nama_pemesan=" . ($p16['nama_pemesan'] ?? 'NULL'));
    $hasil['TC-16'] = $ok16 ? 'Lulus' : 'Gagal';

    // --- TC-17: 3 kombinasi perhitungan harga ---
    // 1) Bunga tanpa komponen: produk 2 (200.000) + kemasan (10.000) = 210.000, DP = 105.000
    // 2) Bunga dengan komponen: produk 1 (250.000) + bunga[1]=2 (30.000) + hiasan[3]=1 (5.000) + kemasan (10.000) = 295.000, DP = 147.500
    // 3) Uang dengan nominal: produk 3 (100.000) + nominal 150.000 + kemasan (10.000) = 260.000, DP = 130.000
    $komb = [
        ['data' => ['id_produk'=>2, 'nama_pemesan'=>'UJI-AGEN TC17-1', 'no_hp'=>'080011100017', 'nama_penerima'=>'P1', 'metode'=>'ambil', 'tanggal_pengerjaan'=>tgl_relatif(6)], 'expTotal'=>210000, 'expDp'=>105000],
        ['data' => ['id_produk'=>1, 'bunga'=>[1=>2], 'hiasan'=>[3], 'nama_pemesan'=>'UJI-AGEN TC17-2', 'no_hp'=>'080011100017', 'nama_penerima'=>'P2', 'metode'=>'ambil', 'tanggal_pengerjaan'=>tgl_relatif(6)], 'expTotal'=>295000, 'expDp'=>147500],
        ['data' => ['id_produk'=>3, 'nominal_uang'=>150000, 'nama_pemesan'=>'UJI-AGEN TC17-3', 'no_hp'=>'080011100017', 'nama_penerima'=>'P3', 'metode'=>'ambil', 'tanggal_pengerjaan'=>tgl_relatif(6)], 'expTotal'=>260000, 'expDp'=>130000],
    ];
    $log17 = "";
    $ok17 = true;
    foreach ($komb as $idx => $kb) {
        [$r17, ] = kirim_pesanan($c, $kb['data']);
        $p17 = catat_pesanan_baru($pdo, $createdIds);
        $match = ($p17 && (int)$p17['total_harga'] === $kb['expTotal'] && (int)$p17['jumlah_dp'] === $kb['expDp']);
        $log17 .= "Kombinasi " . ($idx+1) . ": total=" . ($p17['total_harga']??'NULL') . " (exp {$kb['expTotal']}), dp=" . ($p17['jumlah_dp']??'NULL') . " (exp {$kb['expDp']})\n";
        if (!$match) $ok17 = false;
    }
    tulis_log('TC-17', $log17);
    $hasil['TC-17'] = $ok17 ? 'Lulus' : 'Gagal';

    // --- TC-18: Manipulasi field harga/total di POST ---
    [$r18, ] = kirim_pesanan($c, [
        'id_produk'          => 2, // 200.000 + kemasan 10.000 = 210.000
        'total_harga'        => 1000,
        'jumlah_dp'          => 500,
        'harga_dasar'        => 1000,
        'biaya_kemasan'      => 0,
        'nama_pemesan'       => 'UJI-AGEN TC18',
        'no_hp'              => '080011100018',
        'nama_penerima'      => 'Penerima TC18',
        'metode'             => 'ambil',
        'tanggal_pengerjaan' => tgl_relatif(6),
    ]);
    $p18 = catat_pesanan_baru($pdo, $createdIds);
    $ok18 = ($p18 !== null && (int)$p18['total_harga'] === 210000 && (int)$p18['jumlah_dp'] === 105000);
    tulis_log('TC-18', "Manipulasi POST total_harga=1000, jumlah_dp=500 => DB total={$p18['total_harga']}, dp={$p18['jumlah_dp']}");
    $hasil['TC-18'] = $ok18 ? 'Lulus' : 'Gagal';

    // --- TC-19 & TC-20: Kuota penuh + saran tanggal + batalkan via admin lalu pesan lagi ---
    $tglPenuh = tgl_relatif(14); // 2026-12-20
    $kuota = (int) $pengAwal['kuota_harian'];
    $idPenuhList = [];
    $log19 = "Tanggal uji kuota: $tglPenuh (kuota_harian=$kuota)\n";
    for ($i = 1; $i <= $kuota; $i++) {
        [$rp, ] = kirim_pesanan($c, [
            'id_produk'          => 2,
            'nama_pemesan'       => "UJI-AGEN TC19-$i",
            'no_hp'              => '080011100019',
            'nama_penerima'      => "P$i",
            'metode'             => 'ambil',
            'tanggal_pengerjaan' => $tglPenuh,
        ]);
        $pp = catat_pesanan_baru($pdo, $createdIds);
        if ($pp) $idPenuhList[] = (int)$pp['id_pesanan'];
        $log19 .= "  Pesanan ke-$i => " . ($pp ? "BERHASIL ({$pp['nomor_pesanan']})" : "GAGAL") . "\n";
    }
    // Pesanan ke-(kuota+1) harus ditolak + saran tanggal
    [$r19Tolak, ] = kirim_pesanan($c, [
        'id_produk'          => 2,
        'nama_pemesan'       => 'UJI-AGEN TC19-OVER',
        'no_hp'              => '080011100019',
        'nama_penerima'      => 'POver',
        'metode'             => 'ambil',
        'tanggal_pengerjaan' => $tglPenuh,
    ]);
    $p19Over = catat_pesanan_baru($pdo, $createdIds);
    $tglSaran = tgl_relatif(15);
    $adaSaran = str_contains($r19Tolak['body'], $tglSaran) || stripos($r19Tolak['body'], 'penuh') !== false;
    // Coba pesan di tanggal saran
    [$r19Saran, ] = kirim_pesanan($c, [
        'id_produk'          => 2,
        'nama_pemesan'       => 'UJI-AGEN TC19-SARAN',
        'no_hp'              => '080011100019',
        'nama_penerima'      => 'PSaran',
        'metode'             => 'ambil',
        'tanggal_pengerjaan' => $tglSaran,
    ]);
    $p19Saran = catat_pesanan_baru($pdo, $createdIds);
    $ok19 = (count($idPenuhList) === $kuota && $p19Over === null && $adaSaran && $p19Saran !== null);
    $log19 .= "Pesanan ke-6 ditolak=" . ($p19Over===null?'YA':'TIDAK') . ", saran=$tglSaran muncul=" . ($adaSaran?'YA':'TIDAK') . ", pesan di tanggal saran=" . ($p19Saran?'BERHASIL':'GAGAL') . "\n";
    tulis_log('TC-19', $log19);
    $hasil['TC-19'] = $ok19 ? 'Lulus' : 'Gagal';

    // TC-20: Batalkan satu pesanan pada $tglPenuh lewat admin, lalu pesan lagi
    $cAdm20 = new HttpClient('b2_adm20');
    $adm20Ok = login_admin_uji($cAdm20);
    $idBatal = $idPenuhList[0] ?? 0;
    $rDet20 = $adm20Ok ? $cAdm20->get("/admin/detail_pesanan.php?id=$idBatal") : ['body'=>''];
    $csrfAdm20 = extract_csrf($rDet20['body']) ?? '';
    $rBatal20 = $cAdm20->post("/admin/detail_pesanan.php?id=$idBatal", [
        'csrf_token'  => $csrfAdm20,
        'id_pesanan'  => $idBatal,
        'aksi'        => 'ubah_status',
        'status_baru' => 'dibatalkan',
    ]);
    $statusSetelahBatal = $pdo->query("SELECT status FROM pesanan WHERE id_pesanan=$idBatal")->fetchColumn();
    // Pesan lagi di $tglPenuh
    [$r20Baru, ] = kirim_pesanan($c, [
        'id_produk'          => 2,
        'nama_pemesan'       => 'UJI-AGEN TC20-REFILL',
        'no_hp'              => '080011100020',
        'nama_penerima'      => 'PRefill',
        'metode'             => 'ambil',
        'tanggal_pengerjaan' => $tglPenuh,
    ]);
    $p20Baru = catat_pesanan_baru($pdo, $createdIds);
    $ok20 = ($statusSetelahBatal === 'dibatalkan' && $p20Baru !== null);
    tulis_log('TC-20', "Admin login=$adm20Ok, batalkan id=$idBatal => status=$statusSetelahBatal\nPesan ulang di $tglPenuh => " . ($p20Baru ? "BERHASIL ({$p20Baru['nomor_pesanan']})" : "GAGAL"));
    $hasil['TC-20'] = $ok20 ? 'Lulus' : 'Gagal';

    // --- TC-21: F5 pada halaman hasil & kirim dua kali cepat ---
    $cntBefore21 = (int) $pdo->query("SELECT COUNT(*) FROM pesanan")->fetchColumn();
    $csrf21 = ambil_csrf_pesan($c);
    $payload21 = [
        'id_produk'          => 2,
        'nama_pemesan'       => 'UJI-AGEN TC21',
        'no_hp'              => '080011100021',
        'nama_penerima'      => 'P21',
        'metode'             => 'ambil',
        'tanggal_pengerjaan' => tgl_relatif(7),
    ];
    [$r21a, ] = kirim_pesanan($c, $payload21, $csrf21);
    $p21a = catat_pesanan_baru($pdo, $createdIds);
    // Simulasi F5 pada halaman hasil (GET ulang URL hasil)
    $r21f5 = $c->get($r21a['effective']);
    $cntAfterF5 = (int) $pdo->query("SELECT COUNT(*) FROM pesanan")->fetchColumn();
    // Simulasi klik tombol kirim dua kali cepat (POST ulang dengan token CSRF yang sama)
    [$r21b, ] = kirim_pesanan($c, $payload21, $csrf21);
    $p21b = catat_pesanan_baru($pdo, $createdIds);
    $cntAfterDouble = (int) $pdo->query("SELECT COUNT(*) FROM pesanan")->fetchColumn();

    $ok21 = ($p21a !== null && $cntAfterF5 === $cntBefore21 + 1 && $p21b === null && $cntAfterDouble === $cntBefore21 + 1);
    tulis_log('TC-21', "Sebelum=$cntBefore21, setelah submit1=$cntAfterF5 (nomor1={$p21a['nomor_pesanan']}, F5 tidak duplikat), setelah submit2 dengan CSRF sama=$cntAfterDouble" . ($p21b ? " (DUPLIKAT nomor2={$p21b['nomor_pesanan']})" : " (DITOLAK)"));
    $hasil['TC-21'] = $ok21 ? 'Lulus' : 'Gagal';

    // --- TC-22: Buat 5 pesanan berturut-turut, nomor unik & format BKT-YYYYMMDD-XXXX ---
    $nomorList22 = [];
    $ok22 = true;
    for ($i = 1; $i <= 5; $i++) {
        [$r22, ] = kirim_pesanan($c, [
            'id_produk'          => 2,
            'nama_pemesan'       => "UJI-AGEN TC22-$i",
            'no_hp'              => '080011100022',
            'nama_penerima'      => "P22-$i",
            'metode'             => 'ambil',
            'tanggal_pengerjaan' => tgl_relatif(8),
        ]);
        $p22 = catat_pesanan_baru($pdo, $createdIds);
        if (!$p22 || !preg_match('/^BKT-\d{8}-\d{4}$/', $p22['nomor_pesanan'])) {
            $ok22 = false;
        } else {
            $nomorList22[] = $p22['nomor_pesanan'];
        }
    }
    if (count(array_unique($nomorList22)) !== 5) $ok22 = false;
    tulis_log('TC-22', "5 nomor pesanan: " . implode(', ', $nomorList22));
    $hasil['TC-22'] = $ok22 ? 'Lulus' : 'Gagal';

    // --- TC-23: Cek kolom tabel pesanan & detail_pesanan pada pesanan TC-07 ---
    $det07 = $p07 ? $pdo->query("SELECT * FROM detail_pesanan WHERE id_pesanan=" . (int)$p07['id_pesanan'])->fetchAll(PDO::FETCH_ASSOC) : [];
    $ok23 = ($p07 !== null)
        && count($det07) === 2
        && (int)$p07['jumlah_dp'] === (int)round($p07['total_harga'] * 0.5)
        && !empty($p07['batas_bayar'])
        && $p07['status'] === 'menunggu_pembayaran';
    tulis_log('TC-23', "pesanan=" . json_encode($p07) . "\ndetail_pesanan=" . json_encode($det07));
    $hasil['TC-23'] = $ok23 ? 'Lulus' : 'Gagal';

    // --- TC-24: Ubah persen_dp=30 dan batas_bayar_jam=12, buat pesanan, lalu kembalikan ---
    $pdo->prepare("UPDATE pengaturan SET nilai='30' WHERE kunci='persen_dp'")->execute();
    $pdo->prepare("UPDATE pengaturan SET nilai='12' WHERE kunci='batas_bayar_jam'")->execute();
    [$r24, ] = kirim_pesanan($c, [
        'id_produk'          => 2, // 200rb + 10rb kemasan = 210.000, DP 30% = 63.000
        'nama_pemesan'       => 'UJI-AGEN TC24',
        'no_hp'              => '080011100024',
        'nama_penerima'      => 'P24',
        'metode'             => 'ambil',
        'tanggal_pengerjaan' => tgl_relatif(9),
    ]);
    $p24 = catat_pesanan_baru($pdo, $createdIds);
    // Cek selisih batas_bayar vs dibuat_pada sekitar 12 jam
    $diffJam = $p24 ? (strtotime($p24['batas_bayar']) - strtotime($p24['dibuat_pada'])) / 3600 : 0;
    // Kembalikan pengaturan
    $pdo->prepare("UPDATE pengaturan SET nilai=? WHERE kunci='persen_dp'")->execute([$pengAwal['persen_dp']]);
    $pdo->prepare("UPDATE pengaturan SET nilai=? WHERE kunci='batas_bayar_jam'")->execute([$pengAwal['batas_bayar_jam']]);
    $cekKembali24 = $pdo->query("SELECT kunci, nilai FROM pengaturan WHERE kunci IN ('persen_dp','batas_bayar_jam') ORDER BY kunci")->fetchAll(PDO::FETCH_KEY_PAIR);

    $ok24 = ($p24 !== null && (int)$p24['total_harga'] === 210000 && (int)$p24['jumlah_dp'] === 63000 && $diffJam >= 11.9 && $diffJam <= 12.1 && $cekKembali24['persen_dp'] === $pengAwal['persen_dp']);
    tulis_log('TC-24', "Dengan persen_dp=30, batas_bayar_jam=12 => total={$p24['total_harga']}, dp={$p24['jumlah_dp']}, selisih_jam=" . round($diffJam,2) . "\nPengaturan dikembalikan: " . json_encode($cekKembali24));
    $hasil['TC-24'] = $ok24 ? 'Lulus' : 'Gagal';

    // --- TC-53: Ubah kuota_harian=2, uji kuota pada tanggal baru, kembalikan ---
    $pdo->prepare("UPDATE pengaturan SET nilai='2' WHERE kunci='kuota_harian'")->execute();
    $tgl53 = tgl_relatif(19);
    $cnt53Ok = 0;
    for ($i = 1; $i <= 2; $i++) {
        [$r53, ] = kirim_pesanan($c, [
            'id_produk'          => 2,
            'nama_pemesan'       => "UJI-AGEN TC53-$i",
            'no_hp'              => '080011100053',
            'nama_penerima'      => "P53-$i",
            'metode'             => 'ambil',
            'tanggal_pengerjaan' => $tgl53,
        ]);
        if (catat_pesanan_baru($pdo, $createdIds)) $cnt53Ok++;
    }
    [$r53Tolak, ] = kirim_pesanan($c, [
        'id_produk'          => 2,
        'nama_pemesan'       => 'UJI-AGEN TC53-3',
        'no_hp'              => '080011100053',
        'nama_penerima'      => 'P53-3',
        'metode'             => 'ambil',
        'tanggal_pengerjaan' => $tgl53,
    ]);
    $p53Tolak = catat_pesanan_baru($pdo, $createdIds);
    // Kembalikan kuota_harian
    $pdo->prepare("UPDATE pengaturan SET nilai=? WHERE kunci='kuota_harian'")->execute([$pengAwal['kuota_harian']]);
    $cekKembali53 = $pdo->query("SELECT nilai FROM pengaturan WHERE kunci='kuota_harian'")->fetchColumn();

    $ok53 = ($cnt53Ok === 2 && $p53Tolak === null && stripos($r53Tolak['body'], 'penuh') !== false && $cekKembali53 === $pengAwal['kuota_harian']);
    tulis_log('TC-53', "kuota_harian=2 pada $tgl53: 2 pesanan berhasil=$cnt53Ok, pesanan ke-3 ditolak=" . ($p53Tolak===null?'YA':'TIDAK') . "\nkuota_harian dikembalikan=$cekKembali53");
    $hasil['TC-53'] = $ok53 ? 'Lulus' : 'Gagal';

} finally {
    // Pastikan pengaturan selalu kembali ke nilai awal
    foreach ($pengAwal as $k => $v) {
        $pdo->prepare("UPDATE pengaturan SET nilai=? WHERE kunci=?")->execute([$v, $k]);
    }
    // Hapus HANYA id_pesanan buatan uji yang dicatat
    if (count($createdIds) > 0) {
        $in = implode(',', array_map('intval', $createdIds));
        $pdo->exec("DELETE FROM pesanan WHERE id_pesanan IN ($in)");
    }
    $countAkhir = (int) $pdo->query("SELECT COUNT(*) FROM pesanan")->fetchColumn();
}

echo json_encode([
    'hasil' => $hasil,
    'created_ids_count' => count($createdIds),
    'pesanan_sebelum' => $countAwal,
    'pesanan_sesudah' => $countAkhir,
], JSON_PRETTY_PRINT) . PHP_EOL;
