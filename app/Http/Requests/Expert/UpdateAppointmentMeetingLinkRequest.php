<?php

declare(strict_types=1);

namespace App\Http\Requests\Expert;

use App\Enums\MeetingPlatform;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateAppointmentMeetingLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('expert') === true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'meeting_link' => ['required', 'url', 'max:2048'],
            'meeting_platform' => ['nullable', Rule::enum(MeetingPlatform::class)],
        ];
    }
}
