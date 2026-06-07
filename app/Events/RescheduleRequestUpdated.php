<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\AppointmentRescheduleRequest;
use App\Support\AppointmentWorkflowPayload;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class RescheduleRequestUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly AppointmentRescheduleRequest $rescheduleRequest,
        public readonly string $reason = 'updated',
    ) {}

    public function broadcastOn(): array
    {
        $this->rescheduleRequest->loadMissing('appointment.expert');
        $appointment = $this->rescheduleRequest->appointment;

        $channels = [
            new PrivateChannel("appointments.{$appointment->id}"),
            new PrivateChannel("user.{$appointment->user_id}"),
        ];

        if ($appointment->expert?->user_id !== null) {
            $channels[] = new PrivateChannel("user.{$appointment->expert->user_id}");
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'reschedule-request.updated';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'reason' => $this->reason,
            'rescheduleRequest' => AppointmentWorkflowPayload::rescheduleRequest($this->rescheduleRequest),
        ];
    }
}
