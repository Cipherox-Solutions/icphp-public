<?php

declare(strict_types=1);

namespace Icphp\Core\Check;

/** One PHPStan error: the rule identifier (empty when PHPStan gave none), where, what, and PHPStan's own tip. */
final readonly class PhpstanFinding
{
    public function __construct(
        public string $rule,
        public string $file,
        public ?int $line,
        public string $message,
        public ?string $tip,
    ) {
    }
}
