<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan\Rules;

use Icphp\Core\IntList;
use PhpParser\Node;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;

/** Finds `return null` and `return false` inside catch blocks of one function body, skipping nested functions and classes. */
final class CatchFailureReturnFinder extends NodeVisitorAbstract
{
    private int $catchDepth = 0;

    private IntList $lines;

    private function __construct()
    {
        $this->lines = new IntList();
    }

    public static function linesIn(Node\FunctionLike $function): IntList
    {
        $finder = new self();
        (new NodeTraverser($finder))->traverse($function->getStmts() ?? []);

        return $finder->lines;
    }

    #[\Override]
    public function enterNode(Node $node): ?int
    {
        if ($node instanceof Node\FunctionLike || $node instanceof Node\Stmt\ClassLike) {
            return NodeTraverser::DONT_TRAVERSE_CHILDREN;
        }
        if ($node instanceof Node\Stmt\Catch_) {
            ++$this->catchDepth;
        }
        if ($this->catchDepth > 0 && $node instanceof Node\Stmt\Return_ && self::isFailureValue($node->expr)) {
            $this->lines = $this->lines->with($node->getStartLine());
        }

        return null;
    }

    #[\Override]
    public function leaveNode(Node $node): null
    {
        if ($node instanceof Node\Stmt\Catch_) {
            --$this->catchDepth;
        }

        return null;
    }

    private static function isFailureValue(?Node\Expr $expr): bool
    {
        return $expr instanceof Node\Expr\ConstFetch && in_array($expr->name->toLowerString(), ['null', 'false'], true);
    }
}
