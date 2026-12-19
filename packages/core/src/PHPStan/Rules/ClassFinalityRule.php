<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan\Rules;

use Icphp\Core\Attribute\Open;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Every class is final, abstract, or marked #[Open] on purpose.
 *
 * @implements Rule<InClassNode>
 */
final readonly class ClassFinalityRule implements Rule
{
    #[\Override]
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $class = $node->getClassReflection();
        if (!$class->isClass() || $class->isAnonymous() || $class->isFinalByKeyword() || $class->isAbstract()) {
            return [];
        }
        foreach ($class->getAttributes() as $attribute) {
            if ($attribute->getName() === Open::class) {
                return [];
            }
        }

        return [
            RuleErrorBuilder::message(sprintf('Class %s must be final, abstract, or marked #[Open] to allow subclasses.', $class->getDisplayName()))
                ->identifier('icphp.classNotFinal')
                ->build(),
        ];
    }
}
