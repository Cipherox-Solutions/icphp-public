<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\Runtime;

use Icphp\Core\Attribute\Backoff;
use Icphp\Core\Attribute\Queue;
use Icphp\Core\Attribute\Retry;
use Icphp\Core\Attribute\Schedule;
use Icphp\Core\Attribute\Throws;
use Icphp\Core\Attribute\Timeout;
use Icphp\Core\Generator\GeneratorException;
use PHPUnit\Framework\TestCase;

final class AttributesTest extends TestCase
{
    public function testValidAttributes(): void
    {
        self::assertSame('emails.high', (new Queue('emails.high'))->name);
        self::assertSame(5400, (new Timeout(hours: 1, minutes: 30))->totalSeconds());
        self::assertSame([GeneratorException::class], (new Throws(GeneratorException::class))->exceptions->toArray());
        self::assertSame('*/5 * * * 1-5', (new Schedule('*/5 * * * 1-5'))->cron);
    }

    public function testRetryBackoff(): void
    {
        self::assertSame(8, (new Retry(5, Backoff::Exponential, 2))->delayBeforeAttempt(3));
        self::assertSame(6, (new Retry(5, Backoff::Linear, 2))->delayBeforeAttempt(3));
        self::assertSame(2, (new Retry(5, Backoff::Fixed, 2))->delayBeforeAttempt(3));
    }

    public function testInvalidQueue(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Queue('Emails');
    }

    public function testInvalidRetry(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Retry(0);
    }

    public function testEmptyTimeout(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('#[Timeout] needs a duration');
        new Timeout();
    }

    public function testInvalidSchedule(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('must have 5 fields');
        new Schedule('* * *');
    }

    public function testThrowsNeedsThrowables(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Throws(\stdClass::class);
    }
}
