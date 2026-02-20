<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // ADMIN
        $admin = User::firstOrCreate([
                'email' => 'admin@test.com'],
            ['name' => 'Admin User',
            'password' => Hash::make('password123'),
        ]);

        $admin->syncRoles('admin');

        // user/employee
        $user = User::firstOrCreate([
             'email' => 'user@test.com'],
            ['name' => 'Normal User',
            'password' => Hash::make('password123'),
        ]);

        $user->syncRoles('employee');
        // MANAGER
$manager = User::firstOrCreate([
        'email' => 'manager@test.com'],
    ['name' => 'Manager User',
    'password' => Hash::make('password123'),
    // kalau kau ada department_id:
    // 'department_id' => 1,
]);

$manager->syncRoles('manager');
    }
    
}