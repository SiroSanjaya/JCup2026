<?php
declare(strict_types=1);

/**
 * Database configuration.
 *
 * Production values must be provided by the hosting environment.
 * For local development, copy .env.example to .env.
 */

$localEnvFile = __DIR__ . '/.env';
if (is_file($localEnvFile)) {
    $localValues = parse_ini_file($localEnvFile, false, INI_SCANNER_RAW);
    if (is_array($localValues)) {
        foreach ($localValues as $key => $value) {
            if (getenv((string) $key) === false && is_scalar($value)) {
                putenv($key . '=' . (string) $value);
            }
        }
    }
}

$readEnv = static function (string $primary, ?string $fallback = null): ?string {
    $value = getenv($primary);
    if ($value !== false && $value !== '') {
        return (string) $value;
    }
    return $fallback;
};

define('DB_HOST', $readEnv('DB_HOST', $readEnv('MYSQLHOST', '127.0.0.1')));
define('DB_PORT', $readEnv('DB_PORT', $readEnv('MYSQLPORT', '3306')));
define('DB_USER', $readEnv('DB_USER', $readEnv('MYSQLUSER', 'root')));
define('DB_PASS', $readEnv('DB_PASS', $readEnv('MYSQLPASSWORD', '')));
define('DB_NAME', $readEnv('DB_NAME', $readEnv('MYSQLDATABASE', 'jst_tournament')));

function getDB(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        try {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                DB_HOST,
                DB_PORT,
                DB_NAME
            );

            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $exception) {
            error_log('Database connection failed: ' . $exception->getMessage());
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Database connection failed. Check server configuration.']);
            exit;
        }
    }

    return $pdo;
}
