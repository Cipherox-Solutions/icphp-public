<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan\Rules;

use Icphp\Core\PHPStan\ClassFacts;
use Icphp\Core\PHPStan\GeneratedFiles;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * A match or switch whose arms compare against two or more constants of one class treats them as a
 * fixed set of values: that set is an enum, and an enum match is checked for exhaustiveness.
 *
 * Constants of classes outside the project (PHP or a package) are not reported: they cannot become enums.
 *
 * @implements Rule<Node>
 */
final readonly class ConstantMatchRule implements Rule
{
    public function __construct(private GeneratedFiles $generatedFiles)
    {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return Node::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $conditions = match (true) {
            $node instanceof Node\Expr\Match_ => array_merge(...array_map(static fn (Node\MatchArm $arm): array => $arm->conds ?? [], $node->arms)),
            $node instanceof Node\Stmt\Switch_ => array_values(array_filter(array_map(static fn (Node\Stmt\Case_ $case): ?Node\Expr => $case->cond, $node->cases))),
            default => [],
        };
        if ($conditions === [] || $this->generatedFiles->contains($scope->getFile())) {
            return [];
        }
        $counts = [];
        foreach ($conditions as $condition) {
            if (!$condition instanceof Node\Expr\ClassConstFetch || !$condition->class instanceof Node\Name || !$condition->name instanceof Node\Identifier
                || $condition->name->toLowerString() === 'class') {
                continue;
            }
            $class = $scope->resolveTypeByName($condition->class)->getClassReflection();
            if ($class === null || $class->isEnum() || ClassFacts::isOutsideProject($class) || !$scope->getType($condition)->isScalar()->yes()) {
                continue;
            }
            $className = $class->getName();
            $counts[$className] = ($counts[$className] ?? 0) + 1;
        }
        $errors = [];
        foreach ($counts as $className => $count) {
            if ($count >= 2) {
                $errors[] = RuleErrorBuilder::message(sprintf('This %s compares against constants of %s as a fixed set of values. Use an enum instead.', $node instanceof Node\Expr\Match_ ? 'match' : 'switch', $className))
                    ->identifier(ConstantValueSetRule::IDENTIFIER)
                    ->build();
            }
        }

        return $errors;
    }
}
