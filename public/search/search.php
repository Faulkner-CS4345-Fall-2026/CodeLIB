<?php
/**
 * Search - public. Finds snippets written by any account.
 *
 * Reading is open to everyone (no sign-in needed). Each result opens a read-only
 * page (entry.php). Only the owner can edit or delete a snippet, from My Entries.
 *
 *   ?q=<keywords>  &language=<language>  &tag[]=<tag> (every chosen tag must match)  &page=<n>
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/entry-search.php';

start_app();
$me = auth_session();   // optional here: only used to mark your own snippets

/* ---- read the search form (everything is checked before it is used) ---- */
$query = isset($_GET['q']) && is_string($_GET['q']) && preg_match('//u', $_GET['q']) === 1
    ? limit_text(trim($_GET['q']), 100)
    : '';

$language = isset($_GET['language']) && is_string($_GET['language']) && in_array($_GET['language'], ENTRY_LANGUAGES, true)
    ? $_GET['language']
    : '';

$tags = [];
foreach ((array) ($_GET['tag'] ?? []) as $tag) {
    if (is_string($tag) && preg_match('/^[a-z0-9+#._-]{1,' . MAX_TAG_LENGTH . '}$/', $tag) === 1) {
        $tags[] = $tag;
    }
}
$tags = array_slice(array_values(array_unique($tags)), 0, MAX_TAGS);

$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'default' => 1]]);

/* ---- search ---- */
$everything = collect_public_entries();
$results    = filter_entries($everything, $query, $language, $tags);
$total      = count($results);

$perPage = 10;
$pages   = max(1, (int) ceil($total / $perPage));
$page    = min((int) $page, $pages);
$visible = array_slice($results, ($page - 1) * $perPage, $perPage);

$tagChoices = popular_tags($everything);
foreach ($tags as $tag) {
    if (!in_array($tag, $tagChoices, true)) {
        $tagChoices[] = $tag;
    }
}

$isFiltered = $query !== '' || $language !== '' || $tags !== [];

/** Link to another page of the same search. */
function search_page_url(int $page, string $query, string $language, array $tags): string
{
    $params = array_filter(
        ['q' => $query, 'language' => $language, 'tag' => $tags, 'page' => $page > 1 ? $page : null],
        static fn($value): bool => $value !== '' && $value !== [] && $value !== null
    );
    return '/search/search.php' . ($params ? '?' . http_build_query($params) : '');
}

page_start('Search', 'Search code snippets by keyword, language and tags.');
?>
    <main id="main-content" tabindex="-1" class="container section search-page">
        <h1>Search entries</h1>

        <section class="card" aria-labelledby="search-heading">
            <h2 id="search-heading" class="visually-hidden">Search filters</h2>
            <form action="/search/search.php" method="get" role="search">
                <div class="search-fields">
                    <div class="form-group">
                        <label for="q">Keywords</label>
                        <input type="search" id="q" name="q" maxlength="100" placeholder="Search titles, code, or tags..." value="<?= e($query) ?>">
                    </div>

                    <div class="form-group">
                        <label for="language">Language</label>
                        <select id="language" name="language">
                            <option value="">Any language</option>
                            <?php foreach (ENTRY_LANGUAGES as $option): ?>
                                <option value="<?= e($option) ?>"<?= $language === $option ? ' selected' : '' ?>><?= e($option) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <?php if ($tagChoices): ?>
                    <fieldset class="tag-filter">
                        <legend>Tags <span class="optional">(entries must have all selected)</span></legend>
                        <div class="tag-options">
                            <?php foreach ($tagChoices as $i => $tag): ?>
                                <label class="tag-option" for="tag-<?= $i ?>">
                                    <input type="checkbox" id="tag-<?= $i ?>" name="tag[]" value="<?= e($tag) ?>"<?= in_array($tag, $tags, true) ? ' checked' : '' ?>>
                                    <span><?= e($tag) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                <?php endif; ?>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Search</button>
                    <a href="/search/search.php" class="btn btn-secondary">Clear</a>
                </div>
            </form>
        </section>

        <section class="search-results" aria-labelledby="result-count">
            <h2 id="result-count" aria-live="polite">
                <?php if ($total === 0): ?>
                    No entries found
                <?php elseif ($isFiltered): ?>
                    <?= $total ?> <?= $total === 1 ? 'entry' : 'entries' ?> found
                <?php else: ?>
                    Newest entries
                <?php endif; ?>
            </h2>

            <?php if ($total === 0): ?>
                <div class="card empty-state">
                    <?php if ($isFiltered): ?>
                        <p>Nothing matched. Try fewer keywords, another language, or fewer tags.</p>
                        <a class="btn btn-secondary" href="/search/search.php">Clear the search</a>
                    <?php else: ?>
                        <p>No snippets have been shared yet. Be the first!</p>
                        <a class="btn btn-primary" href="/forms/entry-form.php">Create a snippet</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="result-list">
                    <?php foreach ($visible as $entry): ?>
                        <?php $mine = $me !== null && $me['id'] === $entry['owner']; ?>
                        <article class="card result-card">
                            <div class="snippet-header">
                                <h3><a href="/search/entry.php?u=<?= e((string) $entry['owner']) ?>&amp;id=<?= e((string) $entry['id']) ?>"><?= e((string) $entry['title']) ?></a></h3>
                                <span class="snippet-language"><?= e((string) ($entry['language'] ?? '')) ?></span>
                            </div>
                            <p class="entry-author">by <?= e(profile_name((string) $entry['owner'])) ?><?= $mine ? ' (you)' : '' ?></p>
                            <?php if (($entry['description'] ?? '') !== ''): ?>
                                <p><?= e(excerpt((string) $entry['description'], 160)) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($entry['tags'])): ?>
                                <ul class="tag-list" aria-label="Tags">
                                    <?php foreach ((array) $entry['tags'] as $tag): ?>
                                        <li class="tag"><?= e((string) $tag) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>

                <?php if ($pages > 1): ?>
                    <nav class="pagination" aria-label="Search result pages">
                        <?php if ($page > 1): ?>
                            <a class="btn btn-secondary" href="<?= e(search_page_url($page - 1, $query, $language, $tags)) ?>" rel="prev">&larr; Previous</a>
                        <?php endif; ?>
                        <span class="pagination-status">Page <?= $page ?> of <?= $pages ?></span>
                        <?php if ($page < $pages): ?>
                            <a class="btn btn-secondary" href="<?= e(search_page_url($page + 1, $query, $language, $tags)) ?>" rel="next">Next &rarr;</a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </main>
<?php page_end(); ?>
