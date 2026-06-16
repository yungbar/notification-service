<?php

namespace App\Gateways;

use App\Enums\Channel;

interface NotificationGateway
{
    public function channel(): Channel;

    /**
     * Hand a message to the provider.
     *
     * @throws TransientGatewayException when the provider is temporarily down (retryable)
     */
    public function send(string $recipient, string $message): GatewayResult;

    /**
     * Simulate the asynchronous delivery receipt (DLR) a real provider sends back.
     * Accepted => delivered, rejected => undeliverable.
     */
    public function confirmDelivery(string $providerMessageId): GatewayResult;
}
