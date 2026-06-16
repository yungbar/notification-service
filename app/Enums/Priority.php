<?php

namespace App\Enums;

enum Priority: string
{
    /** Codes, urgent route changes — must overtake bulk traffic. */
    case Transactional = 'transactional';

    /** Bulk / marketing broadcasts. */
    case Marketing = 'marketing';

    /**
     * The RabbitMQ queue this priority class is published to.
     */
    public function queue(): string
    {
        return (string) config("notifications.queues.{$this->value}", $this->value);
    }

    public function isTransactional(): bool
    {
        return $this === self::Transactional;
    }
}
