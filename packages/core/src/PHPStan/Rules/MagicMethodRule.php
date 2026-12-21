<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan\Rules;

use Icphp\Core\PHPStan\GeneratedFiles;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * No property or method magic: __get, __set, __isset, __unset, __call and __callStatic hide the real
 * shape of a class from the type checker, and #[\AllowDynamicProperties] does the same for properties.
 *
 * @implements Rule<Node\Stmt\ClassLike>
 */
final readonly class MagicMethodRule implements Rule
{
    public const string IDENTIFIER = 'icphp.magicMethod';
    public const string DYNAMIC_IDENTIFIER = 'icphp.dynamicProperties';
    private const array MAGIC = ['__get', '__set', '__isset', '__unset', '__call', '__callstatic'];

    public function __construct(private GeneratedFiles $generatedFiles)
    {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return Node\Stmt\ClassLike::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if ($this->generatedFiles->contains($scope->getFile())) {
            return [];
        }
        $errors = [];
        foreach ($node->getMethods() as $method) {
            if (in_array($method->name->toLowerString(), self::MAGIC, true)) {
                $errors[] = RuleErrorBuilder::message(sprintf('Magic method %s() hides members from the type checker. Declare real properties and methods instead.', $method->name->toString()))
                    ->identifier(self::IDENTIFIER)
                    ->line($method->getStartLine())
                    ->build();
            }
        }
        foreach ($node->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if (strcasecmp(ltrim($attribute->name->toString(), '\\'), 'AllowDynamicProperties') === 0) {
                    $errors[] = RuleErrorBuilder::message('#[\AllowDynamicProperties] lets properties appear at runtime. Declare every property instead.')
                        ->identifier(self::DYNAMIC_IDENTIFIER)
                        ->line($attribute->getStartLine())
                        ->build();
                }
            }
        }

        return $errors;
    }
}
