<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // user1・user2は一般ユーザー、user3は管理者
        $users = [
            ['name' => '山田 太郎', 'email' => 'user1@example.com', 'admin_status' => false],
            ['name' => '佐藤 花子', 'email' => 'user2@example.com', 'admin_status' => false],
            ['name' => '鈴木 一郎', 'email' => 'user3@example.com', 'admin_status' => true],
        ];

        foreach ($users as $user) {
            // admin_statusは$fillableに書いていないため、create()ではなくforceCreate()で強制保存する
            User::forceCreate([
                ...$user,
                'email_verified_at' => now(),
                'password' => 'password',
            ]);
        }
    }
}
