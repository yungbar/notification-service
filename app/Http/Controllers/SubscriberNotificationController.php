<?php

namespace App\Http\Controllers;

use App\Enums\NotificationStatus;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class SubscriberNotificationController extends Controller
{
    /**
     * History and current status of every notification for one subscriber.
     */
    public function __invoke(Request $request, string $subscriber): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'status' => ['sometimes', Rule::enum(NotificationStatus::class)],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $notifications = Notification::query()
            ->where('subscriber_id', $subscriber)
            ->when(
                isset($validated['status']),
                fn ($query) => $query->where('status', $validated['status'])
            )
            ->with('events')
            ->latest()
            ->paginate($validated['per_page'] ?? 25)
            ->withQueryString();

        return NotificationResource::collection($notifications);
    }
}
