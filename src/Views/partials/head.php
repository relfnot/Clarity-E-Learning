<?php

declare(strict_types=1);

/**
 * Shared <head> partial untuk seluruh halaman produksi Clarity E-Learning.
 * Memuat Google Fonts, Basecoat UI CDN, Tailwind CSS CDN, dan Design Tokens Clarity.
 */
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header("Content-Security-Policy: frame-ancestors 'self'; base-uri 'self'; object-src 'none'; worker-src 'self'; manifest-src 'self'");
}
$resolvedTitle = htmlspecialchars($pageTitle ?? 'Clarity E-Learning', ENT_QUOTES, 'UTF-8');
$resolvedDesc = htmlspecialchars($pageDescription ?? 'Portal akademik Clarity E-Learning untuk mengelola perkuliahan, tugas, quiz, presensi, dan nilai mahasiswa.', ENT_QUOTES, 'UTF-8');
$prefix = ($basePrefix ?? '.') === '..' ? '../' : '';
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#be1a1a">
<meta name="description" content="<?= $resolvedDesc ?>">
<script>
  (function () {
    var root = document.documentElement;
    var isDark = false;
    var isDataSaver = false;
    try {
      isDark = localStorage.getItem('clarity_theme') === 'dark';
      isDataSaver = localStorage.getItem('clarity_data_saver') === '1';
    } catch (e) {}
    if (isDataSaver) {
      root.setAttribute('data-saver', 'true');
    }
    if (isDark) {
      root.setAttribute('data-theme', 'dark');
      root.style.backgroundColor = '#141113';
      root.style.colorScheme = 'dark';
    } else {
      root.style.backgroundColor = '#f8f7f9';
      root.style.colorScheme = 'light';
    }
    root.classList.add('clarity-booting');
    var revealed = false;
    window.__clarityReveal = function () {
      if (revealed) return;
      revealed = true;
      requestAnimationFrame(function () {
        requestAnimationFrame(function () {
          root.classList.remove('clarity-booting');
          root.style.removeProperty('background-color');
          root.style.removeProperty('color-scheme');
        });
      });
    };
    document.addEventListener('DOMContentLoaded', function () {
      setTimeout(window.__clarityReveal, 160);
    });
    setTimeout(window.__clarityReveal, 450);
  })();
</script>
<style>html.clarity-booting body{opacity:0}</style>
<title><?= $resolvedTitle ?> | Clarity E-Learning</title>
<link rel="icon" type="image/svg+xml" href="<?= $prefix ?>assets/img/logo.svg">
<link rel="manifest" href="<?= $prefix ?>manifest.json">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/basecoat-css@1.1.0/dist/basecoat.cdn.min.css">
<script src="https://cdn.tailwindcss.com"></script>
<script>
  tailwind.config = {
    darkMode: ['selector', '[data-theme="dark"]'],
    theme: {
      extend: {
        colors: {
          clarity: {
            crimson: '#be1a1a',
            vermilion: '#d0311e',
            gold: '#f7d87f',
            cream: '#f8ebab',
            ivory: '#f6f4ee',
            espresso: '#181311',
            sidebar: '#eef2f6',
            emerald: '#15803d',
            obsidian: '#161110'
          }
        },
        fontFamily: {
          sans: ['"Plus Jakarta Sans"', 'Inter', '-apple-system', 'BlinkMacSystemFont', 'sans-serif'],
          mono: ['"JetBrains Mono"', 'ui-monospace', 'SFMono-Regular', 'monospace']
        }
      }
    }
  };
</script>
<script src="https://cdn.jsdelivr.net/npm/basecoat-css@1.1.0/dist/js/all.min.js" defer></script>
<link rel="stylesheet" href="<?= $prefix ?>assets/css/tokens.css?v=19">
<link rel="stylesheet" href="<?= $prefix ?>assets/css/base.css?v=19">
<link rel="stylesheet" href="<?= $prefix ?>assets/css/components.css?v=19">
