<?php
/**
 * CodeLIB - saving and loading snippets.
 *
 * Each account has its own file: <app folder>/data/users/<account id>.json
 * and a small profile (display name): <app folder>/data/profiles/<account id>.json
 *
 * An account can only ever write to its own file: every page passes in the id of
 * the signed-in account, never an id taken from the request.
 */

declare(strict_types=1);

if (realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    http_response_code(403);
    exit;
}

function ensure_data_dir(): bool
{
    foreach (['users', 'profiles'] as $folder) {
        $dir = data_dir() . '/' . $folder;
        if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
            return false;
        }
    }
    return true;
}

function entries_path(string $uid): string
{
    if (preg_match(UID_PATTERN, $uid) !== 1) {
        throw new InvalidArgumentException('Invalid account id');
    }
    return data_dir() . '/users/' . $uid . '.json';
}

/** All of one account's snippets, as a list of arrays. */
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
 * Change one account's snippets safely.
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

/** Ids of every account that has saved snippets. */
function user_ids(): array
{
    $files = glob(data_dir() . '/users/*.json') ?: [];
    $ids = [];
    foreach ($files as $file) {
        $uid = basename($file, '.json');
        if (preg_match(UID_PATTERN, $uid) === 1) {
            $ids[] = $uid;
        }
    }
    return $ids;
}

/* ---------------------------------------------------------------------------
   Profiles: the name shown next to an account's snippets
   ------------------------------------------------------------------------ */

function profile_path(string $uid): string
{
    if (preg_match(UID_PATTERN, $uid) !== 1) {
        throw new InvalidArgumentException('Invalid account id');
    }
    return data_dir() . '/profiles/' . $uid . '.json';
}

/** Remember the display name for an account (called every time the account signs in). */
function save_profile(string $uid, string $name): void
{
    if (!ensure_data_dir()) {
        return;
    }
    $json = json_encode(['name' => $name, 'updated_at' => gmdate('c')], JSON_UNESCAPED_UNICODE);
    if ($json !== false) {
        @file_put_contents(profile_path($uid), $json, LOCK_EX);
    }
}

/** The display name for an account, or a neutral fallback. */
function profile_name(string $uid): string
{
    static $cache = [];
    if (isset($cache[$uid])) {
        return $cache[$uid];
    }

    $name = 'CodeLIB member';
    $path = profile_path($uid);
    if (is_file($path)) {
        $raw = @file_get_contents($path);
        $data = $raw === false ? null : json_decode($raw, true);
        if (is_array($data) && isset($data['name']) && is_string($data['name']) && trim($data['name']) !== '') {
            $name = $data['name'];
        }
    }

    $cache[$uid] = $name;
    return $name;
}
