<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan\Rules;

use Icphp\Core\PHPStan\ImmutableTypes;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * A class marked #[Immutable], or extending or implementing one, is deeply immutable: every property,
 * inherited ones included, is readonly and holds an immutable type.
 *
 * @implements Rule<InClassNode>
 */
final readonly class ImmutableRule implements Rule
{
    public const string IDENTIFIER = 'icphp.notImmutable';

    public function __construct(private ImmutableTypes $types)
    {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $class = $node->getClassReflection();
        if ($class->isInterface() || $class->isEnum() || !ImmutableTypes::isMarked($class)) {
            return [];
        }
        $property = $this->types->firstMutableProperty($class);
        if ($property === null) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                '%s is #[Immutable], but property $%s is not readonly or holds a mutable type. Make it readonly and use scalars, enums, DateTimeImmutable, generated collections or other immutable classes.',
                $class->getDisplayName(),
                $property,
            ))
                ->identifier(self::IDENTIFIER)
                ->build(),
        ];
    }
}
