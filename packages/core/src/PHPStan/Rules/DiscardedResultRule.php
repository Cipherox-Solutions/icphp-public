<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan\Rules;

use Icphp\Core\Result;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\VerbosityLevel;

/**
 * Warning: a call that returns a Result must have its Result checked, not dropped.
 *
 * @implements Rule<Node\Stmt\Expression>
 */
final readonly class DiscardedResultRule implements Rule
{
    public const string IDENTIFIER = 'icphp.discardedResult';

    #[\Override]
    public function getNodeType(): string
    {
        return Node\Stmt\Expression::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $call = $node->expr;
        if (!($call instanceof Node\Expr\MethodCall || $call instanceof Node\Expr\NullsafeMethodCall
            || $call instanceof Node\Expr\StaticCall || $call instanceof Node\Expr\FuncCall)) {
            return [];
        }
        $type = TypeCombinator::removeNull($scope->getType($call));
        if ($type->getObjectClassNames() === [] || !(new ObjectType(Result::class))->isSuperTypeOf($type)->yes()) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf('The %s this call returns is discarded. Check it with isOk() or isErr().', $type->describe(VerbosityLevel::typeOnly())))
                ->identifier(self::IDENTIFIER)
                ->build(),
        ];
    }
}
