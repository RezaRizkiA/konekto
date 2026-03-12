<?php

namespace App\Actions\Auth;

use App\Models\Expert;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class RegisterExpert
{
    /**
     * Create or update expert registration.
     *
     * @param  array<string, mixed>  $data
     * @param  User|null  $user  Existing user for step 2
     */
    public function execute(array $data, ?User $user = null): User
    {
        return DB::transaction(function () use ($data, $user) {
            if (!$user) {
                $user = User::create([
                    'name' => $data['name'],
                    'username' => $this->generateUsername($data['email']),
                    'email' => $data['email'],
                    'phone' => $data['phone'] ?? null,
                    'password' => Hash::make($data['password']),
                    'timezone' => 'Asia/Jakarta',
                    'status' => 'active',
                    'onboarding_completed' => false,
                ]);

                $user->assignRole('expert');

                // Create expert profile dengan data step 1 (atau null untuk step 2)
                Expert::create([
                    'user_id' => $user->id,
                    'slug' => Str::slug($data['name']) . '-' . Str::random(6),

                    'current_position' => $data['current_position'] ?? null,
                    'linkedin_url' => $data['linkedin_url'] ?? null,
                    'portfolio_url' => $data['portfolio_url'] ?? null,
                    'bio' => $data['bio'] ?? null,
                    'years_of_experience' => $data['years_of_experience'] ?? null,
                    'cv_file' => null,

                    'availability_status' => 'offline',
                    'rating' => 0,
                    'total_appointments' => 0,
                    'total_reviews' => 0,
                    'status' => 'pending',
                    'is_verified' => false,
                ]);

                event(new Registered($user));
            } else {
                // Update user jika ada data baru
                $user->update([
                    'onboarding_completed' => true,
                ]);

                // Update expert profile
                $expert = Expert::where('user_id', $user->id)->firstOrFail();

                $cvPath = $expert->cv_path;  // Keep existing if no new file

                if (isset($data['cv_file']) && $data['cv_file'] instanceof UploadedFile) {
                    // Delete old CV file if exists
                    if ($cvPath && Storage::disk('public')->exists($cvPath)) {
                        Storage::disk('public')->delete($cvPath);
                    }

                    // Store new CV file
                    $cvPath = $this->storeCvFile($data['cv_file'], $user->id);
                }


                $expert->update([
                    'current_position' => $data['current_position'] ?? $expert->current_position,
                    'linkedin_url' => $data['linkedin_url'] ?? $expert->linkedin_url,
                    'portfolio_url' => $data['portfolio_url'] ?? $expert->portfolio_url,
                    'bio' => $data['bio'] ?? $expert->bio,
                    'detailed_experience' => $data['detailed_experience'] ?? $expert->detailed_experience,
                    'years_of_experience' => $data['years_of_experience'] ?? $expert->years_of_experience,
                    'cv_file' => $cvPath,
                ]);

                // Update skills (sync untuk replace old skills)
                if (isset($data['skill_ids'])) {
                    $expert->skills()->sync($data['skill_ids']);
                }
            }

            return $user;
        });
    }

    /**
     * Store CV file to local storage.
     *
     * @param  \Illuminate\Http\UploadedFile  $file
     * @param  int  $userId
     * @return string  Path to stored file
     */
    private function storeCvFile(UploadedFile $file, int $userId): string
    {
        // Generate unique filename
        $filename = 'cv_' . $userId . '_' . time() . '_' . Str::random(10) . '.pdf';

        // Store in public disk (storage/app/public/experts/cv)
        $path = $file->storeAs(
            'experts/cv',  // Directory
            $filename,     // Filename
            ['disk' => 'public']  // Disk
        );

        return $path;
    }

    /**
     * Generate unique username from email.
     */
    private function generateUsername(string $email): string
    {
        $base = Str::before($email, '@');
        $base = preg_replace('/[^a-zA-Z0-9_]/', '', $base);
        $base = strtolower($base);

        $username = $base;
        $counter = 1;

        while (User::where('username', $username)->exists()) {
            $username = $base . $counter;
            $counter++;
        }

        return $username;
    }
}
