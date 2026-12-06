<?php
/**
 * My Entries - the members-only home page.
 *
 *   my-entries.php            overview of your snippets
 *   my-entries.php?id=<id>    one of your snippets in full
 *
 * The right-hand sidebar lists all of your snippets for quick navigation.
 * Creating / editing is forms/entry-form.php, deleting is forms/entry-delete.php.
 *
 * The first line below is the members-only check: a signed-out visitor is sent to
 * the sign-in page and this file stops running before any HTML is produced.
 */

declare(strict_types=1);

require __DIR__ . '/../includes/auth-guard.php';   // sets $currentUser, or redirects and stops

$uid     = $currentUser['id'];
$entries = load_entries($uid);
$flash   = take_flash();

$byTitle = sorted_by_title($entries);
$recent  = array_slice(sorted_by_updated($entries), 0, 6);

// Which snippet (if any) was asked for?
$selected = null;
$notFound = false;
if (isset($_GET['id'])) {
    $requestedId = is_string($_GET['id']) ? $_GET['id'] : '';
    if (preg_match(ID_PATTERN, $requestedId) === 1) {
        $selected = find_entry($entries, $requestedId);
    }
    if ($selected === null) {
        $notFound = true;
        http_response_code(404);
    }
}

// Numbers for the overview
$languages = [];
$tagCount  = [];
foreach ($entries as $entry) {
    $languages[(string) ($entry['language'] ?? '')] = true;
    foreach ((array) ($entry['tags'] ?? []) as $tag) {
        $tagCount[(string) $tag] = true;
    }
}

page_start('My Entries', 'Create, edit and organize your own code snippets.');
?>
    <main id="main-content" tabindex="-1" class="container section entries-page">
        <div class="entries-header">
            <h1>My Entries</h1>
            <a class="btn btn-primary" href="/forms/entry-form.php">New entry</a>
        </div>

        <p class="account-bar">
            Signed in as <strong><?= e($currentUser['name']) ?></strong>
            &middot; <a href="/account/logout.php">Sign out</a>
        </p>

        <?php render_flash($flash); ?>

        <?php if ($entries): ?>
            <a class="jump-link" href="#snippet-nav">Jump to your snippet list</a>
        <?php endif; ?>

        <div class="entries-layout">

            <!-- Main area: one snippet, or the overview -->
            <div class="entries-main">
<?php if ($notFound): ?>
                <section class="card" aria-labelledby="missing-title">
                    <h2 id="missing-title">Snippet not found</h2>
                    <p>We couldn't find that snippet. It may have been deleted.</p>
                    <a class="btn btn-secondary" href="/my-entries/my-entries.php">Back to all entries</a>
                </section>

<?php elseif ($selected !== null): ?>
                <article class="card entry-detail" aria-labelledby="entry-title">
                    <div class="snippet-header">
                        <h2 id="entry-title"><?= e((string) $selected['title']) ?></h2>
                        <span class="snippet-language"><?= e((string) $selected['language']) ?></span>
                    </div>

                    <?php if (($selected['description'] ?? '') !== ''): ?>
                        <p><?= e((string) $selected['description']) ?></p>
                    <?php endif; ?>

                    <?php if (!empty($selected['tags'])): ?>
                        <ul class="tag-list" aria-label="Tags">
                            <?php foreach ($selected['tags'] as $tag): ?>
                                <li class="tag"><?= e((string) $tag) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <pre class="snippet-code" tabindex="0" role="region" aria-label="Code for <?= e((string) $selected['title']) ?>"><code data-entry-code><?= e((string) $selected['code']) ?></code></pre>

                    <div class="snippet-actions">
                        <button type="button" class="btn btn-secondary" data-copy-code hidden>Copy code</button>
                        <a class="btn btn-primary" href="/forms/entry-form.php?id=<?= e((string) $selected['id']) ?>">Edit</a>
                        <a class="btn btn-outline-danger" href="/forms/entry-delete.php?id=<?= e((string) $selected['id']) ?>">Delete</a>
                        <span class="snippet-status" role="status" data-copy-status></span>
                    </div>

                    <p class="entry-meta">
                        Created <time datetime="<?= e((string) ($selected['created_at'] ?? '')) ?>"><?= e(format_date((string) ($selected['created_at'] ?? ''))) ?></time>
                        &middot;
                        Updated <time datetime="<?= e((string) ($selected['updated_at'] ?? '')) ?>"><?= e(format_date((string) ($selected['updated_at'] ?? ''))) ?></time>
                    </p>
                </article>

<?php elseif (!$entries): ?>
                <section class="card empty-state" aria-labelledby="empty-title">
                    <h2 id="empty-title">Your library is empty</h2>
                    <p>Save the code you reuse, add a few tags, and find it again in seconds.</p>
                    <a class="btn btn-primary" href="/forms/entry-form.php">Create your first snippet</a>
                </section>

<?php else: ?>
                <section aria-labelledby="overview-title">
                    <h2 id="overview-title" class="visually-hidden">Overview</h2>
                    <dl class="entry-stats">
                        <div class="card">
                            <dt>Snippets</dt>
                            <dd><?= count($entries) ?></dd>
                        </div>
                        <div class="card">
                            <dt>Languages</dt>
                            <dd><?= count($languages) ?></dd>
                        </div>
                        <div class="card">
                            <dt>Tags</dt>
                            <dd><?= count($tagCount) ?></dd>
                        </div>
                    </dl>
                </section>

                <section aria-labelledby="recent-title">
                    <h2 id="recent-title">Recently updated</h2>
                    <div class="entry-cards">
                        <?php foreach ($recent as $entry): ?>
                            <article class="card entry-card">
                                <div class="snippet-header">
                                    <h3><a href="/my-entries/my-entries.php?id=<?= e((string) $entry['id']) ?>"><?= e((string) $entry['title']) ?></a></h3>
                                    <span class="snippet-language"><?= e((string) $entry['language']) ?></span>
                                </div>
                                <?php if (($entry['description'] ?? '') !== ''): ?>
                                    <p><?= e(excerpt((string) $entry['description'])) ?></p>
                                <?php endif; ?>
                                <p class="entry-meta">Updated <time datetime="<?= e((string) ($entry['updated_at'] ?? '')) ?>"><?= e(format_date((string) ($entry['updated_at'] ?? ''))) ?></time></p>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
<?php endif; ?>
            </div>

            <!-- Right-hand sidebar: every snippet, one click away -->
            <aside class="entries-sidebar" aria-labelledby="snippet-nav-title">
                <div class="card">
                    <h2 id="snippet-nav-title">Your snippets <span class="snippet-count">(<?= count($entries) ?>)</span></h2>

<?php if ($entries): ?>
                    <div class="form-group" data-filter hidden>
                        <label for="snippet-filter">Filter snippets</label>
                        <input type="search" id="snippet-filter" placeholder="Title, language or tag" autocomplete="off">
                    </div>

                    <nav id="snippet-nav" aria-label="Your snippets">
                        <ul class="snippet-list">
                            <?php foreach ($byTitle as $entry): ?>
                                <?php
                                $isCurrent = $selected !== null && $selected['id'] === $entry['id'];
                                $search    = ($entry['title'] ?? '') . ' ' . ($entry['language'] ?? '') . ' ' . implode(' ', (array) ($entry['tags'] ?? []));
                                ?>
                                <li data-search="<?= e($search) ?>">
                                    <a href="/my-entries/my-entries.php?id=<?= e((string) $entry['id']) ?>"<?= $isCurrent ? ' aria-current="page"' : '' ?>>
                                        <span class="snippet-list-title"><?= e((string) $entry['title']) ?></span>
                                        <span class="snippet-list-lang"><?= e((string) $entry['language']) ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </nav>
                    <p class="snippet-list-empty" data-filter-empty hidden>No snippets match your filter.</p>
                    <p class="visually-hidden" role="status" data-filter-status></p>
<?php else: ?>
                    <p>Snippets you create will be listed here.</p>
<?php endif; ?>
                </div>
            </aside>

        </div>
    </main>
<?php page_end(); ?>
