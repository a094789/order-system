<?php

namespace Tests\Feature\OrderSystem;

use App\Models\Order;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\OrderSystem\Concerns\CreatesOrderSystemData;
use Tests\TestCase;

class WalletAndCancelTest extends TestCase
{
    use CreatesOrderSystemData, RefreshDatabase;

    /**
     * 模擬「另一個請求已經先扣過款」：登入用戶物件裡的餘額是舊的，
     * 扣款必須以資料庫裡最新的餘額為準。
     */
    public function test_order_uses_latest_balance_not_stale_user_instance(): void
    {
        $user = $this->member(['balance' => 100]);
        [$schedule, $rice] = $this->openSchedule();

        $this->actingAs($user);
        User::whereKey($user->id)->update(['balance' => 50]); // 另一筆請求剛扣了 50

        $this->post(route('orders.store'), [
            'schedule_id' => $schedule->id,
            'lines' => $this->lines([$rice->id => 1]),
        ])->assertSessionHasErrors(['message' => '錢包餘額不足，請聯絡管理員儲值。']);

        $this->assertSame(0, Order::count());
        $this->assertSame('50.00', (string) $user->fresh()->balance);
    }

    public function test_two_orders_each_deduct_from_latest_balance(): void
    {
        $user = $this->member(['balance' => 300]);
        $this->actingAs($user);

        foreach ([1, 2] as $_) {
            [$schedule, $rice] = $this->openSchedule();
            $this->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$rice->id => 1])]);
        }

        $this->assertSame(2, Order::count());
        $this->assertSame('100.00', (string) $user->fresh()->balance);
    }

    public function test_admin_top_up_adds_to_latest_balance(): void
    {
        $admin = $this->admin();
        $user = $this->member(['balance' => 100]);
        User::whereKey($user->id)->update(['balance' => 40]);

        $this->actingAs($admin)->post(route('admin.wallet.store'), ['user_id' => $user->id, 'amount' => 60])->assertRedirect();

        $this->assertSame('100.00', (string) $user->fresh()->balance);
    }

    public function test_user_can_cancel_own_order_before_deadline_and_gets_refund(): void
    {
        $user = $this->member();
        [$schedule, $rice] = $this->openSchedule();
        $this->actingAs($user)->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$rice->id => 2])]);
        $order = Order::sole();

        $this->actingAs($user)->delete(route('orders.cancel', $order))->assertRedirect(route('orders.index'));

        $this->assertTrue($order->fresh()->isCancelled());
        $this->assertSame('1000.00', (string) $user->fresh()->balance);
        $this->assertSame('200.00', (string) WalletTransaction::where('type', 'refund')->sole()->amount);

        // 重複取消不會重複退款
        $this->actingAs($user)->delete(route('orders.cancel', $order));
        $this->assertSame('1000.00', (string) $user->fresh()->balance);

        // 已取消的訂單不能再修改
        $this->actingAs($user)->get(route('orders.edit', $order))->assertRedirect(route('orders.index'));
        $this->actingAs($user)->get(route('orders.index'))->assertOk()->assertSee('已取消・已退款');
    }

    public function test_user_cannot_cancel_after_deadline_or_others_or_proxy_orders(): void
    {
        $user = $this->member();
        $other = $this->member();
        [$schedule, $rice] = $this->openSchedule();
        $this->actingAs($user)->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$rice->id => 1])]);
        $order = Order::sole();

        $this->actingAs($other)->delete(route('orders.cancel', $order))->assertForbidden();

        $order->update(['proxy_admin_id' => $this->admin()->id]);
        $this->actingAs($user)->delete(route('orders.cancel', $order))->assertSessionHasErrors('message');
        $order->update(['proxy_admin_id' => null]);

        $schedule->update(['order_deadline' => '00:00:01', 'order_start' => '00:00:00']);
        $this->actingAs($user)->delete(route('orders.cancel', $order))->assertSessionHasErrors('message');

        $this->assertFalse($order->fresh()->isCancelled());
        $this->assertSame('900.00', (string) $user->fresh()->balance);
    }

    public function test_admin_can_cancel_any_order_and_it_leaves_schedule_totals(): void
    {
        $admin = $this->admin();
        $user = $this->member();
        [$schedule, $rice, $soup] = $this->openSchedule();
        $this->actingAs($user)->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$rice->id => 1])]);
        $this->actingAs($this->member())->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$soup->id => 1])]);
        [$first, $second] = Order::orderBy('id')->get();

        $schedule->update(['order_deadline' => '00:00:01', 'order_start' => '00:00:00']); // 已截止也可以取消

        $this->actingAs($admin)->delete(route('admin.orders.cancel', $first))
            ->assertRedirect(route('admin.schedules.show', $schedule));

        $this->assertTrue($first->fresh()->isCancelled());
        $this->assertSame('1000.00', (string) $user->fresh()->balance);

        $this->actingAs($admin)->get(route('admin.schedules.show', $schedule))
            ->assertOk()->assertSee('$60')->assertDontSee('雞腿飯');
        $this->assertSame(1, $schedule->orders()->count());
        $this->assertSame($second->id, $schedule->orders()->sole()->id);
    }
}
