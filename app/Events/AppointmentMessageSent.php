<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\AppointmentMessage;
use App\Support\AppointmentRealtimePayload;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class AppointmentMessageSent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly AppointmentMessage $message,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("appointments.{$this->message->appointment_id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'appointment.message.sent';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'message' => AppointmentRealtimePayload::message($this->message, $this->message->user_id ?? 0),
        ];
    }
}
