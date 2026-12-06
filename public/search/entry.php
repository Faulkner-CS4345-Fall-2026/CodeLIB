<?php
/**
 * One snippet, read-only. Public: anyone can open it from Search.
 *
 *   entry.php?u=<account id>&id=<snippet id>
 *
 * The Edit and Delete buttons only appear for the account that owns the snippet,
 * and the pages they lead to only ever load the signed-in account's own snippets.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

start_app();
$me = auth_session();

$owner = isset($_GET['u']) && is_string($_GET['u']) && preg_match(UID_PATTERN, $_GET['u']) === 1 ? $_GET['u'] : null;
$id    = isset($_GET['id']) && is_string($_GET['id']) && preg_match(ID_PATTERN, $_GET['id']) === 1 ? $_GET['id'] : null;

$entry = ($owner !== null && $id !== null) ? find_entry(load_entries($owner), $id) : null;
if ($entry === null) {
    http_response_code(404);
}
$mine = $entry !== null && $me !== null && $me['id'] === $owner;

page_start($entry !== null ? (string) $entry['title'] : 'Snippet not found');
?>
    <main id="main-content" tabindex="-1" class="container section form-page">
        <p class="back-link"><a href="/search/search.php">&larr; Back to Search</a></p>

<?php if ($entry === null): ?>
        <section class="card" aria-labelledby="missing-title">
            <h1 id="missing-title">Snippet not found</h1>
            <p>We couldn't find that snippet. It may have been deleted.</p>
            <a class="btn btn-secondary" href="/search/search.php">Search for another</a>
        </section>
<?php else: ?>
        <article class="card entry-detail" aria-labelledby="entry-title">
            <div class="snippet-header">
                <h1 id="entry-title"><?= e((string) $entry['title']) ?></h1>
                <span class="snippet-language"><?= e((string) ($entry['language'] ?? '')) ?></span>
            </div>
            <p class="entry-author">by <?= e(profile_name($owner)) ?><?= $mine ? ' (you)' : '' ?></p>

            <?php if (($entry['description'] ?? '') !== ''): ?>
                <p><?= e((string) $entry['description']) ?></p>
            <?php endif; ?>

            <?php if (!empty($entry['tags'])): ?>
                <ul class="tag-list" aria-label="Tags">
                    <?php foreach ((array) $entry['tags'] as $tag): ?>
                        <li class="tag"><?= e((string) $tag) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <pre class="snippet-code" tabindex="0" role="region" aria-label="Code for <?= e((string) $entry['title']) ?>"><code data-entry-code><?= e((string) $entry['code']) ?></code></pre>

            <div class="snippet-actions">
                <button type="button" class="btn btn-secondary" data-copy-code hidden>Copy code</button>
                <?php if ($mine): ?>
                    <a class="btn btn-primary" href="/forms/entry-form.php?id=<?= e((string) $entry['id']) ?>">Edit</a>
                    <a class="btn btn-outline-danger" href="/forms/entry-delete.php?id=<?= e((string) $entry['id']) ?>">Delete</a>
                <?php endif; ?>
                <span class="snippet-status" role="status" data-copy-status></span>
            </div>

            <p class="entry-meta">
                Created <time datetime="<?= e((string) ($entry['created_at'] ?? '')) ?>"><?= e(format_date((string) ($entry['created_at'] ?? ''))) ?></time>
                &middot;
                Updated <time datetime="<?= e((string) ($entry['updated_at'] ?? '')) ?>"><?= e(format_date((string) ($entry['updated_at'] ?? ''))) ?></time>
            </p>
        </article>
<?php endif; ?>
    </main>
<?php page_end(); ?>
