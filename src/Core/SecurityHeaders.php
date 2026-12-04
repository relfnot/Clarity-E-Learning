<?php

declare(strict_types=1);

namespace App\Core;

final class SecurityHeaders
{
    public static function applyApiHeaders(): void
    {
        if (headers_sent()) {
            return;
        }

        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
        header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
    }

    public static function applyHtmlHeaders(): void
    {
        if (headers_sent()) {
            return;
        }

        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
        header("Content-Security-Policy: frame-ancestors 'self'; base-uri 'self'; object-src 'none'; worker-src 'self'; manifest-src 'self'");
    }

    public static function resolveCorsOrigin(): string
    {
        $configured = trim((string) Env::get('CORS_ALLOWED_ORIGIN', ''));
        $env = strtolower(trim((string) Env::get('APP_ENV', 'local')));

        if ($env === 'production') {
            if ($configured !== '' && $configured !== '*') {
                return $configured;
            }
            $appUrl = trim((string) Env::get('APP_URL', ''));
            $parts = parse_url($appUrl);
            if (is_array($parts) && isset($parts['scheme'], $parts['host'])) {
                $port = isset($parts['port']) ? ':' . $parts['port'] : '';
                return $parts['scheme'] . '://' . $parts['host'] . $port;
            }
            return 'null';
        }

        return $configured !== '' ? $configured : '*';
    }
}
