<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan\Rules;

use Icphp\Core\PHPStan\GeneratedFiles;
use Icphp\Core\PHPStan\TypeNodes;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassMethodNode;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Public methods and promoted properties take and return typed classes, never array or iterable.
 * Methods that implement or override a vendor signature are exempt: the parent decides their types.
 *
 * @implements Rule<InClassMethodNode>
 */
final readonly class NoArrayInPublicApiRule implements Rule
{
    public const string IDENTIFIER = 'icphp.arrayInPublicApi';

    public function __construct(private GeneratedFiles $generatedFiles)
    {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return InClassMethodNode::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $method = $node->getOriginalNode();
        $class = $node->getClassReflection();
        if (!$method->isPublic() || $class->isAnonymous() || $this->generatedFiles->contains($scope->getFile())) {
            return [];
        }
        $where = sprintf('%s::%s()', $class->getDisplayName(), $method->name->toString());
        $errors = [];
        foreach ($method->params as $param) {
            if (!TypeNodes::mentions($param->type, 'array', 'iterable')) {
                continue;
            }
            $promoted = $param->isPromoted() && $param->isPublic();
            if ($promoted || !$this->overrides($class, $method->name->toString())) {
                $errors[] = $this->error(sprintf('%s parameter $%s', $where, $this->paramName($param)), $param->getStartLine());
            }
        }
        if (TypeNodes::mentions($method->returnType, 'array', 'iterable') && !$this->overrides($class, $method->name->toString())) {
            $errors[] = $this->error(sprintf('%s return type', $where), $method->getStartLine());
        }

        return $errors;
    }

    private function overrides(ClassReflection $class, string $method): bool
    {
        foreach ([...$class->getParents(), ...array_values($class->getInterfaces())] as $ancestor) {
            if ($ancestor->hasNativeMethod($method)) {
                return true;
            }
        }
        foreach ($class->getTraits(true) as $trait) {
            if ($trait->hasNativeMethod($method) && $trait->getNativeMethod($method)->isAbstract() === true) {
                return true;
            }
        }

        return false;
    }

    private function paramName(Node\Param $param): string
    {
        return $param->var instanceof Node\Expr\Variable && is_string($param->var->name) ? $param->var->name : '?';
    }

    private function error(string $subject, int $line): IdentifierRuleError
    {
        return RuleErrorBuilder::message(sprintf('%s uses array or iterable in a public signature. Use a generated List or Map, or a DTO, instead.', ucfirst($subject)))
            ->identifier(self::IDENTIFIER)
            ->line($line)
            ->build();
    }
}
