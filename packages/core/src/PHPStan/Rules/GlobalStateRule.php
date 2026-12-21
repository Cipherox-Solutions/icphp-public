<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan\Rules;

use Icphp\Core\PHPStan\ClassFacts;
use Icphp\Core\PHPStan\ComposerAutoloadVisitor;
use Icphp\Core\PHPStan\GeneratedFiles;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Worker-safe code: no `global`, no `$GLOBALS`, no static properties and no static local variables.
 * State that outlives a request in a long-running worker leaks between requests. PHPUnit test cases may keep
 * static fixtures, and a bin script may read Composer's `$GLOBALS['_composer_autoload_path']`.
 *
 * @implements Rule<Node>
 */
final readonly class GlobalStateRule implements Rule
{
    public const string GLOBAL_IDENTIFIER = 'icphp.globalVariable';
    public const string STATIC_IDENTIFIER = 'icphp.mutableStatic';

    public function __construct(private GeneratedFiles $generatedFiles)
    {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return Node::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $error = match (true) {
            $node instanceof Node\Stmt\Global_ => $this->error(self::GLOBAL_IDENTIFIER, 'The global statement shares state across requests. Inject the value instead.'),
            $node instanceof Node\Expr\Variable && $node->name === 'GLOBALS' && $node->getAttribute(ComposerAutoloadVisitor::ATTRIBUTE) !== true => $this->error(self::GLOBAL_IDENTIFIER, '$GLOBALS shares state across requests. Inject the value instead.'),
            $node instanceof Node\Stmt\Static_ => $this->error(self::STATIC_IDENTIFIER, 'A static variable keeps its value across requests in a worker. Use a property of a per-request object instead.'),
            $node instanceof Node\Stmt\Property && $node->isStatic() => $this->staticProperty($node, $scope),
            default => null,
        };
        if ($error === null || $this->generatedFiles->contains($scope->getFile())) {
            return [];
        }

        return [$error];
    }

    private function staticProperty(Node\Stmt\Property $node, Scope $scope): ?IdentifierRuleError
    {
        $class = $scope->getClassReflection();
        if ($class !== null && ClassFacts::isTestCase($class)) {
            return null;
        }
        $names = implode(', $', array_map(static fn (Node\PropertyItem $item): string => $item->name->toString(), $node->props));

        return $this->error(self::STATIC_IDENTIFIER, sprintf('Static property $%s is mutable state that outlives the request. Use a constant, an instance property or an injected service.', $names));
    }

    private function error(string $identifier, string $message): IdentifierRuleError
    {
        return RuleErrorBuilder::message($message)->identifier($identifier)->build();
    }
}
