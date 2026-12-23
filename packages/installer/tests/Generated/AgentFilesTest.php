<?php

declare(strict_types=1);

namespace Icphp\Installer\Tests\Generated;

use Icphp\Installer\Tests\Support\Workspace;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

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

    #[Test]
    #[DataProvider('kits')]
    public function everyKitGetsClaudeCodeHooksThatRunCheckOnEachEdit(string $kit): void
    {
        [$exit] = $this->workspace->newProject(['kit' => $kit]);

        self::assertSame(0, $exit);
        self::assertSame(['PostToolUse', 'Stop'], $this->workspace->json('.claude/settings.json')->object('hooks')->keys());
        $settings = $this->workspace->read('.claude/settings.json');
        foreach (['"matcher": "Edit|Write|MultiEdit"', '.claude/hooks/after-edit.sh', '.claude/hooks/before-stop.sh'] as $needle) {
            self::assertStringContainsString($needle, $settings, $needle);
        }
        self::assertStringContainsString('./my-app check:file "$file"', $this->workspace->read('.claude/hooks/after-edit.sh'));
        self::assertStringContainsString('./my-app check 2>&1', $this->workspace->read('.claude/hooks/before-stop.sh'));
        self::assertTrue($this->workspace->has('.cli/src/Command/CheckFileCommand.php'));
        self::assertStringContainsString('CheckFileCommand', $this->workspace->read('.cli/src/Application.php'));
        self::assertStringContainsString('`php-lsp` plugin', $this->workspace->read('AGENTS.md'));
        self::assertStringContainsString('tmpDir: .phpstan.cache', $this->workspace->read('phpstan.neon'));
    }

    #[Test]
    public function theEditHookPassesTheEditedPhpFileToCheckFileAndFeedsProblemsBack(): void
    {
        $this->workspace->newProject(['kit' => 'light']);
        $log = $this->workspace->project() . '/hook.log';
        $fake = "#!/usr/bin/env bash\necho \"called: \$*\" >>hook.log\necho 'src/Order.php:5 icphp.classNotFinal: Class is not final. Fix: Make it final.'\nexit 2\n";
        file_put_contents($this->workspace->project() . '/my-app', $fake);
        chmod($this->workspace->project() . '/my-app', 0o755);
        touch($this->workspace->project() . '/src/Order.php');

        [$status, $stderr] = $this->hook('after-edit.sh', '{"tool_name":"Edit","tool_input":{"file_path":"' . $this->workspace->project() . '/src/Order.php"}}');

        self::assertSame(2, $status);
        self::assertStringContainsString('icphp.classNotFinal', $stderr);
        self::assertStringContainsString('called: check:file src/Order.php', (string) file_get_contents($log));

        unlink($log);
        foreach ([
            '{"tool_name":"Write","tool_input":{"file_path":"' . $this->workspace->project() . '/README.md"}}',
            '{"tool_name":"Write","tool_input":{"file_path":"/elsewhere/Outside.php"}}',
            '{"tool_name":"Edit","tool_input":{"file_path":"' . $this->workspace->project() . '/vendor/x/Y.php"}}',
            '{"tool_name":"Bash","tool_input":{"command":"ls"}}',
        ] as $input) {
            [$status] = $this->hook('after-edit.sh', $input);
            self::assertSame(0, $status, $input);
        }
        self::assertFileDoesNotExist($log);
    }

    #[Test]
    public function theStopHookBlocksWhileTheFullCheckFails(): void
    {
        $this->workspace->newProject(['kit' => 'light']);
        $launcher = $this->workspace->project() . '/my-app';
        file_put_contents($launcher, "#!/usr/bin/env bash\necho 'phpstan failed'\nexit 1\n");
        chmod($launcher, 0o755);

        [$status, $stderr] = $this->hook('before-stop.sh', '{"hook_event_name":"Stop","stop_hook_active":false}');

        self::assertSame(2, $status);
        self::assertStringContainsString('phpstan failed', $stderr);

        file_put_contents($launcher, "#!/usr/bin/env bash\nexit 0\n");
        [$status] = $this->hook('before-stop.sh', '{"hook_event_name":"Stop"}');
        self::assertSame(0, $status);
    }

    /** @return array{int, string} exit code and stderr of a generated hook script fed the given stdin JSON */
    private function hook(string $script, string $input): array
    {
        $bash = (new ExecutableFinder())->find('bash');
        self::assertNotNull($bash, 'bash is needed to run the generated hooks.');
        $process = new Process([$bash, $this->workspace->project() . '/.claude/hooks/' . $script], $this->workspace->project(), ['CLAUDE_PROJECT_DIR' => $this->workspace->project()], $input);
        $process->run();

        return [$process->getExitCode() ?? -1, $process->getErrorOutput()];
    }
}
