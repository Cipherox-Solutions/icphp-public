<?php

declare(strict_types=1);

namespace Icphp\Actions;

use Icphp\Actions\Effect\EffectList;
use Icphp\Core\Attribute\Throws;

/**
 * What a call produced, in the one envelope every surface returns:
 * {"ok": true, "status": 200, "value": ..., "effects": [...]}
 * {"ok": false, "status": 404, "error": {"code": "...", "details": ...}, "errors": {"field": ["..."]}, "effects": [...]}
 */
final readonly class Outcome
{
    private function __construct(
        public OutcomeKind $kind,
        public int $status,
        private \stdClass $envelope,
    ) {
    }

    public static function ok(mixed $value, EffectList $effects): self
    {
        $envelope = new \stdClass();
        $envelope->ok = true;
        $envelope->status = 200;
        $envelope->value = Normalizer::normalize($value);
        $envelope->effects = Normalizer::normalize($effects);

        return new self(OutcomeKind::Ok, 200, $envelope);
    }

    public static function failed(ErrorCase $error, mixed $details, EffectList $effects): self
    {
        return self::error(OutcomeKind::Failed, $error->status, $error->code, Normalizer::normalize($details), null, $effects);
    }

    public static function invalid(StringListMap $fieldErrors): self
    {
        return self::error(OutcomeKind::Invalid, 422, 'invalid_input', null, $fieldErrors, new EffectList());
    }

    public static function unauthenticated(): self
    {
        return self::error(OutcomeKind::Unauthenticated, 401, 'unauthenticated', null, null, new EffectList());
    }

    public static function denied(): self
    {
        return self::error(OutcomeKind::Denied, 403, 'forbidden', null, null, new EffectList());
    }

    public static function malformed(string $reason): self
    {
        return self::error(OutcomeKind::Malformed, 400, 'malformed_request', $reason, null, new EffectList());
    }

    /** No action at this address (a surface's route or tool name), or the method does not fit it. */
    public static function notFound(string $reason): self
    {
        return self::error(OutcomeKind::NotFound, 404, 'not_found', $reason, null, new EffectList());
    }

    /** An envelope received from another process (a REST response), checked field by field. */
    #[Throws(MalformedEnvelope::class)]
    public static function fromEnvelope(\stdClass $envelope): self
    {
        $ok = $envelope->ok ?? null;
        $status = $envelope->status ?? null;
        if (!is_bool($ok) || !is_int($status) || !is_array($envelope->effects ?? null)) {
            throw new MalformedEnvelope('An envelope needs a boolean "ok", an integer "status" and an "effects" list.');
        }
        if ($ok) {
            if (!property_exists($envelope, 'value')) {
                throw new MalformedEnvelope('An ok envelope needs a "value".');
            }

            return new self(OutcomeKind::Ok, $status, clone $envelope);
        }
        $error = $envelope->error ?? null;
        $code = $error instanceof \stdClass ? ($error->code ?? null) : null;
        if (!is_string($code)) {
            throw new MalformedEnvelope('A failed envelope needs an "error" object with a string "code".');
        }
        $kind = match ($code) {
            'invalid_input' => OutcomeKind::Invalid,
            'unauthenticated' => OutcomeKind::Unauthenticated,
            'forbidden' => OutcomeKind::Denied,
            'malformed_request' => OutcomeKind::Malformed,
            'not_found' => OutcomeKind::NotFound,
            default => OutcomeKind::Failed,
        };

        return new self($kind, $status, clone $envelope);
    }

    public function isOk(): bool
    {
        return $this->kind === OutcomeKind::Ok;
    }

    /** The error code, for example "unknown_payment"; empty when ok. */
    public function errorCode(): string
    {
        $error = $this->envelope->error ?? null;

        return $error instanceof \stdClass && is_string($error->code ?? null) ? $error->code : '';
    }

    /** The envelope as plain values (stdClass objects and lists), for surfaces that encode it themselves. */
    public function envelope(): \stdClass
    {
        return clone $this->envelope;
    }

    public function toJson(bool $pretty = false): string
    {
        return Normalizer::toJson($this->envelope, $pretty);
    }

    private static function error(OutcomeKind $kind, int $status, string $code, mixed $details, ?StringListMap $fieldErrors, EffectList $effects): self
    {
        $error = new \stdClass();
        $error->code = $code;
        $error->details = $details;
        $envelope = new \stdClass();
        $envelope->ok = false;
        $envelope->status = $status;
        $envelope->error = $error;
        if ($fieldErrors !== null) {
            $envelope->errors = Normalizer::normalize($fieldErrors);
        }
        $envelope->effects = Normalizer::normalize($effects);

        return new self($kind, $status, $envelope);
    }
}
