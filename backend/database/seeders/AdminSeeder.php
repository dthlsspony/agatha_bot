<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) env('ADMIN_EMAIL', 'admin@agatha.local');
        $password = (string) env('ADMIN_PASSWORD', 'change-me-admin');

        User::query()->updateOrCreate(
            ['email' => $email],
            ['name' => 'Матушка Агата — админ', 'password' => Hash::make($password)]
        );
    }
}
