<?php

declare(strict_types=1);

namespace Icphp\Core\Generator;

/** Turns a TypeSpec into the PHP source of the generated class. */
final readonly class Renderer
{
    public function render(TypeSpec $spec): string
    {
        $body = match ($spec->kind) {
            CollectionKind::List => $this->listBody($spec),
            CollectionKind::Map => $this->mapBody($spec),
            CollectionKind::Result => $this->resultBody($spec),
        };
        $namespace = $spec->namespace() === '' ? '' : sprintf("namespace %s;\n\n", $spec->namespace());

        return sprintf(
            "<?php\n\n// %s from %s. Do not edit: run generate or watch instead.\n\ndeclare(strict_types=1);\n\n%s%s",
            GeneratedFile::MARKER,
            $spec->sources(),
            $namespace,
            $body,
        );
    }

    private function listBody(TypeSpec $spec): string
    {
        $name = $spec->shortName();
        $type = $spec->value->render();

        return strtr(<<<'PHP'
            /**
             * @extends \Icphp\Core\Collection\TypedList<TYPE>
             */
            final class NAME extends \Icphp\Core\Collection\TypedList
            {
                /** @var list<TYPE> */
                private array $items;

                public function __construct(TYPE ...$items)
                {
                    $this->items = array_values($items);
                }

                /**
                 * @param iterable<mixed> $items
                 * @throws \TypeError when an item is not DESCRIBE
                 */
                public static function fromIterable(iterable $items): self
                {
                    $list = new self();
                    foreach ($items as $item) {
                        if (!(CHECK)) {
                            throw new \TypeError(sprintf('NAME accepts only DESCRIBE, got %s.', get_debug_type($item)));
                        }
                        $list->items[] = COERCE;
                    }

                    return $list;
                }

                /**
                 * @throws \OutOfRangeException when the index does not exist
                 */
                public function get(int $index): TYPE
                {
                    if (!array_key_exists($index, $this->items)) {
                        throw new \OutOfRangeException(sprintf('NAME has no index %d; it has %d items.', $index, count($this->items)));
                    }

                    return $this->items[$index];
                }

                public function has(int $index): bool
                {
                    return array_key_exists($index, $this->items);
                }

                public function first(): ?TYPE
                {
                    return $this->items[0] ?? null;
                }

                public function last(): ?TYPE
                {
                    $last = array_key_last($this->items);

                    return $last === null ? null : $this->items[$last];
                }

                public function contains(TYPE $item): bool
                {
                    return in_array($item, $this->items, true);
                }

                #[\NoDiscard]
                public function with(TYPE $item): self
                {
                    $copy = clone $this;
                    $copy->items[] = $item;

                    return $copy;
                }

                #[\NoDiscard]
                public function withAll(self $other): self
                {
                    $copy = clone $this;
                    $copy->items = [...$this->items, ...$other->items];

                    return $copy;
                }

                /**
                 * @throws \OutOfRangeException when the index does not exist
                 */
                #[\NoDiscard]
                public function without(int $index): self
                {
                    if (!array_key_exists($index, $this->items)) {
                        throw new \OutOfRangeException(sprintf('NAME has no index %d; it has %d items.', $index, count($this->items)));
                    }
                    $items = $this->items;
                    unset($items[$index]);
                    $copy = clone $this;
                    $copy->items = array_values($items);

                    return $copy;
                }

                /**
                 * @param \Closure(TYPE): bool $keep
                 */
                #[\NoDiscard]
                public function filter(\Closure $keep): self
                {
                    $copy = clone $this;
                    $copy->items = array_values(array_filter($this->items, $keep));

                    return $copy;
                }

                /**
                 * @return list<TYPE>
                 */
                public function toArray(): array
                {
                    return $this->items;
                }

                #[\Override]
                public function count(): int
                {
                    return count($this->items);
                }

                /**
                 * @return \ArrayIterator<int, TYPE>
                 */
                #[\Override]
                public function getIterator(): \ArrayIterator
                {
                    return new \ArrayIterator($this->items);
                }
            }

            PHP, [
            'NAME' => $name,
            'TYPE' => $type,
            'CHECK' => $spec->value->check('$item'),
            'COERCE' => $spec->value->coerce('$item'),
            'DESCRIBE' => addslashes($spec->value->name),
        ]);
    }

    private function mapBody(TypeSpec $spec): string
    {
        $key = $spec->key ?? throw new \LogicException(sprintf('Map %s has no key type.', $spec->className));
        $toArray = !$key->hasArrayForm() ? '' : <<<'PHP'

                /**
                 * Keys as PHP array keys: numeric string keys come back as int.
                 *
                 * @return array<array-key, TYPE>
                 */
                public function toArray(): array
                {
                    return $this->values;
                }

            PHP;

        return strtr(str_replace('TOARRAY', $toArray, <<<'PHP'
            /**
             * @extends \Icphp\Core\Collection\TypedMap<KEYTYPE, TYPE>
             */
            final class NAME extends \Icphp\Core\Collection\TypedMap
            {
                /** @var array<array-key, KEYTYPE> */
                private array $keys = [];

                /** @var array<array-key, TYPE> */
                private array $values = [];

                /**
                 * @param iterable<mixed, mixed> $items
                 * @throws \TypeError when a key or value has the wrong type
                 */
                public static function fromIterable(iterable $items): self
                {
                    $map = new self();
                    foreach ($items as $key => $value) {
                        if (!(KEYCHECK)) {
                            throw new \TypeError(sprintf('NAME keys must be KEYDESCRIBE, got %s.', get_debug_type($key)));
                        }
                        if (!(CHECK)) {
                            throw new \TypeError(sprintf('NAME values must be DESCRIBE, got %s.', get_debug_type($value)));
                        }
                        $map = $map->with(KEYCOERCE, COERCE);
                    }

                    return $map;
                }

                /**
                 * @throws \OutOfBoundsException when the key is missing and there is no default
                 */
                public function get(KEYTYPE $key, ?TYPE $default = null): TYPE
                {
                    $index = INDEX;
                    if (array_key_exists($index, $this->values)) {
                        return $this->values[$index];
                    }
                    if ($default !== null) {
                        return $default;
                    }

                    throw new \OutOfBoundsException(sprintf('NAME has no key "%s".', KEYNAME));
                }

                public function has(KEYTYPE $key): bool
                {
                    return array_key_exists(INDEX, $this->values);
                }

                #[\NoDiscard]
                public function with(KEYTYPE $key, TYPE $value): self
                {
                    $index = INDEX;
                    $copy = clone $this;
                    $copy->keys[$index] = $key;
                    $copy->values[$index] = $value;

                    return $copy;
                }

                #[\NoDiscard]
                public function without(KEYTYPE $key): self
                {
                    $index = INDEX;
                    $copy = clone $this;
                    unset($copy->keys[$index], $copy->values[$index]);

                    return $copy;
                }

                /**
                 * @return list<KEYTYPE>
                 */
                public function keys(): array
                {
                    return array_values($this->keys);
                }

                /**
                 * @return list<TYPE>
                 */
                public function values(): array
                {
                    return array_values($this->values);
                }
            TOARRAY
                #[\Override]
                public function count(): int
                {
                    return count($this->values);
                }

                /**
                 * @return \Generator<KEYTYPE, TYPE>
                 */
                #[\Override]
                public function getIterator(): \Generator
                {
                    foreach ($this->keys as $index => $key) {
                        yield $key => $this->values[$index] ?? throw new \LogicException('NAME lost the value of a key.');
                    }
                }
            }

            PHP), [
            'NAME' => $spec->shortName(),
            'KEYTYPE' => $key->type->render(),
            'KEYCHECK' => $key->check('$key'),
            'KEYCOERCE' => $key->coerce('$key'),
            'KEYDESCRIBE' => addslashes($key->type->name),
            'KEYNAME' => $key->describe('$key'),
            'INDEX' => $key->index('$key'),
            'TYPE' => $spec->value->render(),
            'CHECK' => $spec->value->check('$value'),
            'COERCE' => $spec->value->coerce('$value'),
            'DESCRIBE' => addslashes($spec->value->name),
        ]);
    }

    private function resultBody(TypeSpec $spec): string
    {
        $error = $spec->error ?? throw new \LogicException(sprintf('Result %s has no error type.', $spec->className));

        return strtr(<<<'PHP'
            final class NAME extends \Icphp\Core\Result
            {
                private function __construct(
                    bool $ok,
                    private readonly ?TYPE $okValue,
                    private readonly ?ERROR $errValue,
                ) {
                    parent::__construct($ok);
                }

                public static function ok(TYPE $value): self
                {
                    return new self(true, $value, null);
                }

                public static function err(ERROR $error): self
                {
                    return new self(false, null, $error);
                }

                /**
                 * Readable only after isOk() or isErr() said the result is ok.
                 *
                 * @throws \Icphp\Core\ResultNotChecked when the result was not checked first, or is an error
                 */
                public function value(): TYPE
                {
                    $this->assertValueReachable();

                    return $this->okValue ?? throw new \LogicException('An ok NAME always holds a value.');
                }

                /**
                 * Readable only after isOk() or isErr() said the result is an error.
                 *
                 * @throws \Icphp\Core\ResultNotChecked when the result was not checked first, or is ok
                 */
                public function error(): ERROR
                {
                    $this->assertErrorReachable();

                    return $this->errValue ?? throw new \LogicException('An err NAME always holds an error.');
                }
            }

            PHP, [
            'NAME' => $spec->shortName(),
            'TYPE' => $spec->value->render(),
            'ERROR' => $error->render(),
        ]);
    }
}
