<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Appointment;
use App\Support\AppointmentRealtimePayload;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class AppointmentReminderTriggered implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Appointment $appointment,
        public readonly string $milestone,
    ) {}

    public function broadcastOn(): array
    {
        $channels = [
            new PrivateChannel("appointments.{$this->appointment->id}"),
            new PrivateChannel("user.{$this->appointment->user_id}"),
        ];

        if ($this->appointment->expert?->user_id !== null) {
            $channels[] = new PrivateChannel("user.{$this->appointment->expert->user_id}");
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'appointment.reminder.triggered';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'milestone' => $this->milestone,
            'appointment' => AppointmentRealtimePayload::appointment($this->appointment),
        ];
    }
}
