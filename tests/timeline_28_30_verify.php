<?php

declare(strict_types=1);

/**
 * Verifikasi Timeline No. 28 (Grafik Nilai & Progress Dashboard),
 * No. 29 (Reminder Tugas & bin/reminders.php), dan No. 30 (Gamifikasi XP, Level, Badge).
 */

use App\Core\Database;
use App\Core\DateTimeHelper;
use App\Core\Env;
use App\Services\ReminderService;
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

// =========================================================================
// [A] Unit Test Level & Urgency
// =========================================================================
echo "=== [A] Unit Test Gamifikasi & Urgency ===\n";
$lvl1 = XpService::resolveLevel(0);
$lvl2 = XpService::resolveLevel(120);
$lvl6 = XpService::resolveLevel(1800);
check($lvl1['level'] === 1 && $lvl1['title'] === 'Pemula' && $lvl1['xp_to_next_level'] === 100, 'Level 1 Pemula pada 0 XP tepat', $failures, $assertions);
check($lvl2['level'] === 2 && $lvl2['title'] === 'Penjelajah', 'Level 2 Penjelajah pada 120 XP tepat', $failures, $assertions);
check($lvl6['level'] === 6 && $lvl6['level_progress_percent'] === 100, 'Level maksimum 6 tercapai pada 1800 XP', $failures, $assertions);

$now = DateTimeHelper::now();
check(DateTimeHelper::computeUrgency($now->modify('+2 hours')->format('Y-m-d H:i:s')) === 'j3', 'Urgency j3 untuk deadline <= 3 jam', $failures, $assertions);
check(DateTimeHelper::computeUrgency($now->modify('+12 hours')->format('Y-m-d H:i:s')) === 'h1', 'Urgency h1 untuk deadline <= 24 jam', $failures, $assertions);
check(DateTimeHelper::computeUrgency($now->modify('+48 hours')->format('Y-m-d H:i:s')) === 'h3', 'Urgency h3 untuk deadline <= 3 hari', $failures, $assertions);
check(DateTimeHelper::computeUrgency($now->modify('+5 days')->format('Y-m-d H:i:s')) === 'normal', 'Urgency normal untuk deadline > 3 hari', $failures, $assertions);

// =========================================================================
// [B] Server Sementara + Integration Test API & Halaman
// =========================================================================
$descriptors = [
    0 => ['pipe', 'r'],
    1 => ['pipe', 'w'],
    2 => ['pipe', 'w'],
];
$proc = proc_open('php -S 127.0.0.1:8087 -t public public/router.php', $descriptors, $pipes, $rootPath);
if (!is_resource($proc)) {
    fwrite(STDERR, "Gagal memulai server PHP sementara di 127.0.0.1:8087\n");
    exit(1);
}

$base = 'http://127.0.0.1:8087';
$api = $base . '/api/v1';

try {
    $ready = false;
    for ($i = 0; $i < 30; $i++) {
        usleep(150000);
        $h = req('GET', "{$api}/health");
        if ($h['status'] === 200) {
            $ready = true;
            break;
        }
    }
    check($ready, 'Server PHP sementara merespons /api/v1/health', $failures, $assertions);

    $mhs = req('POST', "{$api}/auth/login", ['identifier' => '24.N1.0026', 'password' => 'rahasia123']);
    $mhsToken = (string) ($mhs['json']['data']['token'] ?? '');
    $mhsId = (int) ($mhs['json']['data']['user']['id'] ?? 0);
    $mhsHdr = ['Authorization: Bearer ' . $mhsToken];
    check($mhs['status'] === 200 && $mhsToken !== '', 'Login mahasiswa berhasil', $failures, $assertions);

    $dosen = req('POST', "{$api}/auth/login", ['identifier' => '5811995177', 'password' => 'rahasia123']);
    $dosenToken = (string) ($dosen['json']['data']['token'] ?? '');
    $dosenHdr = ['Authorization: Bearer ' . $dosenToken];
    check($dosen['status'] === 200 && $dosenToken !== '', 'Login dosen berhasil', $failures, $assertions);

    // --- NO. 28: DASHBOARD GRAFIK NILAI & PROGRESS ---
    $t0 = microtime(true);
    $dash = req('GET', "{$api}/dashboard/student", null, $mhsHdr);
    $elapsedMs = round((microtime(true) - $t0) * 1000, 1);
    $dData = $dash['json']['data'] ?? [];
    check($dash['status'] === 200 && $elapsedMs < 1000, "[No.28] GET /dashboard/student 200 & < 1 detik ({$elapsedMs} ms)", $failures, $assertions);
    check(isset($dData['grade_chart']) && is_array($dData['grade_chart']), '[No.28] Payload memuat array grade_chart', $failures, $assertions);
    check(isset($dData['courses'][0]['progress_breakdown']), '[No.28] Setiap mata kuliah memuat progress_breakdown', $failures, $assertions);
    check(($dData['gamification']['status'] ?? '') === 'active', '[No.28] Blok gamification di dashboard sudah aktif', $failures, $assertions);

    // --- NO. 29: WIDGET TUGAS MINGGU INI & REMINDER IDEMPOTENT ---
    $upcoming = req('GET', "{$api}/me/upcoming-tasks?days=7", null, $mhsHdr);
    check($upcoming['status'] === 200 && isset($upcoming['json']['meta']['by_urgency']), '[No.29] GET /me/upcoming-tasks?days=7 mengembalikan 200 + by_urgency', $failures, $assertions);

    $upcomingBlocked = req('GET', "{$api}/me/upcoming-tasks?days=7", null, $dosenHdr);
    check($upcomingBlocked['status'] === 403, '[No.29] Dosen ditolak mengakses /me/upcoming-tasks (403)', $failures, $assertions);

    // Uji idempotensi bin/reminders.php dengan tugas dummy bertenggat H-1 jam
    $pdo = Database::getConnection();
    $courseId = (int) ($dData['courses'][0]['id'] ?? 1);
    $testDeadline = DateTimeHelper::now()->modify('+90 minutes')->format('Y-m-d H:i:s');
    $stmtInsAsg = $pdo->prepare(
        'INSERT INTO assignments (course_id, title, description, deadline, accept_file, accept_link, weight, max_score)
         VALUES (:cid, :title, :descr, :dl, 1, 1, 10, 100)'
    );
    $stmtInsAsg->execute([
        'cid' => $courseId,
        'title' => '[TEST-29] Tugas Reminder Uji Otomatis',
        'descr' => 'Tugas sementara untuk menguji idempotensi reminder H-3 jam.',
        'dl' => $testDeadline,
    ]);
    $tempAsgId = (int) $pdo->lastInsertId();

    $remSvc = new ReminderService();
    $run1 = $remSvc->dispatchDueReminders();
    $run2 = $remSvc->dispatchDueReminders();
    check($run1['sent'] >= 1, '[No.29] Eksekusi pertama dispatchDueReminders mengirim pengingat j3', $failures, $assertions);
    check($run2['sent'] === 0, '[No.29] Eksekusi kedua dispatchDueReminders idempotent (0 duplikat)', $failures, $assertions);

    // Cleanup tugas sementara (CASCADE menghapus reminder_log terkait)
    $pdo->prepare('DELETE FROM assignments WHERE id = :id')->execute(['id' => $tempAsgId]);

    // --- NO. 30: GAMIFIKASI XP IDEMPOTENT, BADGE & PROFILE ---
    $xpSvc = new XpService();
    $testRefId = 990000 + random_int(1, 9999);
    $beforeXp = $xpSvc->getSummary($mhsId)['xp_total'];
    $firstAward = $xpSvc->award($mhsId, $courseId, 'assignment_submit', $testRefId, 10, 'Test XP terlambat tanpa penalti');
    $dupAward = $xpSvc->award($mhsId, $courseId, 'assignment_submit', $testRefId, 10, 'Test XP duplikat');
    $afterXp = $xpSvc->getSummary($mhsId)['xp_total'];

    check($firstAward === true && $dupAward === false && $afterXp === $beforeXp + 10, '[No.30] Pemberian XP idempotent & tugas terlambat tetap memberi XP dasar', $failures, $assertions);

    // Cleanup xp_event test
    $pdo->prepare('DELETE FROM xp_events WHERE user_id = :uid AND source = :src AND ref_id = :rid')
        ->execute(['uid' => $mhsId, 'src' => 'assignment_submit', 'rid' => $testRefId]);

    $gamRes = req('GET', "{$api}/me/gamification", null, $mhsHdr);
    $gamData = $gamRes['json']['data'] ?? [];
    check($gamRes['status'] === 200 && isset($gamData['summary'], $gamData['badges'], $gamData['levels_roadmap']), '[No.30] GET /me/gamification mengembalikan profil XP & badge (200)', $failures, $assertions);

    // Cek halaman produksi
    $pDash = req('GET', "{$base}/dashboard.php");
    $pProf = req('GET', "{$base}/profile.php");
    $pProfWrap = req('GET', "{$base}/pages/profile.php");
    check($pDash['status'] === 200 && str_contains($pDash['raw'], 'dash-xp-strip'), '[No.28/30] Halaman dashboard.php merespons 200 dengan strip XP', $failures, $assertions);
    check($pProf['status'] === 200 && $pProfWrap['status'] === 200, '[No.30] Halaman profile.php & pages/profile.php merespons HTTP 200', $failures, $assertions);
} finally {
    foreach ($pipes as $pipe) {
        if (is_resource($pipe)) {
            fclose($pipe);
        }
    }
    proc_terminate($proc);
    proc_close($proc);
}

echo sprintf("\nTotal assertions: %d, Gagal: %d\n", $assertions, count($failures));
exit($failures === [] ? 0 : 1);
