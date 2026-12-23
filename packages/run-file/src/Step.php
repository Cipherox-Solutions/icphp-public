<?php

declare(strict_types=1);

namespace Icphp\RunFile;

use Icphp\Actions\ActionDefinition;
use Icphp\Actions\Input;

/** One step of a run file, read and resolved: its action and its input with defaults and variables applied. */
final readonly class Step
{
    public function __construct(public int $index, public string $name, public ActionDefinition $action, public Input $input)
    {
    }

    /** "steps[0]": where the step is in the file. */
    public function path(): string
    {
        return sprintf('steps[%d]', $this->index);
    }
}
