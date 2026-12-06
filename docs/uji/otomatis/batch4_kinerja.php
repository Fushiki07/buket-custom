<?php
require_once __DIR__ . '/helper_uji.php';
require_once __DIR__ . '/../../../includes/fungsi_harga.php';

$c = new HttpClient('tc50');
$timesIndex = [];
for ($i = 1; $i <= 5; $i++) {
    $r = $c->get('/public/index.php');
    $timesIndex[] = $r['total_time'];
}
$avgIndex = array_sum($timesIndex) / count($timesIndex);
$maxIndex = max($timesIndex);

$timesPesan = [];
for ($i = 1; $i <= 5; $i++) {
    $r = $c->get('/public/pesan.php');
    $timesPesan[] = $r['total_time'];
}
$avgPesan = array_sum($timesPesan) / count($timesPesan);

// Ukur waktu fungsi hitung_harga_pesanan() di sisi server
$timesHarga = [];
for ($i = 1; $i <= 5; $i++) {
    $t0 = microtime(true);
    hitung_harga_pesanan($pdo, 1, [
        ['id_komponen' => 1, 'jumlah' => 2],
        ['id_komponen' => 3, 'jumlah' => 1],
        ['id_komponen' => 6, 'jumlah' => 1],
        ['id_komponen' => 9, 'jumlah' => 1],
    ], 0);
    $timesHarga[] = microtime(true) - $t0;
}
$avgHarga = array_sum($timesHarga) / count($timesHarga);
$maxHarga = max($timesHarga);

$log = "Pengukuran 5x GET http://buket-custom.test/public/index.php (tanpa cache):\n";
foreach ($timesIndex as $i => $t) {
    $log .= "  Run " . ($i+1) . ": " . round($t * 1000, 2) . " ms (" . round($t, 4) . " s)\n";
}
$log .= "Rata-rata index.php: " . round($avgIndex * 1000, 2) . " ms, Maks: " . round($maxIndex * 1000, 2) . " ms (batas < 3000 ms)\n\n";

$log .= "Pengukuran 5x GET http://buket-custom.test/public/pesan.php:\n";
$log .= "Rata-rata pesan.php: " . round($avgPesan * 1000, 2) . " ms\n\n";

$log .= "Pengukuran 5x hitung_harga_pesanan() (server-side):\n";
foreach ($timesHarga as $i => $t) {
    $log .= "  Run " . ($i+1) . ": " . round($t * 1000, 2) . " ms (" . round($t, 4) . " s)\n";
}
$log .= "Rata-rata hitung_harga_pesanan: " . round($avgHarga * 1000, 2) . " ms, Maks: " . round($maxHarga * 1000, 2) . " ms (batas < 1000 ms)\n";

tulis_log('TC-50', $log);
echo $log;
