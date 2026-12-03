<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $users = [
            ['login' => 'admin',   'password' => 'toor',        'role' => 'admin'],
            ['login' => 'analyst', 'password' => 'an@lyst-2026', 'role' => 'analyst'],
        ];

        foreach ($users as $user) {
            DB::table('users')->updateOrInsert(
                ['login' => $user['login']],
                [
                    'password'   => Hash::make($user['password']), // в БД только хеш
                    'role'       => $user['role'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}