<?php

declare(strict_types=1);

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header("Content-Security-Policy: frame-ancestors 'self'; base-uri 'self'; object-src 'none'; worker-src 'self'; manifest-src 'self'");
}

$basePrefix = $basePrefix ?? '.';
$assetPrefix = $basePrefix === '..' ? '../' : '';
?>
<!DOCTYPE html>
<html lang="id" class="overflow-x-clip">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#be1a1a">
  <meta name="description" content="Halaman informasi koneksi terputus Clarity E-Learning.">
  <title>Sedang Offline | Clarity E-Learning</title>
  <link rel="icon" type="image/svg+xml" href="<?= $assetPrefix ?>assets/img/logo.svg">
  <link rel="manifest" href="<?= $assetPrefix ?>manifest.json">
  <script>
    (function () {
      var root = document.documentElement;
      try {
        if (localStorage.getItem('clarity_theme') === 'dark') {
          root.setAttribute('data-theme', 'dark');
          root.style.backgroundColor = '#141113';
          root.style.colorScheme = 'dark';
        }
        if (localStorage.getItem('clarity_data_saver') === '1') {
          root.setAttribute('data-saver', 'true');
        }
      } catch (e) {}
    })();
  </script>
  <link rel="stylesheet" href="<?= $assetPrefix ?>assets/css/tokens.css?v=18">
  <link rel="stylesheet" href="<?= $assetPrefix ?>assets/css/base.css?v=18">
  <link rel="stylesheet" href="<?= $assetPrefix ?>assets/css/components.css?v=18">
  <style>
    .offline-wrap {
      min-height: 100vh;
      min-height: 100dvh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 1.5rem;
      background-color: var(--color-paper);
      color: var(--color-ink);
    }
    .offline-card {
      width: 100%;
      max-width: 32rem;
      padding: 2.25rem;
      text-align: center;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 1rem;
    }
    .offline-actions {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: center;
      gap: 0.75rem;
      padding-top: 0.5rem;
    }
    .offline-desc {
      font-size: 0.9375rem;
      color: var(--color-muted);
      margin: 0;
      max-width: 26rem;
    }
  </style>
</head>
<body class="overflow-x-clip">
  <main class="offline-wrap">
    <section class="clarity-card offline-card" aria-labelledby="offline-title">
      <img src="<?= $assetPrefix ?>assets/img/logo.svg" alt="Logo Clarity E-Learning" width="56" height="56">
      <span class="clarity-tag clarity-tag-warning">Koneksi terputus</span>
      <h1 id="offline-title" style="font-size:1.375rem;margin:0;">Anda Sedang Luar Jaringan (Offline)</h1>
      <p class="offline-desc">
        Perangkat Anda tidak terhubung ke internet saat ini. Data perkuliahan, tugas, quiz, dan presensi terbaru memerlukan koneksi jaringan agar dapat dimuat dengan aman.
      </p>
      <div class="offline-actions">
        <button type="button" class="clarity-btn clarity-btn-primary" id="btn-retry-online">Coba Muat Ulang</button>
        <a class="clarity-btn clarity-btn-outline" href="<?= $assetPrefix ?>login.php">Halaman Login</a>
      </div>
    </section>
  </main>
  <script>
    (function () {
      var btn = document.getElementById('btn-retry-online');
      if (btn) {
        btn.addEventListener('click', function () {
          window.location.reload();
        });
      }
    })();
  </script>
</body>
</html>
