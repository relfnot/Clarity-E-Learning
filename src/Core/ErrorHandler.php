<?php

declare(strict_types=1);

namespace App\Core;

use ErrorException;
use Throwable;

final class ErrorHandler
{
    public static function register(): void
    {
        error_reporting(E_ALL);
        $isDebug = Env::bool('APP_DEBUG', false);
        ini_set('display_errors', $isDebug ? '1' : '0');
        ini_set('log_errors', '1');

        set_error_handler(static function (
            int $severity,
            string $message,
            string $file,
            int $line
        ): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }

            throw new ErrorException($message, 0, $severity, $file, $line);
        });

        set_exception_handler(static function (Throwable $e): void {
            self::handleException($e);
        });

        register_shutdown_function(static function (): void {
            $err = error_get_last();
            if ($err === null) {
                return;
            }
            $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR];
            if (!in_array((int) $err['type'], $fatalTypes, true)) {
                return;
            }
            self::logMessage(sprintf(
                'Fatal Error (%d): %s in %s:%d',
                (int) $err['type'],
                (string) $err['message'],
                (string) $err['file'],
                (int) $err['line']
            ));
            if (!headers_sent()) {
                Response::error('SERVER_ERROR', 'Terjadi kesalahan internal pada server.', 500);
            }
        });
    }

    public static function handleException(Throwable $e): never
    {
        if ($e instanceof HttpException) {
            Response::error(
                $e->getErrorCode(),
                $e->getMessage(),
                $e->getStatusCode(),
                $e->getDetails(),
                $e->getHeaders()
            );
        }

        self::logThrowable($e);

        $details = [];
        if (Env::bool('APP_DEBUG', false)) {
            $details = [
                'exception' => $e::class,
                'detail' => $e->getMessage(),
            ];
        }

        Response::error(
            'SERVER_ERROR',
            'Terjadi kesalahan internal pada server.',
            500,
            $details
        );
    }

    private static function logThrowable(Throwable $e): void
    {
        self::logMessage(sprintf(
            '%s: %s in %s:%d',
            $e::class,
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        ));
    }

    private static function logMessage(string $message): void
    {
        $logDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0775, true);
        }

        $line = sprintf("[%s] %s\n", date('c'), $message);
        @file_put_contents($logDir . DIRECTORY_SEPARATOR . 'app.log', $line, FILE_APPEND);
    }
}
