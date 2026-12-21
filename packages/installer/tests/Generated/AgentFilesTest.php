<?php

declare(strict_types=1);

namespace Icphp\Installer\Tests\Generated;

use Icphp\Installer\Tests\Support\Workspace;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class AgentFilesTest extends TestCase
{
    /** Every rule id packages/core/src/PHPStan reports; tools/agent-rules.php checks this list against the source. */
    private const array RULES = [
        'icphp.staleGenerated',
        'icphp.actionWithoutAccess',
        'icphp.arrayInPublicApi',
        'icphp.classNotFinal',
        'icphp.constantValueSet',
        'icphp.discardedResult',
        'icphp.dtoNotFinalReadonly',
        'icphp.dynamicProperties',
        'icphp.failureReturn',
        'icphp.globalVariable',
        'icphp.impure',
        'icphp.magicMethod',
        'icphp.missingThrows',
        'icphp.mutableStatic',
        'icphp.notImmutable',
        'icphp.nullableFailure',
        'icphp.serviceState',
        'icphp.spacesDependOnSurfaces',
        'icphp.stringKeyedArray',
        'icphp.tupleReturn',
        'icphp.typeDocblock',
        'icphp.undeclaredSpaceDependency',
        'icphp.unmappedInput',
    ];

    private Workspace $workspace;

    protected function setUp(): void
    {
        $this->workspace = Workspace::create();
    }

    protected function tearDown(): void
    {
        $this->workspace->remove();
    }

    /** @return iterable<string, array{string}> */
    public static function kits(): iterable
    {
        yield 'light' => ['light'];
        yield 'standard' => ['standard'];
        yield 'full' => ['full'];
    }

    #[Test]
    #[DataProvider('kits')]
    public function everyKitGetsAgentsMdAndAClaudeMdPointingToIt(string $kit): void
    {
        [$exit] = $this->workspace->newProject(['kit' => $kit]);

        self::assertSame(0, $exit);
        self::assertSame("@AGENTS.md\n", $this->workspace->read('CLAUDE.md'));
        $agents = $this->workspace->read('AGENTS.md');
        self::assertStringNotContainsString('{{', $agents);
        self::assertStringContainsString('# my-app: instructions for coding agents', $agents);
        self::assertStringContainsString('./my-app check', $agents);
        self::assertStringContainsString('Done means check passes', $agents);
        self::assertStringContainsString('check --format=json', $agents);
        foreach (self::RULES as $rule) {
            self::assertStringContainsString('| `' . $rule . '` |', $agents, $rule);
        }
    }

    #[Test]
    public function lightKitDoesNotMentionWhatItLacks(): void
    {
        [$exit] = $this->workspace->newProject(['kit' => 'light']);

        self::assertSame(0, $exit);
        $agents = $this->workspace->read('AGENTS.md');
        foreach (['make:action', 'bin/mcp', 'bin/console', 'my-app test', 'docker compose', 'frontend/'] as $absent) {
            self::assertStringNotContainsString($absent, $agents, $absent);
        }
        self::assertStringContainsString('make:dto', $agents);
    }

    #[Test]
    public function fullKitDocumentsActionsSpacesSurfacesAndTheDevServer(): void
    {
        [$exit] = $this->workspace->newProject(['kit' => 'full']);

        self::assertSame(0, $exit);
        $agents = $this->workspace->read('AGENTS.md');
        foreach ([
            '## Add an action',
            '## Add a space',
            '## Add a surface',
            'make:action CancelOrder --space=Orders',
            '#[Permission(',
            '#[PublicAccess]',
            '#[DependsOn(',
            'permissions:list --format=json',
            'php bin/mcp --dev',
            './my-app test',
            'actions_list',
        ] as $needle) {
            self::assertStringContainsString($needle, $agents, $needle);
        }
    }

    #[Test]
    public function seedAndIntegrationSectionsFollowTheKit(): void
    {
        [$exit] = $this->workspace->newProject(['kit' => 'light', 'app-cli' => true, 'database' => 'relational', 'orm' => 'dbal', 'core-path' => '/pk/core']);

        self::assertSame(0, $exit);
        $agents = $this->workspace->read('AGENTS.md');
        foreach (['## Add a seed', '## Add an integration', 'bin/console seed [--context=sample]', 'seed:status', 'integrations:list', 'Icphp\Infrastructure\Seeds\Seeder'] as $needle) {
            self::assertStringContainsString($needle, $agents, $needle);
        }

        [$exit] = $this->workspace->newProject(['kit' => 'light'], 'plain-app');

        self::assertSame(0, $exit);
        $light = $this->workspace->read('AGENTS.md', 'plain-app');
        self::assertStringNotContainsString('## Add a seed', $light);
        self::assertStringNotContainsString('integrations:list', $light);
        self::assertStringNotContainsString('App::endRequest', $light);

        [$exit] = $this->workspace->newProject(['kit' => 'full'], 'orm-app');

        self::assertSame(0, $exit);
        self::assertStringContainsString('App::endRequest', $this->workspace->read('AGENTS.md', 'orm-app'));
    }

    #[Test]
    public function uiAndDockerSectionsAppearOnlyWhenTheKitHasThem(): void
    {
        [$exit] = $this->workspace->newProject(['kit' => 'full', 'ui' => true, 'core-path' => '/pk/core']);

        self::assertSame(0, $exit);
        self::assertStringContainsString('## Front end', $this->workspace->read('AGENTS.md'));
        self::assertStringContainsString('## Docker', $this->workspace->read('AGENTS.md'));
    }

    #[Test]
    public function anExistingClaudeMdIsKept(): void
    {
        [$exit] = $this->workspace->newProject(['kit' => 'light']);
        self::assertSame(0, $exit);
        file_put_contents($this->workspace->project() . '/CLAUDE.md', "mine\n");

        [$addExit] = $this->workspace->add('ui');

        self::assertSame(0, $addExit);
        self::assertSame("mine\n", $this->workspace->read('CLAUDE.md'));
    }
}
