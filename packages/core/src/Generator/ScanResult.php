<?php

declare(strict_types=1);

namespace Icphp\Core\Generator;

use Icphp\Core\StringList;
use Icphp\Core\StringMap;

/** Everything the scanner found: declared classes, class references and generated files. */
final readonly class ScanResult
{
    public function __construct(
        public ClassInfoMap $classes,
        public ReferenceList $references,
        public StringList $generatedFiles,
    ) {
    }

    public function merge(self $other): self
    {
        $classes = $this->classes;
        foreach ($other->classes as $name => $info) {
            if (!$classes->has($name)) {
                $classes = $classes->with($name, $info);
            }
        }

        return new self($classes, $this->references->withAll($other->references), $this->generatedFiles->withAll($other->generatedFiles));
    }

    public function handWritten(string $className): ?ClassInfo
    {
        if (!$this->classes->has($className)) {
            return null;
        }
        $info = $this->classes->get($className);

        return $info->generated ? null : $info;
    }

    /** Namespaces that hold at least one hand-written class: the project's own namespaces. */
    public function projectNamespaces(): StringMap
    {
        $namespaces = new StringMap();
        foreach ($this->classes as $info) {
            $namespace = Names::namespaceOf($info->name);
            if (!$info->generated && !$namespaces->has($namespace)) {
                $namespaces = $namespaces->with($namespace, dirname($info->file));
            }
        }

        return $namespaces;
    }

    public function handWrittenWithShortName(string $shortName): StringList
    {
        $matches = new StringList();
        foreach ($this->classes as $info) {
            if (!$info->generated && Names::shortName($info->name) === $shortName) {
                $matches = $matches->with($info->name);
            }
        }

        return $matches;
    }

    /** Classes that some project class extends: they must never be made final. */
    public function extendedClasses(): StringList
    {
        $parents = [];
        foreach ($this->classes as $info) {
            if ($info->parent !== null) {
                $parents[] = $info->parent;
            }
        }
        $parents = array_values(array_unique($parents));
        sort($parents);

        return new StringList(...$parents);
    }
}
