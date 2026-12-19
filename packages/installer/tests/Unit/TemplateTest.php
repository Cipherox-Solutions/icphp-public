<?php

declare(strict_types=1);

namespace Icphp\Installer\Tests\Unit;

use Icphp\Installer\Project\Kit;
use Icphp\Installer\Project\ProjectIdentity;
use Icphp\Installer\Project\ProjectOptions;
use Icphp\Installer\Render\Context;
use Icphp\Installer\Render\Template;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class TemplateTest extends TestCase
{
    #[Test]
    public function substitutesVariablesAndKeepsMatchingBranches(): void
    {
        $context = Context::for(ProjectIdentity::fromName('my-app', 'acme', 'Acme'), ProjectOptions::forKit(Kit::Full));
        $source = "name={{name}}\n{{#if docker && !async}}\nno\n{{#else}}\nyes\n{{/if}}\n";

        self::assertSame("name=my-app\nyes\n", (new Template())->render($source, $context));
    }

    #[Test]
    public function rejectsAnUnknownVariable(): void
    {
        $context = Context::for(ProjectIdentity::fromName('my-app', 'acme', 'Acme'), ProjectOptions::forKit(Kit::Light));

        $this->expectException(\LogicException::class);
        (new Template())->render('{{nope}}', $context);
    }

    #[Test]
    public function rejectsAnUnclosedBlock(): void
    {
        $context = Context::for(ProjectIdentity::fromName('my-app', 'acme', 'Acme'), ProjectOptions::forKit(Kit::Light));

        $this->expectException(\LogicException::class);
        (new Template())->render("{{#if docker}}\nx\n", $context);
    }
}
