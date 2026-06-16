<?php

namespace App\Http\Requests;

use App\Enums\Channel;
use App\Enums\Priority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BroadcastNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'channel' => ['required', Rule::enum(Channel::class)],
            'priority' => ['sometimes', Rule::enum(Priority::class)],
            'message' => ['required', 'string', 'max:5000'],
            'recipient_ids' => ['required', 'array', 'min:1', 'max:10000'],
            // Duplicates are collapsed by the dispatcher, so they are allowed here.
            'recipient_ids.*' => ['required', 'string', 'max:255'],
        ];
    }

    public function channel(): Channel
    {
        return Channel::from($this->validated('channel'));
    }

    public function priority(): Priority
    {
        return Priority::from($this->validated('priority', Priority::Marketing->value));
    }

    /**
     * @return array<int, string>
     */
    public function recipientIds(): array
    {
        return $this->validated('recipient_ids');
    }

    public function idempotencyKey(): ?string
    {
        $key = $this->header('Idempotency-Key');

        return is_string($key) && $key !== '' ? $key : null;
    }
}
