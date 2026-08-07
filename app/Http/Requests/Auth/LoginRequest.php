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
use Illuminate\Validation\Rules\Password;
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
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', Password::defaults()],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Get custom error messages for validation.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'The email field is required.',
            'email.email' => 'The email must be a valid email address.',
            'email.max' => 'The email must not be greater than 255 characters.',
            'password.required' => 'The password field is required.',
            // Custom authentication error messages
            'auth.user_not_found' => 'The email address is not registered in the system.',
            'auth.wrong_password' => 'The password you entered is incorrect.',
            'auth.account_blocked' => 'Akun Anda sedang dalam peninjauan atau tidak aktif.',
            'auth.throttle' => 'Terlalu banyak percobaan login. Silakan coba lagi dalam :seconds detik.',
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
                'email' => $this->messages()['auth.user_not_found'],
            ]);
        }

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'password' => $this->messages()['auth.wrong_password'],
            ]);
        }

        $user = Auth::user();

        if ($user instanceof User && $this->shouldBlockForLifecycleStatus($user)) {
            Auth::guard('web')->logout();
            $this->session()->invalidate();
            $this->session()->regenerateToken();
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => $this->messages()['auth.account_blocked'],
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
            'throttle' => str_replace(':seconds', (string)$seconds, $this->messages()['auth.throttle']),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')) . '|' . $this->ip());
    }
}
