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
    <a class="skip-link" href="#main-content">Skip to main content</a>
    <header data-site-header>
        <?php site_nav_fallback(); ?>
    </header>

<?php
}

/**
 * The menu is normally built by /js/script.js. This plain copy is only shown when
 * JavaScript is switched off or fails to load, so visitors can still move around.
 * Keep the links in step with NAV_LINKS in script.js.
 */
function site_nav_fallback(): void
{
    ?>
        <noscript>
            <nav aria-label="Main navigation">
                <ul>
                    <li><a href="/index.php"><img src="/assets/CodeLIBImage.svg" alt="CodeLIB home"></a></li>
                    <li><a href="/search/search.php">Search</a></li>
                    <li><a href="/my-entries/my-entries.php">My Entries</a></li>
                    <li><a href="/about.php">About</a></li>
                    <li class="nav-auth"><a href="/account/sign-in.php">Sign in</a></li>
                </ul>
            </nav>
        </noscript>
<?php
}

/**
 * Closes the page. $scripts are the page-specific scripts to load after the shared header/footer script.
 */
function page_end(array $scripts = ['/js/my-entries.js']): void
{
    ?>

    <footer data-site-footer>
        <noscript>
            <nav aria-label="Footer navigation">
                <ul>
                    <li><a href="/index.php">Home</a></li>
                    <li><a href="/about.php">About</a></li>
                </ul>
            </nav>
            <p>&copy; <?= date('Y') ?> CodeLIB. All rights reserved.</p>
        </noscript>
    </footer>

    <!-- JavaScript Files -->
    <script src="/js/script.js"></script>
<?php foreach ($scripts as $script): ?>
    <script src="<?= e($script) ?>"></script>
<?php endforeach; ?>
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
