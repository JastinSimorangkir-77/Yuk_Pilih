<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['username' => 'superadmin'],
            [
                'name' => 'Super Administrator',
                'password' => Hash::make('superadmin123'),
                'password_encrypted' => Crypt::encryptString('superadmin123'),
                'role' => 'super_admin',
                'division_id' => null,
                'is_default_password' => false,
            ]
        );
    }
}
