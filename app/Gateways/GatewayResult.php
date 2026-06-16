<?php

namespace App\Gateways;

/**
 * Definitive (non-transient) response from a provider — either the message was
 * accepted/delivered, or it was permanently rejected.
 */
final class GatewayResult
{
    private function __construct(
        public readonly bool $accepted,
        public readonly ?string $providerMessageId,
        public readonly ?string $reason,
    ) {
    }

    public static function accepted(string $providerMessageId): self
    {
        return new self(true, $providerMessageId, null);
    }

    public static function rejected(string $reason): self
    {
        return new self(false, null, $reason);
    }
}
