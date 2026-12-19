<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan\Throws;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\MethodReturnStatementsNode;
use PHPStan\Rules\Exceptions\MissingCheckedExceptionInThrowsCheck;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * A method that throws a checked exception declares it with #[Throws] (or @throws in vendor-style code).
 *
 * @implements Rule<MethodReturnStatementsNode>
 */
final readonly class MissingMethodThrowsRule implements Rule
{
    public function __construct(private MissingCheckedExceptionInThrowsCheck $check)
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
        $method = $node->getMethodReflection();
        $throwType = ThrowsAttribute::throwType($method->getThrowType(), ...$method->getAttributes());
        $errors = [];
        foreach ($this->check->check($throwType, $node->getStatementResult()->getThrowPoints()) as [$className, $throwPoint]) {
            $errors[] = RuleErrorBuilder::message(sprintf(
                'Method %s::%s() throws checked exception %s but does not declare it. Add #[Throws(%s::class)].',
                $method->getDeclaringClass()->getDisplayName(),
                $method->getName(),
                $className,
                $className,
            ))->line($throwPoint->getStartLine())->identifier('icphp.missingThrows')->build();
        }

        return $errors;
    }
}
