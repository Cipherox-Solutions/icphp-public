<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan\Throws;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FunctionReturnStatementsNode;
use PHPStan\Rules\Exceptions\MissingCheckedExceptionInThrowsCheck;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * A function that throws a checked exception declares it with #[Throws].
 *
 * @implements Rule<FunctionReturnStatementsNode>
 */
final readonly class MissingFunctionThrowsRule implements Rule
{
    public function __construct(private MissingCheckedExceptionInThrowsCheck $check)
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
        $throwType = ThrowsAttribute::throwType($function->getThrowType(), ...$function->getAttributes());
        $errors = [];
        foreach ($this->check->check($throwType, $node->getStatementResult()->getThrowPoints()) as [$className, $throwPoint]) {
            $errors[] = RuleErrorBuilder::message(sprintf(
                'Function %s() throws checked exception %s but does not declare it. Add #[Throws(%s::class)].',
                $function->getName(),
                $className,
                $className,
            ))->line($throwPoint->getStartLine())->identifier('icphp.missingThrows')->build();
        }

        return $errors;
    }
}
