<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan\Rules;

use Icphp\Core\PHPStan\GeneratedFiles;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Constant\ConstantBooleanType;

/**
 * Warning: null is a real state ("no middle name"), never "it failed". Reported: an `if` that checks a
 * call or value for false and then returns null, which turns a failure into a missing value.
 * Limits: it sees only that pattern (plus FailureReturnRule's null from a catch block); a nullable
 * return chosen for other failure reasons is left to review.
 *
 * @implements Rule<Node\Stmt\If_>
 */
final readonly class NullableFailureRule implements Rule
{
    public const string IDENTIFIER = 'icphp.nullableFailure';

    public function __construct(private GeneratedFiles $generatedFiles)
    {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return Node\Stmt\If_::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if (!self::returnsNull(...$node->stmts) || !$this->checksForFalse($node->cond, $scope) || $this->generatedFiles->contains($scope->getFile())) {
            return [];
        }

        return [
            RuleErrorBuilder::message('A false failure is turned into null. Keep null for real states: return a generated Result, or throw, instead.')
                ->identifier(self::IDENTIFIER)
                ->build(),
        ];
    }

    private static function returnsNull(Node\Stmt ...$statements): bool
    {
        foreach ($statements as $statement) {
            if ($statement instanceof Node\Stmt\Return_ && $statement->expr instanceof Node\Expr\ConstFetch && $statement->expr->name->toLowerString() === 'null') {
                return true;
            }
        }

        return false;
    }

    private function checksForFalse(Node\Expr $condition, Scope $scope): bool
    {
        if ($condition instanceof Node\Expr\BinaryOp\BooleanOr) {
            return $this->checksForFalse($condition->left, $scope) || $this->checksForFalse($condition->right, $scope);
        }
        if ($condition instanceof Node\Expr\BinaryOp\Identical || $condition instanceof Node\Expr\BinaryOp\Equal) {
            return self::isFalse($condition->left) || self::isFalse($condition->right);
        }
        if ($condition instanceof Node\Expr\BooleanNot) {
            $type = $scope->getType($condition->expr);

            // `!$x` where $x is string|false or similar, not a plain bool.
            return $type->isBoolean()->maybe() && $type->isSuperTypeOf(new ConstantBooleanType(false))->yes();
        }

        return false;
    }

    private static function isFalse(Node\Expr $expr): bool
    {
        return $expr instanceof Node\Expr\ConstFetch && $expr->name->toLowerString() === 'false';
    }
}
