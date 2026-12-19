<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan\Throws;

use PhpParser\Node\Expr\FuncCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\FunctionReflection;
use PHPStan\Type\DynamicFunctionThrowTypeExtension;
use PHPStan\Type\Type;

final readonly class FunctionThrowTypeExtension implements DynamicFunctionThrowTypeExtension
{
    #[\Override]
    public function isFunctionSupported(FunctionReflection $functionReflection): bool
    {
        return ThrowsAttribute::has(...$functionReflection->getAttributes());
    }

    #[\Override]
    public function getThrowTypeFromFunctionCall(FunctionReflection $functionReflection, FuncCall $funcCall, Scope $scope): ?Type
    {
        return ThrowsAttribute::throwType($functionReflection->getThrowType(), ...$functionReflection->getAttributes());
    }
}
