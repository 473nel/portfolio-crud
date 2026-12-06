<?php
declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';

$errors = [];
$values = ['name' => '', 'email' => '', 'body' => ''];
$sent   = isset($_GET['sent']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $values = [
        'name'  => post_string('name', 80),
        'email' => post_string('email', 120),
        'body'  => post_string('body', 1000),
    ];

    try {
        $repository = new MessageRepository(db());
        $errors     = $repository->validate($values);

        if ($errors === []) {
            $repository->create($values);
            redirect('contact.php?sent=1');
        }
    } catch (Throwable $e) {
        render_error($e);
    }
}

render_header('Contact', 'contact.php');
?>
<div class="page-head">
    <h1>Send a message</h1>
    <a class="button button--ghost" href="messages.php">Inbox</a>
</div>

<?php if ($sent): ?>
    <p class="flash flash--success" role="status">Message stored in the database. It now appears in the inbox.</p>
<?php endif; ?>

<p class="muted">This is the public side of the app: it performs the Create operation. The inbox page reads and deletes the same rows.</p>

<?php if ($errors !== []): ?>
    <ul class="errors" role="alert">
        <?php foreach ($errors as $error): ?>
            <li><?= e($error) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<form class="stack" method="post" action="contact.php">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

    <label for="name">Name</label>
    <input id="name" name="name" type="text" maxlength="80" required value="<?= e($values['name']) ?>">

    <label for="email">Email</label>
    <input id="email" name="email" type="email" maxlength="120" required value="<?= e($values['email']) ?>">

    <label for="body">Message</label>
    <textarea id="body" name="body" rows="5" maxlength="1000" required><?= e($values['body']) ?></textarea>
    <p class="hint"><span id="count">0</span> / 1000 characters, minimum 10.</p>

    <div class="form-actions">
        <button type="submit">Send</button>
        <a href="index.php">Cancel</a>
    </div>
</form>

<script>
    const body = document.getElementById('body');
    const count = document.getElementById('count');
    const update = () => { count.textContent = body.value.length; };
    body.addEventListener('input', update);
    update();
</script>
<?php render_footer(); ?>
