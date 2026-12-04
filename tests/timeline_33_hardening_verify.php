<?php

declare(strict_types=1);

use App\Core\Database;
use App\Core\Env;
use App\Core\HttpException;
use App\Core\Validator;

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

function httpRequestWithHeaders(string $method, string $url, ?array $body = null, array $headers = []): array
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

    $raw = @file_get_contents($url, false, $context);
    $status = 0;
    $respHeaders = [];
    foreach ($http_response_header ?? [] as $idx => $line) {
        if ($idx === 0 && preg_match('/HTTP\/\S+\s+(\d{3})/', $line, $m) === 1) {
            $status = (int) $m[1];
            continue;
        }
        $pos = strpos($line, ':');
        if ($pos !== false) {
            $name = strtolower(trim(substr($line, 0, $pos)));
            $respHeaders[$name] = trim(substr($line, $pos + 1));
        }
    }

    return [
        'status' => $status,
        'headers' => $respHeaders,
        'raw' => is_string($raw) ? $raw : '',
        'json' => is_string($raw) && $raw !== '' ? json_decode($raw, true) : null,
    ];
}

// ============================================================================
// PART A: Validator Rules & Security Headers (tanpa ketergantungan DB)
// ============================================================================
$valid = Validator::validate([
    'credits' => '3',
    'weight' => '25.5',
    'flag' => 'true',
    'meeting_date' => '2026-12-05',
    'start_time' => '13:00',
    'link' => 'https://example.com/modul',
], [
    'credits' => 'required|integer|min_val:1|max_val:8',
    'weight' => 'required|numeric|min_val:0|max_val:100',
    'flag' => 'required|boolean',
    'meeting_date' => 'required|date',
    'start_time' => 'required|time',
    'link' => 'required|url',
]);
assertTrue($valid['credits'] === 3 && $valid['weight'] === 25.5 && $valid['flag'] === true, 'Validator memvalidasi dan menormalisasi integer/numeric/boolean', $failures, $assertions);

$caughtInvalid = false;
try {
    Validator::validate([
        'credits' => '99',
        'meeting_date' => '2026-02-30',
        'start_time' => '25:99',
        'link' => 'javascript:alert(1)',
    ], [
        'credits' => 'required|integer|min_val:1|max_val:8',
        'meeting_date' => 'required|date',
        'start_time' => 'required|time',
        'link' => 'required|url',
    ]);
} catch (HttpException $e) {
    $details = $e->getDetails();
    $caughtInvalid = $e->getStatusCode() === 422
        && isset($details['credits'], $details['meeting_date'], $details['start_time'], $details['link']);
}
assertTrue($caughtInvalid, 'Validator menolak integer out-of-range, tanggal/jam invalid, dan URL non-http(s) (422)', $failures, $assertions);

$port = 18773;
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
        $probe = httpRequestWithHeaders('GET', "{$baseUrl}/api/v1/health");
        if ($probe['status'] === 200) {
            $ready = true;
            break;
        }
        usleep(100000);
    }
    assertTrue($ready, 'Server PHP sementara merespons /api/v1/health', $failures, $assertions);

    $healthHeaders = $probe['headers'] ?? [];
    assertTrue(
        ($healthHeaders['x-content-type-options'] ?? '') === 'nosniff'
        && ($healthHeaders['x-frame-options'] ?? '') === 'DENY'
        && isset($healthHeaders['referrer-policy'], $healthHeaders['permissions-policy'], $healthHeaders['content-security-policy']),
        'API mengembalikan seluruh header keamanan wajib (nosniff, X-Frame-Options, Referrer-Policy, Permissions-Policy, CSP)',
        $failures,
        $assertions
    );

    $loginHtml = httpRequestWithHeaders('GET', "{$baseUrl}/login.php");
    $htmlHeaders = $loginHtml['headers'] ?? [];
    assertTrue(
        $loginHtml['status'] === 200
        && ($htmlHeaders['x-content-type-options'] ?? '') === 'nosniff'
        && ($htmlHeaders['x-frame-options'] ?? '') === 'SAMEORIGIN'
        && isset($htmlHeaders['content-security-policy']),
        'Halaman HTML mengembalikan header keamanan wajib (nosniff, SAMEORIGIN, CSP)',
        $failures,
        $assertions
    );

    $unauthCourse = httpRequestWithHeaders('GET', "{$baseUrl}/api/v1/courses/1");
    assertTrue($unauthCourse['status'] === 401, 'Endpoint terproteksi menolak akses anonim dengan 401 UNAUTHENTICATED', $failures, $assertions);

    // ========================================================================
    // PART B: Matriks IDOR Lintas Matkul & Peran (jika MySQL aktif)
    // ========================================================================
    $pdo = null;
    try {
        $pdo = Database::getConnection();
    } catch (Throwable) {
        echo "[SKIP] MySQL tidak aktif; uji IDOR lintas mata kuliah dilewati.\n";
    }

    if ($pdo !== null) {
        $login = static function (string $id) use ($baseUrl): string {
            $res = httpRequestWithHeaders('POST', "{$baseUrl}/api/v1/auth/login", [
                'identifier' => $id,
                'password' => 'rahasia123',
            ]);
            return (string) ($res['json']['data']['token'] ?? '');
        };

        $tokenDosenBrenda = $login('5811995177'); // pengampu 07228204
        $tokenDosenStephani = $login('5812023424'); // pengampu 07228239 (bukan 07228204)
        $tokenMhs = $login('24.N1.0007');

        $c1Id = (int) $pdo->query("SELECT id FROM courses WHERE code = '07228204'")->fetchColumn();
        $c3Id = (int) $pdo->query("SELECT id FROM courses WHERE code = '07228203'")->fetchColumn();
        $mhsId = (int) $pdo->query("SELECT id FROM users WHERE nim_nip = '24.N1.0007'")->fetchColumn();

        if ($c1Id > 0 && $c3Id > 0 && $mhsId > 0 && $tokenDosenBrenda !== '' && $tokenDosenStephani !== '' && $tokenMhs !== '') {
            // Cabut sementara enrollment 24.N1.0007 pada 07228203 untuk uji IDOR mahasiswa
            $pdo->prepare('DELETE FROM course_enrollments WHERE course_id = :cid AND student_id = :sid')
                ->execute(['cid' => $c3Id, 'sid' => $mhsId]);

            try {
                $mhsCross = [
                    "GET /courses/{$c3Id}" => httpRequestWithHeaders('GET', "{$baseUrl}/api/v1/courses/{$c3Id}", null, ["Authorization: Bearer {$tokenMhs}"]),
                    "GET /courses/{$c3Id}/materials" => httpRequestWithHeaders('GET', "{$baseUrl}/api/v1/courses/{$c3Id}/materials", null, ["Authorization: Bearer {$tokenMhs}"]),
                    "GET /courses/{$c3Id}/assignments" => httpRequestWithHeaders('GET', "{$baseUrl}/api/v1/courses/{$c3Id}/assignments", null, ["Authorization: Bearer {$tokenMhs}"]),
                    "GET /courses/{$c3Id}/messages" => httpRequestWithHeaders('GET', "{$baseUrl}/api/v1/courses/{$c3Id}/messages", null, ["Authorization: Bearer {$tokenMhs}"]),
                    "GET /courses/{$c3Id}/leaderboard" => httpRequestWithHeaders('GET', "{$baseUrl}/api/v1/courses/{$c3Id}/leaderboard", null, ["Authorization: Bearer {$tokenMhs}"]),
                ];
                foreach ($mhsCross as $label => $resp) {
                    assertTrue($resp['status'] === 403, "IDOR Mahasiswa non-peserta ditolak (403): {$label}", $failures, $assertions);
                }

                $dosenCross = [
                    "GET /courses/{$c1Id}" => httpRequestWithHeaders('GET', "{$baseUrl}/api/v1/courses/{$c1Id}", null, ["Authorization: Bearer {$tokenDosenStephani}"]),
                    "GET /courses/{$c1Id}/grades" => httpRequestWithHeaders('GET', "{$baseUrl}/api/v1/courses/{$c1Id}/grades", null, ["Authorization: Bearer {$tokenDosenStephani}"]),
                    "PUT /courses/{$c1Id}/gamification-rules" => httpRequestWithHeaders('PUT', "{$baseUrl}/api/v1/courses/{$c1Id}/gamification-rules", ['xp_attendance' => 15, 'xp_submission_base' => 10, 'xp_submission_ontime_bonus' => 20, 'xp_quiz_complete' => 50], ["Authorization: Bearer {$tokenDosenStephani}"]),
                ];
                foreach ($dosenCross as $label => $resp) {
                    assertTrue($resp['status'] === 403, "IDOR Dosen matkul lain ditolak (403): {$label}", $failures, $assertions);
                }

                $badId = httpRequestWithHeaders('GET', "{$baseUrl}/api/v1/courses/abc", null, ["Authorization: Bearer {$tokenDosenBrenda}"]);
                assertTrue($badId['status'] === 400, 'Parameter {id} non-numerik ditolak dengan 400 VALIDATION_ERROR', $failures, $assertions);
            } finally {
                $pdo->prepare("INSERT IGNORE INTO course_enrollments (course_id, student_id, status) VALUES (:cid, :sid, 'active')")
                    ->execute(['cid' => $c3Id, 'sid' => $mhsId]);
            }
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
