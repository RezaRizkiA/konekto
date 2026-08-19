<?php

declare(strict_types=1);

namespace App\Actions\Profile;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

final readonly class UpdateAvatarAction
{
    /**
     * Store new avatar image and update user profile.
     */
    public function handle(User $user, UploadedFile $file): string
    {
        $disk = config('filesystems.default') === 's3' ? 's3' : 'public';

        if ($user->avatar) {
            Storage::disk($disk)->delete(ltrim($user->avatar, '/'));
        }

        $path = $file->store('avatars', $disk);
        $user->update(['avatar' => $path]);

        return (string) $path;
    }
}
