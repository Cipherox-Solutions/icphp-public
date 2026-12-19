<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan\Rules;

use Icphp\Core\PHPStan\GeneratedFiles;
use Icphp\Core\PHPStan\TypeNodes;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\ClassPropertyNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Public properties hold typed classes, never array or iterable. Promoted properties are reported by NoArrayInPublicApiRule.
 *
 * @implements Rule<ClassPropertyNode>
 */
final readonly class NoArrayPublicPropertyRule implements Rule
{
    public function __construct(private GeneratedFiles $generatedFiles)
    {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return ClassPropertyNode::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $type = $node->getNativeTypeNode();
        if (!$node->isPublic() || $node->isPromoted() || $node->getClassReflection()->isAnonymous()
            || !($type instanceof Node\Identifier || $type instanceof Node\ComplexType)
            || !TypeNodes::mentions($type, 'array', 'iterable')
            || $this->generatedFiles->contains($scope->getFile())) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                'Public property %s::$%s is array or iterable. Use a generated List or Map, or a DTO, instead.',
                $node->getClassReflection()->getDisplayName(),
                $node->getName(),
            ))->identifier(NoArrayInPublicApiRule::IDENTIFIER)->build(),
        ];
    }
}
