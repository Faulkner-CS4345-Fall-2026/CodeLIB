<?php
/**
 * CodeLIB - page shell shared by the PHP pages.
 *
 * The header and footer are filled in by script.js (same as the .html pages),
 * so this only prints the <head>, the empty header/footer holders and the scripts.
 *
 *   page_start('My Entries');
 *   echo '<main>...</main>';
 *   page_end();
 */

declare(strict_types=1);

if (realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    http_response_code(403);
    exit;
}

function page_start(string $title, string $description = ''): void
{
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php if ($description !== ''): ?>
    <meta name="description" content="<?= e($description) ?>">
<?php endif; ?>
    <title><?= e($title) ?> - CodeLIB</title>
    <link rel="icon" href="/assets/CodeLIBImage.svg" type="image/svg+xml">
    <link rel="icon" href="/assets/favicon-32.png" type="image/png" sizes="32x32">
    <link rel="shortcut icon" href="/favicon.ico">
    <link rel="apple-touch-icon" href="/assets/apple-touch-icon.png">
    <!-- Stylesheet Link -->
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <header data-site-header></header>

<?php
}

function page_end(): void
{
    ?>

    <footer data-site-footer></footer>

    <!-- JavaScript Files -->
    <script src="/js/script.js"></script>
    <script src="/js/my-entries.js"></script>
</body>
</html>
<?php
}

/** Shows a one-time success / error message (see flash() in bootstrap.php). */
function render_flash(?array $flash): void
{
    if ($flash === null) {
        return;
    }
    $type = $flash['type'] === 'error' ? 'error' : 'success';
    ?>
        <div class="alert alert-<?= $type ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>">
            <?= e((string) $flash['message']) ?>
        </div>
<?php
}

/** Red message under a form field, if that field has an error. */
function render_field_error(array $errors, string $field): void
{
    if (isset($errors[$field])) {
        echo '<p class="field-error" id="' . e($field) . '-error">' . e($errors[$field]) . '</p>';
    }
}

/** aria attributes that connect a field to its error message (and optional hint). */
function field_attrs(array $errors, string $field, string $hintId = ''): string
{
    $ids = [];
    if (isset($errors[$field])) {
        $ids[] = $field . '-error';
    }
    if ($hintId !== '') {
        $ids[] = $hintId;
    }
    $attrs = isset($errors[$field]) ? ' aria-invalid="true"' : '';
    if ($ids) {
        $attrs .= ' aria-describedby="' . e(implode(' ', $ids)) . '"';
    }
    return $attrs;
}
