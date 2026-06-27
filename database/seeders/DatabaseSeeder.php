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
            ExpertSeeder::class,
            ChatbotHelpSeeder::class,
        ]);

        // Create Super Admin
        $superAdmin = User::create([
            'name' => 'Konekto Admin',
            'username' => 'konektoadmin',
            'email' => 'admin@konekto.id',
            'email_verified_at' => now(),
            'password' => bcrypt('password'),
            'phone' => '081234567890',
            'timezone' => 'Asia/Jakarta',
            'status' => 'active',
        ]);
        $superAdmin->assignRole('admin');

        $operationsAdmin = User::create([
            'name' => 'Operations Admin',
            'username' => 'operationsadmin',
            'email' => 'operationsadmin@konekto.id',
            'email_verified_at' => now(),
            'password' => bcrypt('password'),
            'phone' => '081234567890',
            'timezone' => 'Asia/Jakarta',
            'status' => 'active',
        ]);

        $operationsAdmin->assignRole('operations_admin');

        $user = User::create([
            'name' => 'Konekto User',
            'username' => 'konektouser',
            'email' => 'user@konekto.id',
            'email_verified_at' => now(),
            'password' => bcrypt('password'),
            'phone' => '081234567890',
            'timezone' => 'Asia/Jakarta',
            'status' => 'active',
        ]);
        $user->assignRole('user');
    }
}
