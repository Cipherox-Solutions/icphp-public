<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan\Throws;

use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ExtendedMethodReflection;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\DynamicMethodThrowTypeExtension;
use PHPStan\Type\Type;

final readonly class MethodThrowTypeExtension implements DynamicMethodThrowTypeExtension
{
    #[\Override]
    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return $methodReflection instanceof ExtendedMethodReflection && ThrowsAttribute::has(...$methodReflection->getAttributes());
    }

    #[\Override]
    public function getThrowTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): ?Type
    {
        $attributes = $methodReflection instanceof ExtendedMethodReflection ? $methodReflection->getAttributes() : [];

        return ThrowsAttribute::throwType($methodReflection->getThrowType(), ...$attributes);
    }
}
