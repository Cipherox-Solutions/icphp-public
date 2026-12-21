<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Tests\Seeds\Ledger;

use PHPUnit\Framework\Assert;
use PHPUnit\Framework\TestCase;

/**
 * The database servers the ledger tests run against, named by env (compose.test.yaml sets them). Without one a test
 * skips, unless ICPHP_REQUIRE_DATABASES=1, where it fails: CI must never pass by skipping.
 */
final readonly class Servers
{
    public const string USER = 'icphp';
    public const string PASSWORD = 'icphp';
    public const string DATABASE = 'icphp';

    private function __construct() {}

    public static function host(string $variable): string
    {
        $value = getenv($variable);
        if (is_string($value) && $value !== '') {
            return $value;
        }
        if (getenv('ICPHP_REQUIRE_DATABASES') === '1') {
            Assert::fail(sprintf('%s is not set, but ICPHP_REQUIRE_DATABASES=1 requires every database.', $variable));
        }
        TestCase::markTestSkipped(sprintf('%s is not set.', $variable));
    }

    public static function suffix(): string
    {
        return bin2hex(random_bytes(4));
    }
}
