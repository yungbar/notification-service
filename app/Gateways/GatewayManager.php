<?php

namespace App\Gateways;

use App\Enums\Channel;
use Illuminate\Contracts\Container\Container;

class GatewayManager
{
    public function __construct(private readonly Container $container)
    {
    }

    public function for(Channel $channel): NotificationGateway
    {
        return match ($channel) {
            Channel::Sms => $this->container->make(MockSmsGateway::class),
            Channel::Email => $this->container->make(MockEmailGateway::class),
        };
    }
}
