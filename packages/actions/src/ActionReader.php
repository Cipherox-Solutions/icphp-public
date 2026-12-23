<?php

declare(strict_types=1);

namespace Icphp\Actions;

use Icphp\Actions\Attribute\Action;
use Icphp\Actions\Attribute\Expose;
use Icphp\Actions\Attribute\Permission;
use Icphp\Actions\Attribute\PublicAccess;
use Icphp\Actions\Attribute\Space;
use Icphp\Actions\Effect\Effects;
use Icphp\Core\Attribute\Reads;
use Icphp\Core\StringList;

/** Reads and checks one action class; every rule break is an InvalidAction with the fix in its message. */
final readonly class ActionReader
{
    public static function isAction(string $class): bool
    {
        return class_exists($class) && new \ReflectionClass($class)->getAttributes(Action::class) !== [];
    }

    public static function read(string $class): ActionDefinition
    {
        if (!class_exists($class)) {
            throw InvalidAction::because($class, 'the class does not exist or cannot be autoloaded.');
        }
        $reflection = new \ReflectionClass($class);
        $action = ($reflection->getAttributes(Action::class)[0] ?? null)?->newInstance();
        if (!$action instanceof Action) {
            throw InvalidAction::because($class, 'it has no #[Action] attribute.');
        }
        if (!$reflection->isFinal()) {
            throw InvalidAction::because($class, 'an action must be a final class.');
        }
        $space = ($reflection->getAttributes(Space::class)[0] ?? null)?->newInstance();
        if (!$space instanceof Space) {
            throw InvalidAction::because($class, "it needs #[Space('name')].");
        }
        $permissionAttribute = ($reflection->getAttributes(Permission::class)[0] ?? null)?->newInstance();
        $permission = $permissionAttribute instanceof Permission ? $permissionAttribute->name : null;
        $isPublic = $reflection->getAttributes(PublicAccess::class) !== [];
        if ($permission !== null && $isPublic) {
            throw InvalidAction::because($class, 'it has both #[Permission] and #[PublicAccess]; keep one.');
        }
        if ($permission !== null && !str_starts_with($permission, $space->name . '.')) {
            throw InvalidAction::because($class, sprintf('permission "%s" must start with its space, "%s.".', $permission, $space->name));
        }
        $expose = ($reflection->getAttributes(Expose::class)[0] ?? null)?->newInstance();
        $surfaces = $expose instanceof Expose ? $expose->surfaces : new StringList();
        foreach ($surfaces as $surface) {
            if ($surface !== All::class && !is_a($surface, Surface::class, true)) {
                throw InvalidAction::because($class, sprintf('#[Expose] names "%s", which is not an installed Surface class.', $surface));
            }
        }
        $invoke = self::invoke($class);
        $inputClass = self::inputClass($class, $invoke);

        return new ActionDefinition(
            class: $reflection->getName(),
            name: ActionName::of($space->name, $reflection->getShortName()),
            description: $action->description,
            permission: $permission,
            isPublic: $isPublic,
            surfaces: $surfaces,
            reads: $reflection->getAttributes(Reads::class) !== [] || $invoke->getAttributes(Reads::class) !== [],
            inputClass: $inputClass,
            takesEffects: self::takesEffects($invoke),
            plans: self::plans($class, $inputClass),
        );
    }

    private static function invoke(string $class): \ReflectionMethod
    {
        if (!method_exists($class, '__invoke')) {
            throw InvalidAction::because($class, 'it needs one public __invoke() method.');
        }
        $method = new \ReflectionMethod($class, '__invoke');
        if (!$method->isPublic() || $method->isStatic()) {
            throw InvalidAction::because($class, '__invoke() must be public and not static.');
        }
        if (!$method->hasReturnType()) {
            throw InvalidAction::because($class, '__invoke() needs a return type: a Result, a DTO, a List or Map, a scalar or void.');
        }
        $effects = 0;
        $inputs = 0;
        foreach ($method->getParameters() as $parameter) {
            $name = self::className($parameter);
            if ($name === Effects::class) {
                ++$effects;
            } elseif ($name !== null) {
                ++$inputs;
            } else {
                throw InvalidAction::because($class, sprintf('__invoke() parameter $%s must be the input DTO or Effects.', $parameter->getName()));
            }
        }
        if ($effects > 1 || $inputs > 1) {
            throw InvalidAction::because($class, '__invoke() takes at most one input DTO and one Effects.');
        }

        return $method;
    }

    private static function inputClass(string $class, \ReflectionMethod $invoke): ?string
    {
        foreach ($invoke->getParameters() as $parameter) {
            $name = self::className($parameter);
            if ($name !== null && $name !== Effects::class) {
                if (enum_exists($name) || !class_exists($name) || new \ReflectionClass($name)->isAbstract()) {
                    throw InvalidAction::because($class, sprintf('input %s must be a concrete DTO class.', $name));
                }

                return $name;
            }
        }

        return null;
    }

    /** An optional plan() describes what __invoke() would do, for dry runs; it takes the same input and no Effects. */
    private static function plans(string $class, ?string $inputClass): bool
    {
        if (!method_exists($class, 'plan')) {
            return false;
        }
        $method = new \ReflectionMethod($class, 'plan');
        if (!$method->isPublic() || $method->isStatic() || !$method->hasReturnType()) {
            throw InvalidAction::because($class, 'plan() must be public, not static, and declare its return type.');
        }
        $parameters = $method->getParameters();
        $expected = $inputClass === null ? 0 : 1;
        if (count($parameters) !== $expected || ($inputClass !== null && self::className($parameters[0]) !== $inputClass)) {
            throw InvalidAction::because($class, $inputClass === null
                ? 'plan() takes no parameters, like __invoke().'
                : sprintf('plan() takes exactly the input of __invoke(), %s.', $inputClass));
        }

        return true;
    }

    private static function takesEffects(\ReflectionMethod $invoke): bool
    {
        foreach ($invoke->getParameters() as $parameter) {
            if (self::className($parameter) === Effects::class) {
                return true;
            }
        }

        return false;
    }

    private static function className(\ReflectionParameter $parameter): ?string
    {
        $type = $parameter->getType();
        if (!$type instanceof \ReflectionNamedType || $type->isBuiltin() || $type->allowsNull()) {
            return null;
        }
        $name = $type->getName();

        return class_exists($name) || interface_exists($name) || enum_exists($name) ? $name : null;
    }
}
