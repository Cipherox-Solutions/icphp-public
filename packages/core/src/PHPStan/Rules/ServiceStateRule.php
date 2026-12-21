<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan\Rules;

use Icphp\Core\Attribute\Mutable;
use Icphp\Core\PHPStan\ClassFacts;
use Icphp\Core\PHPStan\GeneratedFiles;
use Icphp\Core\Result;
use PhpParser\Node;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Warning: a service lives as long as the worker, so a property it writes after construction carries
 * one request's state into the next.
 *
 * A service is a class whose constructor takes an interface, or a class named like a service
 * (…Repository, …Client, …Gateway and so on). Reported: each property such a class writes outside its
 * constructor. Not reported: readonly classes, #[Mutable] classes, Doctrine or Cycle entities, Results
 * and test cases. Limits: state kept in an injected object, or a service without such a constructor, is
 * not seen.
 *
 * @implements Rule<InClassNode>
 */
final readonly class ServiceStateRule implements Rule
{
    public const string IDENTIFIER = 'icphp.serviceState';
    private const array SERVICE_SUFFIXES = [
        'Repository', 'Service', 'Client', 'Gateway', 'Factory', 'Manager', 'Handler', 'Mailer', 'Logger',
        'Connection', 'Bus', 'Registry', 'Clock', 'Cache', 'Store', 'Queue', 'Dispatcher',
    ];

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
        $class = $node->getClassReflection();
        if (!$class->isClass() || $class->isReadOnly() || !self::isService($class) || $this->generatedFiles->contains($scope->getFile())) {
            return [];
        }
        $errors = [];
        $reported = [];
        foreach ($node->getOriginalNode()->getMethods() as $method) {
            if (in_array($method->name->toLowerString(), ['__construct', 'setup'], true)) {
                continue;
            }
            foreach ((new NodeFinder())->find($method->stmts ?? [], static fn (Node $found): bool => self::writtenTarget($found) !== null) as $mutation) {
                $property = self::thisProperty(self::writtenTarget($mutation));
                if ($property === null || array_key_exists($property, $reported) || !$class->hasNativeProperty($property) || $class->getNativeProperty($property)->isStatic()) {
                    continue;
                }
                $reported[$property] = true;
                $errors[] = RuleErrorBuilder::message(sprintf(
                    'Service %s writes $%s in %s(); a worker keeps it between requests. Pass the value along, or keep it in a per-request object.',
                    $class->getDisplayName(),
                    $property,
                    $method->name->toString(),
                ))
                    ->identifier(self::IDENTIFIER)
                    ->line($mutation->getStartLine())
                    ->build();
            }
        }

        return $errors;
    }

    private static function isService(ClassReflection $class): bool
    {
        if (ClassFacts::hasAttribute($class, Mutable::class) || ClassFacts::isTestCase($class) || $class->isSubclassOf(Result::class)) {
            return false;
        }
        foreach ($class->getAttributes() as $attribute) {
            if (str_starts_with($attribute->getName(), 'Doctrine\\') || str_starts_with($attribute->getName(), 'Cycle\\')) {
                return false;
            }
        }
        if (!$class->hasConstructor()) {
            return false;
        }
        foreach ($class->getConstructor()->getOnlyVariant()->getParameters() as $parameter) {
            foreach ($parameter->getNativeType()->getObjectClassReflections() as $dependency) {
                if ($dependency->isInterface() || array_any(self::SERVICE_SUFFIXES, static fn (string $suffix): bool => str_ends_with($dependency->getName(), $suffix))) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function writtenTarget(Node $node): ?Node\Expr
    {
        return match (true) {
            $node instanceof Node\Expr\Assign, $node instanceof Node\Expr\AssignOp, $node instanceof Node\Expr\AssignRef,
            $node instanceof Node\Expr\PreInc, $node instanceof Node\Expr\PreDec, $node instanceof Node\Expr\PostInc, $node instanceof Node\Expr\PostDec => $node->var,
            default => null,
        };
    }

    private static function thisProperty(?Node\Expr $target): ?string
    {
        while ($target instanceof Node\Expr\ArrayDimFetch) {
            $target = $target->var;
        }
        if ($target instanceof Node\Expr\PropertyFetch && $target->var instanceof Node\Expr\Variable && $target->var->name === 'this' && $target->name instanceof Node\Identifier) {
            return $target->name->toString();
        }

        return null;
    }
}
