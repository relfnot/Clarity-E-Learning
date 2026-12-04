<?php

declare(strict_types=1);

$rootPath = dirname(__DIR__);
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

// 1. Kumpulkan seluruh rute dari public/api/index.php
$indexSrc = (string) file_get_contents($rootPath . '/public/api/index.php');
preg_match_all('/\$router->(get|post|put|patch|delete)\(\'([^\']+)\'/', $indexSrc, $routeMatches, PREG_SET_ORDER);
$registeredOps = [];
foreach ($routeMatches as $m) {
    $registeredOps[] = strtoupper($m[1]) . ' ' . $m[2];
}
assertTrue(count($registeredOps) >= 84, 'Terdaftar minimal 84 operasi pada public/api/index.php (ditemukan: ' . count($registeredOps) . ')', $failures, $assertions);

// 2. Parse operasi & components pada docs/api/openapi.yaml
$openapiPath = $rootPath . '/docs/api/openapi.yaml';
$openapiSrc = (string) file_get_contents($openapiPath);
$lines = preg_split("/\r\n|\n|\r/", $openapiSrc) ?: [];

assertTrue(strpos($openapiSrc, 'openapi: 3.0.3') !== false, 'openapi.yaml memakai versi OpenAPI 3.0.3', $failures, $assertions);
assertTrue(strpos($openapiSrc, 'version: 1.1.0') !== false, 'openapi.yaml sudah diperbarui ke versi 1.1.0', $failures, $assertions);
assertTrue(strpos($openapiSrc, "\t") === false, 'openapi.yaml bebas dari karakter tab', $failures, $assertions);

$yamlOps = [];
$definedComponents = [
    'securitySchemes' => [],
    'parameters' => [],
    'responses' => [],
    'schemas' => [],
];
$inComponents = false;
$currentComponentGroup = null;
$currentPath = null;

foreach ($lines as $line) {
    if (preg_match('/^components:\s*$/', $line) === 1) {
        $inComponents = true;
        $currentPath = null;
        continue;
    }

    if (!$inComponents) {
        if (preg_match('/^  (\/[a-zA-Z0-9_\-\{\}\/]+):\s*$/', $line, $m) === 1) {
            $currentPath = $m[1];
        } elseif ($currentPath !== null && preg_match('/^    (get|post|put|patch|delete):\s*$/', $line, $m) === 1) {
            $yamlOps[strtoupper($m[1]) . ' ' . $currentPath] = true;
        }
    } else {
        if (preg_match('/^  (securitySchemes|parameters|responses|schemas):\s*$/', $line, $m) === 1) {
            $currentComponentGroup = $m[1];
        } elseif ($currentComponentGroup !== null && preg_match('/^    ([A-Za-z0-9_]+):\s*$/', $line, $m) === 1) {
            $definedComponents[$currentComponentGroup][$m[1]] = true;
        }
    }
}

$missingOps = [];
foreach ($registeredOps as $op) {
    if (!isset($yamlOps[$op])) {
        $missingOps[] = $op;
    }
}
assertTrue(
    $missingOps === [],
    'Seluruh operasi di public/api/index.php terdokumentasi di openapi.yaml' . ($missingOps !== [] ? ' (hilang: ' . implode(', ', $missingOps) . ')' : ''),
    $failures,
    $assertions
);

// 3. Validasi seluruh $ref internal di openapi.yaml
preg_match_all('/#\/components\/([a-zA-Z0-9_]+)\/([a-zA-Z0-9_]+)/', $openapiSrc, $refMatches, PREG_SET_ORDER);
$brokenRefs = [];
foreach ($refMatches as $rm) {
    $group = $rm[1];
    $name = $rm[2];
    if (!isset($definedComponents[$group][$name])) {
        $brokenRefs[] = "#/components/{$group}/{$name}";
    }
}
assertTrue(
    $brokenRefs === [],
    'Seluruh $ref internal di openapi.yaml valid' . ($brokenRefs !== [] ? ' (rusak: ' . implode(', ', array_unique($brokenRefs)) . ')' : ''),
    $failures,
    $assertions
);

// 4. Validasi kelengkapan dokumen Timeline No. 38
$requiredDocs = [
    'README.md',
    'docs/api/index.html',
    'docs/api/openapi.yaml',
    'docs/api/README.md',
    'docs/panduan-pengguna-mahasiswa.md',
    'docs/panduan-pengguna-dosen.md',
    'docs/catatan-arsitektur-dan-deployment.md',
];
foreach ($requiredDocs as $rel) {
    $full = $rootPath . '/' . $rel;
    $ok = is_file($full) && filesize($full) > 1000;
    assertTrue($ok, "Dokumen {$rel} tersedia dan berisi konten lengkap", $failures, $assertions);
}

echo "\nRingkasan Verifikasi Timeline 38: {$assertions} asersi dijalankan, " . count($failures) . " gagal.\n";
exit(count($failures) > 0 ? 1 : 0);
