<?php

declare(strict_types=1);

namespace Icphp\Core\Generator;

use Icphp\Core\Attribute\Throws;
use Icphp\Core\StringList;

/** Generator settings: the project root, the scanned paths and the type overrides from icphp.php. */
final readonly class Config
{
    public const string FILE = 'icphp.php';

    private const array KEYS = ['paths', 'types'];

    private const array OVERRIDE_KEYS = ['value', 'error', 'key'];

    public function __construct(
        public string $root,
        public StringList $paths,
        public TypeOverrideMap $types,
    ) {
    }

    #[Throws(GeneratorException::class)]
    public static function load(string $root): self
    {
        $realRoot = realpath($root);
        if ($realRoot === false || !is_dir($realRoot)) {
            throw GeneratorException::because(sprintf('Project root "%s" is not a directory.', $root));
        }
        $realRoot = str_replace('\\', '/', $realRoot);
        $file = $realRoot . '/' . self::FILE;
        if (!is_file($file)) {
            return new self($realRoot, new StringList('src'), new TypeOverrideMap());
        }
        $data = (static fn (string $path): mixed => require $path)($file);

        return self::fromData($realRoot, $data);
    }

    public function absolutePath(string $relative): string
    {
        return $this->root . '/' . ltrim(str_replace('\\', '/', $relative), '/');
    }

    public function relativePath(string $absolute): string
    {
        $normalized = str_replace('\\', '/', $absolute);

        return str_starts_with($normalized, $this->root . '/') ? substr($normalized, strlen($this->root) + 1) : $normalized;
    }

    /**
     * Finds the override for a generated class: the fully qualified key wins over the short name.
     */
    public function overrideFor(string $className): ?TypeOverride
    {
        if ($this->types->has($className)) {
            return $this->types->get($className);
        }
        $shortName = Names::shortName($className);

        return $this->types->has($shortName) ? $this->types->get($shortName) : null;
    }

    #[Throws(GeneratorException::class)]
    private static function fromData(string $root, mixed $data): self
    {
        if (!is_array($data)) {
            throw GeneratorException::because(sprintf('%s must return an array, got %s.', self::FILE, get_debug_type($data)));
        }
        $unknown = array_diff(array_map(strval(...), array_keys($data)), self::KEYS);
        if ($unknown !== []) {
            throw GeneratorException::because(sprintf('%s has unknown keys: %s. Allowed: %s.', self::FILE, implode(', ', $unknown), implode(', ', self::KEYS)));
        }

        return new self($root, self::paths($data['paths'] ?? ['src']), self::types($data['types'] ?? []));
    }

    #[Throws(GeneratorException::class)]
    private static function paths(mixed $paths): StringList
    {
        if (!is_array($paths) || $paths === []) {
            throw GeneratorException::because(sprintf('%s: "paths" must be a non-empty list of directories.', self::FILE));
        }
        try {
            return StringList::fromIterable($paths);
        } catch (\TypeError $error) {
            throw GeneratorException::because(sprintf('%s: "paths" must hold strings: %s', self::FILE, $error->getMessage()), $error);
        }
    }

    #[Throws(GeneratorException::class)]
    private static function types(mixed $types): TypeOverrideMap
    {
        if (!is_array($types)) {
            throw GeneratorException::because(sprintf('%s: "types" must be an array of class name => override.', self::FILE));
        }
        $map = new TypeOverrideMap();
        foreach ($types as $className => $override) {
            $name = Names::normalize((string) $className);
            if (CollectionKind::fromClassName($name) === null) {
                throw GeneratorException::because(sprintf('%s: "%s" does not end in List, Map or Result.', self::FILE, $name));
            }
            $map = $map->with($name, self::override($name, $override));
        }

        return $map;
    }

    #[Throws(GeneratorException::class)]
    private static function override(string $className, mixed $override): TypeOverride
    {
        try {
            if (is_string($override)) {
                return new TypeOverride(value: TypeRef::parse($override));
            }
            if (!is_array($override)) {
                throw GeneratorException::because(sprintf('%s: the override for "%s" must be a class name or an array.', self::FILE, $className));
            }
            $unknown = array_diff(array_map(strval(...), array_keys($override)), self::OVERRIDE_KEYS);
            if ($unknown !== []) {
                throw GeneratorException::because(sprintf('%s: the override for "%s" has unknown keys: %s. Allowed: %s.', self::FILE, $className, implode(', ', $unknown), implode(', ', self::OVERRIDE_KEYS)));
            }

            return new TypeOverride(
                value: self::optionalType($override, 'value'),
                error: self::optionalType($override, 'error'),
                key: self::optionalType($override, 'key'),
            );
        } catch (\InvalidArgumentException $error) {
            throw GeneratorException::because(sprintf('%s: the override for "%s" is invalid: %s', self::FILE, $className, $error->getMessage()), $error);
        }
    }

    #[Throws(\InvalidArgumentException::class)]
    private static function optionalType(mixed $override, string $key): ?TypeRef
    {
        if (!is_array($override) || !array_key_exists($key, $override)) {
            return null;
        }
        $value = $override[$key];
        if (!is_string($value)) {
            throw new \InvalidArgumentException(sprintf('"%s" must be a class name or a scalar type name.', $key));
        }

        return TypeRef::parse($value);
    }
}
