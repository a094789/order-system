<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ===== 帳號 =====
        User::create([
            'name'              => '管理員',
            'email'             => 'admin@example.com',
            'password'          => Hash::make('password'),
            'role'              => 'admin',
            'is_active'         => true,
            'balance'           => 0,
            'email_verified_at' => now(),
        ]);

        $users = [
            ['name' => '張小明', 'email' => 'ming@example.com',  'balance' => 1500],
            ['name' => '李小華', 'email' => 'hua@example.com',   'balance' => 800],
            ['name' => '王大同', 'email' => 'tong@example.com',  'balance' => 2000],
            ['name' => '陳美麗', 'email' => 'li@example.com',    'balance' => 500],
            ['name' => '林志遠', 'email' => 'yuan@example.com',  'balance' => 1200],
        ];
        foreach ($users as $u) {
            User::create([
                'name'              => $u['name'],
                'email'             => $u['email'],
                'password'          => Hash::make('password'),
                'role'              => 'user',
                'is_active'         => true,
                'balance'           => $u['balance'],
                'email_verified_at' => now(),
            ]);
        }

        // ===== 餐廳 1：阿香便當 =====
        $r1 = Restaurant::create([
            'name'        => '阿香便當',
            'description' => '道地台式便當，每日新鮮製作',
            'is_active'   => true,
        ]);
        foreach ([
            ['name' => '排骨便當',   'price' => 80,  'category' => '便當'],
            ['name' => '雞腿便當',   'price' => 90,  'category' => '便當'],
            ['name' => '控肉便當',   'price' => 75,  'category' => '便當'],
            ['name' => '素食便當',   'price' => 65,  'category' => '便當'],
            ['name' => '滷蛋',       'price' => 10,  'category' => '小菜'],
            ['name' => '燙青菜',     'price' => 15,  'category' => '小菜'],
        ] as $m) {
            $r1->menuItems()->create([...$m, 'is_active' => true]);
        }

        // ===== 餐廳 2：老王麵館 =====
        $r2 = Restaurant::create([
            'name'        => '老王麵館',
            'description' => '手工現拉麵條，湯頭濃郁香醇',
            'is_active'   => true,
        ]);
        foreach ([
            ['name' => '紅燒牛肉麵',   'price' => 120, 'category' => '麵食'],
            ['name' => '炸醬麵',        'price' => 85,  'category' => '麵食'],
            ['name' => '陽春麵',        'price' => 55,  'category' => '麵食'],
            ['name' => '水餃（10顆）',  'price' => 70,  'category' => '點心'],
            ['name' => '酸辣湯',        'price' => 40,  'category' => '湯品'],
            ['name' => '滷味拼盤',      'price' => 60,  'category' => '小菜'],
        ] as $m) {
            $r2->menuItems()->create([...$m, 'is_active' => true]);
        }

        // ===== 餐廳 3：好味自助餐 =====
        $r3 = Restaurant::create([
            'name'        => '好味自助餐',
            'description' => '每日多樣菜色，均衡健康',
            'is_active'   => true,
        ]);
        foreach ([
            ['name' => '白飯',     'price' => 10,  'category' => '主食'],
            ['name' => '控肉',     'price' => 40,  'category' => '葷食'],
            ['name' => '紅燒魚',   'price' => 45,  'category' => '葷食'],
            ['name' => '炒青菜',   'price' => 20,  'category' => '素食'],
            ['name' => '豆腐',     'price' => 20,  'category' => '素食'],
            ['name' => '蛋花湯',   'price' => 15,  'category' => '湯品'],
        ] as $m) {
            $r3->menuItems()->create([...$m, 'is_active' => true]);
        }
    }
}