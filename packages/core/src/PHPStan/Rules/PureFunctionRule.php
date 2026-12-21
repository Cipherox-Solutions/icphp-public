<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan\Rules;

use Icphp\Core\PHPStan\PureCheck;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FunctionReturnStatementsNode;
use PHPStan\Rules\Rule;

/**
 * A #[Pure] function has no side effects.
 *
 * @implements Rule<FunctionReturnStatementsNode>
 */
final readonly class PureFunctionRule implements Rule
{
    public function __construct(private PureCheck $check)
    {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return FunctionReturnStatementsNode::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $function = $node->getFunctionReflection();
        if (!PureCheck::isMarked(...$function->getAttributes())) {
            return [];
        }

        $description = sprintf('Function %s()', $function->getName());
        $errors = [];
        foreach ($node->getImpurePoints() as $point) {
            if (!$this->check->isTrusted($point)) {
                $errors[] = PureCheck::error($description, $point);
            }
        }

        return $errors;
    }
}
