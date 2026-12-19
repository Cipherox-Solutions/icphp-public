<?php

declare(strict_types=1);

namespace Icphp\Actions;

/** An action's name in its space, and how each surface spells it. */
final readonly class ActionName
{
    public function __construct(public string $space, public string $slug)
    {
    }

    public static function of(string $space, string $className): self
    {
        $short = substr($className, (int) strrpos('\\' . $className, '\\'));
        $slug = strtolower((string) preg_replace('/(?<=[a-z0-9])(?=[A-Z])|(?<=[A-Z])(?=[A-Z][a-z])/', '-', $short));

        return new self($space, $slug);
    }

    /** "billing.refund-payment": unique across the app; the job payload and the cache use it. */
    public function id(): string
    {
        return $this->space . '.' . $this->slug;
    }

    /** "/billing/refund-payment" */
    public function path(): string
    {
        return '/' . $this->space . '/' . $this->slug;
    }

    /** "billing:refund-payment" */
    public function command(): string
    {
        return $this->space . ':' . $this->slug;
    }

    /** "billing_refund_payment": MCP clients accept only letters, digits, "_" and "-" in tool names. */
    public function tool(): string
    {
        return str_replace('-', '_', $this->space . '_' . $this->slug);
    }

    /** "billingRefundPayment": OpenAPI operationId and the generated client's function name. */
    public function camel(): string
    {
        return lcfirst(str_replace(' ', '', ucwords(str_replace('-', ' ', $this->space . ' ' . $this->slug))));
    }
}
