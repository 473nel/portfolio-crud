<?php
declare(strict_types=1);

$config = [
    'db' => [
        'host'       => getenv('CRUD_DB_HOST') ?: '127.0.0.1',
        'port'       => (int) (getenv('CRUD_DB_PORT') ?: 3306),
        'name'       => getenv('CRUD_DB_NAME') ?: 'portfolio_crud',
        'user'       => getenv('CRUD_DB_USER') ?: 'root',
        'pass'       => getenv('CRUD_DB_PASS') ?: '',
        'charset'    => 'utf8mb4',
        // Path to a CA certificate (Aiven, PlanetScale, etc.). Empty means no TLS.
        'ssl_ca'     => getenv('CRUD_DB_SSL_CA') ?: '',
        'ssl_verify' => filter_var(getenv('CRUD_DB_SSL_VERIFY') ?: 'true', FILTER_VALIDATE_BOOL),
    ],
    'app' => [
        'name'     => 'Portfolio Manager',
        'per_page' => 10,
    ],
];

/*
 * Machine-local overrides live in config.local.php, which is git-ignored.
 * That keeps hosted-database credentials out of the public repository.
 */
$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $override = require $local;
    if (is_array($override)) {
        $config = array_replace_recursive($config, $override);
    }
}

return $config;
