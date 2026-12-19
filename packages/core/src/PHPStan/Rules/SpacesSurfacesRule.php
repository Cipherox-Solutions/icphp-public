<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan\Rules;

use Icphp\Core\PHPStan\TypeNodes;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Domain code (Spaces) never depends on delivery code (Surfaces): Surfaces call Spaces, not the reverse.
 *
 * @implements Rule<Node\Name>
 */
final readonly class SpacesSurfacesRule implements Rule
{
    public function __construct(private string $spacesSegment, private string $surfacesSegment)
    {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return Node\Name::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $namespace = $scope->getNamespace();
        $name = $node->toString();
        if ($namespace === null
            || !TypeNodes::hasNamespaceSegment($namespace, $this->spacesSegment)
            || !TypeNodes::hasNamespaceSegment($name, $this->surfacesSegment)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf('%s code in %s must not depend on %s code: %s.', $this->spacesSegment, $namespace, $this->surfacesSegment, $name))
                ->identifier('icphp.spacesDependOnSurfaces')
                ->build(),
        ];
    }
}
