<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan;

use PhpParser\Node;
use PhpParser\NodeVisitorAbstract;

/**
 * Marks `$GLOBALS['_composer_autoload_path']`, Composer's documented way to hand a bin script the autoloader
 * path. The global-state rule leaves that one read alone.
 */
final class ComposerAutoloadVisitor extends NodeVisitorAbstract
{
    public const string ATTRIBUTE = 'icphpComposerAutoload';

    #[\Override]
    public function enterNode(Node $node): ?Node
    {
        if ($node instanceof Node\Expr\ArrayDimFetch && $node->var instanceof Node\Expr\Variable && $node->var->name === 'GLOBALS'
            && $node->dim instanceof Node\Scalar\String_ && $node->dim->value === '_composer_autoload_path') {
            $node->var->setAttribute(self::ATTRIBUTE, true);
        }

        return null;
    }
}
