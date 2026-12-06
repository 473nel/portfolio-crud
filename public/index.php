<?php
declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';

$query = '';

if (isset($_GET['q']) && is_string($_GET['q'])) {
    $query = mb_substr(trim($_GET['q']), 0, 80);
}

try {
    $projects = new ProjectRepository(db());
    $messages = new MessageRepository(db());
    $rows     = $projects->all($query);
    $unread   = $messages->unreadCount();
    $total    = $projects->count();
} catch (Throwable $e) {
    render_error($e);
}

render_header('Projects', 'index.php');
?>
<div class="page-head">
    <div>
        <h1>Projects</h1>
        <p class="muted"><?= $total ?> record(s) stored in MySQL<?= $unread > 0 ? ' &middot; ' . $unread . ' unread message(s)' : '' ?>.</p>
    </div>
    <a class="button" href="project_form.php">New project</a>
</div>

<form class="search" method="get" action="index.php">
    <label for="q">Search</label>
    <input id="q" name="q" type="search" value="<?= e($query) ?>" maxlength="80" placeholder="Title or summary">
    <button type="submit">Filter</button>
    <?php if ($query !== ''): ?>
        <a href="index.php">Clear</a>
    <?php endif; ?>
</form>

<?php if ($rows === []): ?>
    <p class="empty"><?= $query === '' ? 'No projects yet. Create the first one.' : 'No project matches "' . e($query) . '".' ?></p>
<?php else: ?>
    <table class="grid">
        <thead>
        <tr>
            <th scope="col">Title</th>
            <th scope="col">Summary</th>
            <th scope="col">Link</th>
            <th scope="col">Updated</th>
            <th scope="col"><span class="sr-only">Actions</span></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td class="strong"><?= e($row['title']) ?></td>
                <td><?= e($row['summary']) ?></td>
                <td>
                    <?php if (!empty($row['url'])): ?>
                        <a href="<?= e($row['url']) ?>" rel="noopener noreferrer" target="_blank">Open</a>
                    <?php else: ?>
                        <span class="muted">&mdash;</span>
                    <?php endif; ?>
                </td>
                <td class="muted"><?= e($row['updated_at']) ?></td>
                <td class="actions">
                    <a href="project_form.php?id=<?= (int) $row['id'] ?>">Edit</a>
                    <a class="danger" href="project_delete.php?id=<?= (int) $row['id'] ?>">Delete</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?php render_footer(); ?>
