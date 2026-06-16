<?php

namespace App\Jobs;

use App\Enums\NotificationStatus;
use App\Gateways\GatewayManager;
use App\Models\Notification;
use App\Services\DeliveryReceiptService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Simulates the asynchronous delivery receipt (DLR) a real SMS/Email provider
 * sends back after it has tried to deliver a message. It funnels the outcome
 * through the same DeliveryReceiptService the public webhook uses.
 */
class SimulateProviderCallback implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly string $notificationId)
    {
    }

    public function handle(GatewayManager $gateways, DeliveryReceiptService $receipts): void
    {
        $notification = Notification::find($this->notificationId);

        if ($notification === null
            || $notification->status !== NotificationStatus::Sent
            || $notification->provider_message_id === null) {
            return;
        }

        $outcome = $gateways->for($notification->channel)
            ->confirmDelivery($notification->provider_message_id);

        $receipts->apply(
            $notification->provider_message_id,
            $outcome->accepted ? NotificationStatus::Delivered : NotificationStatus::Rejected,
            $outcome->accepted ? 'delivered' : (string) $outcome->reason,
        );
    }
}
