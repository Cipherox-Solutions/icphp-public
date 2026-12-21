<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\Check;

use Icphp\Core\Check\FixHints;
use PHPUnit\Framework\TestCase;

final class FixHintsTest extends TestCase
{
    /** A new rule without a hint fails here, so the list cannot drift from the rules. */
    public function testEveryRuleIdentifierInTheSourceHasAHint(): void
    {
        $found = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(dirname(__DIR__, 2) . '/src/PHPStan', \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if (!$file instanceof \SplFileInfo || $file->getExtension() !== 'php') {
                continue;
            }
            preg_match_all("/'(icphp\\.[A-Za-z]+)'/", (string) file_get_contents($file->getPathname()), $matches);
            foreach ($matches[1] as $identifier) {
                $found[$identifier] = true;
            }
        }

        self::assertGreaterThan(15, count($found));
        foreach (array_keys($found) as $identifier) {
            self::assertTrue(FixHints::isKnown((string) $identifier), $identifier . ' has no fix hint');
        }
    }

    public function testUnknownRulesUsePhpstansTipThenAGenericHint(): void
    {
        self::assertSame('Use a typed list.', FixHints::for('argument.type', 'Use a typed list.'));
        self::assertStringContainsString('Read the message', FixHints::for('argument.type', null));
        self::assertStringContainsString('#[Permission', FixHints::for('icphp.actionWithoutAccess', null));
    }
}
