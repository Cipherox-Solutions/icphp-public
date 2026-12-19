<?php

declare(strict_types=1);

namespace Icphp\Actions\Effect;

/**
 * Collects the effects of one invocation. The Pipeline passes a new one to each call of an action that asks for it,
 * so nothing outlives the call (worker-safe).
 */
final class Effects
{
    private EffectList $effects;

    public function __construct()
    {
        $this->effects = new EffectList();
    }

    public function redirect(string $url): void
    {
        $this->add(new Redirect($url));
    }

    public function toast(string $message, ToastLevel $level = ToastLevel::Info): void
    {
        $this->add(new Toast($message, $level));
    }

    public function reload(): void
    {
        $this->add(new Reload());
    }

    public function emit(string $event, ?object $detail = null): void
    {
        $this->add(new Emit($event, $detail));
    }

    public function add(Effect $effect): void
    {
        $this->effects = $this->effects->with($effect);
    }

    public function all(): EffectList
    {
        return $this->effects;
    }
}
