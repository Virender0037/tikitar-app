<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Department;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create default department
        Department::create([
            'name' => 'Sales',
            'description' => 'Sales Department'
        ]);

        $this->call([
            RoleSeeder::class,
            AdminSeeder::class,
        ]);

        User::factory()->create([
            'name' => 'Test User',
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'test@example.com',
            'department_id' => 1,
            'designation' => 'Sales Executive',
            'role' => 'sales',
        ]);
    }
}
