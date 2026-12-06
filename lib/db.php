<?php
declare(strict_types=1);

/**
 * One shared PDO connection per request.
 * Supports a plain local server or a TLS-only hosted database (Aiven and similar).
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = require __DIR__ . '/../config.php';
    $c = $config['db'];

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $c['host'],
        $c['port'],
        $c['name'],
        $c['charset']
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_TIMEOUT            => 8,
    ];

    $ca = trim((string) ($c['ssl_ca'] ?? ''));
    if ($ca !== '' && is_file($ca)) {
        $options[PDO::MYSQL_ATTR_SSL_CA] = $ca;
        if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = (bool) ($c['ssl_verify'] ?? true);
        }
    }

    try {
        $pdo = new PDO($dsn, $c['user'], $c['pass'], $options);
    } catch (PDOException $e) {
        $hint = $c['ssl_ca'] === ''
            ? 'Start MySQL in the XAMPP control panel and run install.php, or point config.local.php at the hosted database (with its CA certificate).'
            : 'The hosted database rejected the connection. Check the host, port, user, password and that the CA certificate path in config.local.php is correct.';

        throw new RuntimeException(
            'Cannot connect to MySQL at ' . $c['host'] . ':' . $c['port']
            . ' (database "' . $c['name'] . '"). ' . $hint,
            0,
            $e
        );
    }

    return $pdo;
}
