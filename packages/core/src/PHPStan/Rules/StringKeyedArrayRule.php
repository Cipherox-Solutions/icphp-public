<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan\Rules;

use Icphp\Core\PHPStan\ClassFacts;
use Icphp\Core\PHPStan\GeneratedFiles;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Structured data is a DTO, not a string-keyed literal array such as ['id' => 1, 'name' => 'Ada'].
 *
 * Reported where such a literal becomes data: returned or yielded, stored in a property, or declared as a
 * constant or property default. Not reported: a literal passed straight to a call (library options), a local
 * variable, a file-level `return` (config files), and methods that implement an interface or parent method
 * declared outside the project, such as jsonSerialize() or getSubscribedEvents(), whose shape is fixed.
 *
 * @implements Rule<Node>
 */
final readonly class StringKeyedArrayRule implements Rule
{
    public const string IDENTIFIER = 'icphp.stringKeyedArray';
    private const string MESSAGE = 'A string-keyed array %s is data without a type. Use a final readonly DTO instead.';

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
        $found = match (true) {
            $node instanceof Node\Stmt\Return_ => $this->returned($node->expr, $scope),
            $node instanceof Node\Expr\ArrowFunction => $this->returned($node->expr, $scope),
            $node instanceof Node\Expr\Yield_ => self::isData($node->value) ? 'yielded' : null,
            ($node instanceof Node\Expr\Assign || $node instanceof Node\Expr\AssignRef)
                && ($node->var instanceof Node\Expr\PropertyFetch || $node->var instanceof Node\Expr\StaticPropertyFetch) => self::isData($node->expr) ? 'stored in a property' : null,
            $node instanceof Node\Stmt\Property => array_any($node->props, static fn (Node\PropertyItem $item): bool => self::isData($item->default)) ? 'as a property default' : null,
            $node instanceof Node\Param && $node->isPromoted() => self::isData($node->default) ? 'as a property default' : null,
            $node instanceof Node\Stmt\ClassConst => array_any($node->consts, static fn (Node\Const_ $constant): bool => self::isData($constant->value)) ? 'as a constant' : null,
            default => null,
        };
        if ($found === null || $this->generatedFiles->contains($scope->getFile())) {
            return [];
        }

        return [RuleErrorBuilder::message(sprintf(self::MESSAGE, $found))->identifier(self::IDENTIFIER)->build()];
    }

    private function returned(?Node\Expr $expr, Scope $scope): ?string
    {
        if (!self::isData($expr) || $scope->getFunction() === null || $this->implementsOutsideContract($scope)) {
            return null;
        }

        return 'returned';
    }

    /** Whether the enclosing method fulfils a method declared by PHP or a package. */
    private function implementsOutsideContract(Scope $scope): bool
    {
        $class = $scope->getClassReflection();
        $function = $scope->getFunction();
        if ($class === null || $function === null || $scope->isInAnonymousFunction()) {
            return false;
        }
        $method = $function->getName();
        $ancestors = [...$class->getInterfaces(), ...$class->getParents()];

        return array_any($ancestors, static fn (ClassReflection $ancestor): bool => $ancestor->hasNativeMethod($method) && ClassFacts::isOutsideProject($ancestor->getNativeMethod($method)->getDeclaringClass()));
    }

    /** A string-keyed literal array, directly or as an item of a literal list. */
    private static function isData(?Node\Expr $expr): bool
    {
        if (!$expr instanceof Node\Expr\Array_) {
            return false;
        }
        foreach ($expr->items as $item) {
            if ($item->key instanceof Node\Scalar\String_ || $item->key instanceof Node\Scalar\InterpolatedString) {
                return true;
            }
            if ($item->key === null && self::isData($item->value)) {
                return true;
            }
        }

        return false;
    }
}
