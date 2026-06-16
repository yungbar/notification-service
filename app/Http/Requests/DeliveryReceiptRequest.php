<?php

namespace App\Http\Requests;

use App\Enums\NotificationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeliveryReceiptRequest extends FormRequest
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
            'provider_message_id' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in([
                NotificationStatus::Delivered->value,
                NotificationStatus::Rejected->value,
            ])],
            'detail' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }

    public function status(): NotificationStatus
    {
        return NotificationStatus::from($this->validated('status'));
    }
}
