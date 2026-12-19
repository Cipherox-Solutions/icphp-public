<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan\Rules;

use Icphp\Core\PHPStan\TypeNodes;
use PhpParser\Node;
use Icphp\Core\StringList;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * DTOs (classes in a namespace segment such as Dto) are final readonly classes.
 *
 * @implements Rule<InClassNode>
 */
final readonly class DtoFinalReadonlyRule implements Rule
{
    public function __construct(private StringList $dtoSegments)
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
        if (!$class->isClass() || $class->isAnonymous() || !$this->isDto($class->getName())) {
            return [];
        }
        if ($class->isFinalByKeyword() && $class->isReadOnly()) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf('DTO %s must be a final readonly class.', $class->getDisplayName()))
                ->identifier('icphp.dtoNotFinalReadonly')
                ->build(),
        ];
    }

    private function isDto(string $className): bool
    {
        $namespace = substr($className, 0, (int) strrpos($className, '\\'));

        foreach ($this->dtoSegments as $segment) {
            if (TypeNodes::hasNamespaceSegment($namespace, $segment)) {
                return true;
            }
        }

        return false;
    }
}
