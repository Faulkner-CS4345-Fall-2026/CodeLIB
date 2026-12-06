<?php
/**
 * Delete a snippet.
 *
 * Opening this page (GET) only asks "are you sure?". The snippet is removed
 * only when the confirmation form is submitted (POST with a valid CSRF token),
 * so a stray link or an image tag on another site can never delete anything.
 */

declare(strict_types=1);

require __DIR__ . '/../includes/auth-guard.php';   // members only: sets $currentUser, or redirects and stops

// Only the signed-in account's own snippets are ever loaded, so nobody can delete someone else's.
$uid     = $currentUser['id'];
$entries = load_entries($uid);

$entry = null;
if (isset($_GET['id']) && is_string($_GET['id']) && preg_match(ID_PATTERN, $_GET['id']) === 1) {
    $entry = find_entry($entries, $_GET['id']);
}
if ($entry === null) {
    flash('error', "That snippet couldn't be found. It may already have been deleted.");
    redirect('/my-entries/my-entries.php');
}

$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!csrf_valid()) {
        $error = 'Your session expired, so nothing was deleted. Please try again.';
    } else {
        $deleteId = (string) $entry['id'];
        $deleted = mutate_entries($uid, static function (array $all) use ($deleteId): array {
            return array_filter($all, static fn(array $item): bool => ($item['id'] ?? '') !== $deleteId);
        });
        if ($deleted) {
            flash('success', 'Deleted "' . (string) $entry['title'] . '".');
            redirect('/my-entries/my-entries.php');
        }
        $error = "We couldn't delete that snippet. Please try again in a moment.";
    }
}

page_start('Delete entry');
?>
    <main id="main-content" tabindex="-1" class="container section form-page">
        <p class="back-link"><a href="/my-entries/my-entries.php?id=<?= e((string) $entry['id']) ?>">&larr; Back to this snippet</a></p>

        <h1>Delete entry</h1>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <section class="card" aria-labelledby="confirm-title">
            <h2 id="confirm-title">Delete &ldquo;<?= e((string) $entry['title']) ?>&rdquo;?</h2>
            <p>This permanently removes the <?= e((string) $entry['language']) ?> snippet and its code. This can't be undone.</p>

            <form method="post" action="/forms/entry-delete.php?id=<?= e((string) $entry['id']) ?>" class="form-actions">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-danger">Yes, delete it</button>
                <a class="btn btn-secondary" href="/my-entries/my-entries.php?id=<?= e((string) $entry['id']) ?>">Keep it</a>
            </form>
        </section>
    </main>
<?php page_end(); ?>
