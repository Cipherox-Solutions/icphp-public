<?php

declare(strict_types=1);

namespace Icphp\Core\Check;

use Icphp\Core\Attribute\Throws;
use Icphp\Core\Generator\GenerationReport;

/**
 * The machine-readable result of `icphp-core check --format=json`: every problem with a rule id, file, line,
 * message and a fix hint, so an agent can correct itself. Stale generated files come first.
 */
final readonly class JsonReport
{
    public function __construct(private GenerationReport $generated, private PhpstanResult $phpstan)
    {
    }

    public function isClean(): bool
    {
        return $this->generated->isClean() && $this->phpstan->findings->isEmpty() && $this->phpstan->general->isEmpty();
    }

    #[Throws(\JsonException::class)]
    public function toJson(): string
    {
        $diagnostics = [];
        foreach ($this->generated->stale as $problem) {
            $diagnostics[] = self::diagnostic(FixHints::STALE_GENERATED, 'generator', self::pathIn($problem), null, $problem, FixHints::for(FixHints::STALE_GENERATED, null));
        }
        foreach ($this->phpstan->findings as $finding) {
            $rule = $finding->rule === '' ? 'phpstan' : $finding->rule;
            $diagnostics[] = self::diagnostic($rule, 'phpstan', $finding->file, $finding->line, $finding->message, FixHints::for($finding->rule, $finding->tip));
        }
        $report = new \stdClass();
        $report->ok = $this->isClean();
        $report->count = count($diagnostics);
        $report->diagnostics = $diagnostics;
        $report->errors = $this->phpstan->general->toArray();

        return json_encode($report, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    private static function pathIn(string $problem): ?string
    {
        return preg_match('/^(\S+\.php)\b/', $problem, $match) === 1 ? $match[1] : null;
    }

    private static function diagnostic(string $rule, string $source, ?string $file, ?int $line, string $message, string $hint): \stdClass
    {
        $diagnostic = new \stdClass();
        $diagnostic->rule = $rule;
        $diagnostic->source = $source;
        $diagnostic->file = $file;
        $diagnostic->line = $line;
        $diagnostic->message = $message;
        $diagnostic->hint = $hint;

        return $diagnostic;
    }
}
