<?php
/**
 * CodeLIB - searching everyone's snippets.
 *
 * Every snippet is visible in Search, whoever wrote it. Reading is open to all
 * visitors; changing a snippet is only possible for the account that owns it.
 */

declare(strict_types=1);

if (realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    http_response_code(403);
    exit;
}

function lower_text(string $text): string
{
    return function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
}

/** Every saved snippet from every account. Each one gets an "owner" (the account id). */
function collect_public_entries(): array
{
    $all = [];
    foreach (user_ids() as $uid) {
        foreach (load_entries($uid) as $entry) {
            if (!isset($entry['id'], $entry['title'], $entry['code'])) {
                continue;
            }
            $entry['owner'] = $uid;
            $all[] = $entry;
        }
    }
    return $all;
}

/**
 * Keep the snippets that match the keywords, language and tags.
 *
 * - every keyword must appear somewhere (title, tags, description, code or language)
 * - every chosen tag must be on the snippet
 * - best matches first (title > tags > description/code); with no keywords, newest first
 */
function filter_entries(array $entries, string $query, string $language, array $tags): array
{
    $words = array_values(array_filter(
        preg_split('/\s+/', lower_text(trim($query))) ?: [],
        static fn(string $word): bool => $word !== ''
    ));

    $found = [];
    foreach ($entries as $entry) {
        if ($language !== '' && (string) ($entry['language'] ?? '') !== $language) {
            continue;
        }

        $entryTags = array_map('strval', (array) ($entry['tags'] ?? []));
        foreach ($tags as $tag) {
            if (!in_array($tag, $entryTags, true)) {
                continue 2;
            }
        }

        $score = 0;
        if ($words) {
            $title    = lower_text((string) ($entry['title'] ?? ''));
            $tagText  = lower_text(implode(' ', $entryTags));
            $desc     = lower_text((string) ($entry['description'] ?? ''));
            $code     = lower_text((string) ($entry['code'] ?? ''));
            $lang     = lower_text((string) ($entry['language'] ?? ''));

            foreach ($words as $word) {
                $points = 0;
                $points += str_contains($title, $word) ? 3 : 0;
                $points += str_contains($tagText, $word) ? 2 : 0;
                $points += str_contains($desc, $word) ? 1 : 0;
                $points += str_contains($code, $word) ? 1 : 0;
                $points += str_contains($lang, $word) ? 1 : 0;
                if ($points === 0) {
                    continue 2;
                }
                $score += $points;
            }
        }

        $entry['score'] = $score;
        $found[] = $entry;
    }

    usort($found, static function (array $a, array $b): int {
        return [$b['score'], (string) ($b['updated_at'] ?? '')] <=> [$a['score'], (string) ($a['updated_at'] ?? '')];
    });
    return $found;
}

/** The most used tags across all snippets, for the tag filter on the Search page. */
function popular_tags(array $entries, int $limit = 30): array
{
    $counts = [];
    foreach ($entries as $entry) {
        foreach ((array) ($entry['tags'] ?? []) as $tag) {
            $tag = (string) $tag;
            $counts[$tag] = ($counts[$tag] ?? 0) + 1;
        }
    }
    uksort($counts, static function (string|int $a, string|int $b) use ($counts): int {
        return [$counts[$b], (string) $a] <=> [$counts[$a], (string) $b];
    });
    return array_map('strval', array_slice(array_keys($counts), 0, $limit));
}
