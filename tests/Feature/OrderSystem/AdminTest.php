<?php

namespace Tests\Feature\OrderSystem;

use App\Models\DailySchedule;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\OrderSystem\Concerns\CreatesOrderSystemData;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use CreatesOrderSystemData, RefreshDatabase;

    public function test_admin_pages_render(): void
    {
        [$schedule] = $this->openSchedule();
        $admin = $this->admin();
        $user = $this->member();

        $routes = [
            route('admin.dashboard'),
            route('admin.restaurants.index'),
            route('admin.restaurants.create'),
            route('admin.restaurants.menu.index', $schedule->restaurant_id),
            route('admin.schedules.index'),
            route('admin.schedules.show', $schedule),
            route('admin.users.index'),
            route('admin.users.edit', $user),
            route('admin.users.proxy-order', $user),
            route('admin.users.proxy-order.show', [$user, $schedule]),
            route('admin.wallet.index'),
            route('admin.activity-logs.index'),
        ];

        foreach ($routes as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_top_up_adds_to_balance(): void
    {
        $admin = $this->admin();
        $user = $this->member(['balance' => 100]);

        $this->actingAs($admin)->post(route('admin.wallet.store'), [
            'user_id' => $user->id,
            'amount' => 500,
            'note' => '現金儲值',
        ])->assertRedirect(route('admin.wallet.index'));

        $this->assertSame('600.00', (string) $user->fresh()->balance);
        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $user->id, 'amount' => 500, 'type' => 'topup', 'created_by' => $admin->id,
        ]);
    }

    public function test_negative_adjustment_cannot_make_balance_negative(): void
    {
        $user = $this->member(['balance' => 100]);

        $this->actingAs($this->admin())->post(route('admin.wallet.store'), [
            'user_id' => $user->id,
            'amount' => -150,
        ])->assertSessionHasErrors('amount');

        $this->assertSame('100.00', (string) $user->fresh()->balance);

        $this->actingAs($this->admin())->post(route('admin.wallet.store'), [
            'user_id' => $user->id,
            'amount' => -30,
            'note' => '漲價補差額',
        ]);

        $this->assertSame('70.00', (string) $user->fresh()->balance);
        $this->assertDatabaseHas('wallet_transactions', ['user_id' => $user->id, 'amount' => -30, 'type' => 'adjustment']);
    }

    public function test_proxy_order_charges_the_target_user_and_records_admin(): void
    {
        [$schedule, $rice] = $this->openSchedule();
        $admin = $this->admin(['balance' => 999]);
        $user = $this->member(['balance' => 300]);

        $this->actingAs($admin)->post(route('admin.users.proxy-order.store', $user), [
            'schedule_id' => $schedule->id,
            'lines' => $this->lines([$rice->id => 2]),
        ])->assertRedirect(route('admin.users.index'));

        $order = Order::sole();
        $this->assertSame($user->id, $order->user_id);
        $this->assertSame($admin->id, $order->proxy_admin_id);
        $this->assertSame('100.00', (string) $user->fresh()->balance);
        $this->assertSame('999.00', (string) $admin->fresh()->balance);
    }

    public function test_admin_can_order_for_themselves(): void
    {
        [$schedule, $rice] = $this->openSchedule();
        $admin = $this->admin(['balance' => 500]);

        $this->actingAs($admin)->post(route('orders.store'), [
            'schedule_id' => $schedule->id,
            'lines' => $this->lines([$rice->id => 1]),
        ]);

        $order = Order::sole();
        $this->assertSame($admin->id, $order->user_id);
        $this->assertNull($order->proxy_admin_id);
        $this->assertSame('400.00', (string) $admin->fresh()->balance);
    }

    public function test_admin_can_deactivate_a_user_but_not_themselves(): void
    {
        $admin = $this->admin();
        $user = $this->member();

        $this->actingAs($admin)->patch(route('admin.users.toggle-active', $user));
        $this->assertFalse($user->fresh()->is_active);

        $this->actingAs($admin)->patch(route('admin.users.toggle-active', $admin))->assertForbidden();
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_admin_password_reset_for_user_requires_strong_password(): void
    {
        $user = $this->member();

        $this->actingAs($this->admin())->patch(route('admin.users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'password' => 'weakpass',
            'password_confirmation' => 'weakpass',
        ])->assertSessionHasErrors('password');
    }

    public function test_ordering_never_outlives_the_meal_date(): void
    {
        $this->travelTo('2026-12-23 12:00');
        // 舊資料：用餐日 12/23，截止卻設在 12/26
        [$schedule, $rice] = $this->openSchedule(['order_deadline_date' => '2026-12-26', 'order_deadline' => '15:00:00']);
        $this->assertTrue($schedule->isOrderable());
        $this->assertSame('2026/12/23 23:59', $schedule->orderDeadlineDisplay());

        $this->travelTo('2026-12-24 09:00');
        $this->assertFalse($schedule->isOrderable());
        $user = $this->member();
        $this->actingAs($user)->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$rice->id => 1])])->assertSessionHasErrors('message');
        $this->get(route('menu.index'))->assertDontSee('測試餐廳');

        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.schedules.index', ['status' => 'active']))->assertDontSee($schedule->number);
        $this->get(route('admin.schedules.index', ['status' => 'passed']))->assertSee($schedule->number);

        $data = ['restaurant_id' => $schedule->restaurant_id, 'date' => '2026-12-28', 'order_start' => '09:30', 'order_start_date' => '2026-12-24', 'order_deadline' => '10:00'];
        $this->post(route('admin.schedules.store'), $data + ['order_deadline_date' => '2026-12-29'])->assertSessionHasErrors('order_deadline_date');
        $this->assertSame(1, DailySchedule::count());
        $this->post(route('admin.schedules.store'), $data + ['order_deadline_date' => '2026-12-28'])->assertSessionHasNoErrors();
        $new = DailySchedule::latest('id')->first();
        $this->patch(route('admin.schedules.update', $new), ['order_deadline_date' => '2026-12-29'] + $data)->assertSessionHasErrors('order_deadline_date');
        $this->patch(route('admin.schedules.update', $new), ['order_deadline_date' => '2026-12-27'] + $data)->assertSessionHasNoErrors();
    }

    public function test_deleting_schedule_refunds_all_orders(): void
    {
        [$schedule, $rice] = $this->openSchedule([
            'order_deadline' => '23:59:00',
        ]);
        $user = $this->member(['balance' => 500]);
        $this->actingAs($user)->post(route('orders.store'), [
            'schedule_id' => $schedule->id,
            'lines' => $this->lines([$rice->id => 2]),
        ]);
        $this->assertSame('300.00', (string) $user->fresh()->balance);

        $this->actingAs($this->admin())->delete(route('admin.schedules.destroy', $schedule))
            ->assertRedirect(route('admin.schedules.index'));

        $this->assertSame('500.00', (string) $user->fresh()->balance);
        // 訂單保留並標為已取消，排程軟刪除，使用者仍看得到這筆紀錄
        $this->assertSame(Order::STATUS_CANCELLED, Order::sole()->status);
        $this->assertSame(0, DailySchedule::count());
        $this->actingAs($user)->get(route('orders.index'))->assertOk()->assertSee('整筆訂單取消・已退款');
    }
}
