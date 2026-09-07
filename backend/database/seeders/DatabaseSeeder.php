<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@automart.lk'],
            [
                'name' => 'System Operator',
                'password' => Hash::make('Admin@1234'),
                'role' => 'admin',
            ]
        );
    }
}
