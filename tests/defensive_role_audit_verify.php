<?php

declare(strict_types=1);

use App\Core\Database;
use App\Core\Env;
use App\Core\FileUpload;
use App\Core\HttpException;
use App\Core\Jwt;
use App\Services\CourseService;
use App\Services\SubmissionService;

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
        'raw' => is_string($raw) ? $raw : '',
        'json' => is_string($raw) && $raw !== '' ? json_decode($raw, true) : null,
    ];
}

// ============================================================================
// PART A: Defensive Unit Checks (tanpa ketergantungan database)
// ============================================================================
$traversalBlocked = false;
try {
    FileUpload::absolutePath('../.env');
} catch (HttpException $e) {
    $traversalBlocked = $e->getStatusCode() === 400;
}
assertTrue($traversalBlocked, 'FileUpload::absolutePath menolak jalur parent-traversal', $failures, $assertions);

$scheduleBlocked = false;
try {
    $svc = new CourseService();
    $svc->assertValidScheduleRange('15:00', '13:00');
} catch (HttpException $e) {
    $scheduleBlocked = $e->getStatusCode() === 422;
}
assertTrue($scheduleBlocked, 'CourseService::assertValidScheduleRange menolak end_time <= start_time (422)', $failures, $assertions);

assertTrue(
    SubmissionService::sanitizeCsvFormula('=SUM(A1:A2)') === "'=SUM(A1:A2)" &&
    SubmissionService::sanitizeCsvFormula('+100') === "'+100" &&
    SubmissionService::sanitizeCsvFormula('-') === '-' &&
    SubmissionService::sanitizeCsvFormula('85.5') === '85.5',
    'SubmissionService::sanitizeCsvFormula mengamankan sel awalan formula tanpa merusak angka atau tanda hubung',
    $failures,
    $assertions
);

// ============================================================================
// PART B: Simulasi Role Mahasiswa & Dosen pada API Lokal
// ============================================================================
$dbAvailable = false;
try {
    Database::getConnection()->query('SELECT 1');
    $dbAvailable = true;
} catch (Throwable) {
    $dbAvailable = false;
}

if (!$dbAvailable) {
    echo "[SKIP] Database MySQL tidak aktif; simulasi HTTP peran mahasiswa & dosen dilewati.\n";
    echo "\nRingkasan Audit Defensif: {$assertions} asersi dijalankan, " . count($failures) . " gagal.\n";
    exit(count($failures) > 0 ? 1 : 0);
}

$port = 18779;
$baseUrl = "http://127.0.0.1:{$port}/api/v1";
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
        $probe = httpJson('GET', "{$baseUrl}/health");
        if ($probe['status'] === 200) {
            $ready = true;
            break;
        }
        usleep(100000);
    }
    assertTrue($ready, 'Server PHP sementara merespons /api/v1/health', $failures, $assertions);

    $mhsLogin = httpJson('POST', "{$baseUrl}/auth/login", [
        'identifier' => '24.N1.0026',
        'password' => 'rahasia123',
    ]);
    $dsnLogin = httpJson('POST', "{$baseUrl}/auth/login", [
        'identifier' => '5811995177',
        'password' => 'rahasia123',
    ]);

    $mhsToken = (string) ($mhsLogin['json']['data']['token'] ?? '');
    $mhsId = (int) ($mhsLogin['json']['data']['user']['id'] ?? 0);
    $dsnToken = (string) ($dsnLogin['json']['data']['token'] ?? '');

    assertTrue($mhsToken !== '' && $dsnToken !== '', 'Login simulasi mahasiswa (24.N1.0026) dan dosen (5811995177) berhasil', $failures, $assertions);

    $mhsHeaders = ["Authorization: Bearer {$mhsToken}"];
    $dsnHeaders = ["Authorization: Bearer {$dsnToken}"];

    // 1. Verifikasi perbaikan GET /contacts?search=... (sebelumnya 500 HY093)
    $mhsContacts = httpJson('GET', "{$baseUrl}/contacts?search=Brenda", null, $mhsHeaders);
    $dsnContacts = httpJson('GET', "{$baseUrl}/contacts?search=Dimas", null, $dsnHeaders);
    assertTrue(
        $mhsContacts['status'] === 200 && is_array($mhsContacts['json']['data'] ?? null) && count($mhsContacts['json']['data']) >= 1,
        'Simulasi Mahasiswa: GET /contacts?search=Brenda mengembalikan 200 dan menemukan dosen pengampu',
        $failures,
        $assertions
    );
    assertTrue(
        $dsnContacts['status'] === 200 && is_array($dsnContacts['json']['data'] ?? null) && count($dsnContacts['json']['data']) >= 1,
        'Simulasi Dosen: GET /contacts?search=Dimas mengembalikan 200 dan menemukan mahasiswa kelas',
        $failures,
        $assertions
    );

    // 2. Verifikasi batas peran Mahasiswa (tidak dapat mengakses endpoint khusus Dosen)
    foreach ([
        ['POST', '/courses', ['code' => 'TEST999', 'name' => 'Uji']],
        ['GET', '/courses/1/grades', null],
        ['GET', '/courses/1/at-risk-students', null],
    ] as [$method, $path, $payload]) {
        $resp = httpJson($method, "{$baseUrl}{$path}", $payload, $mhsHeaders);
        assertTrue($resp['status'] === 403, "Batas Peran Mahasiswa menolak {$method} {$path} (403)", $failures, $assertions);
    }

    // 3. Verifikasi batas kepemilikan Dosen lintas mata kuliah (Dosen 5811995177 mengampu course 1, bukan course 2)
    foreach ([
        ['GET', '/courses/2/grades', null],
        ['GET', '/courses/2/grades/export', null],
        ['PUT', '/courses/2/grade-weights', ['tugas' => 30, 'quiz' => 20, 'presensi' => 10, 'uts' => 20, 'uas' => 20]],
    ] as [$method, $path, $payload]) {
        $resp = httpJson($method, "{$baseUrl}{$path}", $payload, $dsnHeaders);
        assertTrue($resp['status'] === 403, "Batas Kepemilikan Dosen menolak akses lintas mata kuliah {$method} {$path} (403)", $failures, $assertions);
    }

    // 4. Verifikasi klaim role JWT yang tidak cocok dengan role DB ditolak 401
    if ($mhsId > 0) {
        $mismatchedJwt = Jwt::issue($mhsId, 'dosen')['token'];
        $mismatchResp = httpJson('GET', "{$baseUrl}/courses/1/grades", null, ["Authorization: Bearer {$mismatchedJwt}"]);
        assertTrue($mismatchResp['status'] === 401, 'AuthMiddleware menolak token dengan klaim role yang tidak sinkron dengan database (401)', $failures, $assertions);
    }
} finally {
    proc_terminate($process);
    proc_close($process);
}

echo "\nRingkasan Audit Defensif: {$assertions} asersi dijalankan, " . count($failures) . " gagal.\n";
exit(count($failures) > 0 ? 1 : 0);
