<?php

namespace Tests\Feature\OrderSystem;

use App\Models\Order;
use App\Support\OrderStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Feature\OrderSystem\Concerns\CreatesOrderSystemData;
use Tests\TestCase;

class StatsTest extends TestCase
{
    use CreatesOrderSystemData, RefreshDatabase;

    private function placeOrders(): array
    {
        $alice = $this->member(['name' => 'Alice']);
        $bob = $this->member(['name' => 'Bob']);
        [$schedule, $rice, $soup] = $this->openSchedule();
        $tea = $this->drink($schedule);

        $this->actingAs($alice)->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => [
            ['menu_item_id' => $rice->id, 'quantity' => 2],
            ['menu_item_id' => $tea->id, 'quantity' => 2, 'sugar' => '半糖', 'ice' => '少冰'],
        ]]);
        $this->actingAs($bob)->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => [
            ['menu_item_id' => $soup->id, 'quantity' => 1],
            ['menu_item_id' => $tea->id, 'quantity' => 1, 'sugar' => '無糖', 'ice' => '去冰'],
        ]]);
        // 已取消的訂單不算
        $this->actingAs($carol = $this->member(['name' => 'Carol']))->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$rice->id => 5])]);
        Order::latest('id')->first()->cancelAndRefund($carol->id);

        return [$schedule, $alice, $bob];
    }

    public function test_stats_exclude_cancelled_orders_and_aggregate(): void
    {
        $this->placeOrders();
        $stats = new OrderStats(today()->startOfMonth(), today()->endOfMonth()->startOfDay());
        $orders = $stats->orders();

        $summary = $stats->summary($orders);
        $this->assertSame(2, $summary['now']['orders']);
        $this->assertSame(350.0, $summary['now']['revenue']); // 260 + 90
        $this->assertSame(2, $summary['now']['users']);
        $this->assertSame(1, $summary['cancelled']);

        $this->assertSame('紅茶', $stats->topItems($orders)->first()['name']);
        $this->assertSame(3, $stats->topItems($orders)->firstWhere('name', '紅茶')['quantity']);

        $drinks = $stats->drinkPreferences($orders);
        $this->assertSame(3, $drinks['cups']);
        $this->assertSame('半糖', $drinks['sugar']->first()['label']);

    }

    public function test_admin_can_view_stats_page_with_filters(): void
    {
        [$schedule] = $this->placeOrders();
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.stats.index'))
            ->assertOk()->assertSee('數據統計')->assertSee('$350')->assertSee('半糖')->assertSee('不含已取消的訂單（另有 1 筆）')
            ->assertSeeInOrder(['餐廳排行', '熱門品項', '飲料偏好'])->assertDontSee('錢包餘額合計')
            ->assertDontSee('每日趨勢')->assertDontSee('下單星期')->assertDontSee('下單時段')->assertDontSee('消費排行')->assertDontSee('沒有訂餐');

        // 期間只留「新增至今」（預設）和「今年」；今年才和去年同期比較
        $this->actingAs($admin)->get(route('admin.stats.index'))
            ->assertSee('餐廳新增至今')->assertDontSee('本月')->assertDontSee('去年同期');
        $this->actingAs($admin)->get(route('admin.stats.index', ['preset' => 'this_year']))->assertOk()->assertSee('$350')->assertSee('去年同期');
        $this->actingAs($admin)->get(route('admin.stats.index', ['preset' => 'last_month']))->assertOk()->assertSee('$350'); // 舊網址當成預設

        // 自訂範圍：前後顛倒會自動對調，沒有比較
        $day = today()->toDateString();
        $this->actingAs($admin)->get(route('admin.stats.index', ['preset' => 'custom', 'from' => today()->addDays(3)->toDateString(), 'to' => $day]))
            ->assertOk()->assertSee('$350')->assertSee(today()->format('Y/n/j').' – '.today()->addDays(3)->format('Y/n/j'))->assertDontSee('去年同期');
        $this->actingAs($admin)->get(route('admin.stats.index', ['preset' => 'custom', 'from' => '2020-01-01', 'to' => '2020-12-31']))->assertOk()->assertDontSee('$350');
        $this->actingAs($admin)->get(route('admin.stats.index', ['preset' => 'custom', 'from' => 'abc']))->assertSessionHasErrors('from');
        $csv = $this->actingAs($admin)->get(route('admin.stats.export', ['preset' => 'custom', 'from' => '2020-01-01', 'to' => '2020-12-31']))->streamedContent();
        $this->assertSame(1, substr_count($csv, "\n"));

        $this->actingAs($admin)->get(route('admin.stats.index', ['restaurant_id' => $schedule->restaurant_id + 999]))
            ->assertOk()->assertDontSee('$350');
    }

    public function test_csv_export_contains_order_lines(): void
    {
        $this->placeOrders();

        $response = $this->actingAs($this->admin())->get(route('admin.stats.export'));
        $response->assertOk();
        $csv = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF用餐日,餐廳", $csv);
        $this->assertStringContainsString('紅茶,半糖,少冰', $csv);
        $this->assertSame(5, substr_count($csv, "\n")); // 標題 + 4 行明細（取消的不匯出）
    }

    public function test_regular_users_cannot_see_stats(): void
    {
        $this->actingAs($this->member())->get(route('admin.stats.index'))->assertForbidden();
    }

    public function test_since_added_starts_from_the_selected_restaurant(): void
    {
        [$schedule] = $this->openSchedule();
        [$other] = $this->openSchedule();
        $schedule->restaurant->forceFill(['created_at' => '2024-03-05 09:00'])->save();
        $other->restaurant->forceFill(['created_at' => '2025-06-07 09:00'])->save();
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.stats.index'))->assertSee('2024/3/5 –');
        $this->actingAs($admin)->get(route('admin.stats.index', ['restaurant_id' => $other->restaurant_id]))->assertSee('2025/6/7 –');

        // 有更早的用餐日就從那天算
        $other->newQuery()->whereKey($other->id)->update(['date' => '2025-06-01']);
        $this->actingAs($admin)->get(route('admin.stats.index', ['restaurant_id' => $other->restaurant_id]))->assertSee('2025/6/1 –');
    }
}
