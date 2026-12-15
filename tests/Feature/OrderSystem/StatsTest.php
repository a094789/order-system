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
        $this->actingAs($bob)->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$rice->id => 5])]);
        Order::latest('id')->first()->cancelAndRefund($bob->id);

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

        $this->assertSame(350.0, $stats->daily($orders)->firstWhere(fn ($d) => $d['date']->isToday())['revenue']);
        $this->assertSame('Alice', $stats->users($orders)['top']->first()['name']);
        $this->assertSame(500.0, $stats->wallet()['refund']);
    }

    public function test_admin_can_view_stats_page_with_filters(): void
    {
        [$schedule] = $this->placeOrders();
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.stats.index'))
            ->assertOk()->assertSee('數據統計')->assertSee('NT$350')->assertSee('半糖')->assertSee('另有 1 筆已取消');

        foreach (['this_week', 'last_month', 'last_30', 'this_year'] as $preset) {
            $this->actingAs($admin)->get(route('admin.stats.index', ['preset' => $preset]))->assertOk();
        }

        $this->actingAs($admin)->get(route('admin.stats.index', [
            'preset' => 'custom', 'from' => today()->subYear()->toDateString(), 'to' => today()->subMonths(2)->toDateString(),
        ]))->assertOk()->assertSee('這段期間沒有資料');

        $this->actingAs($admin)->get(route('admin.stats.index', ['restaurant_id' => $schedule->restaurant_id + 999]))
            ->assertOk()->assertDontSee('NT$350');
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
}
