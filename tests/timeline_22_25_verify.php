<?php

declare(strict_types=1);

/**
 * Verifikasi Timeline No. 22 (Penilaian & Nilai), No. 23 (Progress), No. 24 (Notifikasi & Pengumuman), No. 25 (Group Chat & Kontak).
 *
 * Cara jalan:
 *   php -S 127.0.0.1:8085 public/router.php
 *   php tests/timeline_22_25_verify.php http://127.0.0.1:8085
 */

use App\Core\Env;
use App\Services\ProgressService;

$rootPath = dirname(__DIR__);
require_once $rootPath . '/vendor/autoload.php';
Env::load($rootPath);

$assertions = 0;
$failures = [];

function check(bool $condition, string $label, array &$failures, int &$assertions): void
{
    $assertions++;
    if (!$condition) {
        $failures[] = $label;
        echo "[FAIL] {$label}\n";
    } else {
        echo "[PASS] {$label}\n";
    }
}

function req(string $method, string $url, ?array $body = null, array $headers = []): array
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
    $json = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
    return ['status' => $status, 'raw' => is_string($raw) ? $raw : '', 'json' => is_array($json) ? $json : null];
}

// =========================================================================
// [A] Unit Test Progress Formula
// =========================================================================
echo "=== [A] Unit Test Progress ===\n";
$p1 = ProgressService::calculateProgressMetrics([
    'materials_completed' => 2, 'materials_total' => 4,
    'assignments_submitted' => 1, 'assignments_total' => 2,
    'quizzes_completed' => 1, 'quizzes_total' => 1,
]);
check($p1['materials_percent'] === 50 && $p1['assignments_percent'] === 50 && $p1['quizzes_percent'] === 100, 'Persentase per komponen tepat (50, 50, 100)', $failures, $assertions);
check($p1['overall_progress_percent'] === 67, 'Overall progress = round((50+50+100)/3) = 67', $failures, $assertions);

if (in_array('--unit-only', $argv ?? [], true)) {
    echo sprintf("\n[UNIT DONE] %d assertions, %d failures.\n", $assertions, count($failures));
    exit($failures === [] ? 0 : 1);
}

// =========================================================================
// [B] Integration Test HTTP API (No. 22, 23, 24, 25)
// =========================================================================
$baseUrl = rtrim($argv[1] ?? 'http://127.0.0.1:8085', '/') . '/api/v1';
echo "\n=== [B] Integration Test API ({$baseUrl}) ===\n";

$dosen = req('POST', "{$baseUrl}/auth/login", ['identifier' => '5811995177', 'password' => 'rahasia123']);
$dosenToken = (string) ($dosen['json']['data']['token'] ?? '');
$dosenHdr = ['Authorization: Bearer ' . $dosenToken];
$dosenId = (int) ($dosen['json']['data']['user']['id'] ?? 0);
check($dosen['status'] === 200, 'Login dosen berhasil', $failures, $assertions);

$mhs = req('POST', "{$baseUrl}/auth/login", ['identifier' => '24.N1.0026', 'password' => 'rahasia123']);
$mhsToken = (string) ($mhs['json']['data']['token'] ?? '');
$mhsHdr = ['Authorization: Bearer ' . $mhsToken];
$mhsId = (int) ($mhs['json']['data']['user']['id'] ?? 0);
check($mhs['status'] === 200, 'Login mahasiswa berhasil', $failures, $assertions);

$courses = req('GET', "{$baseUrl}/courses", null, $dosenHdr);
$courseId = (int) ($courses['json']['data'][0]['id'] ?? 1);

// --- NO. 22: PENILAIAN TUGAS, UTS/UAS, & EKSPOR CSV ---
$utsSave = req('PUT', "{$baseUrl}/courses/{$courseId}/grades/students/{$mhsId}/components", [
    'component' => 'uts',
    'score' => 88.5,
    'feedback' => 'Hasil UTS sangat baik.',
], $dosenHdr);
check($utsSave['status'] === 200 && (float) ($utsSave['json']['data']['score'] ?? 0) === 88.5, '[No.22] Dosen menyimpan nilai UTS mahasiswa (200)', $failures, $assertions);

$csvRes = req('GET', "{$baseUrl}/courses/{$courseId}/grades/export", null, $dosenHdr);
check($csvRes['status'] === 200 && str_contains($csvRes['raw'], 'NIM,'), '[No.22] Ekspor CSV rekap nilai kelas berhasil (200)', $failures, $assertions);

$csvBlocked = req('GET', "{$baseUrl}/courses/{$courseId}/grades/export", null, $mhsHdr);
check($csvBlocked['status'] === 403, '[No.22] Mahasiswa ditolak mengekspor CSV kelas (403)', $failures, $assertions);

// --- NO. 23: PROGRESS PER MATA KULIAH ---
$progBefore = req('GET', "{$baseUrl}/courses/{$courseId}/progress/me", null, $mhsHdr);
check($progBefore['status'] === 200 && isset($progBefore['json']['data']['overall_progress_percent']), '[No.23] Mahasiswa mengambil progress mata kuliah (200)', $failures, $assertions);

$mats = req('GET', "{$baseUrl}/courses/{$courseId}/materials", null, $mhsHdr);
$matId = (int) ($mats['json']['data'][0]['id'] ?? 0);
if ($matId > 0) {
    $track = req('POST', "{$baseUrl}/materials/{$matId}/access", [], $mhsHdr);
    check($track['status'] === 200 && ($track['json']['data']['recorded'] ?? false) === true, '[No.23] Mencatat akses materi mahasiswa (200)', $failures, $assertions);
    $progAfter = req('GET', "{$baseUrl}/courses/{$courseId}/progress/me", null, $mhsHdr);
    check((int) ($progAfter['json']['data']['materials_completed'] ?? 0) >= 1, '[No.23] materials_completed meningkat setelah akses materi', $failures, $assertions);
}

// --- NO. 24: NOTIFIKASI IN-APP & PENGUMUMAN ---
$ann = req('POST', "{$baseUrl}/courses/{$courseId}/announcements", [
    'title' => 'Pengumuman Minggu 4',
    'body' => 'Silakan cek rekap nilai dan ruang diskusi kelas.',
], $dosenHdr);
check($ann['status'] === 201 && (int) ($ann['json']['data']['recipients_count'] ?? 0) > 0, '[No.24] Pengumuman dosen terkirim ke peserta kelas (201)', $failures, $assertions);

$unread = req('GET', "{$baseUrl}/notifications/unread-count", null, $mhsHdr);
check($unread['status'] === 200 && (int) ($unread['json']['data']['unread_count'] ?? 0) > 0, '[No.24] Unread count mahasiswa > 0 setelah pengumuman & nilai keluar', $failures, $assertions);

// --- NO. 25: GROUP CHAT & KONTAK ---
$xssBody = '<script>alert("xss")</script> Halo kelas!';
$sendGrp = req('POST', "{$baseUrl}/courses/{$courseId}/messages", ['body' => $xssBody], $mhsHdr);
check($sendGrp['status'] === 201 && ($sendGrp['json']['data']['body'] ?? '') === $xssBody, '[No.25] Mahasiswa mengirim pesan grup mata kuliah (201)', $failures, $assertions);
$firstMsgId = (int) ($sendGrp['json']['data']['id'] ?? 0);

$sendGrp2 = req('POST', "{$baseUrl}/courses/{$courseId}/messages", ['body' => 'Balasan dosen di grup'], $dosenHdr);
check($sendGrp2['status'] === 201, '[No.25] Dosen membalas pesan grup (201)', $failures, $assertions);

$pollAfter = req('GET', "{$baseUrl}/courses/{$courseId}/messages?after_id={$firstMsgId}", null, $mhsHdr);
check(
    $pollAfter['status'] === 200 && count($pollAfter['json']['data'] ?? []) >= 1,
    '[No.25] Polling ?after_id= mengembalikan pesan baru',
    $failures,
    $assertions
);

$tooLong = req('POST', "{$baseUrl}/courses/{$courseId}/messages", ['body' => str_repeat('a', 1001)], $mhsHdr);
check($tooLong['status'] === 422, '[No.25] Pesan > 1000 karakter ditolak (422)', $failures, $assertions);

$contacts = req('GET', "{$baseUrl}/contacts", null, $mhsHdr);
check($contacts['status'] === 200 && count($contacts['json']['data'] ?? []) > 0, '[No.25] Daftar kontak mengembalikan dosen & rekan sekelas (200)', $failures, $assertions);

$sendDm = req('POST', "{$baseUrl}/conversations/{$dosenId}/messages", ['body' => 'Halo Bu, izin bertanya soal tugas.'], $mhsHdr);
check($sendDm['status'] === 201, '[No.25] Pesan langsung ke dosen pengampu berhasil (201)', $failures, $assertions);

$getDm = req('GET', "{$baseUrl}/conversations/{$mhsId}/messages", null, $dosenHdr);
check($getDm['status'] === 200 && count($getDm['json']['data'] ?? []) >= 1, '[No.25] Dosen membaca pesan langsung dari mahasiswa (200)', $failures, $assertions);

echo sprintf("\n[TOTAL] %d assertions, %d failures.\n", $assertions, count($failures));
exit($failures === [] ? 0 : 1);
