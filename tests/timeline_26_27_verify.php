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

function httpRequest(string $method, string $url, ?array $body = null, array $headers = []): array
{
    $headerLines = array_merge([
        'Accept: application/json',
        'Connection: close',
    ], $headers);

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

    $t0 = microtime(true);
    $raw = @file_get_contents($url, false, $context);
    $elapsedMs = (int) round((microtime(true) - $t0) * 1000);

    $status = 0;
    if (isset($http_response_header[0]) && preg_match('/HTTP\/\S+\s+(\d{3})/', $http_response_header[0], $m) === 1) {
        $status = (int) $m[1];
    }

    $json = null;
    if (is_string($raw) && $raw !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $json = $decoded;
        }
    }

    return [
        'status' => $status,
        'raw' => is_string($raw) ? $raw : '',
        'json' => $json,
        'elapsed_ms' => $elapsedMs,
    ];
}

function loginAs(string $baseUrl, string $identifier, string $password = 'rahasia123'): string
{
    $res = httpRequest('POST', "{$baseUrl}/api/v1/auth/login", [
        'identifier' => $identifier,
        'password' => $password,
    ]);
    return (string) ($res['json']['data']['token'] ?? '');
}

$port = 18769;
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
        $probe = httpRequest('GET', "{$baseUrl}/api/v1/health");
        if ($probe['status'] === 200) {
            $ready = true;
            break;
        }
        usleep(100000);
    }
    assertTrue($ready, 'Server PHP sementara merespons /api/v1/health', $failures, $assertions);

    $tokenDosen = loginAs($baseUrl, '5811995177');
    $tokenMhs = loginAs($baseUrl, '24.N1.0026');
    assertTrue($tokenDosen !== '', 'Login dosen berhasil', $failures, $assertions);
    assertTrue($tokenMhs !== '', 'Login mahasiswa berhasil', $failures, $assertions);

    // 1. Dashboard Mahasiswa endpoint
    $studentDash = httpRequest('GET', "{$baseUrl}/api/v1/dashboard/student", null, [
        "Authorization: Bearer {$tokenMhs}",
    ]);
    $sData = $studentDash['json']['data'] ?? [];
    assertTrue($studentDash['status'] === 200, 'GET /dashboard/student mengembalikan 200', $failures, $assertions);
    assertTrue($studentDash['elapsed_ms'] < 1000, "GET /dashboard/student < 1 detik ({$studentDash['elapsed_ms']} ms)", $failures, $assertions);
    assertTrue(
        isset($sData['courses'], $sData['upcoming_tasks'], $sData['recent_notifications'], $sData['summary']),
        'Payload /dashboard/student memuat courses, upcoming_tasks, recent_notifications, dan summary',
        $failures,
        $assertions
    );

    $dosenOnStudent = httpRequest('GET', "{$baseUrl}/api/v1/dashboard/student", null, [
        "Authorization: Bearer {$tokenDosen}",
    ]);
    assertTrue($dosenOnStudent['status'] === 403, 'Dosen ditolak mengakses /dashboard/student (403)', $failures, $assertions);

    // 2. Dashboard Dosen endpoint
    $lecturerDash = httpRequest('GET', "{$baseUrl}/api/v1/dashboard/lecturer", null, [
        "Authorization: Bearer {$tokenDosen}",
    ]);
    $lData = $lecturerDash['json']['data'] ?? [];
    assertTrue($lecturerDash['status'] === 200, 'GET /dashboard/lecturer mengembalikan 200', $failures, $assertions);
    assertTrue($lecturerDash['elapsed_ms'] < 1000, "GET /dashboard/lecturer < 1 detik ({$lecturerDash['elapsed_ms']} ms)", $failures, $assertions);
    assertTrue(
        isset($lData['courses'], $lData['recent_submissions'], $lData['summary'], $lData['at_risk_students']),
        'Payload /dashboard/lecturer memuat courses, recent_submissions, summary, dan at_risk_students',
        $failures,
        $assertions
    );

    $mhsOnLecturer = httpRequest('GET', "{$baseUrl}/api/v1/dashboard/lecturer", null, [
        "Authorization: Bearer {$tokenMhs}",
    ]);
    assertTrue($mhsOnLecturer['status'] === 403, 'Mahasiswa ditolak mengakses /dashboard/lecturer (403)', $failures, $assertions);

    // 3. Cek halaman UI PHP
    $courseManagePage = httpRequest('GET', "{$baseUrl}/course-manage.php");
    assertTrue(
        $courseManagePage['status'] === 200 && str_contains($courseManagePage['raw'], 'data-manage-tab="attendance"'),
        'Halaman course-manage.php mengembalikan 200 dan memuat tab Presensi',
        $failures,
        $assertions
    );

    $studentDashPage = httpRequest('GET', "{$baseUrl}/dashboard.php");
    assertTrue(
        $studentDashPage['status'] === 200 && str_contains($studentDashPage['raw'], 'id="dash-courses-grid"'),
        'Halaman dashboard.php mengembalikan 200 dan memuat container dinamis',
        $failures,
        $assertions
    );

    $lecturerDashPage = httpRequest('GET', "{$baseUrl}/dashboard-dosen.php");
    assertTrue(
        $lecturerDashPage['status'] === 200 && str_contains($lecturerDashPage['raw'], 'id="dosen-courses-grid"'),
        'Halaman dashboard-dosen.php mengembalikan 200 dan memuat container dinamis',
        $failures,
        $assertions
    );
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
