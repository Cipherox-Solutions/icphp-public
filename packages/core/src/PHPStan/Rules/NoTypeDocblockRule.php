<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan\Rules;

use Icphp\Core\PHPStan\GeneratedFiles;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Hand-written code states types natively: no @param, @return, @var or @throws docblocks.
 * Generic tags (@template, @extends, @implements) stay allowed; generated files are exempt.
 *
 * @implements Rule<FileNode>
 */
final readonly class NoTypeDocblockRule implements Rule
{
    private const string TAG = '/^\s*(?:\/\*\*|\*)?\s*@((?:phpstan-|psalm-)?(?:param|return|var|throws))(?![\w-])/';

    public function __construct(private GeneratedFiles $generatedFiles)
    {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return FileNode::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $file = $scope->getFile();
        if ($this->generatedFiles->contains($file)) {
            return [];
        }
        $code = file_get_contents($file);
        if ($code === false) {
            throw new \RuntimeException(sprintf('Cannot read "%s".', $file));
        }
        $errors = [];
        foreach (\PhpToken::tokenize($code) as $token) {
            if ($token->id !== T_DOC_COMMENT) {
                continue;
            }
            foreach (explode("\n", $token->text) as $offset => $line) {
                if (preg_match(self::TAG, $line, $match) !== 1) {
                    continue;
                }
                $fix = str_ends_with($match[1], 'throws') ? 'Use #[Throws(...)] instead.' : 'Use a native type, or a generated List, Map or Result, instead.';
                $errors[] = RuleErrorBuilder::message(sprintf('Docblock tag @%s states a type in hand-written code. %s', $match[1], $fix))
                    ->identifier('icphp.typeDocblock')
                    ->line($token->line + $offset)
                    ->build();
            }
        }

        return $errors;
    }
}
