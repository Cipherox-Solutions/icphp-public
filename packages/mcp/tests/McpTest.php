<?php

declare(strict_types=1);

namespace Icphp\Mcp\Tests;

use Icphp\Actions\ActionRegistry;
use Icphp\Actions\AutowireContainer;
use Icphp\Actions\Caller;
use Icphp\Actions\GrantedCaller;
use Icphp\Actions\Pipeline;
use Icphp\Actions\Tests\Fixture\Billing\ListPayments;
use Icphp\Actions\Tests\Fixture\Billing\RefundPayment;
use Icphp\Core\StringList;
use Icphp\Mcp\AfterToolCall;
use Icphp\Mcp\Mcp;
use PhpMcp\Schema\Content\TextContent;
use PhpMcp\Schema\Request\CallToolRequest;
use PHPUnit\Framework\TestCase;

final class McpTest extends TestCase
{
    public function testDescribesExposedActionsAsTools(): void
    {
        $mcp = self::mcp(GrantedCaller::of('agent', '*'));
        $registry = ActionRegistry::fromClasses(new StringList(RefundPayment::class));
        $tool = $mcp->tool($registry->get('billing.refund-payment'));

        self::assertSame('billing_refund_payment', $tool->name);
        self::assertSame('Refund part or all of a payment.', $tool->description);
        self::assertSame(['paymentId', 'amountCents'], $tool->inputSchema['required']);
        self::assertSame(['paymentId', 'amountCents', 'reason'], array_keys($tool->inputSchema['properties']));
        self::assertTrue($tool->annotations?->readOnlyHint === false);
        self::assertTrue($mcp->hasTool('billing_refund_payment'));
        self::assertFalse($mcp->hasTool('billing_list_payments'));
        self::assertSame(['billing_refund_payment'], array_keys($mcp->server()->getRegistry()->getTools()));
    }

    public function testCallsThroughThePipeline(): void
    {
        $mcp = self::mcp(GrantedCaller::of('agent', 'billing.refund'));

        $ok = $mcp->call('billing_refund_payment', ['paymentId' => 1, 'amountCents' => 10]);
        self::assertTrue($ok->isOk());

        $error = $mcp->call('billing_refund_payment', ['paymentId' => 2, 'amountCents' => 99999]);
        self::assertSame(409, $error->status);
        self::assertSame(404, $mcp->call('billing_nope', [])->status);
    }

    public function testDispatcherReturnsTheEnvelope(): void
    {
        $mcp = self::mcp(GrantedCaller::of('agent', 'billing.audit'));
        $server = $mcp->server();
        $result = new \ReflectionProperty($server->getProtocol(), 'dispatcher')->getValue($server->getProtocol());
        self::assertInstanceOf(\PhpMcp\Server\Dispatcher::class, $result);

        $answer = $result->handleToolCall(new CallToolRequest(1, 'billing_refund_payment', ['paymentId' => 1, 'amountCents' => 10]));
        self::assertTrue($answer->isError);
        $content = $answer->content[0] ?? null;
        self::assertInstanceOf(TextContent::class, $content);
        self::assertStringContainsString('"code":"forbidden"', $content->text);
    }

    public function testRunsTheAfterCallHookAfterEveryToolCall(): void
    {
        $afterCall = new class implements AfterToolCall {
            private int $calls = 0;

            #[\Override]
            public function afterToolCall(): void
            {
                ++$this->calls;
            }

            public function calls(): int
            {
                return $this->calls;
            }
        };
        $mcp = self::mcp(GrantedCaller::of('agent', 'billing.refund'), $afterCall);

        $mcp->call('billing_refund_payment', ['paymentId' => 1, 'amountCents' => 10]);
        $mcp->call('billing_refund_payment', ['paymentId' => 2, 'amountCents' => 99999]);
        $mcp->call('billing_nope', []);

        self::assertSame(2, $afterCall->calls());
    }

    private static function mcp(Caller $caller, ?AfterToolCall $afterCall = null): Mcp
    {
        $registry = ActionRegistry::fromClasses(new StringList(RefundPayment::class, ListPayments::class));

        return new Mcp($registry, new Pipeline(new AutowireContainer()), $caller, afterCall: $afterCall);
    }
}
