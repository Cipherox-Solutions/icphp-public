<?php

declare(strict_types=1);

namespace App\Spaces\Bench\Actions;

use App\Spaces\Bench\Dto\Greeting;
use Icphp\Actions\All;
use Icphp\Actions\Attribute\Action;
use Icphp\Actions\Attribute\Expose;
use Icphp\Actions\Attribute\Permission;
use Icphp\Actions\Attribute\Space;
use Icphp\Core\Attribute\Reads;

/** The cheapest action: permission check, pipeline and envelope, no input and no I/O. */
#[Action('Say hello.')]
#[Space('bench')]
#[Permission('bench.hello')]
#[Expose(All::class)]
#[Reads]
final readonly class Hello
{
    public function __invoke(): Greeting
    {
        $opcache = function_exists('opcache_get_status') ? opcache_get_status(false) : false;
        $jit = is_array($opcache) && is_array($opcache['jit'] ?? null) && ($opcache['jit']['on'] ?? false) === true;

        return new Greeting('hello', memory_get_usage(), is_array($opcache) && $opcache['opcache_enabled'] === true, $jit);
    }
}
