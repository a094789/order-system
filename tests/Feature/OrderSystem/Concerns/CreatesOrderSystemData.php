<?php

namespace Tests\Feature\OrderSystem\Concerns;

use App\Models\DailySchedule;
use App\Models\MenuItem;
use App\Models\Restaurant;
use App\Models\User;

trait CreatesOrderSystemData
{
    protected function admin(array $attributes = []): User
    {
        return User::factory()->create(array_merge(['role' => 'admin', 'balance' => 0], $attributes));
    }

    protected function member(array $attributes = []): User
    {
        return User::factory()->create(array_merge(['role' => 'user', 'balance' => 1000], $attributes));
    }

    /**
     * 建立一間餐廳、兩項菜單（100 元、60 元），以及今天 00:00–23:59 開放的排程。
     *
     * @return array{0: DailySchedule, 1: MenuItem, 2: MenuItem}
     */
    protected function openSchedule(array $scheduleAttributes = []): array
    {
        $restaurant = Restaurant::create(['name' => '測試餐廳', 'is_active' => true]);

        $rice = MenuItem::create(['restaurant_id' => $restaurant->id, 'name' => '雞腿飯', 'price' => 100, 'is_active' => true]);
        $soup = MenuItem::create(['restaurant_id' => $restaurant->id, 'name' => '味噌湯', 'price' => 60, 'is_active' => true]);

        $schedule = DailySchedule::create(array_merge([
            'restaurant_id' => $restaurant->id,
            'date' => today()->format('Y-m-d'),
            'order_start' => '00:00:00',
            'order_deadline' => '23:59:00',
        ], $scheduleAttributes));

        return [$schedule, $rice, $soup];
    }
}
