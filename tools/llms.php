<?php

declare(strict_types=1);

// Writes llms.txt (an index) and llms-full.txt (every README in one file) at the repo root.
// `php tools/llms.php --check` writes nothing and exits 1 when either file is stale.

const REPO = 'https://github.com/Cipherox-Solutions/icphp-public';
const BRANCH = 'main';

$root = dirname(__DIR__);
$check = in_array('--check', $argv, true);

function read(string $path): string
{
    $content = file_get_contents($path);
    if ($content === false) {
        throw new RuntimeException("Cannot read $path");
    }

    return str_replace("\r\n", "\n", $content);
}

/** The first prose paragraph after the title, on one line. */
function summary(string $markdown): string
{
    foreach (preg_split('/\n{2,}/', $markdown) ?: [] as $block) {
        $block = trim($block);
        if ($block === '' || str_starts_with($block, '#') || str_starts_with($block, '```') || str_starts_with($block, '|') || str_starts_with($block, '-')) {
            continue;
        }

        return rtrim(trim((string) preg_replace('/\s+/', ' ', $block)), ':');
    }

    throw new RuntimeException('A README has no summary paragraph.');
}

function title(string $markdown): string
{
    if (preg_match('/^# (.+)$/m', $markdown, $match) !== 1) {
        throw new RuntimeException('A README has no title.');
    }

    return trim($match[1]);
}

/** @return list<string> README paths relative to the root, the main one first */
function readmes(string $root): array
{
    $found = glob($root . '/packages/*/README.md') ?: [];
    sort($found);
    $paths = ['README.md'];
    foreach ($found as $file) {
        $paths[] = substr($file, strlen($root) + 1);
    }

    return $paths;
}

$paths = readmes($root);
$main = read($root . '/README.md');

$index = "# Ironclad PHP\n\n> " . summary($main) . "\n\n";
$index .= "Ironclad PHP (icphp) is a strict PHP preset. A generated app carries an AGENTS.md with the rules, the commands and how to add an action, a space or a surface; `./<app> check` must pass before a task is done.\n\n";
$index .= "## Docs\n\n";
foreach ($paths as $path) {
    $markdown = read($root . '/' . $path);
    $index .= sprintf("- [%s](%s/blob/%s/%s): %s\n", title($markdown), REPO, BRANCH, $path, summary($markdown));
}
$index .= "\n## Optional\n\n- [All the docs in one file](" . REPO . '/blob/' . BRANCH . "/llms-full.txt): every README below, for loading in one go.\n";

$full = "# Ironclad PHP: full documentation\n\nGenerated from the READMEs by tools/llms.php. Each section starts with its source file.\n";
foreach ($paths as $path) {
    $full .= "\n---\n\nSource: $path\n\n" . rtrim(read($root . '/' . $path)) . "\n";
}

$outputs = ['llms.txt' => $index, 'llms-full.txt' => $full];
$stale = [];
foreach ($outputs as $name => $content) {
    $target = $root . '/' . $name;
    $current = is_file($target) ? read($target) : null;
    if ($current === $content) {
        continue;
    }
    if ($check) {
        $stale[] = $name;
        continue;
    }
    file_put_contents($target, $content);
    echo "wrote $name\n";
}

if ($stale !== []) {
    fwrite(STDERR, 'Stale: ' . implode(', ', $stale) . ". Run `php tools/llms.php` and commit.\n");
    exit(1);
}
