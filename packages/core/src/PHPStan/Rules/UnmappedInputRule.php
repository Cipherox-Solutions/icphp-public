<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan\Rules;

use Icphp\Core\PHPStan\GeneratedFiles;
use Icphp\Core\PHPStan\MappedInputVisitor;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;

/**
 * Warning: outside input becomes a DTO at the boundary (Valinor), never a raw array passed around.
 *
 * Reported: reading $_GET, $_POST, $_REQUEST, $_COOKIE or $_FILES; json_decode() into an array; Symfony's
 * Request::toArray() and ParameterBag::all(); PSR-7's getParsedBody() and getQueryParams().
 * Not reported: the same expression passed straight to Valinor (`$mapper->map(Dto::class, ...)` or
 * `Source::array(...)`). Limits: input stored in a variable first and mapped later is still reported.
 *
 * @implements Rule<Node\Expr>
 */
final readonly class UnmappedInputRule implements Rule
{
    public const string IDENTIFIER = 'icphp.unmappedInput';
    private const array SUPERGLOBALS = ['_GET', '_POST', '_REQUEST', '_COOKIE', '_FILES'];

    public function __construct(private GeneratedFiles $generatedFiles)
    {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return Node\Expr::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $source = match (true) {
            $node instanceof Node\Expr\Variable => is_string($node->name) && in_array($node->name, self::SUPERGLOBALS, true) ? '$' . $node->name : null,
            $node instanceof Node\Expr\FuncCall => self::decodesToArray($node) ? 'json_decode() into an array' : null,
            $node instanceof Node\Expr\MethodCall => self::arrayMethod($node, $scope),
            default => null,
        };
        if ($source === null || $node->getAttribute(MappedInputVisitor::ATTRIBUTE) === true || $this->generatedFiles->contains($scope->getFile())) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf('Outside input (%s) is used as a raw array. Map it to a DTO with Valinor at the boundary.', $source))
                ->identifier(self::IDENTIFIER)
                ->build(),
        ];
    }

    private static function decodesToArray(Node\Expr\FuncCall $call): bool
    {
        if (!$call->name instanceof Node\Name || $call->name->toLowerString() !== 'json_decode' || $call->isFirstClassCallable()) {
            return false;
        }
        foreach ($call->getArgs() as $position => $argument) {
            $name = $argument->name?->toString();
            if (($name === 'associative' || ($name === null && $position === 1))
                && $argument->value instanceof Node\Expr\ConstFetch && $argument->value->name->toLowerString() === 'true') {
                return true;
            }
            if (($name === 'flags' || ($name === null && $position === 3)) && self::mentionsObjectAsArray($argument->value)) {
                return true;
            }
        }

        return false;
    }

    private static function mentionsObjectAsArray(Node\Expr $flags): bool
    {
        if ($flags instanceof Node\Expr\ConstFetch) {
            return $flags->name->toString() === 'JSON_OBJECT_AS_ARRAY';
        }
        if ($flags instanceof Node\Expr\BinaryOp\BitwiseOr) {
            return self::mentionsObjectAsArray($flags->left) || self::mentionsObjectAsArray($flags->right);
        }

        return false;
    }

    private static function arrayMethod(Node\Expr\MethodCall $call, Scope $scope): ?string
    {
        if (!$call->name instanceof Node\Identifier) {
            return null;
        }
        $method = $call->name->toLowerString();
        $receiver = $scope->getType($call->var);
        $class = match ($method) {
            'toarray' => 'Symfony\Component\HttpFoundation\Request',
            'all' => 'Symfony\Component\HttpFoundation\ParameterBag',
            'getparsedbody', 'getqueryparams' => 'Psr\Http\Message\ServerRequestInterface',
            default => null,
        };
        if ($class === null || !(new ObjectType($class))->isSuperTypeOf($receiver)->yes()) {
            return null;
        }

        return sprintf('%s::%s()', $class, $call->name->toString());
    }
}
