<?php

namespace Tests\Feature\OrderSystem;

use App\Models\DailySchedule;
use App\Models\Restaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\OrderSystem\Concerns\CreatesOrderSystemData;
use Tests\TestCase;

class PastSchedulesTest extends TestCase
{
    use CreatesOrderSystemData, RefreshDatabase;

    private function pastSchedule(string $name, int $daysAgo): DailySchedule
    {
        $restaurant = Restaurant::create(['name' => $name, 'is_active' => true]);

        return DailySchedule::create([
            'restaurant_id' => $restaurant->id,
            'date' => today()->subDays($daysAgo)->toDateString(),
            'order_start' => '08:00:00',
            'order_deadline' => '10:00:00',
        ]);
    }

    public function test_past_schedules_load_newest_first_seven_dates_at_a_time(): void
    {
        $user = $this->member();
        $this->openSchedule(); // 今天的排程不屬於「過去」
        foreach (range(1, 9) as $d) {
            $this->pastSchedule("過去餐廳{$d}", $d);
        }
        // 截止日設得比用餐日晚：用餐日過了就算過去
        $this->pastSchedule('延後截止', 2)->update(['order_deadline_date' => today()->addDay()->toDateString()]);

        // 主列表不會出現前幾天的排程
        $this->actingAs($user)->get(route('menu.index'))->assertOk()->assertSee('測試餐廳')->assertDontSee('過去餐廳1')->assertDontSee('延後截止');

        $first = $this->actingAs($user)->getJson(route('menu.past'))->assertOk();
        $html = $first->json('html');
        $this->assertTrue($first->json('hasMore'));
        $this->assertSame(today()->subDays(7)->toDateString(), $first->json('before'));
        $this->assertStringContainsString('過去餐廳1', $html);
        $this->assertStringContainsString('過去餐廳7', $html);
        $this->assertStringNotContainsString('過去餐廳8', $html);
        $this->assertStringNotContainsString('測試餐廳', $html);
        $this->assertStringContainsString('延後截止', $html);
        $this->assertLessThan(strpos($html, '過去餐廳2'), strpos($html, '過去餐廳1')); // 由新到舊
        $this->assertStringContainsString('已截止', $html);

        $second = $this->actingAs($user)->getJson(route('menu.past', ['before' => $first->json('before')]))->assertOk();
        $this->assertStringContainsString('過去餐廳9', $second->json('html'));
        $this->assertStringNotContainsString('過去餐廳7', $second->json('html'));
        $this->assertFalse($second->json('hasMore'));

        $this->actingAs($user)->getJson(route('menu.past', ['before' => 'not-a-date']))->assertUnprocessable();
    }

    public function test_past_schedule_menu_is_read_only(): void
    {
        $user = $this->member();
        [$today] = $this->openSchedule();
        $past = DailySchedule::create(['restaurant_id' => $today->restaurant_id, 'date' => today()->subDays(3)->toDateString(), 'order_start' => '08:00:00', 'order_deadline' => '10:00:00']);

        $this->actingAs($user)->get(route('menu.show', $past))
            ->assertOk()->assertSee('雞腿飯')->assertSee('訂餐已截止')->assertDontSee('確認訂餐');

        $this->actingAs($user)->post(route('orders.store'), ['schedule_id' => $past->id, 'lines' => $this->lines([$today->restaurant->menuItems()->first()->id => 1])])
            ->assertSessionHasErrors();
    }

    public function test_empty_upcoming_list_points_to_passed_filter(): void
    {
        $this->pastSchedule('過去餐廳', 1);

        $this->actingAs($this->member())->get(route('menu.index'))
            ->assertOk()->assertSee('目前沒有訂餐中或預告的餐廳')->assertSee('查看已截止的訂餐');
    }
}
