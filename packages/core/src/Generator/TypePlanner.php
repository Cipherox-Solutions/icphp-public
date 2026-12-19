<?php

declare(strict_types=1);

namespace Icphp\Core\Generator;

use Icphp\Core\Attribute\Throws;
use Icphp\Core\StringList;
use Icphp\Core\StringMap;

/**
 * Decides which classes to generate: every unknown project class name ending in List, Map or Result,
 * plus every fully qualified name in icphp.php. Sources resolve in the generated class's namespace.
 */
final readonly class TypePlanner
{
    public function __construct(private Config $config)
    {
    }

    #[Throws(GeneratorException::class)]
    public function plan(ScanResult $scan): TypeSpecMap
    {
        $wanted = $this->wantedClasses($scan);
        $specs = new TypeSpecMap();
        $problems = new StringList();
        foreach ($wanted as $className => $reference) {
            try {
                $specs = $specs->with($className, $this->spec($className, $reference, $scan, $wanted));
            } catch (GeneratorException $problem) {
                $problems = $problems->with($problem->getMessage());
            }
        }
        if (!$problems->isEmpty()) {
            throw GeneratorException::withProblems($problems);
        }

        return $specs;
    }

    /** Wanted class name => where it was first named ("icphp.php" for configured ones). */
    private function wantedClasses(ScanResult $scan): StringMap
    {
        $projectNamespaces = $scan->projectNamespaces();
        $wanted = new StringMap();
        foreach ($this->config->types->keys() as $configured) {
            if (str_contains($configured, '\\')) {
                $wanted = $wanted->with($configured, Config::FILE);
            }
        }
        foreach ($scan->references as $reference) {
            $className = $reference->className;
            if ($wanted->has($className)
                || CollectionKind::fromClassName($className) === null
                || $scan->handWritten($className) !== null
                || !$projectNamespaces->has(Names::namespaceOf($className))) {
                continue;
            }
            $wanted = $wanted->with($className, sprintf('%s:%d', $this->config->relativePath($reference->file), $reference->line));
        }

        return $wanted;
    }

    #[Throws(GeneratorException::class)]
    private function spec(string $className, string $reference, ScanResult $scan, StringMap $wanted): TypeSpec
    {
        $kind = CollectionKind::fromClassName($className) ?? throw GeneratorException::because(sprintf('%s does not end in List, Map or Result.', $className));
        $override = $this->config->overrideFor($className) ?? new TypeOverride();
        $namespace = Names::namespaceOf($className);
        $base = $kind->baseName($className);
        $value = $override->value ?? $this->source($className, Names::qualify($namespace, $base), $reference, $scan, $wanted, 'value');
        $path = $this->directory($namespace, $value, $scan, $className) . '/' . Names::shortName($className) . '.php';
        if ($override->error !== null && $kind !== CollectionKind::Result) {
            throw GeneratorException::because(sprintf('%s: "error" applies only to Result types.', $className));
        }
        if ($override->key !== null && $kind !== CollectionKind::Map) {
            throw GeneratorException::because(sprintf('%s: "key" applies only to Map types.', $className));
        }

        return match ($kind) {
            CollectionKind::List => TypeSpec::list($className, $path, $value),
            CollectionKind::Map => TypeSpec::map($className, $path, $this->key($className, $override->key, $scan), $value),
            CollectionKind::Result => $this->result($className, $path, $value, $override, $reference, $scan, $wanted),
        };
    }

    #[Throws(GeneratorException::class)]
    private function result(string $className, string $path, TypeRef $value, TypeOverride $override, string $reference, ScanResult $scan, StringMap $wanted): TypeSpec
    {
        $error = $override->error ?? $this->source($className, Names::qualify(Names::namespaceOf($className), CollectionKind::Result->baseName($className) . 'Error'), $reference, $scan, $wanted, 'error');
        if ($error->scalar) {
            throw GeneratorException::because(sprintf('%s: the error type must be an enum or an error DTO, not %s.', $className, $error->name));
        }

        return TypeSpec::result($className, $path, $value, $error);
    }

    #[Throws(GeneratorException::class)]
    private function source(string $className, string $source, string $reference, ScanResult $scan, StringMap $wanted, string $role): TypeRef
    {
        if ($scan->handWritten($source) !== null || $wanted->has($source)) {
            return TypeRef::parse($source);
        }
        $shortName = Names::shortName($source);
        $candidates = $scan->handWrittenWithShortName($shortName);
        $where = sprintf('%s (named in %s)', $className, $reference);
        $override = sprintf("or set its %s in %s: '%s' => ['%s' => SomeClass::class]", $role, Config::FILE, Names::shortName($className), $role);

        if ($candidates->isEmpty()) {
            $scalarHint = in_array(strtolower($shortName), ['int', 'string', 'float', 'bool'], true)
                ? sprintf(' For a list or map of scalars, import Icphp\Core\%s.', Names::shortName($className))
                : '';

            throw GeneratorException::because(sprintf('%s: missing source class %s. Create it, %s.%s', $where, $source, $override, $scalarHint));
        }
        if ($candidates->count() === 1) {
            throw GeneratorException::because(sprintf(
                '%s: missing source class %s. %s exists in another namespace: import %s instead, %s.',
                $where,
                $source,
                $candidates->get(0),
                Names::qualify(Names::namespaceOf($candidates->get(0)), Names::shortName($className)),
                $override,
            ));
        }

        throw GeneratorException::because(sprintf(
            '%s: missing source class %s, and %s is ambiguous: %s. Import the %s from the namespace you mean, %s.',
            $where,
            $source,
            $shortName,
            implode(', ', $candidates->toArray()),
            Names::shortName($className),
            $override,
        ));
    }

    #[Throws(GeneratorException::class)]
    private function key(string $className, ?TypeRef $key, ScanResult $scan): MapKey
    {
        if ($key === null || $key->name === 'string') {
            return MapKey::string();
        }
        if ($key->name === 'int') {
            return MapKey::int();
        }
        if ($key->scalar) {
            throw GeneratorException::because(sprintf('%s: a map key must be string, int, a backed enum or a Stringable class, not %s.', $className, $key->name));
        }
        $info = $scan->handWritten($key->name);
        if ($info === null || $info->stringable) {
            return new MapKey(KeyKind::Stringable, $key);
        }
        if ($info->backedEnum) {
            return new MapKey(KeyKind::BackedEnum, $key);
        }

        throw GeneratorException::because(sprintf('%s: key class %s must be a backed enum or implement Stringable.', $className, $key->name));
    }

    /** Generated files sit beside their source class, or beside any class of their namespace. */
    #[Throws(GeneratorException::class)]
    private function directory(string $namespace, TypeRef $value, ScanResult $scan, string $className): string
    {
        $source = $value->scalar ? null : $scan->handWritten($value->name);
        if ($source !== null && Names::namespaceOf($source->name) === $namespace) {
            return dirname($source->file);
        }
        $namespaces = $scan->projectNamespaces();
        if ($namespaces->has($namespace)) {
            return $namespaces->get($namespace);
        }

        throw GeneratorException::because(sprintf('%s: namespace %s has no hand-written class, so there is no folder to write it to.', $className, $namespace));
    }
}
