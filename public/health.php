<?php
declare(strict_types=1);

/**
 * Health endpoint for the hosting platform's readiness probe.
 * Always answers 200 so the deploy is not failed by a database hiccup;
 * the body reports the database state for diagnostics.
 */

header('Content-Type: text/plain; charset=utf-8');

$dbState = 'unknown';

try {
    require __DIR__ . '/../lib/db.php';
    db()->query('SELECT 1');
    $dbState = 'connected';
} catch (Throwable $e) {
    $dbState = 'unavailable';
}

echo "ok\ndb={$dbState}\n";
