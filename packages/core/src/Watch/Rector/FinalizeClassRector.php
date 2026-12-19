<?php

declare(strict_types=1);

namespace Icphp\Core\Watch\Rector;

use Icphp\Core\Attribute\Open;
use Icphp\Core\StringList;
use PhpParser\Modifiers;
use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use Rector\Contract\Rector\ConfigurableRectorInterface;
use Rector\Rector\AbstractRector;
use Rector\RuleDoc\CodeSample\ConfiguredCodeSample;
use Rector\RuleDoc\RuleDefinition;

/** Makes classes final unless they are abstract, marked #[Open], or extended by another project class. */
final class FinalizeClassRector extends AbstractRector implements ConfigurableRectorInterface
{
    private StringList $extendedClasses;

    public function __construct()
    {
        $this->extendedClasses = new StringList();
    }

    #[\Override]
    public function configure(array $configuration): void
    {
        $this->extendedClasses = StringList::fromIterable($configuration);
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Make classes final unless abstract, #[Open] or extended in the project.', [
            new ConfiguredCodeSample('class Invoice {}', 'final class Invoice {}', ['App\\Base']),
        ]);
    }

    #[\Override]
    public function getNodeTypes(): array
    {
        return [Class_::class];
    }

    #[\Override]
    public function refactor(Node $node): ?Node
    {
        if (!$node instanceof Class_ || $node->isFinal() || $node->isAbstract() || $node->isAnonymous() || $this->isOpen($node)) {
            return null;
        }
        $name = $node->namespacedName?->toString() ?? $this->getName($node);
        if ($name === null || $this->extendedClasses->contains($name)) {
            return null;
        }
        $node->flags |= Modifiers::FINAL;

        return $node;
    }

    private function isOpen(Class_ $node): bool
    {
        foreach ($node->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($this->isName($attribute->name, Open::class)) {
                    return true;
                }
            }
        }

        return false;
    }
}
