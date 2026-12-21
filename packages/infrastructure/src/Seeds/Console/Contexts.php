<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Seeds\Console;

use Icphp\Core\StringList;
use Symfony\Component\Console\Input\InputInterface;

/** The --context values of a command, as a list of names. */
final readonly class Contexts
{
    private function __construct() {}

    public static function from(InputInterface $input): StringList
    {
        $values = $input->getOption('context');
        if (!is_array($values)) {
            return new StringList();
        }

        return new StringList(...array_values(array_filter($values, is_string(...))));
    }
}
