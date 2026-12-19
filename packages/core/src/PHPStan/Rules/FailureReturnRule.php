<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan\Rules;

use Icphp\Core\PHPStan\GeneratedFiles;
use Icphp\Core\PHPStan\TypeNodes;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Warning: failure travels as a Result or an exception, not as false, or as null returned from a catch block.
 *
 * @implements Rule<Node\FunctionLike>
 */
final readonly class FailureReturnRule implements Rule
{
    public const string IDENTIFIER = 'icphp.failureReturn';

    public function __construct(private GeneratedFiles $generatedFiles)
    {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return Node\FunctionLike::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if ($this->generatedFiles->contains($scope->getFile())) {
            return [];
        }
        $errors = [];
        if (TypeNodes::mentions($node->getReturnType(), 'false')) {
            $errors[] = RuleErrorBuilder::message('Return type includes false as a failure value. Return a generated Result, or throw, instead.')
                ->identifier(self::IDENTIFIER)
                ->line($node->getStartLine())
                ->build();
        }
        foreach (CatchFailureReturnFinder::linesIn($node) as $line) {
            $errors[] = RuleErrorBuilder::message('A catch block returns null or false as a failure value. Return a generated Result, or rethrow, instead.')
                ->identifier(self::IDENTIFIER)
                ->line($line)
                ->build();
        }

        return $errors;
    }
}
