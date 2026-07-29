<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => fn () => $this->resolveAuthUser($request),
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
                'status' => fn () => $request->session()->get('status'),
            ],
            'is_private' => $request->user() !== null || $request->is('user/*') || $request->is('expert/*') || $request->is('admin/*'),
            'showLoginModal' => fn () => (bool) $request->session()->get('show_login_modal', false),
            'asset_url' => config('filesystems.default') === 's3' ? rtrim(substr(Storage::disk('s3')->url('a'), 0, -1), '/') : '',
            'ziggy' => fn () => [
                ...(new Ziggy)->toArray(),
                'location' => $request->fullUrl(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveAuthUser(Request $request): ?array
    {
        $user = $request->user();

        if ($user === null) {
            return null;
        }

        $avatarUrl = $user?->avatar_url;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => $avatarUrl,
            'locale' => in_array($user->locale, ['id', 'en'], true) ? $user->locale : 'id',
            'email_verified_at' => $user->email_verified_at?->toISOString(),
            'roles' => $user->getRoleNames()->values()->toArray(),
            'permissions' => $user->getAllPermissions()->pluck('name')->values()->toArray(),
            'expert_slug' => $user->expert?->slug,
            'calendar_connected' => (bool) $user->calendar_connected,
        ];
    }
}
