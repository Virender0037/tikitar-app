<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $plainPassword = 'admin123';
        $encodedPassword = base64_encode($plainPassword);

        User::updateOrCreate(
            ['email' => 'admin@admin.com'],
            [
                'name' => 'Admin',
                'password' => Hash::make($plainPassword),
                'password_plain' => $encodedPassword,
                'employee_id' => 'EMP001',
                'first_name' => 'Admin',
                'last_name' => 'User',
                'designation' => 'System Administrator',
                'mobile' => '1234567890',
                'role' => 'admin',
                'web_access' => 'yes',
                'web_meeting_form' => 'yes',
                'location_interval' => '60min',
                'meeting_target' => 0,
                'calling_target' => 0,
                'target_completion' => 0,
            ]
        );
    }
} 