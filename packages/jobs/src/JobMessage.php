<?php

declare(strict_types=1);

namespace Icphp\Jobs;

use Icphp\Actions\Caller;
use Icphp\Actions\GrantedCaller;
use Icphp\Core\StringList;

/**
 * One queued action run: scalars only, so any serializer can carry it. The input is the validated DTO as JSON
 * ("" when the action takes none); the caller is a snapshot of who dispatched it and the permission it used.
 */
final readonly class JobMessage
{
    public function __construct(
        public string $action,
        public string $input,
        public string $callerId,
        public StringList $permissions,
    ) {
    }

    public function caller(): Caller
    {
        return $this->callerId === '' ? GrantedCaller::anonymous() : new GrantedCaller($this->callerId, $this->permissions);
    }
}
