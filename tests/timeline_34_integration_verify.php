<?php

declare(strict_types=1);

use App\Core\Database;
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

function httpGetRaw(string $url): array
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
    if (isset($http_response_header[0]) && preg_match('/HTTP\/\S+\s+(\d{3})/', $http_response_header[0], $m) === 1) {
        $status = (int) $m[1];
    }
    return ['status' => $status, 'raw' => is_string($raw) ? $raw : ''];
}

function httpJson(string $method, string $url, ?array $body = null, array $headers = []): array
{
    $headerLines = array_merge(['Accept: application/json', 'Connection: close'], $headers);
    $content = '';
    if ($body !== null) {
        $content = json_encode($body, JSON_THROW_ON_ERROR);
        $headerLines[] = 'Content-Type: application/json';
    }
    $context = stream_context_create([
        'http' => [
            'method' => $method,
            'header' => implode("\r\n", $headerLines) . "\r\n",
            'content' => $content,
            'ignore_errors' => true,
            'timeout' => 5,
        ],
    ]);
    $raw = @file_get_contents($url, false, $context);
    $status = 0;
    if (isset($http_response_header[0]) && preg_match('/HTTP\/\S+\s+(\d{3})/', $http_response_header[0], $m) === 1) {
        $status = (int) $m[1];
    }
    return [
        'status' => $status,
        'json' => is_string($raw) && $raw !== '' ? json_decode($raw, true) : null,
    ];
}

// 1. Static check: seluruh method ClarityAPI.* yang dipanggil di JS harus tersedia di api.js
$apiJs = file_get_contents($rootPath . '/public/assets/js/api.js') ?: '';
$jsFiles = glob($rootPath . '/public/assets/js/*.js') ?: [];
$invokedMethods = [];
foreach ($jsFiles as $file) {
    $src = file_get_contents($file) ?: '';
    if (preg_match_all('/ClarityAPI\.([a-zA-Z0-9_]+)/', $src, $matches)) {
        foreach ($matches[1] as $m) {
            $invokedMethods[$m] = true;
        }
    }
}
$missingApiMethods = [];
foreach (array_keys($invokedMethods) as $methodName) {
    if (preg_match('/\b' . preg_quote($methodName, '/') . '\s*:/', $apiJs) !== 1) {
        $missingApiMethods[] = $methodName;
    }
}
assertTrue(
    $missingApiMethods === [],
    'Seluruh method ClarityAPI yang dipanggil di JS tersedia di api.js' . ($missingApiMethods !== [] ? ' (hilang: ' . implode(', ', $missingApiMethods) . ')' : ''),
    $failures,
    $assertions
);

// 2. Static check: seluruh halaman di layout.js harus ada di public/ dan public/pages/
$layoutJs = file_get_contents($rootPath . '/public/assets/js/layout.js') ?: '';
preg_match_all("/pageHref\('([a-z0-9\-]+\.php)'\)/", $layoutJs, $pageMatches);
$referencedPages = array_values(array_unique($pageMatches[1] ?? []));
$missingPages = [];
foreach ($referencedPages as $pg) {
    if (!is_file($rootPath . '/public/' . $pg) || !is_file($rootPath . '/public/pages/' . $pg)) {
        $missingPages[] = $pg;
    }
}
assertTrue(
    $missingPages === [],
    'Seluruh halaman menu di layout.js tersedia di public/ dan public/pages/',
    $failures,
    $assertions
);

// 3. HTTP smoke check untuk semua 23 halaman produksi + alias .html
$port = 18774;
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
        $probe = httpGetRaw("{$baseUrl}/api/v1/health");
        if ($probe['status'] === 200) {
            $ready = true;
            break;
        }
        usleep(100000);
    }
    assertTrue($ready, 'Server PHP sementara merespons /api/v1/health', $failures, $assertions);

    $allPages = [
        'login.php', 'dashboard.php', 'dashboard-dosen.php', 'courses.php', 'course-detail.php',
        'assignment.php', 'attendance.php', 'course-manage.php', 'material-upload.php',
        'submissions.php', 'attendance-manage.php', 'calendar.php', 'quiz-intro.php',
        'quiz-attempt.php', 'quiz-result.php', 'quiz-builder.php', 'grades.php', 'grading.php',
        'notifications.php', 'announcement.php', 'chat.php', 'profile.php', 'leaderboard.php',
        'gamification-manage.php',
    ];

    $brokenPages = [];
    foreach ($allPages as $pg) {
        $res = httpGetRaw("{$baseUrl}/{$pg}");
        if ($res['status'] !== 200 || stripos($res['raw'], 'Fatal error') !== false || stripos($res['raw'], 'Warning:') !== false) {
            $brokenPages[] = "{$pg} (HTTP {$res['status']})";
        }
    }
    assertTrue(
        $brokenPages === [],
        'Seluruh 24 halaman produksi mengembalikan HTTP 200 tanpa PHP error' . ($brokenPages !== [] ? ' (' . implode(', ', $brokenPages) . ')' : ''),
        $failures,
        $assertions
    );

    $aliasHtml = httpGetRaw("{$baseUrl}/leaderboard.html");
    assertTrue($aliasHtml['status'] === 200, 'Alias .html di router.php bekerja untuk halaman baru (leaderboard.html -> 200)', $failures, $assertions);

    // 4. Live DB integration checks (jika MySQL aktif)
    $pdo = null;
    try {
        $pdo = Database::getConnection();
    } catch (Throwable) {
        echo "[SKIP] MySQL tidak aktif; uji integrasi DB (last_login_at, material access, at-risk) dilewati.\n";
    }

    if ($pdo !== null) {
        $loginMhs = httpJson('POST', "{$baseUrl}/api/v1/auth/login", ['identifier' => '24.N1.0026', 'password' => 'rahasia123']);
        $loginDosen = httpJson('POST', "{$baseUrl}/api/v1/auth/login", ['identifier' => '5811995177', 'password' => 'rahasia123']);
        $tokenMhs = (string) ($loginMhs['json']['data']['token'] ?? '');
        $tokenDosen = (string) ($loginDosen['json']['data']['token'] ?? '');
        assertTrue($tokenMhs !== '' && $tokenDosen !== '', 'Login mahasiswa dan dosen berhasil', $failures, $assertions);

        $c1Id = (int) $pdo->query("SELECT id FROM courses WHERE code = '07228204'")->fetchColumn();
        if ($c1Id > 0) {
            $riskDosen = httpJson('GET', "{$baseUrl}/api/v1/courses/{$c1Id}/at-risk-students", null, ["Authorization: Bearer {$tokenDosen}"]);
            $riskMhs = httpJson('GET', "{$baseUrl}/api/v1/courses/{$c1Id}/at-risk-students", null, ["Authorization: Bearer {$tokenMhs}"]);
            assertTrue($riskDosen['status'] === 200 && is_array($riskDosen['json']['data'] ?? null), 'GET /courses/{id}/at-risk-students mengembalikan 200 untuk dosen pengampu', $failures, $assertions);
            assertTrue($riskMhs['status'] === 403, 'GET /courses/{id}/at-risk-students menolak mahasiswa (403)', $failures, $assertions);
        }
    }
} finally {
    if (is_resource($process)) {
        proc_terminate($process);
        proc_close($process);
    }
}

echo "\nTotal assertions: {$assertions}, Gagal: " . count($failures) . "\n";
if ($failures !== []) {
    exit(1);
}
