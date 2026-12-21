<?php

declare(strict_types=1);

namespace Icphp\Mcp;

use Icphp\Actions\Inspect\Inspector;
use Icphp\Core\Process\Process;
use Icphp\Core\StringList;
use PhpMcp\Schema\Tool;
use PhpMcp\Schema\ToolAnnotations;
use PhpMcp\Server\Registry;

/**
 * Read-only tools that let a coding agent look at the app it is changing: its actions, permissions and spaces,
 * and the project's `check` as JSON (rule id, file, line, message, fix hint). Development only: the app decides
 * whether to offer them. Each tool is one call into the Inspector or the check command; there is no logic here.
 */
final readonly class DevTools
{
    /** $checkCommand runs from $root and prints the JSON report of `icphp-core check --format=json`. */
    public function __construct(private Inspector $inspector, private string $root, private StringList $checkCommand)
    {
    }

    public function has(string $name): bool
    {
        return DevTool::tryFrom($name) !== null;
    }

    public function register(Registry $registry): void
    {
        $handler = static function (): never {
            throw new \LogicException('ActionDispatcher answers every dev tool; this handler never runs.');
        };
        foreach (DevTool::cases() as $tool) {
            $registry->registerTool(
                Tool::make($tool->value, ['type' => 'object', 'properties' => [], 'required' => null], $tool->description(), ToolAnnotations::make(readOnlyHint: true)),
                $handler,
                true,
            );
        }
    }

    public function call(string $name): DevToolResult
    {
        $tool = DevTool::tryFrom($name) ?? throw new \InvalidArgumentException(sprintf('No dev tool "%s".', $name));

        return match ($tool) {
            DevTool::Actions => new DevToolResult($this->inspector->actionsJson(), false),
            DevTool::Permissions => new DevToolResult($this->inspector->permissionsJson(), false),
            DevTool::Spaces => new DevToolResult($this->inspector->spacesJson(), false),
            DevTool::Check => $this->check(),
        };
    }

    private function check(): DevToolResult
    {
        $result = Process::run($this->root, $this->checkCommand);
        if (!in_array($result->exitCode, [0, 1], true) || !str_starts_with(ltrim($result->stdout), '{')) {
            return new DevToolResult("The check could not run:\n" . $result->output(), true);
        }

        return new DevToolResult(trim($result->stdout), $result->exitCode !== 0);
    }
}
