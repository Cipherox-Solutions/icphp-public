<?php

declare(strict_types=1);

namespace Icphp\Core\Attribute;

/** Runs the job on a cron schedule: minute, hour, day of month, month, day of week. */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final readonly class Schedule
{
    private const string FIELD = '(\*|\d+(-\d+)?)(\/\d+)?(,(\*|\d+(-\d+)?)(\/\d+)?)*';

    public function __construct(public string $cron)
    {
        $fields = preg_split('/\s+/', trim($cron));
        if ($fields === false || count($fields) !== 5) {
            throw new \InvalidArgumentException(sprintf('#[Schedule] "%s" must have 5 fields: minute hour day month weekday.', $cron));
        }
        foreach ($fields as $field) {
            if (preg_match('/^' . self::FIELD . '$/', $field) !== 1) {
                throw new \InvalidArgumentException(sprintf('#[Schedule] "%s" has an invalid field "%s".', $cron, $field));
            }
        }
    }
}
