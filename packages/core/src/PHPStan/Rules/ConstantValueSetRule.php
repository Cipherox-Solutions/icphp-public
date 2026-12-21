<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan\Rules;

use Icphp\Core\PHPStan\GeneratedFiles;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * A fixed set of values is an enum, not a group of class constants such as STATUS_OPEN = 'open' and
 * STATUS_CLOSED = 'closed'.
 *
 * Heuristic: two or more constants in one class share a PREFIX_ and hold distinct ints, or distinct
 * identifier-like strings ('open', 'CLOSED'). Limits such as MAX_* and DEFAULT_* are not value sets.
 *
 * @implements Rule<InClassNode>
 */
final readonly class ConstantValueSetRule implements Rule
{
    public const string IDENTIFIER = 'icphp.constantValueSet';
    private const array NOT_A_SET = ['MAX', 'MIN', 'DEFAULT', 'LIMIT', 'SIZE', 'TIMEOUT', 'TTL'];
    private const string IDENTIFIER_LIKE = '/^(?:[a-z][a-z0-9_.]*|[A-Z][A-Z0-9_]*)$/';

    public function __construct(private GeneratedFiles $generatedFiles)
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
        $class = $node->getOriginalNode();
        if ($class instanceof Node\Stmt\Enum_ || $this->generatedFiles->contains($scope->getFile())) {
            return [];
        }
        $groups = [];
        foreach ($class->getConstants() as $declaration) {
            foreach ($declaration->consts as $constant) {
                $name = $constant->name->toString();
                $separator = strpos($name, '_');
                if ($separator === false || $separator === 0 || $separator === strlen($name) - 1) {
                    continue;
                }
                $prefix = substr($name, 0, $separator);
                if (in_array($prefix, self::NOT_A_SET, true)) {
                    continue;
                }
                $groups[$prefix][] = $constant;
            }
        }
        $errors = [];
        foreach ($groups as $prefix => $constants) {
            if (count($constants) >= 2 && self::isValueSet(...$constants)) {
                $errors[] = RuleErrorBuilder::message(sprintf(
                    'Constants %s_* in %s look like a fixed set of values. Use an enum instead.',
                    $prefix,
                    $node->getClassReflection()->getDisplayName(),
                ))
                    ->identifier(self::IDENTIFIER)
                    ->line($constants[0]->getStartLine())
                    ->build();
            }
        }

        return $errors;
    }

    private static function isValueSet(Node\Const_ ...$constants): bool
    {
        $ints = [];
        $strings = [];
        foreach ($constants as $constant) {
            $value = $constant->value;
            if ($value instanceof Node\Scalar\Int_) {
                $ints[] = $value->value;
            } elseif ($value instanceof Node\Scalar\String_ && preg_match(self::IDENTIFIER_LIKE, $value->value) === 1) {
                $strings[] = $value->value;
            } else {
                return false;
            }
        }
        if ($ints !== [] && $strings !== []) {
            return false;
        }
        $values = $ints !== [] ? $ints : $strings;

        return count(array_unique($values)) === count($values);
    }
}
