<?php

declare(strict_types=1);

namespace Icphp\Actions\PHPStan;

use Icphp\Actions\Attribute\Action;
use Icphp\Actions\Attribute\Permission;
use Icphp\Actions\Attribute\PublicAccess;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Deny by default, caught before runtime: every #[Action] states who may call it.
 *
 * @implements Rule<InClassNode>
 */
final readonly class ActionAccessRule implements Rule
{
    #[\Override]
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $attributes = [];
        foreach ($node->getOriginalNode()->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $attributes[] = ltrim($attribute->name->toString(), '\\');
            }
        }
        if (!in_array(Action::class, $attributes, true)) {
            return [];
        }
        $hasPermission = in_array(Permission::class, $attributes, true);
        $isPublic = in_array(PublicAccess::class, $attributes, true);
        if ($hasPermission xor $isPublic) {
            return [];
        }
        $name = $node->getClassReflection()->getDisplayName();
        $message = $hasPermission
            ? sprintf('Action %s has both #[Permission] and #[PublicAccess]; keep one.', $name)
            : sprintf('Action %s has neither #[Permission] nor #[PublicAccess]; every action must say who may call it.', $name);

        return [RuleErrorBuilder::message($message)->identifier('icphp.actionWithoutAccess')->build()];
    }
}
