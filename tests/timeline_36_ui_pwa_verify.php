<?php

declare(strict_types=1);

use App\Core\Env;

$rootPath = dirname(__DIR__);
require_once $rootPath . '/vendor/autoload.php';
Env::load($rootPath);

$assertions = 0;
$failures = [];

function assertTrue(bool $condition, string $label, array &$failures, int &$assertions): void
{
    $assertions++;
    if (!$condition) {
        $failures[] = $label;
        echo "[FAIL] {$label}\n";
    } else {
        echo "[PASS] {$label}\n";
    }
}

function httpFetch(string $url): array
{
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => "Connection: close\r\n",
            'ignore_errors' => true,
            'timeout' => 5,
        ],
    ]);
    $raw = @file_get_contents($url, false, $context);
    $status = 0;
    $headers = [];
    foreach ($http_response_header ?? [] as $idx => $line) {
        if ($idx === 0 && preg_match('/HTTP\/\S+\s+(\d{3})/', $line, $m) === 1) {
            $status = (int) $m[1];
            continue;
        }
        $pos = strpos($line, ':');
        if ($pos !== false) {
            $headers[strtolower(trim(substr($line, 0, $pos)))] = trim(substr($line, $pos + 1));
        }
    }
    return [
        'status' => $status,
        'headers' => $headers,
        'raw' => is_string($raw) ? $raw : '',
    ];
}

// 1. Validasi manifest.json
$manifestPath = $rootPath . '/public/manifest.json';
assertTrue(is_file($manifestPath), 'File public/manifest.json tersedia', $failures, $assertions);
$manifest = is_file($manifestPath) ? json_decode((string) file_get_contents($manifestPath), true) : null;
assertTrue(
    is_array($manifest) &&
    ($manifest['display'] ?? '') === 'standalone' &&
    ($manifest['theme_color'] ?? '') === '#be1a1a' &&
    !empty($manifest['start_url']) &&
    !empty($manifest['icons'][0]['src']),
    'manifest.json valid dengan display standalone, theme_color #be1a1a, start_url, dan icons',
    $failures,
    $assertions
);

// 2. Validasi Service Worker
$swPath = $rootPath . '/public/sw.js';
$swSrc = is_file($swPath) ? (string) file_get_contents($swPath) : '';
assertTrue(
    $swSrc !== '' &&
    strpos($swSrc, '/api/v1') !== false &&
    strpos($swSrc, 'offline.php') !== false &&
    strpos($swSrc, 'self.registration.scope') !== false,
    'sw.js mengecualikan /api/v1, precache offline.php, dan menggunakan self.registration.scope',
    $failures,
    $assertions
);

// 3. Validasi hook Mode Hemat Data
$headPhp = (string) file_get_contents($rootPath . '/src/Views/partials/head.php');
$baseCss = (string) file_get_contents($rootPath . '/public/assets/css/base.css');
$compCss = (string) file_get_contents($rootPath . '/public/assets/css/components.css');
$layoutJs = (string) file_get_contents($rootPath . '/public/assets/js/layout.js');
$chatJs = (string) file_get_contents($rootPath . '/public/assets/js/chat.js');
$profilePhp = (string) file_get_contents($rootPath . '/public/profile.php');
$profileJs = (string) file_get_contents($rootPath . '/public/assets/js/profile.js');

assertTrue(
    strpos($headPhp, 'clarity_data_saver') !== false &&
    strpos($headPhp, 'manifest.json') !== false &&
    strpos($baseCss, 'html[data-saver="true"]') !== false &&
    strpos($compCss, 'html[data-saver="true"]') !== false &&
    strpos($layoutJs, 'applyDataSaver') !== false &&
    strpos($layoutJs, '120000') !== false &&
    strpos($chatJs, '15000') !== false &&
    strpos($profilePhp, 'profile-settings-form') !== false &&
    strpos($profileJs, 'initProfileSettings') !== false,
    'Seluruh hook Mode Hemat Data dan PWA terpasang di head, CSS, layout.js, chat.js, profile.php, dan profile.js',
    $failures,
    $assertions
);

// 4. Pastikan tidak ada em dash di UI copy JS (di luar baris komentar)
$emDash = "\xE2\x80\x94";
$jsFiles = glob($rootPath . '/public/assets/js/*.js') ?: [];
$emDashFiles = [];
foreach ($jsFiles as $file) {
    $lines = file($file, FILE_IGNORE_NEW_LINES) ?: [];
    $inBlockComment = false;
    foreach ($lines as $idx => $line) {
        $trimmed = ltrim($line);
        if ($inBlockComment) {
            if (strpos($trimmed, '*/') !== false) {
                $inBlockComment = false;
            }
            continue;
        }
        if (str_starts_with($trimmed, '/*')) {
            if (strpos($trimmed, '*/') === false) {
                $inBlockComment = true;
            }
            continue;
        }
        if (str_starts_with($trimmed, '//')) {
            continue;
        }
        if (strpos($line, $emDash) !== false) {
            $emDashFiles[] = basename($file) . ':' . ($idx + 1);
        }
    }
}
assertTrue(
    $emDashFiles === [],
    'Tidak ada em dash pada UI copy JS' . ($emDashFiles !== [] ? ' (ditemukan di: ' . implode(', ', $emDashFiles) . ')' : ''),
    $failures,
    $assertions
);

// 5. HTTP smoke check untuk manifest.json, sw.js, offline.php, pages/offline.php, offline.html & CSP header
$port = 18776;
$baseUrl = "http://127.0.0.1:{$port}";
$cmd = sprintf(
    'php -S 127.0.0.1:%d -t %s %s',
    $port,
    escapeshellarg($rootPath . '/public'),
    escapeshellarg($rootPath . '/public/router.php')
);

$nullDevice = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
$process = proc_open($cmd, [
    0 => ['pipe', 'r'],
    1 => ['file', $nullDevice, 'w'],
    2 => ['file', $nullDevice, 'w'],
], $pipes, $rootPath);

if (!is_resource($process)) {
    fwrite(STDERR, "Gagal memulai server PHP sementara.\n");
    exit(1);
}

try {
    $ready = false;
    for ($i = 0; $i < 25; $i++) {
        $probe = httpFetch("{$baseUrl}/api/v1/health");
        if ($probe['status'] === 200) {
            $ready = true;
            break;
        }
        usleep(100000);
    }
    assertTrue($ready, 'Server PHP sementara merespons /api/v1/health', $failures, $assertions);

    foreach (['/manifest.json', '/sw.js', '/offline.php', '/pages/offline.php', '/offline.html'] as $endpoint) {
        $res = httpFetch("{$baseUrl}{$endpoint}");
        assertTrue(
            $res['status'] === 200 && trim($res['raw']) !== '',
            "HTTP 200 untuk {$endpoint}",
            $failures,
            $assertions
        );
    }

    $loginRes = httpFetch("{$baseUrl}/login.php");
    $csp = $loginRes['headers']['content-security-policy'] ?? '';
    assertTrue(
        $loginRes['status'] === 200 &&
        strpos($csp, "worker-src 'self'") !== false &&
        strpos($csp, "manifest-src 'self'") !== false,
        'Header CSP HTML mengizinkan worker-src self dan manifest-src self',
        $failures,
        $assertions
    );
} finally {
    proc_terminate($process);
    proc_close($process);
}

echo "\nRingkasan Verifikasi Timeline 36: {$assertions} asersi dijalankan, " . count($failures) . " gagal.\n";
exit(count($failures) > 0 ? 1 : 0);
