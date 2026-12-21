<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan;

use Icphp\Core\Attribute\Pure;
use PhpParser\Node;
use PHPStan\Analyser\ImpurePoint;
use PHPStan\Reflection\AttributeReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Reports the side effects of a #[Pure] function or method: every impure point PHPStan finds, including calls
 * it cannot prove pure, unless the callee carries #[Pure] itself.
 */
final readonly class PureCheck
{
    public const string IDENTIFIER = 'icphp.impure';

    public function __construct(private ReflectionProvider $reflectionProvider)
    {
    }

    public static function isMarked(AttributeReflection ...$attributes): bool
    {
        return array_any($attributes, static fn (AttributeReflection $attribute): bool => $attribute->getName() === Pure::class);
    }

    /** An impure point PHPStan cannot prove, made by a call to a callee that carries #[Pure] itself. */
    public function isTrusted(ImpurePoint $point): bool
    {
        return !$point->isCertain() && $this->calleeIsMarked($point);
    }

    public static function error(string $description, ImpurePoint $point): IdentifierRuleError
    {
        return RuleErrorBuilder::message(sprintf('%s is #[Pure] but has a side effect: %s.', $description, $point->getDescription()))
            ->identifier(self::IDENTIFIER)
            ->line($point->getNode()->getStartLine())
            ->build();
    }

    private function calleeIsMarked(ImpurePoint $point): bool
    {
        $call = $point->getNode();
        $scope = $point->getScope();

        return match (true) {
            $call instanceof Node\Expr\FuncCall && $call->name instanceof Node\Name && $this->reflectionProvider->hasFunction($call->name, $scope)
                => self::isMarked(...$this->reflectionProvider->getFunction($call->name, $scope)->getAttributes()),
            ($call instanceof Node\Expr\MethodCall || $call instanceof Node\Expr\NullsafeMethodCall) && $call->name instanceof Node\Identifier
                => self::isMarked(...$scope->getMethodReflection($scope->getType($call->var), $call->name->toString())?->getAttributes() ?? []),
            $call instanceof Node\Expr\StaticCall && $call->class instanceof Node\Name && $call->name instanceof Node\Identifier
                => self::isMarked(...$scope->getMethodReflection($scope->resolveTypeByName($call->class), $call->name->toString())?->getAttributes() ?? []),
            $call instanceof Node\Expr\New_ && $call->class instanceof Node\Name => $this->constructorIsMarked($scope->resolveName($call->class)),
            default => false,
        };
    }

    private function constructorIsMarked(string $className): bool
    {
        if (!$this->reflectionProvider->hasClass($className)) {
            return false;
        }
        $class = $this->reflectionProvider->getClass($className);

        return $class->hasConstructor() && self::isMarked(...$class->getConstructor()->getAttributes());
    }
}
