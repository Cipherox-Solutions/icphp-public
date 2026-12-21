<?php

declare(strict_types=1);

namespace Icphp\Mcp\Tests;

use Icphp\Actions\ActionRegistry;
use Icphp\Actions\AutowireContainer;
use Icphp\Actions\GrantedCaller;
use Icphp\Actions\Inspect\Inspector;
use Icphp\Actions\Pipeline;
use Icphp\Actions\Tests\Fixture\Billing\ListPayments;
use Icphp\Actions\Tests\Fixture\Billing\RefundPayment;
use Icphp\Core\Space\SpaceDefinition;
use Icphp\Core\Space\SpaceDefinitionList;
use Icphp\Core\Space\SpaceRegistry;
use Icphp\Core\StringList;
use Icphp\Mcp\DevTools;
use Icphp\Mcp\Mcp;
use PhpMcp\Schema\Content\TextContent;
use PhpMcp\Schema\Request\CallToolRequest;
use PHPUnit\Framework\TestCase;

final class DevToolsTest extends TestCase
{
    public function testTheServerOffersTheDevToolsBesideTheActionTools(): void
    {
        $tools = array_keys(self::mcp(self::checkCommand('{"ok":true}', 0))->server()->getRegistry()->getTools());

        self::assertSame(['billing_refund_payment', 'actions_list', 'permissions_list', 'spaces_list', 'check'], $tools);
    }

    public function testInspectionToolsAnswerWithTheApp(): void
    {
        $mcp = self::mcp(self::checkCommand('{"ok":true}', 0));

        self::assertStringContainsString('"billing.refund-payment"', $mcp->callDevTool('actions_list')->text);
        self::assertStringContainsString('"billing.refund"', $mcp->callDevTool('permissions_list')->text);
        self::assertStringContainsString('"name": "billing"', $mcp->callDevTool('spaces_list')->text);
    }

    public function testCheckPassesTheReportThroughAndFlagsFailure(): void
    {
        $failing = self::mcp(self::checkCommand('{"ok":false,"count":1}', 1))->callDevTool('check');
        self::assertTrue($failing->isError);
        self::assertSame('{"ok":false,"count":1}', $failing->text);

        self::assertFalse(self::mcp(self::checkCommand('{"ok":true}', 0))->callDevTool('check')->isError);

        $broken = self::mcp(self::checkCommand('boom', 3))->callDevTool('check');
        self::assertTrue($broken->isError);
        self::assertStringContainsString('The check could not run', $broken->text);
    }

    public function testTheDispatcherAnswersDevToolCalls(): void
    {
        $server = self::mcp(self::checkCommand('{"ok":true}', 0))->server();
        $dispatcher = new \ReflectionProperty($server->getProtocol(), 'dispatcher')->getValue($server->getProtocol());
        self::assertInstanceOf(\PhpMcp\Server\Dispatcher::class, $dispatcher);

        $answer = $dispatcher->handleToolCall(new CallToolRequest(1, 'check', []));
        $content = $answer->content[0] ?? null;
        self::assertInstanceOf(TextContent::class, $content);
        self::assertFalse($answer->isError);
        self::assertSame('{"ok":true}', $content->text);
    }

    public function testWithoutDevToolsTheyAreNotOffered(): void
    {
        $registry = ActionRegistry::fromClasses(new StringList(RefundPayment::class));
        $mcp = new Mcp($registry, new Pipeline(new AutowireContainer()), GrantedCaller::of('agent', '*'));

        self::assertFalse($mcp->hasDevTool('check'));
        self::assertSame(['billing_refund_payment'], array_keys($mcp->server()->getRegistry()->getTools()));
    }

    private static function checkCommand(string $stdout, int $exit): StringList
    {
        return new StringList(PHP_BINARY, '-r', sprintf('echo %s; exit(%d);', var_export($stdout, true), $exit));
    }

    private static function mcp(StringList $check): Mcp
    {
        $registry = ActionRegistry::fromClasses(new StringList(RefundPayment::class, ListPayments::class));
        $spaces = SpaceRegistry::of(new SpaceDefinitionList(new SpaceDefinition('billing', 'Fixture\\Space', 'Billing', new StringList())));
        $dev = new DevTools(new Inspector($registry, $spaces), sys_get_temp_dir(), $check);
        $exposed = ActionRegistry::fromClasses(new StringList(RefundPayment::class));

        return new Mcp($exposed, new Pipeline(new AutowireContainer()), GrantedCaller::of('agent', '*'), dev: $dev);
    }
}
