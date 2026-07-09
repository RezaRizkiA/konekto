<?php

declare(strict_types=1);

namespace App\Http\Controllers\User;

use App\Actions\Profile\UpdateAvatarAction;
use App\Actions\Profile\UpdateBasicProfileInfoAction;
use App\Actions\Profile\UpdatePasswordAction;
use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\User\UpdateUserProfileRequest;
use App\Models\User;
use App\Services\Payments\MidtransSnapApi;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

final class ProfileController extends Controller
{
    /**
     * Display the user's profile edit form.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('User/Profile/Edit', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => session('status'),
            'user' => [
                'id' => $user?->id,
                'name' => $user?->name,
                'email' => $user?->email,
                'phone' => $user?->phone,
                'avatar_url' => $user?->avatar ? "/storage/{$user->avatar}" : null,
            ],
        ]);
    }

    /**
     * Display the user's security/password settings form.
     */
    public function security(Request $request): Response
    {
        return Inertia::render('User/Profile/Security');
    }

    /**
     * Update the user's full profile information (single atomic update).
     */
    public function update(
        UpdateUserProfileRequest $request,
        UpdateBasicProfileInfoAction $basicAction,
        UpdateAvatarAction $avatarAction
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();

        // Update basic profile info
        $basicAction->handle($user, $request->safe()->only([
            'name', 'email', 'phone',
        ]));

        // Update avatar if provided
        if ($request->hasFile('avatar')) {
            /** @var UploadedFile $avatarFile */
            $avatarFile = $request->file('avatar');
            $avatarAction->handle($user, $avatarFile);
        }

        return Redirect::back()->with('success', 'Profil berhasil diperbarui.');
    }

    /**
     * Update the user's password.
     */
    public function updatePassword(
        UpdatePasswordRequest $request,
        UpdatePasswordAction $action
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();
        $action->handle($user, $request->validated('password'));

        return Redirect::back()->with('success', 'Kata sandi berhasil diperbarui.');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        /** @var User $user */
        $user = $request->user();

        // 1. Gather pending transactions to cancel via Midtrans API after DB transaction succeeds
        $pendingTransactions = [];

        DB::transaction(function () use ($user, &$pendingTransactions): void {
            // Find active or pending appointments
            $activeAppointments = $user->appointments()
                ->whereNotIn('status', [
                    AppointmentStatus::Completed,
                    AppointmentStatus::Cancelled,
                    AppointmentStatus::Rejected,
                    AppointmentStatus::Expired
                ])
                ->lockForUpdate()
                ->get();

            foreach ($activeAppointments as $appointment) {
                // Cancel pending transactions in database
                $transactions = $appointment->transactions()
                    ->where('payment_status', PaymentStatus::Pending)
                    ->lockForUpdate()
                    ->get();

                foreach ($transactions as $transaction) {
                    $metadata = $transaction->metadata ?? [];
                    $metadata['cancelled_by_user_id'] = $user->id;
                    $metadata['cancelled_at'] = now()->toDateTimeString();
                    $metadata['cancellation_reason'] = 'Akun klien dihapus.';

                    $transaction->update([
                        'payment_status' => PaymentStatus::Cancelled,
                        'metadata' => $metadata,
                    ]);

                    $pendingTransactions[] = $transaction;
                }

                $appointment->update([
                    'status' => AppointmentStatus::Cancelled,
                    'cancelled_by_user_id' => $user->id,
                    'cancellation_reason' => 'Akun klien dihapus.',
                    'cancelled_at' => now(),
                ]);
            }

            // 2. Clear profile picture avatar file if exists
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
                $user->avatar = null;
            }

            // 3. Mark status as Inactive and delete the user (SoftDelete)
            $user->status = \App\Enums\UserStatus::Inactive;
            $user->save();
            $user->delete();
        });

        // 4. Cancel Midtrans transactions outside DB transaction block
        if (!empty($pendingTransactions)) {
            /** @var MidtransSnapApi $midtrans */
            $midtrans = app(MidtransSnapApi::class);
            foreach ($pendingTransactions as $transaction) {
                try {
                    $midtrans->cancelTransaction($transaction);
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::warning('Midtrans Cancel API failed during user account deletion cancellation', [
                        'transaction_id' => $transaction->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        // 5. Safely logout the user and invalidate session
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
