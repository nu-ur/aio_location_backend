<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->create([
            'name'  => 'Admin',
            'email' => 'admin@example.com',
            'role'  => 'admin',
        ]);

        User::factory()->create([
            'name'  => 'Test Owner',
            'email' => 'owner@example.com',
            'role'  => 'owner',
            'type_proprietaire' => 'hebergement',
        ]);

        User::factory()->create([
            'name'  => 'Test Traveller',
            'email' => 'traveller@example.com',
            'role'  => 'traveller',
        ]);
    }
}
