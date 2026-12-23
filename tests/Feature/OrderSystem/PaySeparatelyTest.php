<?php

namespace Tests\Feature\OrderSystem;

use App\Models\DailySchedule;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\OrderSystem\Concerns\CreatesOrderSystemData;
use Tests\TestCase;

/** 排程設為「另外支付」：訂單照常記錄，但任何動作都不動錢包 */
class PaySeparatelyTest extends TestCase
{
    use CreatesOrderSystemData, RefreshDatabase;

    private function assertWalletUntouched($user, string $balance): void
    {
        $this->assertSame($balance, (string) $user->fresh()->balance);
        $this->assertSame(0, WalletTransaction::count());
    }

    public function test_admin_can_create_schedule_with_or_without_the_option(): void
    {
        $restaurant = Restaurant::create(['name' => '測試餐廳', 'is_active' => true]);
        $data = ['restaurant_id' => $restaurant->id, 'date' => today()->format('Y-m-d'), 'order_start' => '00:00', 'order_deadline' => '23:59'];
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.schedules.store'), $data)->assertSessionHasNoErrors();
        $this->assertFalse(DailySchedule::latest('id')->first()->pay_separately);

        $this->actingAs($admin)->post(route('admin.schedules.store'), $data + ['pay_separately' => '1'])->assertSessionHasNoErrors();
        $schedule = DailySchedule::latest('id')->first();
        $this->assertTrue($schedule->pay_separately);

        // 建立後不能更改
        $this->actingAs($admin)->patch(route('admin.schedules.update', $schedule), ['order_start' => '00:00', 'order_deadline' => '23:58', 'pay_separately' => '0']);
        $this->assertTrue($schedule->fresh()->pay_separately);
    }

    public function test_closed_day_confirmation_keeps_the_option(): void
    {
        $restaurant = Restaurant::create(['name' => '公休店', 'is_active' => true, 'closed_days' => [0, 1, 2, 3, 4, 5, 6]]);

        $this->actingAs($this->admin())->from(route('admin.schedules.index'))->followingRedirects()
            ->post(route('admin.schedules.store'), ['restaurant_id' => $restaurant->id, 'date' => today()->format('Y-m-d'), 'order_start' => '00:00', 'order_deadline' => '23:59', 'pay_separately' => '1'])
            ->assertSee('店家公休提醒')
            ->assertSee('name="pay_separately"      value="1"', false);
    }

    public function test_order_edit_and_cancel_never_touch_the_wallet(): void
    {
        [$schedule, $rice, $soup] = $this->openSchedule(['pay_separately' => true]);
        $user = $this->member(['balance' => 0]);

        $this->actingAs($user)->get(route('menu.show', $schedule))->assertOk()->assertSee('另外支付')->assertDontSee('錢包餘額');
        $this->actingAs($user)->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$rice->id => 1])])
            ->assertSessionHasNoErrors();
        $order = Order::sole();
        $this->assertSame('100.00', (string) $order->total_amount);

        $this->actingAs($user)->patch(route('orders.update', $order), ['lines' => $this->lines([$rice->id => 2, $soup->id => 1])])
            ->assertSessionHasNoErrors();
        $this->assertSame('260.00', (string) $order->fresh()->total_amount);

        $this->actingAs($user)->delete(route('orders.cancel', $order))->assertSessionHas('success', '訂單已取消。');
        $this->assertTrue($order->fresh()->isCancelled());
        $this->assertWalletUntouched($user, '0.00');
        $this->actingAs($user)->get(route('orders.index'))->assertSee('另外支付')->assertDontSee('已退款');
    }

    public function test_proxy_order_and_admin_cancel_never_touch_the_wallet(): void
    {
        [$schedule, $rice] = $this->openSchedule(['pay_separately' => true]);
        $user = $this->member(['balance' => 50]);
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.users.proxy-order.store', $user), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$rice->id => 1])])
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)->get(route('admin.schedules.show', $schedule))->assertOk()->assertSee('打開「已收款」')->assertDontSee('取消並退款');

        $this->actingAs($admin)->delete(route('admin.orders.cancel', Order::sole()));
        $this->assertTrue(Order::sole()->isCancelled());
        $this->assertWalletUntouched($user, '50.00');
    }

    public function test_deleting_schedule_cancels_orders_without_refund(): void
    {
        [$schedule, $rice] = $this->openSchedule(['pay_separately' => true]);
        $user = $this->member(['balance' => 50]);
        $this->actingAs($user)->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$rice->id => 1])]);

        $this->actingAs($this->admin())->delete(route('admin.schedules.destroy', $schedule))
            ->assertSessionHas('success', '訂單已刪除，所有人的點餐都已取消。');
        $this->assertTrue(Order::sole()->isCancelled());
        $this->assertWalletUntouched($user, '50.00');
        $this->actingAs($user)->get(route('orders.index'))->assertOk()->assertSee('整筆訂單取消')->assertDontSee('已退款');
    }
}
