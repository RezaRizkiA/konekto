<?php

namespace App\Actions\Auth;

use App\Models\Expert;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RegisterExpert
{
    /**
     * Create a new user with expert profile.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): User
    {
        return DB::transaction(function () use ($data) {
            // Create user
            $user = User::create([
                'name' => $data['name'],
                'username' => $this->generateUsername($data['email']),
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make($data['password']),
                'timezone' => 'Asia/Jakarta',
                'status' => 'active',
            ]);

            // Assign expert role
            $user->assignRole('expert');

            // Create expert profile (pending verification)
            $expert = Expert::create([
                'user_id' => $user->id,
                'slug' => Str::slug($data['name']) . '-' . Str::random(6),
                'bio' => $data['bio'],
                'hourly_rate' => $data['hourly_rate'],
                'years_of_experience' => $data['years_of_experience'],
                'education' => $data['education'] ?? null,
                'availability_status' => 'offline',
                'rating' => 0,
                'total_appointments' => 0,
                'total_reviews' => 0,
                'status' => 'pending', // Needs admin verification
                'is_verified' => false,
                'timezone' => 'Asia/Jakarta',
            ]);

            // Attach skills
            if (!empty($data['skill_ids'])) {
                $expert->skills()->attach($data['skill_ids']);
            }

            event(new Registered($user));

            return $user;
        });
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
