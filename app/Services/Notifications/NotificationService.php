<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Events\NotificationCreated;
use App\Models\Notification;
use App\Models\User;

final class NotificationService
{
    /**
     * @param  array<string, mixed>|null  $data
     */
    public function create(
        User|int $user,
        string $type,
        string $title,
        string $message,
        ?string $actionUrl = null,
        ?string $actionText = null,
        ?array $data = null,
        string $priority = 'normal',
        ?string $icon = null,
        ?object $notifiable = null,
    ): Notification {
        $notification = Notification::query()->create([
            'user_id' => $user instanceof User ? $user->id : $user,
            'type' => $type,
            'notifiable_type' => $notifiable ? $notifiable::class : null,
            'notifiable_id' => $notifiable?->id,
            'title' => $title,
            'message' => $message,
            'action_url' => $actionUrl,
            'action_text' => $actionText,
            'data' => $data,
            'icon' => $icon,
            'priority' => $priority,
        ]);

        broadcast(new NotificationCreated($notification));

        return $notification;
    }
}
