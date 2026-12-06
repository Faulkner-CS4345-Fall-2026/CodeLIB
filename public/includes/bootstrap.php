<?php
/**
 * CodeLIB - shared back end.
 *
 * What lives here:
 *   - settings and limits
 *   - where the private app folder is (config + secrets, Composer packages, saved data)
 *   - session + security headers
 *   - CSRF protection and one-time flash messages
 *   - validation of the create / edit form
 *
 * Related files in this folder:
 *   storage.php     reading and writing snippets (one JSON file per account)
 *   entry-search.php  searching everyone's snippets
 *   auth.php        Auth0 sign-in (loads the SDK, reads the signed-in account)
 *   auth-guard.php  put at the top of a page to make it members-only
 *   layout.php      <head>, header/footer holders and small page pieces
 *
 * This folder is not meant to be opened in a browser (see .htaccess); it is only
 * included by the pages.
 */

declare(strict_types=1);

// Backup for the .htaccess rule: refuse to run if someone requests this file directly.
if (realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    http_response_code(403);
    exit;
}

/* ---------------------------------------------------------------------------
   Settings
   ------------------------------------------------------------------------ */

const MAX_ENTRIES     = 200;                    // snippets per account
const MAX_TITLE       = 100;
const MAX_DESCRIPTION = 300;
const MAX_CODE        = 50000;
const MAX_TAGS        = 8;
const MAX_TAG_LENGTH  = 24;
const ID_PATTERN      = '/^[a-f0-9]{12}$/';     // a snippet id
const UID_PATTERN     = '/^[a-f0-9]{32}$/';     // an account id (derived from the Auth0 user id)

const ENTRY_LANGUAGES = [
    'JavaScript', 'TypeScript', 'HTML', 'CSS', 'PHP', 'Python', 'Java',
    'C', 'C++', 'C#', 'SQL', 'Bash', 'JSON', 'Go', 'Rust', 'Ruby', 'Other',
];

// After signing in, a visitor may only be sent back to pages under these folders.
const RETURN_PATHS = ['/my-entries/', '/forms/', '/search/'];

/* ---------------------------------------------------------------------------
   The private app folder (outside the public web folder)

   On alwaysdata this is /home/<account>/codelib-app and it holds:
     config.php   Auth0 settings and secrets (never in GitHub, you create it once)
     vendor/      Composer packages such as the Auth0 SDK (uploaded by the deploy)
     data/        saved snippets and profiles
   ------------------------------------------------------------------------ */

function app_dir(): string
{
    // CODELIB_APP_DIR lets you point somewhere else, for example when testing locally.
    $override = getenv('CODELIB_APP_DIR');
    if (is_string($override) && $override !== '') {
        return rtrim($override, '/\\');
    }
    // .../www/<site>/includes -> three levels up is the account's home folder.
    return dirname(__DIR__, 3) . '/codelib-app';
}

function data_dir(): string
{
    return app_dir() . '/data';
}

/**
 * Load and check config.php from the private app folder.
 * Throws RuntimeException with a message for the server log if anything is wrong.
 */
function app_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $file = app_dir() . '/config.php';
    if (!is_file($file)) {
        throw new RuntimeException('config.php was not found in the private app folder.');
    }
    $loaded = require $file;
    if (!is_array($loaded)) {
        throw new RuntimeException('config.php must return an array.');
    }

    $base = $loaded['base_url'] ?? '';
    if (!is_string($base) || preg_match('#^https?://[A-Za-z0-9.-]+(:[0-9]+)?$#', $base) !== 1) {
        throw new RuntimeException("config.php: base_url must look like https://example.com (no trailing slash).");
    }
    if (str_starts_with($base, 'http://') && preg_match('#^http://(localhost|127\.0\.0\.1)(:[0-9]+)?$#', $base) !== 1) {
        throw new RuntimeException('config.php: base_url must use https (http is only allowed for localhost).');
    }

    $auth = $loaded['auth0'] ?? null;
    if (!is_array($auth)) {
        throw new RuntimeException("config.php: the 'auth0' section is missing.");
    }
    foreach (['domain', 'client_id', 'client_secret', 'cookie_secret'] as $key) {
        $value = $auth[$key] ?? '';
        if (!is_string($value) || trim($value) === '' || str_starts_with($value, 'YOUR_')) {
            throw new RuntimeException("config.php: auth0.$key is not filled in.");
        }
    }
    if (preg_match('/^[A-Za-z0-9.-]+$/', $auth['domain']) !== 1) {
        throw new RuntimeException('config.php: auth0.domain must be just the host name, for example your-tenant.us.auth0.com.');
    }
    if (strlen($auth['cookie_secret']) < 32) {
        throw new RuntimeException('config.php: auth0.cookie_secret must be at least 32 characters (use: openssl rand -hex 32).');
    }

    $config = $loaded;
    return $config;
}

/** Full https address of a page on this site, e.g. site_url('/account/callback.php'). */
function site_url(string $path = '/'): string
{
    return app_config()['base_url'] . $path;
}

/* ---------------------------------------------------------------------------
   Request setup
   ------------------------------------------------------------------------ */

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

/** Security headers only (no session). Used directly by pages that never need to know who is signed in. */
function send_security_headers(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
    header('Cache-Control: no-store');
}

/** Call once, before any output, at the top of every PHP page that uses sessions (sign-in, forms, CSRF). */
function start_app(): void
{
    send_security_headers();

    session_start([
        'use_strict_mode' => true,
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure'   => is_https(),
    ]);
}

/** End the site's own PHP session (CSRF token, flash messages). Used when signing out. */
function destroy_site_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }
    $_SESSION = [];
    $cookie = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 3600,
        'path'     => $cookie['path'],
        'domain'   => $cookie['domain'],
        'secure'   => $cookie['secure'],
        'httponly' => $cookie['httponly'],
        'samesite' => $cookie['samesite'] !== '' ? $cookie['samesite'] : 'Lax',
    ]);
    session_destroy();
}

/* ---------------------------------------------------------------------------
   Small helpers
   ------------------------------------------------------------------------ */

/** Escape text for safe printing inside HTML. Use it on everything that came from a visitor. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function text_length(string $text): int
{
    return function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
}

function excerpt(string $text, int $max = 110): string
{
    $text = trim((string) preg_replace('/\s+/', ' ', $text));
    if (text_length($text) <= $max) {
        return $text;
    }
    $short = function_exists('mb_substr') ? mb_substr($text, 0, $max - 1, 'UTF-8') : substr($text, 0, $max - 1);
    return rtrim($short) . '…';
}

/** Cut text to at most $max characters (no ellipsis). */
function limit_text(string $text, int $max): string
{
    if (text_length($text) <= $max) {
        return $text;
    }
    return function_exists('mb_substr') ? mb_substr($text, 0, $max, 'UTF-8') : substr($text, 0, $max);
}

function format_date(string $iso): string
{
    $time = strtotime($iso);
    return $time === false ? '' : gmdate('M j, Y', $time);
}

/** A text field from $_POST, or '' if it is missing, not text, or not valid UTF-8. */
function post_string(string $key): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value) || preg_match('//u', $value) !== 1) {
        return '';
    }
    return $value;
}

/* ---------------------------------------------------------------------------
   CSRF protection and flash messages
   ------------------------------------------------------------------------ */

function csrf_token(): string
{
    if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Put this inside every <form method="post">. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $sent = $_POST['csrf'] ?? '';
    return is_string($sent) && hash_equals(csrf_token(), $sent);
}

/** Remember a message for the next page the visitor sees. $type is "success" or "error". */
function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($flash) && isset($flash['type'], $flash['message']) ? $flash : null;
}

/* ---------------------------------------------------------------------------
   Create / edit form validation
   ------------------------------------------------------------------------ */

/** "Loops, Array , beginner" -> ["loops", "array", "beginner"] */
function parse_tags(string $raw): array
{
    $tags = [];
    foreach (explode(',', $raw) as $piece) {
        $tag = strtolower(trim($piece));
        $tag = (string) preg_replace('/\s+/', '-', $tag);
        $tag = (string) preg_replace('/[^a-z0-9+#._-]/', '', $tag);
        if ($tag !== '') {
            $tags[] = $tag;
        }
    }
    return array_values(array_unique($tags));
}

/**
 * Read and check the create / edit form from $_POST.
 *
 * Returns:
 *   values - what to put back in the form fields (so nothing the user typed is lost)
 *   clean  - the cleaned-up entry fields, ready to store (only use when errors is empty)
 *   errors - field name => message
 */
function read_entry_form(): array
{
    $errors = [];

    $title       = trim(post_string('title'));
    $language    = post_string('language');
    $tagsRaw     = trim(post_string('tags'));
    $description = trim(post_string('description'));
    $code        = rtrim(ltrim(str_replace(["\r\n", "\r"], "\n", post_string('code')), "\n"));

    if ($title === '') {
        $errors['title'] = 'Give your snippet a title.';
    } elseif (text_length($title) > MAX_TITLE) {
        $errors['title'] = 'The title can be at most ' . MAX_TITLE . ' characters.';
    }

    if (!in_array($language, ENTRY_LANGUAGES, true)) {
        $errors['language'] = 'Choose a language from the list.';
    }

    $tags = parse_tags($tagsRaw);
    if (count($tags) > MAX_TAGS) {
        $errors['tags'] = 'Use at most ' . MAX_TAGS . ' tags.';
    } else {
        foreach ($tags as $tag) {
            if (strlen($tag) > MAX_TAG_LENGTH) {
                $errors['tags'] = 'Each tag can be at most ' . MAX_TAG_LENGTH . ' characters.';
                break;
            }
        }
    }

    if (text_length($description) > MAX_DESCRIPTION) {
        $errors['description'] = 'The description can be at most ' . MAX_DESCRIPTION . ' characters.';
    }

    if ($code === '') {
        $errors['code'] = 'Add the code for your snippet.';
    } elseif (text_length($code) > MAX_CODE) {
        $errors['code'] = 'The code can be at most ' . number_format(MAX_CODE) . ' characters.';
    }

    return [
        'values' => [
            'title'       => $title,
            'language'    => $language,
            'tags'        => $tagsRaw,
            'description' => $description,
            'code'        => $code,
        ],
        'clean' => [
            'title'       => $title,
            'language'    => $language,
            'tags'        => $tags,
            'description' => $description,
            'code'        => $code,
        ],
        'errors' => $errors,
    ];
}

require_once __DIR__ . '/storage.php';
