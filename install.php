<?php
declare(strict_types=1);

/**
 * Creates the database, the two tables and three starter projects.
 * Safe to run more than once: it only seeds an empty projects table.
 *
 * Browser: http://localhost/portfolio-crud/install.php
 * CLI:     php install.php
 */

require __DIR__ . '/lib/helpers.php';

$config = require __DIR__ . '/config.php';
$c = $config['db'];

$messages = [];
$failed = false;

try {
    $root = new PDO(
        sprintf('mysql:host=%s;port=%d;charset=%s', $c['host'], $c['port'], $c['charset']),
        $c['user'],
        $c['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $root->exec(
        'CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', $c['name'])
        . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
    );
    $root->exec('USE `' . str_replace('`', '', $c['name']) . '`');

    $sql = file_get_contents(__DIR__ . '/db/schema.sql');
    if ($sql === false) {
        throw new RuntimeException('db/schema.sql is missing.');
    }

    // Drop whole-line comments first: a leading comment block must not swallow the
    // first CREATE TABLE when statements are split on ";\n".
    $sql = preg_replace('/^[ \t]*--.*$/m', '', $sql) ?? $sql;

    foreach (preg_split('/;\s*\n/', $sql) as $statement) {
        $statement = trim($statement);
        if ($statement === '') {
            continue;
        }
        $root->exec($statement);
    }
    $messages[] = 'Database "' . $c['name'] . '" and both tables are ready.';

    $count = (int) $root->query('SELECT COUNT(*) FROM projects')->fetchColumn();
    if ($count === 0) {
        $seed = [
            ['Personal Website Redesign', 'Semantic HTML and responsive CSS for a personal site, rebuilt across three breakpoints.', 'https://473nel.github.io/personal-website-redesign/'],
            ['JavaScript Enhancements', 'Theme toggle, live clock, project filter, validated contact form and back-to-top control in one external script.', 'https://473nel.github.io/personal-website-redesign/'],
            ['Portfolio Manager', 'PHP and MySQL full stack CRUD application behind the same site content.', null],
        ];
        $stmt = $root->prepare('INSERT INTO projects (title, summary, url) VALUES (?, ?, ?)');
        foreach ($seed as $row) {
            $stmt->execute($row);
        }
        $messages[] = 'Seeded ' . count($seed) . ' starter projects.';
    } else {
        $messages[] = 'Projects table already has ' . $count . ' row(s); nothing seeded.';
    }
} catch (Throwable $e) {
    $failed = true;
    $messages[] = 'Install failed: ' . $e->getMessage();
}

if (PHP_SAPI === 'cli') {
    foreach ($messages as $line) {
        fwrite($failed ? STDERR : STDOUT, $line . PHP_EOL);
    }
    exit($failed ? 1 : 0);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Install &middot; Portfolio Manager</title>
    <link rel="stylesheet" href="public/assets/style.css">
</head>
<body class="install">
<main>
    <h1>Installer</h1>
    <?php foreach ($messages as $line): ?>
        <p class="flash <?= $failed ? 'flash--error' : 'flash--success' ?>"><?= e($line) ?></p>
    <?php endforeach; ?>
    <?php if (!$failed): ?>
        <p><a href="public/index.php">Open the application</a></p>
    <?php endif; ?>
</main>
</body>
</html>
