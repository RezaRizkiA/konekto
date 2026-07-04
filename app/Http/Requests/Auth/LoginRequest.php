<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $email = (string) $this->input('email');

        if (! User::query()->where('email', $email)->exists()) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'password' => 'Password yang Anda masukkan salah.',
            ]);
        }

        $user = Auth::user();

        if ($user instanceof User && $this->shouldBlockForLifecycleStatus($user)) {
            Auth::guard('web')->logout();
            $this->session()->invalidate();
            $this->session()->regenerateToken();
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => $this->blockedStatusMessage($user),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    private function shouldBlockForLifecycleStatus(User $user): bool
    {
        if ($user->hasRole('admin') || $user->hasRole('operations_admin')) {
            return false;
        }

        return in_array($user->status, [
            UserStatus::Inactive,
            UserStatus::Suspended,
            UserStatus::Banned,
        ], true);
    }

    private function blockedStatusMessage(User $user): string
    {
        return match ($user->status) {
            UserStatus::Inactive => 'Akun Anda sedang tidak aktif. Hubungi support untuk bantuan.',
            UserStatus::Suspended => 'Akun Anda sedang ditangguhkan. Hubungi support untuk informasi lebih lanjut.',
            UserStatus::Banned => 'Akun Anda diblokir dan tidak dapat digunakan untuk login.',
            default => trans('auth.failed'),
        };
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
