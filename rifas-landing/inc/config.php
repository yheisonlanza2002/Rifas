<?php
/**
 * Configuración común de la landing hub.
 * Sesión, BD PDO, constantes, helpers.
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ------------------------------------------------------------
// Constantes
// ------------------------------------------------------------
define('LANDING_DB_HOST', getenv('LANDING_DB_HOST') ?: 'localhost');
define('LANDING_DB_NAME', getenv('LANDING_DB_NAME') ?: 'landing_db');
define('LANDING_DB_USER', getenv('LANDING_DB_USER') ?: 'root');
define('LANDING_DB_PASS', getenv('LANDING_DB_PASS') ?: '');
define('LANDING_DB_PORT', (int) (getenv('LANDING_DB_PORT') ?: 3306));

define('APP_ROOT', dirname(__DIR__));

// ------------------------------------------------------------
// PDO
// ------------------------------------------------------------
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        LANDING_DB_HOST,
        LANDING_DB_PORT,
        LANDING_DB_NAME
    );

    try {
        $pdo = new PDO($dsn, LANDING_DB_USER, LANDING_DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        exit('Error de conexión a la base de datos del hub.');
    }

    return $pdo;
}

// ------------------------------------------------------------
// Settings (datos bancarios, etc.)
// ------------------------------------------------------------
function settings_map(): array
{
    static $map = null;
    if ($map !== null) {
        return $map;
    }

    $map = [];
    foreach (db()->query('SELECT `key`, `value` FROM settings') as $row) {
        $map[$row['key']] = $row['value'];
    }

    return $map;
}

function setting(string $key, string $default = ''): string
{
    $map = settings_map();

    return $map[$key] ?? $default;
}

// ------------------------------------------------------------
// Helpers
// ------------------------------------------------------------
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(float $amount, string $currency = 'COP'): string
{
    $formatted = number_format($amount, 0, ',', '.');

    return $currency === 'COP' ? '$' . $formatted . ' COP' : $formatted . ' ' . $currency;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $sent = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

    return is_string($sent) && $sent !== '' && hash_equals(csrf_token(), $sent);
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function order_status_label(string $status): string
{
    return match ($status) {
        'AWAITING_PAYMENT' => 'Esperando pago',
        'PAYMENT_REPORTED' => 'Pago reportado',
        'ACTIVE'           => 'Activa',
        'REJECTED'         => 'Rechazada',
        'CANCELLED'        => 'Cancelada',
        default            => $status,
    };
}

function order_status_class(string $status): string
{
    return match ($status) {
        'AWAITING_PAYMENT' => 'state-AWAITING_PAYMENT',
        'PAYMENT_REPORTED' => 'state-PAYMENT_REPORTED',
        'ACTIVE'           => 'state-ACTIVE',
        'REJECTED'         => 'state-CANCELLED',
        'CANCELLED'        => 'state-CANCELLED',
        default            => 'state-EXPIRED',
    };
}
