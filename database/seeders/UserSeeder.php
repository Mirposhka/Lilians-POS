<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'Administrator',
                'email' => 'admin@pos.com',
                'password' => bcrypt('admin123'),
                'photo' => '/img/user.png',
                'role' => 1,
            ],
            [
                'name' => 'Cashier',
                'email' => 'cashier@pos.com',
                'password' => bcrypt('cashier123'),
                'photo' => '/img/user.png',
                'role' => 2,
            ],
        ];

        foreach ($users as $user) {
            User::query()->updateOrCreate(
                ['email' => $user['email']],
                $user
            );
        }
    }
}
