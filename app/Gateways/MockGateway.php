<?php

namespace App\Gateways;

use Illuminate\Support\Str;

/**
 * Base stub gateway. Simulates real provider behaviour driven by configurable
 * probabilities (config/notifications.php): transient outages (retryable),
 * permanent rejections, and asynchronous delivery confirmation.
 *
 * Probabilities are forced to 0/1 in the test environment, so behaviour is fully
 * deterministic under test.
 */
abstract class MockGateway implements NotificationGateway
{
    public function send(string $recipient, string $message): GatewayResult
    {
        if (! $this->isValidRecipient($recipient)) {
            return GatewayResult::rejected('invalid recipient address');
        }

        if ($this->chance($this->rate('transient_failure_rate'))) {
            throw new TransientGatewayException(
                sprintf('%s gateway temporarily unavailable', $this->channel()->value)
            );
        }

        if ($this->chance($this->rate('permanent_failure_rate'))) {
            return GatewayResult::rejected('provider rejected the message');
        }

        return GatewayResult::accepted($this->idPrefix().'_'.Str::uuid()->toString());
    }

    public function confirmDelivery(string $providerMessageId): GatewayResult
    {
        return $this->chance($this->rate('delivery_success_rate'))
            ? GatewayResult::accepted($providerMessageId)
            : GatewayResult::rejected('undeliverable (recipient unreachable)');
    }

    abstract protected function isValidRecipient(string $recipient): bool;

    abstract protected function idPrefix(): string;

    protected function rate(string $key): float
    {
        return (float) config("notifications.gateway.{$key}", 0);
    }

    /**
     * Returns true with probability $rate. Deterministic at the 0/1 extremes,
     * which the test environment relies on.
     */
    protected function chance(float $rate): bool
    {
        if ($rate >= 1) {
            return true;
        }

        if ($rate <= 0) {
            return false;
        }

        return random_int(1, 1_000_000) <= (int) round($rate * 1_000_000);
    }
}
