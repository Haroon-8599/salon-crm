<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

class App
{
    public static function boot(): void
    {
        Env::load(BASE_PATH . '/.env');

        $config = require BASE_PATH . '/config/app.php';
        date_default_timezone_set($config['timezone'] ?: 'Asia/Kolkata');

        if ($config['debug']) {
            ini_set('display_errors', '1');
            error_reporting(E_ALL);
        } else {
            ini_set('display_errors', '0');
            error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
        }

        // Enforce HTTPS in production when enabled
        if ($config['security']['force_https']) {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['SERVER_PORT'] ?? null) == 443)
                || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
            if (!$isHttps && PHP_SAPI !== 'cli') {
                $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
                $uri = $_SERVER['REQUEST_URI'] ?? '/';
                Response::redirect('https://' . $host . $uri, 301);
            }
        }

        Session::start($config['session']);
    }

    public static function handleException(Throwable $e, Request $request): void
    {
        self::logError($e);

        $debug = filter_var(env('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN);
        if ($request->wantsJson()) {
            Response::json([
                'success' => false,
                'message' => $debug ? $e->getMessage() : 'An unexpected server error occurred. Please try again.',
            ], 500);
            return;
        }

        Response::html(View::renderStandalone('errors/500', [
            'title'   => 'Server Error',
            'message' => $debug ? $e->getMessage() : 'Something went wrong while processing your request.',
        ]), 500);
    }

    public static function logError(Throwable $e): void
    {
        $logDir = BASE_PATH . '/storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $line = sprintf(
            "[%s] %s: %s in %s:%d\n",
            date('Y-m-d H:i:s'),
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        );
        @file_put_contents($logDir . '/app.log', $line, FILE_APPEND | LOCK_EX);
    }
}
