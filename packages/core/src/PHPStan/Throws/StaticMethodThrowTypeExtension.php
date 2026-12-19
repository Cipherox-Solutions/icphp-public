<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan\Throws;

use PhpParser\Node\Expr\StaticCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ExtendedMethodReflection;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\DynamicStaticMethodThrowTypeExtension;
use PHPStan\Type\Type;

/** Static calls, and constructors: PHPStan routes `new` through static method throw type extensions. */
final readonly class StaticMethodThrowTypeExtension implements DynamicStaticMethodThrowTypeExtension
{
    #[\Override]
    public function isStaticMethodSupported(MethodReflection $methodReflection): bool
    {
        return $methodReflection instanceof ExtendedMethodReflection && ThrowsAttribute::has(...$methodReflection->getAttributes());
    }

    #[\Override]
    public function getThrowTypeFromStaticMethodCall(MethodReflection $methodReflection, StaticCall $methodCall, Scope $scope): ?Type
    {
        $attributes = $methodReflection instanceof ExtendedMethodReflection ? $methodReflection->getAttributes() : [];

        return ThrowsAttribute::throwType($methodReflection->getThrowType(), ...$attributes);
    }
}
