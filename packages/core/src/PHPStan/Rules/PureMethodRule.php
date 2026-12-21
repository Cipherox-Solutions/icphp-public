<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan\Rules;

use Icphp\Core\PHPStan\PureCheck;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\MethodReturnStatementsNode;
use PHPStan\Rules\Rule;

/**
 * A #[Pure] method has no side effects.
 *
 * @implements Rule<MethodReturnStatementsNode>
 */
final readonly class PureMethodRule implements Rule
{
    public function __construct(private PureCheck $check)
    {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return MethodReturnStatementsNode::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if (!PureCheck::isMarked(...$node->getMethodReflection()->getAttributes())) {
            return [];
        }

        $description = sprintf('Method %s::%s()', $node->getClassReflection()->getDisplayName(), $node->getMethodName());
        $errors = [];
        foreach ($node->getImpurePoints() as $point) {
            if (!$this->check->isTrusted($point)) {
                $errors[] = PureCheck::error($description, $point);
            }
        }

        return $errors;
    }
}
