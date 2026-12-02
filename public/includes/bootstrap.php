<?php
/**
 * CodeLIB - shared back end for the "My Entries" pages.
 *
 * What lives here:
 *   - settings and limits
 *   - session + security headers
 *   - "who is this visitor" (see current_user_id)
 *   - CSRF protection and one-time flash messages
 *   - loading / saving a visitor's snippets (one JSON file per visitor)
 *   - validation of the create / edit form
 *
 * This folder is not meant to be opened in a browser (see .htaccess), it is
 * only included by the pages: my-entries.php, entry-form.php, entry-delete.php.
 */

declare(strict_types=1);

// Backup for the .htaccess rule: refuse to run if someone requests this file directly.
if (basename((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === basename(__FILE__)) {
    http_response_code(403);
    exit;
}

/* ---------------------------------------------------------------------------
   Settings
   ------------------------------------------------------------------------ */

const DATA_DIR        = __DIR__ . '/../data';   // snippets are stored in data/users/
const MAX_ENTRIES     = 200;                    // snippets per visitor
const MAX_TITLE       = 100;
const MAX_DESCRIPTION = 300;
const MAX_CODE        = 50000;
const MAX_TAGS        = 8;
const MAX_TAG_LENGTH  = 24;
const ID_PATTERN      = '/^[a-f0-9]{12}$/';
const UID_PATTERN     = '/^[a-f0-9]{32}$/';

const ENTRY_LANGUAGES = [
    'JavaScript', 'TypeScript', 'HTML', 'CSS', 'PHP', 'Python', 'Java',
    'C', 'C++', 'C#', 'SQL', 'Bash', 'JSON', 'Go', 'Rust', 'Ruby', 'Other',
];

const DENY_RULES = "# Nobody can open files in this folder from a browser.\n"
    . "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n"
    . "<IfModule !mod_authz_core.c>\n    Order deny,allow\n    Deny from all\n</IfModule>\n";

/* ---------------------------------------------------------------------------
   Request setup
   ------------------------------------------------------------------------ */

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

/** Call once, before any output, at the top of every page. */
function start_app(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
    header('Cache-Control: no-store');

    session_start([
        'use_strict_mode' => true,
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure'   => is_https(),
    ]);
}

/**
 * Who is this visitor?
 *
 * CodeLIB has no real sign-in yet, so each browser gets a random id stored in a
 * long-lived cookie, and every visitor only ever sees their own snippets.
 * When the Sign In page is built, replace the body of this function so it
 * returns the logged-in user's id (it must stay a 32-character hex string, or
 * change UID_PATTERN) and nothing else in the project needs to change.
 */
function current_user_id(): string
{
    $cookie = $_COOKIE['codelib_uid'] ?? '';
    if (is_string($cookie) && preg_match(UID_PATTERN, $cookie) === 1) {
        return $cookie;
    }

    $uid = bin2hex(random_bytes(16));
    setcookie('codelib_uid', $uid, [
        'expires'  => time() + 60 * 60 * 24 * 730,
        'path'     => '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $_COOKIE['codelib_uid'] = $uid;
    return $uid;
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
   Storage: one JSON file per visitor, data/users/<uid>.json
   ------------------------------------------------------------------------ */

function ensure_data_dir(): bool
{
    $users = DATA_DIR . '/users';
    if (!is_dir($users) && !@mkdir($users, 0755, true) && !is_dir($users)) {
        return false;
    }
    // Make sure the folder is locked down even if the .htaccess file never got uploaded.
    $guard = DATA_DIR . '/.htaccess';
    if (!is_file($guard)) {
        @file_put_contents($guard, DENY_RULES);
    }
    return true;
}

function entries_path(string $uid): string
{
    if (preg_match(UID_PATTERN, $uid) !== 1) {
        throw new InvalidArgumentException('Invalid user id');
    }
    return DATA_DIR . '/users/' . $uid . '.json';
}

/** All of a visitor's snippets, as a list of arrays. */
function load_entries(string $uid): array
{
    $path = entries_path($uid);
    if (!is_file($path)) {
        return [];
    }
    $handle = @fopen($path, 'r');
    if ($handle === false) {
        return [];
    }
    flock($handle, LOCK_SH);
    $raw = stream_get_contents($handle);
    flock($handle, LOCK_UN);
    fclose($handle);

    $entries = json_decode(($raw === false || $raw === '') ? '[]' : $raw, true);
    return is_array($entries) ? array_values(array_filter($entries, 'is_array')) : [];
}

/**
 * Change a visitor's snippets safely.
 * $change receives the current list and must return the new list.
 * The file is locked while this runs, so two saves at once cannot overwrite each other.
 */
function mutate_entries(string $uid, callable $change): bool
{
    if (!ensure_data_dir()) {
        return false;
    }
    $handle = @fopen(entries_path($uid), 'c+');
    if ($handle === false) {
        return false;
    }
    if (!flock($handle, LOCK_EX)) {
        fclose($handle);
        return false;
    }

    $raw = stream_get_contents($handle);
    $entries = json_decode(($raw === false || $raw === '') ? '[]' : $raw, true);
    if (!is_array($entries)) {
        $entries = [];
    }

    $updated = array_values($change($entries));
    $json = json_encode($updated, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $ok = false;
    if ($json !== false) {
        rewind($handle);
        $ok = ftruncate($handle, 0) && fwrite($handle, $json) !== false && fflush($handle);
    }

    flock($handle, LOCK_UN);
    fclose($handle);
    return $ok;
}

function new_entry_id(): string
{
    return bin2hex(random_bytes(6));
}

function find_entry(array $entries, string $id): ?array
{
    foreach ($entries as $entry) {
        if (($entry['id'] ?? '') === $id) {
            return $entry;
        }
    }
    return null;
}

function sorted_by_title(array $entries): array
{
    usort($entries, static fn(array $a, array $b): int => strcasecmp((string) ($a['title'] ?? ''), (string) ($b['title'] ?? '')));
    return $entries;
}

/** Most recently changed first. */
function sorted_by_updated(array $entries): array
{
    usort($entries, static fn(array $a, array $b): int => strcmp((string) ($b['updated_at'] ?? ''), (string) ($a['updated_at'] ?? '')));
    return $entries;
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
