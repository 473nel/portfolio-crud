<?php
declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';

$id     = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$errors = [];
$values = ['title' => '', 'summary' => '', 'url' => ''];

try {
    $repository = new ProjectRepository(db());
} catch (Throwable $e) {
    render_error($e);
}

if ($id > 0) {
    $existing = $repository->find($id);

    if ($existing === null) {
        flash('error', 'That project no longer exists.');
        redirect('index.php');
    }

    $values = [
        'title'   => (string) $existing['title'],
        'summary' => (string) $existing['summary'],
        'url'     => (string) ($existing['url'] ?? ''),
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $values = [
        'title'   => post_string('title', 120),
        'summary' => post_string('summary', 400),
        'url'     => post_string('url', 255),
    ];
    $errors = $repository->validate($values);

    if ($errors === []) {
        $values['url'] = normalise_url($values['url']);

        if ($id > 0) {
            $repository->update($id, $values);
            flash('success', 'Project updated.');
        } else {
            $id = $repository->create($values);
            flash('success', 'Project created.');
        }

        redirect('index.php');
    }
}

render_header($id > 0 ? 'Edit project' : 'New project', 'index.php');
?>
<div class="page-head">
    <h1><?= $id > 0 ? 'Edit project' : 'New project' ?></h1>
    <a class="button button--ghost" href="index.php">Back</a>
</div>

<?php if ($errors !== []): ?>
    <ul class="errors" role="alert">
        <?php foreach ($errors as $error): ?>
            <li><?= e($error) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<form class="stack" method="post" action="project_form.php<?= $id > 0 ? '?id=' . $id : '' ?>">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

    <label for="title">Title</label>
    <input id="title" name="title" type="text" maxlength="120" required
           value="<?= e($values['title']) ?>">

    <label for="summary">Summary</label>
    <textarea id="summary" name="summary" rows="4" maxlength="400" required><?= e($values['summary']) ?></textarea>
    <p class="hint">Up to 400 characters.</p>

    <label for="url">Link <span class="muted">(optional)</span></label>
    <input id="url" name="url" type="text" maxlength="255" placeholder="https://example.com"
           value="<?= e($values['url']) ?>">

    <div class="form-actions">
        <button type="submit"><?= $id > 0 ? 'Save changes' : 'Create project' ?></button>
        <a href="index.php">Cancel</a>
    </div>
</form>
<?php render_footer(); ?>
