<?php
/**
 * Helper pengujian HTTP (cURL + cookie jar) dan PDO untuk Batch 2.
 * Hanya untuk keperluan pengujian di docs/uji/otomatis/.
 */

require_once __DIR__ . '/../../../config/koneksi.php';

define('BASE_URL', 'http://buket-custom.test');

class HttpClient {
    private string $cookieFile;

    public function __construct(string $jarName = 'default') {
        $this->cookieFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'uji_agen_cookie_' . $jarName . '_' . getmypid() . '.txt';
        if (file_exists($this->cookieFile)) {
            @unlink($this->cookieFile);
        }
    }

    public function __destruct() {
        if (file_exists($this->cookieFile)) {
            @unlink($this->cookieFile);
        }
    }

    public function resetCookies(): void {
        if (file_exists($this->cookieFile)) {
            @unlink($this->cookieFile);
        }
    }

    public function request(string $method, string $pathOrUrl, array $postData = [], bool $followLocation = true): array {
        $url = str_starts_with($pathOrUrl, 'http') ? $pathOrUrl : BASE_URL . $pathOrUrl;
        $ch = curl_init($url);
        $respHeaders = [];

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => $followLocation,
            CURLOPT_MAXREDIRS      => 10,
            CURLOPT_COOKIEJAR      => $this->cookieFile,
            CURLOPT_COOKIEFILE     => $this->cookieFile,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HEADERFUNCTION => function ($curl, $header) use (&$respHeaders) {
                $len = strlen($header);
                $parts = explode(':', $header, 2);
                if (count($parts) === 2) {
                    $name = strtolower(trim($parts[0]));
                    $val = trim($parts[1]);
                    $respHeaders[$name][] = $val;
                }
                return $len;
            },
        ]);

        if (strtoupper($method) === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
        }

        $body = curl_exec($ch);
        $err = curl_error($ch);
        $info = curl_getinfo($ch);
        curl_close($ch);

        return [
            'status'      => (int) ($info['http_code'] ?? 0),
            'effective'   => (string) ($info['url'] ?? $url),
            'total_time'  => (float) ($info['total_time'] ?? 0),
            'headers'     => $respHeaders,
            'body'        => $body === false ? '' : $body,
            'error'       => $err,
        ];
    }

    public function get(string $pathOrUrl, bool $followLocation = true): array {
        return $this->request('GET', $pathOrUrl, [], $followLocation);
    }

    public function post(string $pathOrUrl, array $data, bool $followLocation = true): array {
        return $this->request('POST', $pathOrUrl, $data, $followLocation);
    }
}

function extract_csrf(string $html, string $fieldName = 'csrf_token'): ?string {
    $pattern = '/name=["\']' . preg_quote($fieldName, '/') . '["\'][^>]*value=["\']([^"\']+)["\']/i';
    if (preg_match($pattern, $html, $m)) {
        return html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
    }
    $pattern2 = '/value=["\']([^"\']+)["\'][^>]*name=["\']' . preg_quote($fieldName, '/') . '["\']/i';
    if (preg_match($pattern2, $html, $m)) {
        return html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
    }
    return null;
}

function tulis_log(string $tcId, string $isi): void {
    $dir = __DIR__ . '/../log';
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    file_put_contents($dir . '/' . $tcId . '.txt', $isi . PHP_EOL);
}

function login_admin_uji(HttpClient $client): bool {
    $tempFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'uji_agen_cred.txt';
    if (!file_exists($tempFile)) {
        return false;
    }
    $pass = trim((string) file_get_contents($tempFile));
    $get = $client->get('/admin/login.php');
    $csrf = extract_csrf($get['body']);
    if (!$csrf) {
        return false;
    }
    $post = $client->post('/admin/login.php', [
        'csrf_token' => $csrf,
        'username'   => 'uji_agen',
        'password'   => $pass,
    ]);
    return str_contains($post['effective'], '/admin/index.php') || str_contains($post['body'], 'Dasbor');
}
