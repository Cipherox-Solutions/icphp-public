<?php

declare(strict_types=1);

namespace Icphp\Core\Check;

/** A one-line fix for each rule the preset adds, so an agent can correct a failure without reading the rule's source. */
final readonly class FixHints
{
    public const string STALE_GENERATED = 'icphp.staleGenerated';

    /** The rule was not written by icphp: PHPStan's own tip is the best hint there is. */
    private const string GENERIC = 'Read the message; run `./<app> fix` for formatting and Rector findings, then check again.';

    public static function for(string $rule, ?string $tip): string
    {
        return self::known($rule) ?? ($tip !== null && $tip !== '' ? $tip : self::GENERIC);
    }

    public static function isKnown(string $rule): bool
    {
        return self::known($rule) !== null;
    }

    private static function known(string $rule): ?string
    {
        return match ($rule) {
            self::STALE_GENERATED => 'Run `icphp-core generate` (or `./<app> generate`) and commit the generated files; never edit them by hand.',
            'icphp.actionWithoutAccess' => 'Add #[Permission(\'<space>.<action>\')] or #[PublicAccess] to the action; an action with neither is refused everywhere.',
            'icphp.arrayInPublicApi' => 'Replace the array with a DTO, or a generated <X>List / <X>Map; arrays stay inside a method body.',
            'icphp.classNotFinal' => 'Make the class final, or abstract; mark it #[Open] only when it must be extended.',
            'icphp.constantValueSet' => 'Replace the set of constants with a backed enum.',
            'icphp.discardedResult' => 'Check the Result with isOk() or isErr() before using it, or return it to the caller.',
            'icphp.dtoNotFinalReadonly' => 'Declare the DTO as `final readonly class` with public promoted constructor properties.',
            'icphp.dynamicProperties' => 'Declare the property on the class; dynamic properties are not allowed.',
            'icphp.failureReturn' => 'Return a Result<T, E> (or throw a checked exception) instead of false or null for failure.',
            'icphp.globalVariable' => 'Pass the value in as a constructor or method argument; no globals.',
            'icphp.impure' => 'Remove the side effect or the hidden input (I/O, time, randomness, static state), or drop #[Pure].',
            'icphp.magicMethod' => 'Write an explicit method; __get, __set, __call and the like are not allowed.',
            'icphp.missingThrows' => 'Declare the checked exception with #[Throws(X::class)] on the function, or catch it.',
            'icphp.mutableStatic' => 'Make it an instance property of a service, or a class constant; no mutable static state.',
            'icphp.notImmutable' => 'Make every property of the #[Immutable] type readonly and of an immutable type.',
            'icphp.nullableFailure' => 'Return a Result<T, E> instead of null to signal failure.',
            'icphp.serviceState' => 'Keep no per-request state on a service: pass it through the call, or return it.',
            'icphp.spacesDependOnSurfaces' => 'A space never imports src/Surfaces; move the logic into the space and let the surface call it.',
            'icphp.stringKeyedArray' => 'Replace the string-keyed array with a DTO.',
            'icphp.tupleReturn' => 'Return a Result<T, E> instead of a [$value, $error] tuple.',
            'icphp.typeDocblock' => 'Delete the @param/@return/@var type docblock: native types and generated <X>List/<X>Map say it.',
            'icphp.undeclaredSpaceDependency' => 'Add #[DependsOn(\'<other-space>\')] to this space\'s manifest, or stop using the other space.',
            'icphp.unmappedInput' => 'Parse outside input (request, env, decoded JSON) into a DTO with Valinor at the boundary before using it.',
            default => null,
        };
    }
}
