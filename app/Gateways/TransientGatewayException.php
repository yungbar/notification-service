<?php

namespace App\Gateways;

use RuntimeException;

/**
 * Thrown when the provider is temporarily unavailable. The worker treats this as
 * retryable and re-queues the job with back-off; it is NOT a permanent rejection.
 */
class TransientGatewayException extends RuntimeException
{
}
