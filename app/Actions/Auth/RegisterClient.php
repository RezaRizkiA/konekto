<?php

namespace App\Actions\Auth;

use App\Enums\ClientStatus;
use App\Enums\EmployeeStatus;
use App\Enums\UserStatus;
use App\Models\Client;
use App\Models\ClientBalance;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RegisterClient
{
    /**
     * Create a new user with client (company) and employee record.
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
                'phone' => null,
                'password' => Hash::make($data['password']),
                'timezone' => 'Asia/Jakarta',
                'status' => UserStatus::Active,
            ]);

            // Assign client_owner role
            $user->assignRole('client_owner');

            // Create client (company)
            $client = Client::create([
                'user_id' => $user->id,
                'name' => $data['company_name'],
                'slug' => Str::slug($data['company_name']).'-'.Str::random(6),
                'type' => $data['company_type'],
                'website' => $data['company_website'] ?? null,
                'about' => $data['company_about'] ?? null,
                'status' => ClientStatus::Active,
                'require_internal_approval' => false,
                'activated_at' => now(),
            ]);

            // Create client balance
            ClientBalance::create([
                'client_id' => $client->id,
                'balance' => 0,
                'total_topped_up' => 0,
                'total_spent' => 0,
                'currency' => 'IDR',
            ]);

            // Create employee record for owner
            Employee::create([
                'user_id' => $user->id,
                'client_id' => $client->id,
                'position' => 'Owner',
                'is_owner' => true,
                'status' => EmployeeStatus::Active,
                'can_manage_company' => true,
                'can_make_appointment' => true,
                'can_invite_employees' => true,
                'can_approve_appointments' => true,
                'can_view_team_appointments' => true,
                'joined_at' => now(),
            ]);

            // Attach skills (optional)
            if (! empty($data['skill_ids'])) {
                $client->skills()->attach($data['skill_ids']);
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
            $username = $base.$counter;
            $counter++;
        }

        return $username;
    }
}
