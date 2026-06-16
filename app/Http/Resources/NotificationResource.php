<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Notification
 */
class NotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'batch_id' => $this->batch_id,
            'subscriber_id' => $this->subscriber_id,
            'channel' => $this->channel->value,
            'priority' => $this->priority->value,
            'recipient' => $this->recipient,
            'message' => $this->message,
            'status' => $this->status->value,
            'attempts' => $this->attempts,
            'max_attempts' => $this->max_attempts,
            'provider_message_id' => $this->provider_message_id,
            'last_error' => $this->last_error,
            'created_at' => $this->created_at?->toIso8601String(),
            'sent_at' => $this->sent_at?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'failed_at' => $this->failed_at?->toIso8601String(),
            'history' => NotificationEventResource::collection($this->whenLoaded('events')),
        ];
    }
}
