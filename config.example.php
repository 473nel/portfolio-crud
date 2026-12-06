<?php
/*
 * Copy this file to config.local.php and fill in your own database.
 * config.local.php is git-ignored — never commit it.
 *
 * Local XAMPP needs nothing: leave config.local.php out and the defaults apply.
 * A hosted MySQL (Aiven, PlanetScale, Railway) needs TLS and a CA certificate:
 * download ca.pem from the provider's console into certs/ca.pem.
 */

return [
    'db' => [
        'host'       => 'mysql-xxxxxxxx-xxxxxxxx.a.aivencloud.com',
        'port'       => 12609,
        'name'       => 'defaultdb',
        'user'       => 'avnadmin',
        'pass'       => 'PASTE_THE_PASSWORD_HERE',
        'ssl_ca'     => __DIR__ . '/certs/ca.pem',
        'ssl_verify' => true,
    ],
];
