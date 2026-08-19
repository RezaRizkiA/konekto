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
            PlatformFeeSeeder::class,
        ]);

        // Create Super Admin
        $superAdmin = User::updateOrCreate(
            ['email' => 'superadmin@narapatih.id'],
            [
                'name' => 'Superadmin Narapatih',
                'username' => 'superadmin',
                'email_verified_at' => now(),
                'password' => bcrypt('secretPass1!'),
                'phone' => '081234567890',
                'timezone' => 'Asia/Jakarta',
                'status' => 'active',
            ]
        );
        $superAdmin->assignRole('admin');

        $operationsAdmin = User::updateOrCreate(
            ['email' => 'support@narapatih.id'],
            [
                'name' => 'Narapatih Support',
                'username' => 'narapatih_support',
                'email_verified_at' => now(),
                'password' => bcrypt('secretPass1!'),
                'phone' => '081234567890',
                'timezone' => 'Asia/Jakarta',
                'status' => 'active',
            ]
        );

        $operationsAdmin->assignRole('operations_admin');

        $user = User::create([
            'name' => 'Klien Narapatih',
            'username' => 'klien_narapatih',
            'email' => 'klien@narapatih.id',
            'email_verified_at' => now(),
            'password' => bcrypt('secretPass1!'),
            'phone' => '081234567890',
            'timezone' => 'Asia/Jakarta',
            'status' => 'active',
        ]);
        $user->assignRole('user');
    
        // $expert = User::create([
        //     'name' => 'Konsultan Narapatih',
        //     'username' => 'konsultan_narapatih',
        //     'email' => 'konsultan@narapatih.id',
        //     'email_verified_at' => now(),
        //     'password' => bcrypt('password'),
        //     'phone' => '081234567890',
        //     'timezone' => 'Asia/Jakarta',
        //     'status' => 'active',
        // ]);
        // $expert->assignRole('expert');

        // \App\Models\Expert::create([
        //     'user_id' => $expert->id,
        //     'slug' => \Illuminate\Support\Str::slug($expert->name) . '-' . \Illuminate\Support\Str::random(6),
        // ]);
    
}
}