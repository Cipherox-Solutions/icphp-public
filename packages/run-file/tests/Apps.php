<?php

declare(strict_types=1);

namespace Icphp\RunFile\Tests;

use Icphp\Actions\ActionRegistry;
use Icphp\Actions\AutowireContainer;
use Icphp\Actions\Caller;
use Icphp\Actions\GrantedCaller;
use Icphp\Actions\Pipeline;
use Icphp\Actions\Tests\Fixture\Billing\ListPayments;
use Icphp\Actions\Tests\Fixture\Billing\RefundPayment;
use Icphp\Client\Tests\Rest\InProcessRest;
use Icphp\Core\StringList;
use Icphp\Rest\Rest;
use Icphp\RunFile\RunFiles;

/** The billing fixture app: run files in its console, and its REST surface served in process for remote runs. */
final readonly class Apps
{
    public const string TOKEN = 'admin-token';

    public static function registry(): ActionRegistry
    {
        return ActionRegistry::fromClasses(new StringList(RefundPayment::class, ListPayments::class));
    }

    public static function admin(): Caller
    {
        return GrantedCaller::of('admin', 'billing.refund');
    }

    public static function runFiles(Caller $caller): RunFiles
    {
        $registry = self::registry();
        $pipeline = new Pipeline(new AutowireContainer());
        $rest = new Rest($registry, $pipeline, '/rest');

        return new RunFiles($registry, $pipeline, $caller, InProcessRest::client($rest, self::TOKEN, self::admin()));
    }
}
