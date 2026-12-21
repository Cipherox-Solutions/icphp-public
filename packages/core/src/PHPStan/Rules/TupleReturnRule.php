<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan\Rules;

use Icphp\Core\PHPStan\GeneratedFiles;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;

/**
 * Warning: no Go-style [$value, $error] tuples. A two-item list literal is reported when it is returned
 * and one item is null, a Throwable, or an object whose class name ends in Error.
 * Limits: tuples built in a variable first, or with other error shapes (strings, codes), are not seen.
 *
 * @implements Rule<Node\Stmt\Return_>
 */
final readonly class TupleReturnRule implements Rule
{
    public const string IDENTIFIER = 'icphp.tupleReturn';

    public function __construct(private GeneratedFiles $generatedFiles)
    {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return Node\Stmt\Return_::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $tuple = $node->expr;
        if (!$tuple instanceof Node\Expr\Array_ || count($tuple->items) !== 2 || $this->generatedFiles->contains($scope->getFile())) {
            return [];
        }
        foreach ($tuple->items as $item) {
            if ($item->key !== null || $item->unpack || $item->byRef) {
                return [];
            }
        }
        foreach ($tuple->items as $item) {
            if (self::isErrorSlot($scope->getType($item->value))) {
                return [
                    RuleErrorBuilder::message('A [$value, $error] tuple is returned. Return a generated Result, or throw, instead.')
                        ->identifier(self::IDENTIFIER)
                        ->build(),
                ];
            }
        }

        return [];
    }

    private static function isErrorSlot(Type $type): bool
    {
        if ($type->isNull()->yes()) {
            return true;
        }
        if ((new ObjectType(\Throwable::class))->isSuperTypeOf($type)->yes()) {
            return true;
        }
        $classNames = $type->getObjectClassNames();

        return $classNames !== [] && array_all($classNames, static fn (string $name): bool => str_ends_with($name, 'Error'));
    }
}
