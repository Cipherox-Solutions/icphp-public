<?php

declare(strict_types=1);

// The rule table in the generated AGENTS.md must list every `icphp.*` rule id the PHPStan rules report, with the
// fix hint `icphp-core check --format=json` prints. Exits 1 and says what differs.

$root = dirname(__DIR__);

function text(string $path): string
{
    $content = file_get_contents($path);
    if ($content === false) {
        throw new RuntimeException("Cannot read $path");
    }

    return str_replace("\r\n", "\n", $content);
}

$reported = ['icphp.staleGenerated'];
foreach (glob($root . '/packages/*/src', GLOB_ONLYDIR) ?: [] as $source) {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
        if (!$file instanceof SplFileInfo || $file->getExtension() !== 'php' || !str_contains(str_replace('\\', '/', $file->getPathname()), '/PHPStan/')) {
            continue;
        }
        preg_match_all("/'(icphp\.\w+)'/", text($file->getPathname()), $match);
        array_push($reported, ...$match[1]);
    }
}
$reported = array_values(array_unique($reported));
sort($reported);

$hints = text($root . '/packages/core/src/Check/FixHints.php');
preg_match_all("/'(icphp\.\w+)' => '((?:[^'\\\\]|\\\\.)*)',/", $hints, $rows, PREG_SET_ORDER);
$hinted = ['icphp.staleGenerated'];
$table = text($root . '/packages/installer/stubs/root/AGENTS.md.stub');
$problems = [];
foreach ($rows as [, $id, $hint]) {
    $hinted[] = $id;
    $line = '| `' . $id . '` | ' . str_replace('|', '\|', str_replace("\\'", "'", $hint)) . ' |';
    if (!str_contains($table, $line)) {
        $problems[] = "AGENTS.md.stub: the row for $id is missing or differs from FixHints: $line";
    }
}
sort($hinted);
foreach (array_diff($reported, $hinted) as $id) {
    $problems[] = "FixHints has no hint for $id";
}
foreach (array_diff($hinted, $reported) as $id) {
    $problems[] = "FixHints knows $id but no PHPStan rule reports it";
}
if (!str_contains($table, '| `icphp.staleGenerated` |')) {
    $problems[] = 'AGENTS.md.stub: the row for icphp.staleGenerated is missing';
}

if ($problems !== []) {
    fwrite(STDERR, implode("\n", $problems) . "\n");
    exit(1);
}
echo count($reported) . " rule ids match.\n";
