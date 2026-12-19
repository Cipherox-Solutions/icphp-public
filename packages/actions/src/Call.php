<?php

declare(strict_types=1);

namespace Icphp\Actions;

/** A call the Pipeline has checked: either allowed with its validated input, or refused with the Outcome to return. */
final readonly class Call
{
    private function __construct(
        public ActionDefinition $action,
        public Caller $caller,
        public ?object $input,
        private ?Outcome $refusal,
    ) {
    }

    public static function allowed(ActionDefinition $action, Caller $caller, ?object $input): self
    {
        return new self($action, $caller, $input, null);
    }

    public static function refused(ActionDefinition $action, Caller $caller, Outcome $refusal): self
    {
        return new self($action, $caller, null, $refusal);
    }

    public function isRefused(): bool
    {
        return $this->refusal !== null;
    }

    public function refusal(): Outcome
    {
        return $this->refusal ?? throw new \LogicException(sprintf('The call to %s was allowed; check isRefused() first.', $this->action->name->id()));
    }
}
