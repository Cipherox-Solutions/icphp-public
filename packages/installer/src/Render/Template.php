<?php

declare(strict_types=1);

namespace Icphp\Installer\Render;

/**
 * Renders stub text. `{{name}}` is replaced by a variable. Lines holding only `{{#if expr}}`,
 * `{{#else}}` or `{{/if}}` switch blocks on and off and are dropped from the output.
 */
final readonly class Template
{
    public function render(string $source, Context $context): string
    {
        $output = [];
        /** @var list<array{active: bool, taken: bool}> $stack */
        $stack = [];
        $active = true;

        foreach (explode("\n", $source) as $number => $line) {
            $trimmed = trim($line);

            if (preg_match('/^\{\{#if (.+)\}\}$/', $trimmed, $match) === 1) {
                $taken = $active && $context->test($match[1]);
                $stack[] = ['active' => $active, 'taken' => $taken];
                $active = $taken;
                continue;
            }
            if ($trimmed === '{{#else}}') {
                $frame = end($stack);
                if ($frame === false) {
                    throw new \LogicException(sprintf('Line %d: {{#else}} without {{#if}}.', $number + 1));
                }
                $active = $frame['active'] && !$frame['taken'];
                continue;
            }
            if ($trimmed === '{{/if}}') {
                $frame = array_pop($stack);
                if ($frame === null) {
                    throw new \LogicException(sprintf('Line %d: {{/if}} without {{#if}}.', $number + 1));
                }
                $active = $frame['active'];
                continue;
            }

            if ($active) {
                $output[] = preg_replace_callback(
                    '/\{\{([a-zA-Z][a-zA-Z0-9_]*)\}\}/',
                    static fn (array $m): string => $context->var($m[1]),
                    $line,
                ) ?? throw new \LogicException(sprintf('Line %d: template substitution failed.', $number + 1));
            }
        }

        if ($stack !== []) {
            throw new \LogicException('Unclosed {{#if}} block.');
        }

        return implode("\n", $output);
    }
}
