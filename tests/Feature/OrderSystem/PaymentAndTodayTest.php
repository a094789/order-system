<?php

namespace Tests\Feature\OrderSystem;

use App\Models\DailySchedule;
use App\Models\Order;
use App\Models\Restaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\OrderSystem\Concerns\CreatesOrderSystemData;
use Tests\TestCase;

/** 另外支付的收款標記，以及後台首頁「今天的訂單」 */
class PaymentAndTodayTest extends TestCase
{
    use CreatesOrderSystemData, RefreshDatabase;

    public function test_admin_marks_separate_payment_and_edits_leave_a_difference(): void
    {
        [$schedule, $rice] = $this->openSchedule(['pay_separately' => true]);
        $user = $this->member(['name' => '王小明', 'balance' => 0]);
        $admin = $this->admin();
        $this->actingAs($user)->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$rice->id => 1])]);
        $order = Order::firstOrFail();
        $set = fn (int $paid) => $this->actingAs($admin)->patch(route('admin.orders.set-paid', $order), ['paid' => $paid])->assertRedirect(route('admin.schedules.show', $schedule));
        $page = fn () => $this->actingAs($admin)->get(route('admin.schedules.show', $schedule))->assertOk();

        $this->actingAs($user)->patch(route('admin.orders.set-paid', $order), ['paid' => 1])->assertForbidden();
        $page()->assertSeeInOrder(['已收', '$0', '未收', '$100']);
        $set(1);
        $this->assertTrue($order->fresh()->isSettled());
        $page()->assertSeeInOrder(['已收', '$100', '未收', '$0']);
        $this->actingAs($user)->get(route('orders.index'))->assertSee('另外支付・已收款');

        // 收款後改單：保留已收金額，顯示差額
        $this->actingAs($user)->patch(route('orders.update', $order), ['lines' => $this->lines([$rice->id => 3])]);
        $this->assertSame(['100.00', '200.00', false], [$order->fresh()->paid_amount, $order->fresh()->amountDue(), $order->fresh()->isSettled()]);
        $page()->assertSee('改單後要補收 $200');
        $set(1);
        $this->assertTrue($order->fresh()->isSettled());

        // 收款後取消：列在要退還現金，確認後消失
        $this->actingAs($user)->delete(route('orders.cancel', $order));
        $page()->assertSee('要退還現金')->assertSee('已收 $300');
        $set(0);
        $page()->assertDontSee('要退還現金');
        $this->assertSame('0.00', (string) $user->fresh()->balance);
    }

    public function test_wallet_orders_cannot_be_marked_paid(): void
    {
        [$schedule, $rice] = $this->openSchedule();
        $this->actingAs($this->member())->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$rice->id => 1])]);

        $admin = $this->admin();
        $this->actingAs($admin)->patch(route('admin.orders.set-paid', Order::firstOrFail()), ['paid' => 1])->assertNotFound();
        $this->actingAs($admin)->get(route('admin.schedules.show', $schedule))->assertDontSee('已收款');
    }

    public function test_dashboard_lists_todays_and_open_orders_only(): void
    {
        $this->travelTo(today()->setTime(12, 0));
        [$today, $rice] = $this->openSchedule();
        $this->actingAs($this->member())->post(route('orders.store'), ['schedule_id' => $today->id, 'lines' => $this->lines([$rice->id => 2])]);
        $make = fn (string $name, array $a) => DailySchedule::create($a + ['restaurant_id' => Restaurant::create(['name' => $name, 'is_active' => true])->id, 'order_start' => '08:00:00', 'order_deadline' => '10:00:00']);
        $make('今天已截止', ['date' => today()]);
        $make('明天用餐今天可訂', ['date' => today()->addDay(), 'order_start_date' => today()]);
        $make('明天才開放', ['date' => today()->addDay()]);
        $make('昨天的', ['date' => today()->subDay()]);

        $this->assertSame(['今天已截止', '測試餐廳', '明天用餐今天可訂'], DailySchedule::forToday()->map(fn ($s) => $s->restaurant->name)->all());
        $this->actingAs($this->admin())->get(route('admin.dashboard'))->assertOk()
            ->assertSeeInOrder(['今天的訂單', '今天已截止', '測試餐廳', '$200', '明天用餐今天可訂'])
            ->assertDontSee('明天才開放')->assertDontSee('昨天的')
            ->assertSee(route('admin.schedules.print', $today));
    }

    public function test_deadlines_show_the_full_date(): void
    {
        $this->travelTo('2026-12-23 09:00:00');
        [$schedule] = $this->openSchedule(['date' => '2026-12-28', 'order_start_date' => '2026-12-23', 'order_deadline_date' => '2026-12-25', 'order_deadline' => '11:00:00']);

        $this->actingAs($this->member())->get(route('menu.index'))->assertOk()->assertSee('訂餐中・2026/12/25 11:00 截止');
        $this->get(route('menu.show', $schedule))->assertOk()->assertSee("time: '2026/12/25 11:00'", false);

        $schedule->update(['order_start_date' => '2026-12-24']);
        $this->get(route('menu.index'))->assertSee('預告・2026/12/24 00:00 開放・2026/12/25 11:00 截止');
    }
}
