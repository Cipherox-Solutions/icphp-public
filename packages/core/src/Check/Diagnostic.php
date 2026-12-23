<?php

declare(strict_types=1);

namespace Icphp\Core\Check;

/** One problem in a check report: the rule, where it is, what is wrong and how to fix it. */
final readonly class Diagnostic
{
    public function __construct(
        public string $rule,
        public string $source,
        public ?string $file,
        public ?int $line,
        public string $message,
        public string $hint,
    ) {
    }
}
