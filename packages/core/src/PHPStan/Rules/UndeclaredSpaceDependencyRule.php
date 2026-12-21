<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan\Rules;

use Icphp\Core\Attribute\DependsOn;
use Icphp\Core\Space\SpaceName;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Code in `Spaces\<A>` may use `Spaces\<B>` only when A's manifest (`Spaces\<A>\<A>Space`) declares
 * #[DependsOn('b')]. Spaces under another namespace root (a vendor package) are not this app's spaces.
 *
 * @implements Rule<Node\Name>
 */
final readonly class UndeclaredSpaceDependencyRule implements Rule
{
    public const string IDENTIFIER = 'icphp.undeclaredSpaceDependency';

    public function __construct(private ReflectionProvider $reflectionProvider, private string $spacesSegment)
    {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return Node\Name::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $namespace = $scope->getNamespace();
        if ($namespace === null) {
            return [];
        }
        $from = $this->space($namespace);
        $to = $this->space($node->toString());
        if ($from === null || $to === null || $from === $to || $this->parent($from) !== $this->parent($to)) {
            return [];
        }
        $fromFolder = $this->folder($from);
        $toFolder = $this->folder($to);
        $manifest = sprintf('%s\\%sSpace', $from, $fromFolder);
        $dependency = SpaceName::fromFolder($toFolder);
        if (!$this->reflectionProvider->hasClass($manifest)) {
            return [$this->error(sprintf(
                'Space %s uses space %s (%s), but has no manifest %s to declare #[DependsOn(\'%s\')].',
                $fromFolder,
                $toFolder,
                $node->toString(),
                $manifest,
                $dependency,
            ))];
        }
        foreach ($this->reflectionProvider->getClass($manifest)->getNativeReflection()->getAttributes(DependsOn::class) as $attribute) {
            if (($attribute->getArguments()[0] ?? $attribute->getArguments()['space'] ?? null) === $dependency) {
                return [];
            }
        }

        return [$this->error(sprintf(
            'Space %s uses space %s (%s) without declaring it: add #[DependsOn(\'%s\')] to %s.',
            $fromFolder,
            $toFolder,
            $node->toString(),
            $dependency,
            $manifest,
        ))];
    }

    /** The space a class or namespace sits in, as `<root>\\Spaces\\<Folder>`; null outside any space. */
    private function space(string $name): ?string
    {
        $segments = explode('\\', trim($name, '\\'));
        $index = array_search($this->spacesSegment, $segments, true);
        if ($index === false || !array_key_exists($index + 1, $segments)) {
            return null;
        }

        return implode('\\', array_slice($segments, 0, $index + 2));
    }

    private function parent(string $space): string
    {
        return substr($space, 0, (int) strrpos($space, '\\'));
    }

    private function folder(string $space): string
    {
        return substr($space, (int) strrpos($space, '\\') + 1);
    }

    private function error(string $message): IdentifierRuleError
    {
        return RuleErrorBuilder::message($message)->identifier(self::IDENTIFIER)->build();
    }
}
