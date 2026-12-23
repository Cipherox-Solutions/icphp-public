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

    /** One line per problem, `file:line rule: message Fix: hint`; empty when clean. */
    public function brief(): string
    {
        $lines = [];
        foreach ($this->diagnostics() as $d) {
            $lines[] = sprintf('%s%s %s: %s Fix: %s', $d->file ?? '(project)', $d->line === null ? '' : ':' . $d->line, $d->rule, $d->message, $d->hint);
        }
        foreach ($this->phpstan->general as $error) {
            $lines[] = 'phpstan: ' . $error;
        }

        return implode("\n", $lines);
    }

    #[Throws(\JsonException::class)]
    public function toJson(): string
    {
        $diagnostics = $this->diagnostics();
        $report = new \stdClass();
        $report->ok = $this->isClean();
        $report->count = count($diagnostics);
        $report->diagnostics = $diagnostics->toArray();
        $report->errors = $this->phpstan->general->toArray();

        return json_encode($report, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /** Stale generated files first, then PHPStan's findings. */
    private function diagnostics(): DiagnosticList
    {
        $diagnostics = new DiagnosticList();
        foreach ($this->generated->stale as $problem) {
            $diagnostics = $diagnostics->with(new Diagnostic(FixHints::STALE_GENERATED, 'generator', self::pathIn($problem), null, $problem, FixHints::for(FixHints::STALE_GENERATED, null)));
        }
        foreach ($this->phpstan->findings as $finding) {
            $diagnostics = $diagnostics->with(new Diagnostic($finding->rule === '' ? 'phpstan' : $finding->rule, 'phpstan', $finding->file, $finding->line, $finding->message, FixHints::for($finding->rule, $finding->tip)));
        }

        return $diagnostics;
    }

    private static function pathIn(string $problem): ?string
    {
        return preg_match('/^(\S+\.php)\b/', $problem, $match) === 1 ? $match[1] : null;
    }
}
