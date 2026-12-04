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

try {
    $pdo = Database::getConnection();
} catch (Throwable) {
    echo "[SKIP] MySQL tidak aktif; verifikasi dilewati.\n";
    exit(0);
}

$port = 18781;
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

$tempMeetingId = null;

try {
    $ready = false;
    for ($i = 0; $i < 25; $i++) {
        if (httpJson('GET', "{$baseUrl}/health")['status'] === 200) {
            $ready = true;
            break;
        }
        usleep(100000);
    }
    assertTrue($ready, 'Server PHP sementara merespons /api/v1/health', $failures, $assertions);

    $loginN2 = httpJson('POST', "{$baseUrl}/auth/login", ['identifier' => '24.N2.0008', 'password' => 'rahasia123']);
    $loginN1 = httpJson('POST', "{$baseUrl}/auth/login", ['identifier' => '24.N1.0026', 'password' => 'rahasia123']);
    $loginDsnManpro = httpJson('POST', "{$baseUrl}/auth/login", ['identifier' => '5811995177', 'password' => 'rahasia123']);
    $loginDsnEtika = httpJson('POST', "{$baseUrl}/auth/login", ['identifier' => '5812018299', 'password' => 'rahasia123']);

    $tokN2 = (string) ($loginN2['json']['data']['token'] ?? '');
    $n2Id = (int) ($loginN2['json']['data']['user']['id'] ?? 0);
    $tokN1 = (string) ($loginN1['json']['data']['token'] ?? '');
    $n1Id = (int) ($loginN1['json']['data']['user']['id'] ?? 0);
    $tokDsnManpro = (string) ($loginDsnManpro['json']['data']['token'] ?? '');
    $tokDsnEtika = (string) ($loginDsnEtika['json']['data']['token'] ?? '');

    assertTrue(
        $tokN2 !== '' && $tokN1 !== '' && $tokDsnManpro !== '' && $tokDsnEtika !== '',
        'Login akun N2, N1, Dosen Manpro, dan Dosen Etika Profesi berhasil',
        $failures,
        $assertions
    );

    assertTrue(
        ($loginN2['json']['data']['user']['program_studi'] ?? null) === 'Game Technology (S1)'
            && ($loginN1['json']['data']['user']['program_studi'] ?? null) === 'Sistem Informasi (S1)',
        'Program studi login N2 adalah Game Technology (S1) dan N1 adalah Sistem Informasi (S1)',
        $failures,
        $assertions
    );

    $meN2 = httpJson('GET', "{$baseUrl}/auth/me", null, ["Authorization: Bearer {$tokN2}"]);
    assertTrue(
        $meN2['status'] === 200 && ($meN2['json']['data']['program_studi'] ?? null) === 'Game Technology (S1)',
        'GET /api/v1/auth/me untuk N2 mengembalikan program_studi Game Technology (S1)',
        $failures,
        $assertions
    );

    $manproId = (int) $pdo->query("SELECT id FROM courses WHERE code = '07228204'")->fetchColumn();
    $etikaId = (int) $pdo->query("SELECT id FROM courses WHERE code = '07228203'")->fetchColumn();

    $partN2 = httpJson(
        'GET',
        "{$baseUrl}/courses/{$manproId}/participants?search=24.N2.0008",
        null,
        ["Authorization: Bearer {$tokN2}"]
    );
    $partItems = is_array($partN2['json']['data'] ?? null) ? $partN2['json']['data'] : [];
    assertTrue(
        $partN2['status'] === 200
            && count($partItems) >= 1
            && ($partItems[0]['program_studi'] ?? null) === 'Game Technology (S1)',
        'GET /api/v1/courses/{id}/participants menampilkan program_studi Game Technology (S1) untuk 24.N2.0008',
        $failures,
        $assertions
    );

    // 1. Verifikasi NIM N2 tidak memiliki akses ke Etika Profesi
    $n2Courses = httpJson('GET', "{$baseUrl}/courses?per_page=100", null, ["Authorization: Bearer {$tokN2}"]);
    $n2CourseIds = array_map(static fn (array $c): int => (int) $c['id'], $n2Courses['json']['data'] ?? []);
    assertTrue(
        $n2Courses['status'] === 200 && !in_array($etikaId, $n2CourseIds, true),
        'Daftar mata kuliah mahasiswa N2 (24.N2.0008) tidak menyertakan Etika Profesi (07228203)',
        $failures,
        $assertions
    );

    $n2EtikaDetail = httpJson('GET', "{$baseUrl}/courses/{$etikaId}", null, ["Authorization: Bearer {$tokN2}"]);
    assertTrue($n2EtikaDetail['status'] === 403, 'Akses langsung mahasiswa N2 ke Etika Profesi ditolak (403)', $failures, $assertions);

    $enrollN2Etika = httpJson(
        'POST',
        "{$baseUrl}/courses/{$etikaId}/enrollments",
        ['nim_nip' => '24.N2.0008'],
        ["Authorization: Bearer {$tokDsnEtika}"]
    );
    assertTrue($enrollN2Etika['status'] === 422, 'Dosen Etika Profesi tidak dapat mendaftarkan NIM N2 (422)', $failures, $assertions);

    $n1EtikaDetail = httpJson('GET', "{$baseUrl}/courses/{$etikaId}", null, ["Authorization: Bearer {$tokN1}"]);
    assertTrue($n1EtikaDetail['status'] === 200, 'Mahasiswa N1 (24.N1.0026) tetap memiliki akses ke Etika Profesi (200)', $failures, $assertions);

    // 2. Verifikasi Reward Nilai Leaderboard oleh Dosen
    $gradeBefore = httpJson('GET', "{$baseUrl}/courses/{$manproId}/grades/me", null, ["Authorization: Bearer {$tokN1}"]);
    $baseBefore = (float) ($gradeBefore['json']['data']['base_final_score'] ?? ($gradeBefore['json']['data']['final_score'] ?? 0));

    $awardRes = httpJson(
        'POST',
        "{$baseUrl}/courses/{$manproId}/leaderboard/rewards",
        ['rewards' => [['user_id' => $n1Id, 'rank' => 1, 'bonus_score' => 5, 'note' => 'Juara 1 Uji']]],
        ["Authorization: Bearer {$tokDsnManpro}"]
    );
    assertTrue($awardRes['status'] === 200, 'Dosen berhasil memberikan reward nilai leaderboard (+5 poin)', $failures, $assertions);

    $lbAfter = httpJson('GET', "{$baseUrl}/courses/{$manproId}/leaderboard", null, ["Authorization: Bearer {$tokDsnManpro}"]);
    $foundBonus = false;
    foreach (($lbAfter['json']['data'] ?? []) as $row) {
        if ((int) ($row['user_id'] ?? 0) === $n1Id && abs((float) ($row['bonus_score'] ?? 0) - 5.0) < 0.01) {
            $foundBonus = true;
            break;
        }
    }
    assertTrue($foundBonus, 'Leaderboard menampilkan bonus_score = 5 untuk mahasiswa penerima reward', $failures, $assertions);

    $gradeAfter = httpJson('GET', "{$baseUrl}/courses/{$manproId}/grades/me", null, ["Authorization: Bearer {$tokN1}"]);
    $bonusAfter = (float) ($gradeAfter['json']['data']['bonus_score'] ?? 0);
    $finalAfter = (float) ($gradeAfter['json']['data']['final_score'] ?? 0);
    $expectedFinal = $baseBefore > 0 ? min(100.0, round($baseBefore + 5.0, 2)) : 5.0;
    assertTrue(
        abs($bonusAfter - 5.0) < 0.01 && abs($finalAfter - $expectedFinal) < 0.01,
        'Nilai akhir mahasiswa bertambah sesuai bonus leaderboard',
        $failures,
        $assertions
    );

    // Reset reward ke 0 agar database tetap bersih
    httpJson(
        'POST',
        "{$baseUrl}/courses/{$manproId}/leaderboard/rewards",
        ['rewards' => [['user_id' => $n1Id, 'rank' => 1, 'bonus_score' => 0]]],
        ["Authorization: Bearer {$tokDsnManpro}"]
    );

    // 3. Verifikasi Presensi 1x & Cabut Absen Saat Sesi Masih Terbuka
    $tempNum = 49;
    $pdo->prepare('DELETE FROM meetings WHERE course_id = :cid AND number = :num')
        ->execute(['cid' => $manproId, 'num' => $tempNum]);

    $mtgRes = httpJson(
        'POST',
        "{$baseUrl}/courses/{$manproId}/meetings",
        ['number' => $tempNum, 'title' => 'Sesi Uji Presensi 1x', 'meeting_date' => date('Y-m-d')],
        ["Authorization: Bearer {$tokDsnManpro}"]
    );
    $tempMeetingId = (int) ($mtgRes['json']['data']['id'] ?? 0);
    assertTrue($mtgRes['status'] === 201 && $tempMeetingId > 0, 'Pertemuan uji presensi sementara berhasil dibuat', $failures, $assertions);

    $sessRes = httpJson(
        'POST',
        "{$baseUrl}/meetings/{$tempMeetingId}/attendance-session",
        [],
        ["Authorization: Bearer {$tokDsnManpro}"]
    );
    $tempSessionId = (int) ($sessRes['json']['data']['id'] ?? 0);
    assertTrue($sessRes['status'] === 201 && $tempSessionId > 0, 'Sesi presensi terbuka berhasil dibuat', $failures, $assertions);

    $check1 = httpJson('POST', "{$baseUrl}/attendance-sessions/{$tempSessionId}/check-in", [], ["Authorization: Bearer {$tokN2}"]);
    $recordId = (int) ($check1['json']['data']['id'] ?? 0);
    assertTrue($check1['status'] === 201 && $recordId > 0, 'Mahasiswa check-in pertama kali berhasil (201)', $failures, $assertions);

    $check2 = httpJson('POST', "{$baseUrl}/attendance-sessions/{$tempSessionId}/check-in", [], ["Authorization: Bearer {$tokN2}"]);
    assertTrue($check2['status'] === 409, 'Mahasiswa tidak bisa check-in kedua kali pada sesi yang sama (409)', $failures, $assertions);

    $revokeRes = httpJson('PATCH', "{$baseUrl}/attendance-records/{$recordId}/revoke", [], ["Authorization: Bearer {$tokDsnManpro}"]);
    assertTrue(
        $revokeRes['status'] === 200 &&
        ($revokeRes['json']['data']['status'] ?? '') === 'alpa' &&
        !empty($revokeRes['json']['data']['is_revoked']),
        'Dosen berhasil mencabut absen mahasiswa menjadi alpa saat sesi masih terbuka (200)',
        $failures,
        $assertions
    );

    $checkAfterRevoke = httpJson('POST', "{$baseUrl}/attendance-sessions/{$tempSessionId}/check-in", [], ["Authorization: Bearer {$tokN2}"]);
    assertTrue(
        $checkAfterRevoke['status'] === 403,
        'Setelah absen dicabut dan sesi masih terbuka, mahasiswa curang ditolak absen ulang (403)',
        $failures,
        $assertions
    );
} finally {
    if ($tempMeetingId !== null && $tempMeetingId > 0) {
        $pdo->prepare('DELETE FROM meetings WHERE id = :id')->execute(['id' => $tempMeetingId]);
    }
    proc_terminate($process);
    proc_close($process);
}

echo "\nRingkasan Verifikasi Fitur Baru: {$assertions} asersi dijalankan, " . count($failures) . " gagal.\n";
exit(count($failures) > 0 ? 1 : 0);
