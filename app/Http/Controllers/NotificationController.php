<?php

namespace App\Http\Controllers;

use App\Http\Requests\BroadcastNotificationRequest;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use App\Services\NotificationDispatcher;
use Illuminate\Http\JsonResponse;

class NotificationController extends Controller
{
    /**
     * Launch a mass SMS/Email broadcast.
     *
     * Send an `Idempotency-Key` header to make the request safely retryable: a
     * replay returns the original batch (HTTP 200) instead of dispatching again.
     */
    public function store(BroadcastNotificationRequest $request, NotificationDispatcher $dispatcher): JsonResponse
    {
        $result = $dispatcher->dispatch(
            channel: $request->channel(),
            priority: $request->priority(),
            message: $request->validated('message'),
            recipientIds: $request->recipientIds(),
            idempotencyKey: $request->idempotencyKey(),
        );

        $batch = $result->batch;

        return response()->json([
            'batch_id' => $batch->id,
            'channel' => $batch->channel->value,
            'priority' => $batch->priority->value,
            'accepted' => $batch->total_recipients,
            'replayed' => $result->replayed,
            'status_url' => route('batches.show', $batch),
        ], $result->replayed ? 200 : 202);
    }

    public function show(Notification $notification): NotificationResource
    {
        return new NotificationResource($notification->load('events'));
    }
}
