<?php
declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

try {
    $repository = new ProjectRepository(db());
    $project    = $id > 0 ? $repository->find($id) : null;

    if ($project === null) {
        flash('error', 'That project no longer exists.');
        redirect('index.php');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();

        if ($repository->delete($id)) {
            flash('success', 'Project "' . $project['title'] . '" deleted.');
        } else {
            flash('error', 'Nothing was deleted; the record had already changed.');
        }

        redirect('index.php');
    }
} catch (Throwable $e) {
    render_error($e);
}

render_header('Delete project', 'index.php');
?>
<div class="page-head">
    <h1>Delete project</h1>
    <a class="button button--ghost" href="index.php">Back</a>
</div>

<p>Delete <strong><?= e($project['title']) ?></strong>? This cannot be undone.</p>

<form method="post" action="project_delete.php?id=<?= $id ?>">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <div class="form-actions">
        <button class="button--danger" type="submit">Delete permanently</button>
        <a href="index.php">Cancel</a>
    </div>
</form>
<?php render_footer(); ?>
