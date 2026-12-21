<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan;

use PhpParser\Node;
use PhpParser\NodeVisitorAbstract;

/**
 * Marks expressions handed straight to Valinor: the value of `$mapper->map(Dto::class, <value>)` and the
 * arguments of `Source::array(<value>)` and friends. The unmapped-input rule leaves those alone.
 */
final class MappedInputVisitor extends NodeVisitorAbstract
{
    public const string ATTRIBUTE = 'icphpMappedInput';
    private const string VALINOR_SOURCE = 'CuyZ\Valinor\Mapper\Source\Source';

    #[\Override]
    public function enterNode(Node $node): ?Node
    {
        if (($node instanceof Node\Expr\MethodCall || $node instanceof Node\Expr\NullsafeMethodCall)
            && $node->name instanceof Node\Identifier && $node->name->toLowerString() === 'map' && !$node->isFirstClassCallable()) {
            $arguments = $node->getArgs();
            $target = $arguments[0] ?? null;
            $source = $arguments[1] ?? null;
            if ($target !== null && $source !== null && self::namesClass($target->value)) {
                $source->value->setAttribute(self::ATTRIBUTE, true);
            }
        }
        if ($node instanceof Node\Expr\StaticCall && $node->class instanceof Node\Name && $node->class->toString() === self::VALINOR_SOURCE && !$node->isFirstClassCallable()) {
            foreach ($node->getArgs() as $argument) {
                $argument->value->setAttribute(self::ATTRIBUTE, true);
            }
        }

        return null;
    }

    private static function namesClass(Node\Expr $expr): bool
    {
        return $expr instanceof Node\Scalar\String_
            || ($expr instanceof Node\Expr\ClassConstFetch && $expr->name instanceof Node\Identifier && $expr->name->toLowerString() === 'class');
    }
}
