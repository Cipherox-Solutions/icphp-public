<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan\Rules;

use Icphp\Core\PHPStan\GeneratedFiles;
use Icphp\Core\PHPStan\TypeNodes;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InFunctionNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Named functions are public API too: no array or iterable in their signatures.
 *
 * @implements Rule<InFunctionNode>
 */
final readonly class NoArrayInPublicFunctionRule implements Rule
{
    public function __construct(private GeneratedFiles $generatedFiles)
    {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return InFunctionNode::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if ($this->generatedFiles->contains($scope->getFile())) {
            return [];
        }
        $function = $node->getOriginalNode();
        $types = [$function->returnType];
        foreach ($function->params as $param) {
            $types[] = $param->type;
        }
        if (!array_any($types, static fn (Node\Identifier|Node\Name|Node\ComplexType|null $type): bool => TypeNodes::mentions($type, 'array', 'iterable'))) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                'Function %s() uses array or iterable in its signature. Use a generated List or Map, or a DTO, instead.',
                $node->getFunctionReflection()->getName(),
            ))->identifier(NoArrayInPublicApiRule::IDENTIFIER)->build(),
        ];
    }
}
