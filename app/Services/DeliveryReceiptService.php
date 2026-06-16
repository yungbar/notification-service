<?php

namespace App\Services;

use App\Enums\NotificationStatus;
use App\Models\Notification;
use Illuminate\Support\Facades\DB;

class DeliveryReceiptService
{
    /**
     * Apply a provider delivery receipt (DLR). Looks the notification up by its
     * provider message id and transitions it to delivered/rejected.
     *
     * The row is locked and the lifecycle guard makes this idempotent: a
     * duplicate or out-of-order receipt is a no-op and returns false.
     */
    public function apply(string $providerMessageId, NotificationStatus $status, ?string $detail = null): bool
    {
        if (! in_array($status, [NotificationStatus::Delivered, NotificationStatus::Rejected], true)) {
            return false;
        }

        return DB::transaction(function () use ($providerMessageId, $status, $detail) {
            $notification = Notification::query()
                ->where('provider_message_id', $providerMessageId)
                ->lockForUpdate()
                ->first();

            if ($notification === null) {
                return false;
            }

            $detail ??= "provider delivery receipt: {$status->value}";

            return $notification->transitionTo(
                $status,
                $detail,
                $status === NotificationStatus::Rejected ? ['last_error' => $detail] : [],
            );
        });
    }
}
