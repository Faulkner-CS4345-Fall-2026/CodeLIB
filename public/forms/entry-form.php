<?php
/**
 * Create or edit a snippet.
 *
 *   entry-form.php            new snippet
 *   entry-form.php?id=<id>    edit an existing snippet
 *
 * Members only (see auth-guard.php). The form posts back to this same page. On success the visitor is sent to the
 * snippet's page in My Entries; on a mistake the form is shown again with the
 * error messages and everything they typed still in place.
 */

declare(strict_types=1);

require __DIR__ . '/../includes/auth-guard.php';   // members only: sets $currentUser, or redirects and stops

// Every change below is made to the signed-in account's own file, never to an id taken from the request.
$uid     = $currentUser['id'];
$entries = load_entries($uid);

// Editing? Then the snippet has to exist.
$editing  = false;
$existing = null;
if (isset($_GET['id'])) {
    $requestedId = is_string($_GET['id']) ? $_GET['id'] : '';
    if (preg_match(ID_PATTERN, $requestedId) === 1) {
        $existing = find_entry($entries, $requestedId);
    }
    if ($existing === null) {
        flash('error', "That snippet couldn't be found. It may have been deleted.");
        redirect('/my-entries/my-entries.php');
    }
    $editing = true;
}

$errors = [];
$values = [
    'title'       => $editing ? (string) $existing['title'] : '',
    'language'    => $editing ? (string) $existing['language'] : '',
    'tags'        => $editing ? implode(', ', (array) ($existing['tags'] ?? [])) : '',
    'description' => $editing ? (string) ($existing['description'] ?? '') : '',
    'code'        => $editing ? (string) $existing['code'] : '',
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $form   = read_entry_form();
    $values = $form['values'];
    $errors = $form['errors'];

    if (!csrf_valid()) {
        $errors['form'] = 'Your session expired, so nothing was saved. Please try again.';
    } elseif (!$editing && count($entries) >= MAX_ENTRIES) {
        $errors['form'] = 'You have reached the limit of ' . MAX_ENTRIES . ' snippets. Delete one to make room.';
    }

    if (!$errors) {
        $now = gmdate('c');

        if ($editing) {
            $savedId = (string) $existing['id'];
            $saved = mutate_entries($uid, static function (array $all) use ($savedId, $form, $now): array {
                foreach ($all as $i => $entry) {
                    if (($entry['id'] ?? '') === $savedId) {
                        $all[$i] = array_merge($entry, $form['clean'], ['updated_at' => $now]);
                    }
                }
                return $all;
            });
        } else {
            $savedId = new_entry_id();
            $saved = mutate_entries($uid, static function (array $all) use ($savedId, $form, $now): array {
                $all[] = array_merge(['id' => $savedId], $form['clean'], ['created_at' => $now, 'updated_at' => $now]);
                return $all;
            });
        }

        if ($saved) {
            flash('success', $editing ? 'Your changes were saved.' : 'Your snippet was created.');
            redirect('/my-entries/my-entries.php?id=' . $savedId);
        }
        $errors['form'] = "We couldn't save your snippet. Please try again in a moment.";
    }
}

$action = $editing ? '/forms/entry-form.php?id=' . rawurlencode((string) $existing['id']) : '/forms/entry-form.php';
$heading = $editing ? 'Edit entry' : 'New entry';

page_start($heading);
?>
    <main id="main-content" tabindex="-1" class="container section form-page">
        <p class="back-link"><a href="<?= $editing ? '/my-entries/my-entries.php?id=' . e((string) $existing['id']) : '/my-entries/my-entries.php' ?>">&larr; <?= $editing ? 'Back to this snippet' : 'Back to My Entries' ?></a></p>

        <h1><?= e($heading) ?></h1>

        <?php if ($errors): ?>
            <div class="alert alert-error" role="alert" tabindex="-1" data-error-summary>
                <p><strong>Please fix the following:</strong></p>
                <ul>
                    <?php foreach ($errors as $field => $message): ?>
                        <li>
                            <?php if ($field === 'form'): ?>
                                <?= e($message) ?>
                            <?php else: ?>
                                <a href="#<?= e($field) ?>"><?= e($message) ?></a>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form class="card" method="post" action="<?= e($action) ?>">
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="title">Title</label>
                <input type="text" id="title" name="title" maxlength="<?= MAX_TITLE ?>" required
                       value="<?= e($values['title']) ?>"<?= field_attrs($errors, 'title') ?>>
                <?php render_field_error($errors, 'title'); ?>
            </div>

            <div class="form-group">
                <label for="language">Language</label>
                <select id="language" name="language" required<?= field_attrs($errors, 'language') ?>>
                    <option value="">Choose a language</option>
                    <?php foreach (ENTRY_LANGUAGES as $language): ?>
                        <option value="<?= e($language) ?>"<?= $values['language'] === $language ? ' selected' : '' ?>><?= e($language) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php render_field_error($errors, 'language'); ?>
            </div>

            <div class="form-group">
                <label for="tags">Tags <span class="optional">(optional)</span></label>
                <input type="text" id="tags" name="tags" autocomplete="off"
                       value="<?= e($values['tags']) ?>"<?= field_attrs($errors, 'tags', 'tags-hint') ?>>
                <p class="field-hint" id="tags-hint">Separate tags with commas, for example: loops, array, beginner. Up to <?= MAX_TAGS ?> tags.</p>
                <?php render_field_error($errors, 'tags'); ?>
            </div>

            <div class="form-group">
                <label for="description">Description <span class="optional">(optional)</span></label>
                <textarea id="description" name="description" rows="3" maxlength="<?= MAX_DESCRIPTION ?>"<?= field_attrs($errors, 'description', 'description-hint') ?>><?= e($values['description']) ?></textarea>
                <p class="field-hint" id="description-hint">A short note about what the snippet does or when to use it.</p>
                <?php render_field_error($errors, 'description'); ?>
            </div>

            <div class="form-group">
                <label for="code">Code</label>
                <textarea id="code" name="code" class="code-input" rows="16" maxlength="<?= MAX_CODE ?>" required
                          spellcheck="false" autocapitalize="off" autocomplete="off" wrap="off"<?= field_attrs($errors, 'code') ?>><?= e($values['code']) ?></textarea>
                <?php render_field_error($errors, 'code'); ?>
            </div>

            <p class="field-hint form-note">Snippets are public: anyone can find and read them in Search. Only you can edit or delete them.</p>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><?= $editing ? 'Save changes' : 'Create snippet' ?></button>
                <a class="btn btn-secondary" href="<?= $editing ? '/my-entries/my-entries.php?id=' . e((string) $existing['id']) : '/my-entries/my-entries.php' ?>">Cancel</a>
                <?php if ($editing): ?>
                    <a class="btn btn-outline-danger form-actions-end" href="/forms/entry-delete.php?id=<?= e((string) $existing['id']) ?>">Delete</a>
                <?php endif; ?>
            </div>
        </form>
    </main>
<?php page_end(); ?>
