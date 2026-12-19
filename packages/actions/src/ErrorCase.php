<?php

declare(strict_types=1);

namespace Icphp\Actions;

use Icphp\Actions\Attribute\Status;

/** One error an action can return, with the code and status every surface reports for it. */
final readonly class ErrorCase
{
    public const int DEFAULT_STATUS = 422;

    public function __construct(public string $code, public int $status)
    {
    }

    /** An error enum case or error DTO: #[Status] on the case, else on the enum or class, else 422. */
    public static function of(object $error): self
    {
        if ($error instanceof \UnitEnum) {
            $case = new \ReflectionEnumUnitCase($error, $error->name);
            $status = ($case->getAttributes(Status::class)[0] ?? null)?->newInstance()->code ?? self::classStatus($error::class);
            $code = $error instanceof \BackedEnum && is_string($error->value) ? $error->value : self::snake($error->name);

            return new self($code, $status ?? self::DEFAULT_STATUS);
        }

        return self::ofClass($error::class);
    }

    /** Every case of an error enum, or the one case of an error DTO class. */
    public static function allOf(string $errorClass): ErrorCaseList
    {
        if (enum_exists($errorClass)) {
            $cases = [];
            foreach ($errorClass::cases() as $case) {
                $cases[] = self::of($case);
            }

            return new ErrorCaseList(...$cases);
        }

        return new ErrorCaseList(self::ofClass($errorClass));
    }

    private static function ofClass(string $class): self
    {
        if (!class_exists($class)) {
            throw new \InvalidArgumentException(sprintf('Error type %s does not exist.', $class));
        }
        $reflection = new \ReflectionClass($class);
        $status = ($reflection->getAttributes(Status::class)[0] ?? null)?->newInstance()->code;

        return new self(self::snake($reflection->getShortName()), $status ?? self::DEFAULT_STATUS);
    }

    private static function classStatus(string $class): ?int
    {
        if (!class_exists($class)) {
            return null;
        }

        return (new \ReflectionClass($class)->getAttributes(Status::class)[0] ?? null)?->newInstance()->code;
    }

    private static function snake(string $name): string
    {
        return strtolower((string) preg_replace('/(?<=[a-z0-9])(?=[A-Z])|(?<=[A-Z])(?=[A-Z][a-z])/', '_', $name));
    }
}
