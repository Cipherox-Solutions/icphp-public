<?php

declare(strict_types=1);

namespace Icphp\Core\Generator;

use Icphp\Core\StringList;
use PhpParser\Node;
use PhpParser\NodeVisitorAbstract;

/** Collects class declarations and class references of one file; names are already resolved. */
final class FileVisitor extends NodeVisitorAbstract
{
    private ClassInfoMap $classes;

    private ReferenceList $references;

    public function __construct(private readonly string $file, private readonly bool $generated)
    {
        $this->classes = new ClassInfoMap();
        $this->references = new ReferenceList();
    }

    #[\Override]
    public function enterNode(Node $node): null
    {
        if ($node instanceof Node\Stmt\ClassLike) {
            $this->recordClass($node);
        }
        if ($node instanceof Node\Name\FullyQualified && $this->isClassReference($node)) {
            $this->references = $this->references->with(new Reference($node->toString(), $this->file, $node->getStartLine()));
        }

        return null;
    }

    public function classes(): ClassInfoMap
    {
        return $this->classes;
    }

    public function references(): ReferenceList
    {
        return $this->references;
    }

    private function isClassReference(Node\Name $name): bool
    {
        $parent = $name->getAttribute('parent');

        return !($parent instanceof Node\Expr\FuncCall || $parent instanceof Node\Expr\ConstFetch);
    }

    private function recordClass(Node\Stmt\ClassLike $node): void
    {
        $name = $node->namespacedName?->toString();
        if ($name === null) {
            return;
        }
        $attributes = [];
        foreach ($node->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $attributes[] = $attribute->name->toString();
            }
        }
        $stringable = $node->getMethod('__tostring') !== null;
        $parent = null;
        if ($node instanceof Node\Stmt\Class_) {
            $parent = $node->extends?->toString();
            foreach ($node->implements as $interface) {
                $stringable = $stringable || $interface->toString() === 'Stringable';
            }
        }
        $this->classes = $this->classes->with($name, new ClassInfo(
            name: $name,
            file: $this->file,
            kind: match (true) {
                $node instanceof Node\Stmt\Interface_ => ClassLikeKind::InterfaceKind,
                $node instanceof Node\Stmt\Trait_ => ClassLikeKind::TraitKind,
                $node instanceof Node\Stmt\Enum_ => ClassLikeKind::EnumKind,
                default => ClassLikeKind::ClassKind,
            },
            abstract: $node instanceof Node\Stmt\Class_ && $node->isAbstract(),
            final: $node instanceof Node\Stmt\Class_ && $node->isFinal(),
            readonly: $node instanceof Node\Stmt\Class_ && $node->isReadonly(),
            parent: $parent,
            attributes: new StringList(...$attributes),
            stringable: $stringable,
            backedEnum: $node instanceof Node\Stmt\Enum_ && $node->scalarType !== null,
            generated: $this->generated,
        ));
    }
}
