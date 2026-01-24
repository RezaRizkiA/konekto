<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seed roles and permissions first
        $this->call([
            RolePermissionSeeder::class,
            CategorySeeder::class,
        ]);

        // Create Super Admin
        $superAdmin = User::create([
            'name' => 'Super Admin',
            'username' => 'superadmin',
            'email' => 'admin@konekto.id',
            'email_verified_at' => now(),
            'password' => bcrypt('password'),
            'phone' => '081234567890',
            'timezone' => 'Asia/Jakarta',
            'status' => 'active',
        ]);
        $superAdmin->assignRole('admin');

        // Create test users (optional, for development)
        if (app()->environment('local')) {
            // Test Client Owner
            $clientOwner = User::factory()->create([
                'name' => 'Client Owner',
                'username' => 'clientowner',
                'email' => 'client@konekto.id',
            ]);
            $clientOwner->assignRole('client_owner');

            // Test Expert
            $expert = User::factory()->create([
                'name' => 'Test Expert',
                'username' => 'testexpert',
                'email' => 'expert@konekto.id',
            ]);
            $expert->assignRole('expert');
        }
    }
}
