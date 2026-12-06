<?php
declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';

try {
    $repository = new MessageRepository(db());

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();

        $id     = (int) ($_POST['id'] ?? 0);
        $action = (string) ($_POST['action'] ?? '');
        $record = $id > 0 ? $repository->find($id) : null;

        if ($record === null) {
            flash('error', 'That message no longer exists.');
        } elseif ($action === 'read') {
            $repository->markRead($id, true);
            flash('success', 'Message marked as read.');
        } elseif ($action === 'unread') {
            $repository->markRead($id, false);
            flash('success', 'Message marked as unread.');
        } elseif ($action === 'delete') {
            $repository->delete($id);
            flash('success', 'Message deleted.');
        } else {
            flash('error', 'Unknown action.');
        }

        redirect('messages.php');
    }

    $rows   = $repository->all();
    $unread = $repository->unreadCount();
} catch (Throwable $e) {
    render_error($e);
}

render_header('Messages', 'messages.php');
?>
<div class="page-head">
    <div>
        <h1>Messages</h1>
        <p class="muted"><?= count($rows) ?> message(s), <?= $unread ?> unread. Written by the public form.</p>
    </div>
    <a class="button button--ghost" href="contact.php">Open public form</a>
</div>

<?php if ($rows === []): ?>
    <p class="empty">No messages yet. Submit the public form to create one.</p>
<?php else: ?>
    <table class="grid">
        <thead>
        <tr>
            <th scope="col">From</th>
            <th scope="col">Email</th>
            <th scope="col">Message</th>
            <th scope="col">Received</th>
            <th scope="col">Status</th>
            <th scope="col"><span class="sr-only">Actions</span></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr class="<?= (int) $row['is_read'] === 0 ? 'unread' : '' ?>">
                <td class="strong"><?= e($row['name']) ?></td>
                <td><a href="mailto:<?= e($row['email']) ?>"><?= e($row['email']) ?></a></td>
                <td><?= nl2br(e($row['body'])) ?></td>
                <td class="muted"><?= e($row['created_at']) ?></td>
                <td><?= (int) $row['is_read'] === 0 ? 'Unread' : 'Read' ?></td>
                <td class="actions">
                    <form method="post" action="messages.php" class="inline">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                        <button type="submit" name="action" value="<?= (int) $row['is_read'] === 0 ? 'read' : 'unread' ?>">
                            <?= (int) $row['is_read'] === 0 ? 'Mark read' : 'Mark unread' ?>
                        </button>
                    </form>
                    <form method="post" action="messages.php" class="inline"
                          onsubmit="return confirm('Delete this message permanently?');">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                        <button class="link-danger" type="submit" name="action" value="delete">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?php render_footer(); ?>
