<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function csrf_verify(): void
{
    $sent = $_POST['csrf'] ?? '';

    if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        // 403 rather than 419: Apache rewrites unregistered status codes to 500.
        http_response_code(403);
        exit('Invalid or expired form token. Reload the page and submit again.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $flashes;
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

/** Trimmed POST value, hard-capped so an oversized body cannot reach the database. */
function post_string(string $key, int $max = 1000): string
{
    $value = $_POST[$key] ?? '';

    if (!is_string($value)) {
        return '';
    }

    return mb_substr(trim($value), 0, $max);
}

function is_valid_email(string $email): bool
{
    return $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/** Only http(s) links are stored, so a record can never inject javascript: into href. */
function normalise_url(string $url): string
{
    if ($url === '') {
        return '';
    }

    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

    if ($scheme === '') {
        $url = 'https://' . $url;
    } elseif ($scheme !== 'http' && $scheme !== 'https') {
        return '';
    }

    return filter_var($url, FILTER_VALIDATE_URL) !== false ? $url : '';
}

function render_header(string $title, string $active = ''): void
{
    $nav = [
        'index.php'    => 'Projects',
        'messages.php' => 'Messages',
        'contact.php'  => 'Public form',
    ];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> &middot; <?= e('Portfolio Manager') ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="index.php">Portfolio Manager</a>
    <nav>
        <?php foreach ($nav as $href => $label): ?>
            <a href="<?= e($href) ?>"<?= $active === $href ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
</header>
<main>
    <?php foreach (take_flashes() as $flash): ?>
        <p class="flash flash--<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></p>
    <?php endforeach; ?>
    <?php
}

function render_footer(): void
{
    ?>
</main>
<footer class="footer">
    <p>PHP <?= e(PHP_VERSION) ?> &middot; MySQL &middot; built for the Full stack CRUD assignment</p>
</footer>
</body>
</html>
    <?php
}

function render_error(Throwable $error): void
{
    if (!headers_sent()) {
        http_response_code(500);
    }
    render_header('Database error');
    echo '<h1>Database error</h1>';
    echo '<p class="flash flash--error">' . e($error->getMessage()) . '</p>';
    echo '<p>This page is safe to retry once MySQL is running.</p>';
    render_footer();
    exit;
}
