<?php
/**
 * Snippet of the day
 *
 * Returns one code snippet as JSON. The snippet changes once per day
 * (it is picked by the day of the year), so every visitor sees the same one.
 * Used by home.js on the home page.
 *
 * Example response:
 *   { "title": "...", "language": "JavaScript", "description": "...", "code": "..." }
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache');
header('X-Content-Type-Options: nosniff');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$snippets = [
    [
        'title'       => 'Debounce a function',
        'language'    => 'JavaScript',
        'description' => 'Wait until the user stops typing before running a search.',
        'code'        => "function debounce(fn, delay = 300) {\n  let timer;\n  return (...args) => {\n    clearTimeout(timer);\n    timer = setTimeout(() => fn(...args), delay);\n  };\n}",
    ],
    [
        'title'       => 'Center anything with CSS grid',
        'language'    => 'CSS',
        'description' => 'Two lines to center a child both vertically and horizontally.',
        'code'        => ".center {\n  display: grid;\n  place-items: center;\n}",
    ],
    [
        'title'       => 'Remove duplicates from a list',
        'language'    => 'Python',
        'description' => 'Keep the original order while dropping repeated items.',
        'code'        => "def unique(items):\n    return list(dict.fromkeys(items))\n\nprint(unique([3, 1, 3, 2, 1]))  # [3, 1, 2]",
    ],
    [
        'title'       => 'Read a query string value',
        'language'    => 'JavaScript',
        'description' => 'Grab a value like ?q=loops from the current URL.',
        'code'        => "const params = new URLSearchParams(location.search);\nconst query = params.get('q') ?? '';",
    ],
    [
        'title'       => 'Count rows per tag',
        'language'    => 'SQL',
        'description' => 'See which tags are used the most.',
        'code'        => "SELECT tag, COUNT(*) AS total\nFROM entry_tags\nGROUP BY tag\nORDER BY total DESC;",
    ],
    [
        'title'       => 'Escape user input in PHP',
        'language'    => 'PHP',
        'description' => 'Always escape text before printing it into a page.',
        'code'        => "function e(string \$text): string {\n    return htmlspecialchars(\$text, ENT_QUOTES, 'UTF-8');\n}\n\necho e(\$_GET['q'] ?? '');",
    ],
    [
        'title'       => 'Fetch JSON safely',
        'language'    => 'JavaScript',
        'description' => 'Check the response before you trust it.',
        'code'        => "async function getJson(url) {\n  const res = await fetch(url);\n  if (!res.ok) throw new Error(`HTTP \${res.status}`);\n  return res.json();\n}",
    ],
];

// Same snippet all day (UTC), a different one tomorrow.
$index = (int) gmdate('z') % count($snippets);

echo json_encode($snippets[$index], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
