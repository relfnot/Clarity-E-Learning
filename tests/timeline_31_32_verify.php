<?php

declare(strict_types=1);

/**
 * Verifikasi Timeline No. 31 (Leaderboard per kelas & opsi anonim/opt-out) dan No. 32 (Gamifikasi dosen: atur poin & badge).
 *
 * Cara jalan:
 *   php -S 127.0.0.1:8085 public/router.php
 *   php tests/timeline_31_32_verify.php http://127.0.0.1:8085
 */

use App\Core\Database;
use App\Core\Env;
use App\Services\XpService;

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

$baseUrl = rtrim($argv[1] ?? 'http://127.0.0.1:8085', '/') . '/api/v1';
echo "=== Integration Test Timeline No. 31 & 32 ({$baseUrl}) ===\n";

$dosen = req('POST', "{$baseUrl}/auth/login", ['identifier' => '5811995177', 'password' => 'rahasia123']);
$dosenHdr = ['Authorization: Bearer ' . (string) ($dosen['json']['data']['token'] ?? '')];
check($dosen['status'] === 200, 'Login dosen berhasil', $failures, $assertions);

$mhs1 = req('POST', "{$baseUrl}/auth/login", ['identifier' => '24.N1.0026', 'password' => 'rahasia123']);
$mhs1Hdr = ['Authorization: Bearer ' . (string) ($mhs1['json']['data']['token'] ?? '')];
$mhs1Id = (int) ($mhs1['json']['data']['user']['id'] ?? 0);
$mhs1Name = (string) ($mhs1['json']['data']['user']['name'] ?? '');
check($mhs1['status'] === 200, 'Login mahasiswa 1 berhasil', $failures, $assertions);

$mhs2 = req('POST', "{$baseUrl}/auth/login", ['identifier' => '24.N2.0008', 'password' => 'rahasia123']);
$mhs2Hdr = ['Authorization: Bearer ' . (string) ($mhs2['json']['data']['token'] ?? '')];
check($mhs2['status'] === 200, 'Login mahasiswa 2 berhasil', $failures, $assertions);

$courses = req('GET', "{$baseUrl}/courses", null, $dosenHdr);
$courseId = (int) ($courses['json']['data'][0]['id'] ?? 1);

// =========================================================================
// [NO. 31] LEADERBOARD PER KELAS & OPSI ANONIM / OPT-OUT
// =========================================================================
$setAnon = req('PUT', "{$baseUrl}/me/settings", [
    'leaderboard_anonymous' => true,
    'leaderboard_hidden' => false,
    'data_saver_mode' => true,
], $mhs1Hdr);
check(
    $setAnon['status'] === 200 && ($setAnon['json']['data']['leaderboard_anonymous'] ?? false) === true,
    '[No.31] Mahasiswa 1 mengaktifkan mode anonim (200)',
    $failures,
    $assertions
);

$lbFromOther = req('GET', "{$baseUrl}/courses/{$courseId}/leaderboard", null, $mhs2Hdr);
$leaked = false;
$foundAnon = false;
foreach (($lbFromOther['json']['data'] ?? []) as $row) {
    if (($row['name'] ?? '') === $mhs1Name || ($row['user_id'] ?? null) === $mhs1Id) {
        $leaked = true;
    }
    if (($row['is_anonymous'] ?? false) === true && ($row['name'] ?? '') === 'Anonim' && array_key_exists('nim_nip', $row) && $row['nim_nip'] === null) {
        $foundAnon = true;
    }
}
check($lbFromOther['status'] === 200 && !$leaked && $foundAnon, '[No.31] Mahasiswa anonim tampil "Anonim" & identitas tidak bocor ke orang lain', $failures, $assertions);

$lbFromSelf = req('GET', "{$baseUrl}/courses/{$courseId}/leaderboard", null, $mhs1Hdr);
$selfHasRank = ($lbFromSelf['json']['meta']['my_rank'] ?? null) !== null;
check($lbFromSelf['status'] === 200 && $selfHasRank, '[No.31] Mahasiswa anonim tetap melihat posisi peringkat dirinya sendiri', $failures, $assertions);

// Opt-out: sembunyikan dari leaderboard
$setHidden = req('PUT', "{$baseUrl}/me/settings", [
    'leaderboard_anonymous' => false,
    'leaderboard_hidden' => true,
], $mhs1Hdr);
check($setHidden['status'] === 200 && ($setHidden['json']['data']['leaderboard_hidden'] ?? false) === true, '[No.31] Mahasiswa 1 mengaktifkan opt-out sembunyikan leaderboard (200)', $failures, $assertions);

$lbAfterHide = req('GET', "{$baseUrl}/courses/{$courseId}/leaderboard", null, $mhs1Hdr);
$selfStillListed = false;
foreach (($lbAfterHide['json']['data'] ?? []) as $row) {
    if (($row['is_me'] ?? false) === true) {
        $selfStillListed = true;
    }
}
$metaAfterHide = $lbAfterHide['json']['meta'] ?? [];
check(!$selfStillListed && array_key_exists('my_rank', $metaAfterHide) && $metaAfterHide['my_rank'] === null, '[No.31] Mahasiswa dengan leaderboard_hidden=true tidak masuk daftar peringkat', $failures, $assertions);

// Kembalikan normal
req('PUT', "{$baseUrl}/me/settings", ['leaderboard_anonymous' => false, 'leaderboard_hidden' => false, 'data_saver_mode' => false], $mhs1Hdr);

// =========================================================================
// [NO. 32] GAMIFIKASI DOSEN: ATUR POIN & BADGE
// =========================================================================
$mhsRuleBlocked = req('PUT', "{$baseUrl}/courses/{$courseId}/gamification-rules", [
    'xp_attendance' => 50,
    'xp_submission_base' => 20,
    'xp_submission_ontime_bonus' => 30,
    'xp_quiz_complete' => 60,
], $mhs1Hdr);
check($mhsRuleBlocked['status'] === 403, '[No.32] Mahasiswa ditolak mengubah aturan poin gamifikasi (403)', $failures, $assertions);

$updateRules = req('PUT', "{$baseUrl}/courses/{$courseId}/gamification-rules", [
    'xp_attendance' => 45,
    'xp_submission_base' => 25,
    'xp_submission_ontime_bonus' => 35,
    'xp_quiz_complete' => 80,
], $dosenHdr);
check(
    $updateRules['status'] === 200 && (int) ($updateRules['json']['data']['xp_attendance'] ?? 0) === 45,
    '[No.32] Dosen mengubah aturan poin XP mata kuliah (200)',
    $failures,
    $assertions
);

// Verifikasi efek langsung aturan dosen pada aktivitas baru via XpService (PRD M8 AC6)
$xpService = new XpService();
$pdo = Database::getConnection();
$testRefId = 999001;
$pdo->prepare('DELETE FROM xp_events WHERE user_id = :u AND source = :s AND ref_id = :r')
    ->execute(['u' => $mhs1Id, 's' => 'attendance', 'r' => $testRefId]);
$awarded = $xpService->award($mhs1Id, $courseId, 'attendance', $testRefId, 15);
$stmtXp = $pdo->prepare('SELECT xp FROM xp_events WHERE user_id = :u AND source = :s AND ref_id = :r LIMIT 1');
$stmtXp->execute(['u' => $mhs1Id, 's' => 'attendance', 'r' => $testRefId]);
$recordedXp = (int) $stmtXp->fetchColumn();
check($awarded && $recordedXp === 45, '[No.32] Aktivitas baru memakai poin kustom dosen (45 XP, bukan default 15 XP)', $failures, $assertions);

// Bersihkan test XP event
$pdo->prepare('DELETE FROM xp_events WHERE user_id = :u AND source = :s AND ref_id = :r')
    ->execute(['u' => $mhs1Id, 's' => 'attendance', 'r' => $testRefId]);

// CRUD Badge mata kuliah oleh dosen
$createBadge = req('POST', "{$baseUrl}/courses/{$courseId}/badges", [
    'name' => 'Bintang Kelas Uji',
    'description' => 'Aktif mengumpulkan tugas tepat waktu di kelas ini.',
    'icon' => 'star',
    'criteria_type' => 'on_time_submissions',
    'criteria_value' => 3,
], $dosenHdr);
check($createBadge['status'] === 201, '[No.32] Dosen membuat badge khusus mata kuliah (201)', $failures, $assertions);
$badgeId = (int) ($createBadge['json']['data']['id'] ?? 0);

$listBadges = req('GET', "{$baseUrl}/courses/{$courseId}/badges", null, $mhs1Hdr);
check($listBadges['status'] === 200 && count($listBadges['json']['data'] ?? []) >= 1, '[No.32] Daftar badge mata kuliah tampil (200)', $failures, $assertions);

$delBadge = req('DELETE', "{$baseUrl}/courses/{$courseId}/badges/{$badgeId}", null, $dosenHdr);
check($delBadge['status'] === 204, '[No.32] Dosen menghapus badge mata kuliah (204)', $failures, $assertions);

echo sprintf("\n[TOTAL] %d assertions, %d failures.\n", $assertions, count($failures));
exit($failures === [] ? 0 : 1);
