<?php

// Set timezone to Asia/Jakarta (WIB)
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/vendor/autoload.php';

use Dotenv\Dotenv;
use Medoo\Medoo;

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load .env
if (file_exists(__DIR__ . '/.env')) {
    $dotenv = Dotenv::createImmutable(__DIR__);
    $dotenv->load();
}

/**
 * Get Medoo database connection.
 */
if (!function_exists('db')) {
    function db(): Medoo
    {
        static $db = null;
        if ($db === null) {
            $db = new Medoo([
                'type' => 'mysql',
                'host' => $_ENV['DB_HOST'] ?? '127.0.0.1',
                'database' => $_ENV['DB_DATABASE'] ?? 'linku',
                'username' => $_ENV['DB_USERNAME'] ?? 'root',
                'password' => $_ENV['DB_PASSWORD'] ?? '',
                'charset' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
                'port' => $_ENV['DB_PORT'] ?? 3306,
                'option' => [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
                ],
                'command' => [
                    "SET time_zone = '+07:00'"
                ]
            ]);
        }
        return $db;
    }
}

/**
 * Helper to get current timestamp.
 */
if (!function_exists('now')) {
    function now(): string
    {
        return date('Y-m-d H:i:s');
    }
}

/**
 * Custom Logger.
 */
if (!function_exists('log_message')) {
    function log_message(string $level, string $message, array $context = [])
    {
        $logDir = __DIR__ . '/storage/logs';
        if (!file_exists($logDir)) {
            mkdir($logDir, 0755, true);
        }
        $logFile = $logDir . '/app.log';
        $timestamp = date('Y-m-d H:i:s');
        $contextStr = !empty($context) ? ' ' . json_encode($context) : '';
        file_put_contents($logFile, "[$timestamp] [$level] $message$contextStr\n", FILE_APPEND);
    }
}

/**
 * Check if user is authenticated.
 */
if (!function_exists('auth_check')) {
    function auth_check(): bool
    {
        return auth_user() !== null;
    }
}

/**
 * Get authenticated user ID.
 */
if (!function_exists('auth_id')) {
    function auth_id(): ?int
    {
        return $_SESSION['user_id'] ?? null;
    }
}

/**
 * Get authenticated user details.
 */
if (!function_exists('auth_user')) {
    function auth_user(): ?array
    {
        static $user = null;
        if ($user === null && isset($_SESSION['user_id'])) {
            $user = db()->get('users', '*', ['id' => $_SESSION['user_id']]);
            if (!$user) {
                auth_logout();
            }
        }
        return $user;
    }
}

/**
 * Log in a user.
 */
if (!function_exists('auth_login')) {
    function auth_login(array $user)
    {
        $_SESSION['user_id'] = $user['id'];
        db()->update('users', ['last_login_at' => now()], ['id' => $user['id']]);
    }
}

/**
 * Log out user.
 */
if (!function_exists('auth_logout')) {
    function auth_logout()
    {
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}

/**
 * Get old input value.
 */
if (!function_exists('old')) {
    function old(string $key, string $default = ''): string
    {
        $val = $_SESSION['old_input'][$key] ?? $default;
        return htmlspecialchars($val, ENT_QUOTES, 'UTF-8');
    }
}

/**
 * Get flashed error message.
 */
if (!function_exists('errors')) {
    function errors(string $key = null)
    {
        if ($key === null) {
            return $_SESSION['errors'] ?? [];
        }
        return $_SESSION['errors'][$key] ?? null;
    }
}

/**
 * Get flashed success message.
 */
if (!function_exists('flash_success')) {
    function flash_success(): ?string
    {
        $msg = $_SESSION['success'] ?? null;
        unset($_SESSION['success']);
        return $msg;
    }
}

/**
 * Get flashed general error message.
 */
if (!function_exists('flash_error')) {
    function flash_error(): ?string
    {
        $msg = $_SESSION['error'] ?? null;
        unset($_SESSION['error']);
        return $msg;
    }
}

/**
 * Clear request-level flash inputs.
 */
if (!function_exists('clear_flash')) {
    function clear_flash()
    {
        unset($_SESSION['errors']);
        unset($_SESSION['old_input']);
    }
}

/**
 * Audit Logger Helper.
 */
if (!function_exists('audit_log')) {
    function audit_log(string $activity, string $description)
    {
        db()->insert('audit_logs', [
            'user_id' => auth_id(),
            'activity' => $activity,
            'description' => $description,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    }
}
