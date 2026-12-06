<?php
/**
 * Batch 2 bagian 1: TC-01 s/d TC-06 (Katalog, Navigasi, Cara Pesan)
 */
require_once __DIR__ . '/helper_uji.php';

$client = new HttpClient('b2_kat');
$hasil = [];

// --- TC-01 & TC-02 ---
$respKat = $client->get('/public/katalog.php');
$dbAktif = $pdo->query("SELECT id_produk, nama, harga_dasar FROM produk WHERE aktif=1 ORDER BY id_produk")->fetchAll(PDO::FETCH_ASSOC);
$dbNonaktif = $pdo->query("SELECT id_produk, nama FROM produk WHERE aktif=0")->fetchAll(PDO::FETCH_ASSOC);

// Hitung kartu produk yang tampil di katalog.php (link pesan.php?produk=ID)
preg_match_all('/pesan\.php\?produk=(\d+)/', $respKat['body'], $mKatIds);
$tampilIds = array_unique($mKatIds[1]);

$semuaNamaTampil = true;
$missingNama = [];
foreach ($dbAktif as $p) {
    if (!str_contains($respKat['body'], $p['nama'])) {
        $semuaNamaTampil = false;
        $missingNama[] = $p['nama'];
    }
}
$nonaktifMuncul = false;
foreach ($dbNonaktif as $p) {
    if (str_contains($respKat['body'], $p['nama'])) {
        $nonaktifMuncul = true;
    }
}

$log01 = "GET /public/katalog.php => HTTP {$respKat['status']}\n";
$log01 .= "Produk aktif di DB: " . count($dbAktif) . "\n";
$log01 .= "ID produk unik di tautan pesan.php?produk=: " . implode(',', $tampilIds) . " (jumlah: " . count($tampilIds) . ")\n";
$log01 .= "Semua nama produk aktif tampil: " . ($semuaNamaTampil ? 'YA' : 'TIDAK (' . implode(',', $missingNama) . ')') . "\n";
$log01 .= "Produk nonaktif tampil: " . ($nonaktifMuncul ? 'YA' : 'TIDAK') . "\n";
$log01 .= "Penanda gambar/img atau placeholder ada: " . (preg_match('/<img|placeholder|gambar-kosong|kartu-gambar/i', $respKat['body']) ? 'YA' : 'TIDAK') . "\n";
tulis_log('TC-01', $log01);
tulis_log('TC-02', $log01 . "\nSELECT COUNT(*) FROM produk WHERE aktif=1 => " . count($dbAktif) . "\nJumlah kartu di halaman => " . count($tampilIds));

$tc01Ok = ($respKat['status'] === 200 && $semuaNamaTampil && count($tampilIds) === count($dbAktif));
$tc02Ok = ($respKat['status'] === 200 && count($tampilIds) === count($dbAktif) && !$nonaktifMuncul);
$hasil['TC-01'] = $tc01Ok ? 'Lulus' : 'Gagal';
$hasil['TC-02'] = $tc02Ok ? 'Lulus' : 'Gagal';

// --- TC-03: Filter jenis ---
$respBunga = $client->get('/public/katalog.php?jenis=bunga');
$respUang  = $client->get('/public/katalog.php?jenis=uang');
$respSemua = $client->get('/public/katalog.php');

$cntDbBunga = (int) $pdo->query("SELECT COUNT(*) FROM produk WHERE aktif=1 AND jenis='bunga'")->fetchColumn();
$cntDbUang  = (int) $pdo->query("SELECT COUNT(*) FROM produk WHERE aktif=1 AND jenis='uang'")->fetchColumn();

preg_match_all('/pesan\.php\?produk=(\d+)/', $respBunga['body'], $mB);
preg_match_all('/pesan\.php\?produk=(\d+)/', $respUang['body'], $mU);
preg_match_all('/pesan\.php\?produk=(\d+)/', $respSemua['body'], $mS);

$idsB = array_unique($mB[1]);
$idsU = array_unique($mU[1]);
$idsS = array_unique($mS[1]);

$log03 = "GET /public/katalog.php?jenis=bunga => HTTP {$respBunga['status']}, jumlah=" . count($idsB) . " (DB=$cntDbBunga)\n";
$log03 .= "GET /public/katalog.php?jenis=uang => HTTP {$respUang['status']}, jumlah=" . count($idsU) . " (DB=$cntDbUang)\n";
$log03 .= "GET /public/katalog.php => HTTP {$respSemua['status']}, jumlah=" . count($idsS) . " (DB=" . count($dbAktif) . ")\n";
tulis_log('TC-03', $log03);
$hasil['TC-03'] = (count($idsB) === $cntDbBunga && count($idsU) === $cntDbUang && count($idsS) === count($dbAktif)) ? 'Lulus' : 'Gagal';

// --- TC-04: Klik tombol pesan pada satu produk ---
$idUji04 = $dbAktif[0]['id_produk'];
$namaUji04 = $dbAktif[0]['nama'];
$respPesan04 = $client->get("/public/pesan.php?produk={$idUji04}");
// Cek apakah radio button id_produk=$idUji04 memiliki checked
$isChecked = preg_match('/<input[^>]*name=["\']id_produk["\'][^>]*value=["\']' . $idUji04 . '["\'][^>]*checked/i', $respPesan04['body'])
          || preg_match('/<input[^>]*checked[^>]*name=["\']id_produk["\'][^>]*value=["\']' . $idUji04 . '["\']/i', $respPesan04['body'])
          || preg_match('/value=["\']' . $idUji04 . '["\'][^>]*checked/i', $respPesan04['body']);
$log04 = "GET /public/pesan.php?produk={$idUji04} ({$namaUji04}) => HTTP {$respPesan04['status']}\n";
$log04 .= "Produk {$idUji04} terpilih (checked): " . ($isChecked ? 'YA' : 'TIDAK') . "\n";
tulis_log('TC-04', $log04);
$hasil['TC-04'] = ($respPesan04['status'] === 200 && $isChecked) ? 'Lulus' : 'Gagal';

// --- TC-05: Navigasi di semua halaman publik ---
$halamanPublik = [
    '/public/index.php',
    '/public/katalog.php',
    '/public/cara_pesan.php',
    '/public/cek_status.php',
    '/public/pesan.php',
];
$log05 = "";
$navOk = true;
$headerMenuList = [];
foreach ($halamanPublik as $hal) {
    $r = $client->get($hal);
    $log05 .= "GET $hal => HTTP {$r['status']}\n";
    if ($r['status'] !== 200) {
        $navOk = false;
    }
    // Ekstrak semua href di dalam <header>...</header> dan seluruh <a href="..."> di halaman
    if (preg_match('/<header.*?>(.*?)<\/header>/is', $r['body'], $mh)) {
        preg_match_all('/<a[^>]+href=["\']([^"\']+)["\']/i', $mh[1], $mLinks);
        $headerMenuList[$hal] = $mLinks[1];
        $log05 .= "  Header links: " . implode(', ', $mLinks[1]) . "\n";
    } else {
        $navOk = false;
        $log05 .= "  Header tidak ditemukan!\n";
    }
    // Cek semua <a href> di body apakah ada '#' kosong atau 404
    preg_match_all('/<a[^>]+href=["\']([^"\']+)["\']/i', $r['body'], $mAllLinks);
    foreach ($mAllLinks[1] as $lnk) {
        if ($lnk === '#' || str_starts_with($lnk, '#')) {
            $log05 .= "  [PERINGATAN] Tautan '#' ditemukan di $hal: $lnk\n";
            $navOk = false;
        } elseif (!str_starts_with($lnk, 'http') && !str_starts_with($lnk, 'mailto:') && !str_starts_with($lnk, 'tel:')) {
            $targetUrl = str_starts_with($lnk, '/') ? $lnk : '/public/' . $lnk;
            $rt = $client->get($targetUrl);
            if ($rt['status'] !== 200) {
                $log05 .= "  [GAGAL] Tautan $lnk => HTTP {$rt['status']}\n";
                $navOk = false;
            }
        }
    }
}
// Cek konsistensi menu header antar halaman
$firstMenu = reset($headerMenuList);
foreach ($headerMenuList as $hal => $menus) {
    if ($menus !== $firstMenu) {
        $log05 .= "  [BEDA] Header di $hal berbeda dengan index.php\n";
        $navOk = false;
    }
}
tulis_log('TC-05', $log05);
$hasil['TC-05'] = $navOk ? 'Lulus' : 'Gagal';

// --- TC-06: Cara Pesan & Pengaturan dinamis ---
$awalKuota = $pdo->query("SELECT nilai FROM pengaturan WHERE kunci='kuota_harian'")->fetchColumn();
$pengAll = $pdo->query("SELECT kunci, nilai FROM pengaturan ORDER BY kunci")->fetchAll(PDO::FETCH_KEY_PAIR);

$rCara1 = $client->get('/public/cara_pesan.php');
$adaKuotaAwal = str_contains($rCara1['body'], (string)$pengAll['kuota_harian']);
$adaLead = str_contains($rCara1['body'], (string)$pengAll['lead_time_hari']);
$adaDp = str_contains($rCara1['body'], (string)$pengAll['persen_dp']);
$adaBatas = str_contains($rCara1['body'], (string)$pengAll['batas_bayar_jam']);

// Ubah kuota_harian sementara ke 7
$pdo->prepare("UPDATE pengaturan SET nilai = ? WHERE kunci = 'kuota_harian'")->execute(['7']);
$setelahUbah = $pdo->query("SELECT nilai FROM pengaturan WHERE kunci='kuota_harian'")->fetchColumn();
$rCara2 = $client->get('/public/cara_pesan.php');
$adaKuota7 = str_contains($rCara2['body'], '7');

// Kembalikan ke nilai awal
$pdo->prepare("UPDATE pengaturan SET nilai = ? WHERE kunci = 'kuota_harian'")->execute([$awalKuota]);
$setelahKembali = $pdo->query("SELECT nilai FROM pengaturan WHERE kunci='kuota_harian'")->fetchColumn();

$log06 = "Pengaturan awal: " . json_encode($pengAll) . "\n";
$log06 .= "GET /public/cara_pesan.php => HTTP {$rCara1['status']}\n";
$log06 .= "Tampil kuota({$pengAll['kuota_harian']})=$adaKuotaAwal, lead({$pengAll['lead_time_hari']})=$adaLead, dp({$pengAll['persen_dp']})=$adaDp, batas({$pengAll['batas_bayar_jam']})=$adaBatas\n";
$log06 .= "Ubah kuota_harian => $setelahUbah; GET cara_pesan.php tampil '7' => " . ($adaKuota7 ? 'YA' : 'TIDAK') . "\n";
$log06 .= "SELECT kuota_harian setelah dikembalikan => $setelahKembali (awal=$awalKuota)\n";
tulis_log('TC-06', $log06);
$hasil['TC-06'] = ($rCara1['status'] === 200 && $adaKuotaAwal && $adaLead && $adaDp && $adaBatas && $adaKuota7 && $setelahKembali === $awalKuota) ? 'Lulus' : 'Gagal';

echo json_encode($hasil, JSON_PRETTY_PRINT) . PHP_EOL;
