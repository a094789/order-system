<?php

namespace Tests\Feature\OrderSystem;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\OrderSystem\Concerns\CreatesOrderSystemData;
use Tests\TestCase;

class OrderingTest extends TestCase
{
    use CreatesOrderSystemData, RefreshDatabase;

    public function test_menu_pages_render(): void
    {
        [$schedule] = $this->openSchedule();
        $user = $this->member();

        $this->actingAs($user)->get(route('menu.index'))->assertOk()->assertSee('測試餐廳');
        $this->actingAs($user)->get(route('menu.show', $schedule))->assertOk()->assertSee('雞腿飯');
    }

    public function test_meal_date_is_labelled_apart_from_the_deadline(): void
    {
        $this->travelTo('2026-12-24 09:00');
        [$schedule, $rice] = $this->openSchedule(['date' => '2026-12-28', 'order_start_date' => '2026-12-24', 'order_deadline_date' => '2026-12-27', 'order_deadline' => '11:00:00']);
        $this->actingAs($this->member());

        $this->get(route('menu.index'))->assertSeeInOrder(['2026/12/28（一）用餐', '2026/12/27 11:00 截止']);
        $this->get(route('menu.show', $schedule))->assertSee('2026/12/28（一）用餐');
        $this->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$rice->id => 1])]);
        $this->get(route('orders.index'))->assertSee('2026/12/28（一）用餐');
    }

    public function test_order_deducts_wallet_and_snapshots_prices(): void
    {
        [$schedule, $rice, $soup] = $this->openSchedule();
        $user = $this->member(['balance' => 1000]);

        $this->actingAs($user)->post(route('orders.store'), [
            'schedule_id' => $schedule->id,
            'lines' => $this->lines([$rice->id => 2, $soup->id => 1]),
            'note' => '不要香菜',
        ])->assertRedirect(route('orders.index'));

        $order = Order::with('items')->sole();
        $this->assertSame('260.00', (string) $order->total_amount);
        $this->assertNull($order->proxy_admin_id);
        $this->assertCount(2, $order->items);
        $this->assertSame('740.00', (string) $user->fresh()->balance);
        $this->assertDatabaseHas('wallet_transactions', ['user_id' => $user->id, 'amount' => -260, 'type' => 'deduction']);

        // 菜單改價不影響已成立的訂單
        $rice->update(['price' => 150]);
        $this->assertSame('100.00', (string) $order->items->firstWhere('menu_item_id', $rice->id)->unit_price);
    }

    public function test_order_is_rejected_when_balance_is_insufficient(): void
    {
        [$schedule, $rice] = $this->openSchedule();
        $user = $this->member(['balance' => 50]);

        $this->actingAs($user)->post(route('orders.store'), [
            'schedule_id' => $schedule->id,
            'lines' => $this->lines([$rice->id => 1]),
        ])->assertSessionHasErrors('message');

        $this->assertSame(0, Order::count());
        $this->assertSame('50.00', (string) $user->fresh()->balance);
    }

    public function test_order_is_rejected_after_deadline(): void
    {
        [$schedule, $rice] = $this->openSchedule([
            'order_start' => '00:00:00',
            'order_deadline' => '00:00:01',
        ]);
        $this->travelTo(today()->setTime(12, 0));
        $user = $this->member();

        $this->actingAs($user)->post(route('orders.store'), [
            'schedule_id' => $schedule->id,
            'lines' => $this->lines([$rice->id => 1]),
        ])->assertSessionHasErrors('message');

        $this->assertSame(0, Order::count());
    }

    public function test_order_requires_at_least_one_item(): void
    {
        [$schedule, $rice] = $this->openSchedule();

        $this->actingAs($this->member())->post(route('orders.store'), [
            'schedule_id' => $schedule->id,
            'lines' => $this->lines([$rice->id => 0]),
        ])->assertSessionHasErrors('message');

        $this->assertSame(0, Order::count());
    }

    public function test_editing_order_charges_or_refunds_the_difference(): void
    {
        [$schedule, $rice, $soup] = $this->openSchedule();
        $user = $this->member(['balance' => 1000]);

        $this->actingAs($user)->post(route('orders.store'), [
            'schedule_id' => $schedule->id,
            'lines' => $this->lines([$rice->id => 1]),
        ]);
        $order = Order::sole();

        $this->actingAs($user)->get(route('orders.edit', $order))->assertOk();

        $this->actingAs($user)->patch(route('orders.update', $order), [
            'lines' => $this->lines([$rice->id => 1, $soup->id => 1]),
        ])->assertRedirect(route('orders.index'));
        $this->assertSame('840.00', (string) $user->fresh()->balance);

        $this->actingAs($user)->patch(route('orders.update', $order), [
            'lines' => $this->lines([$soup->id => 1]),
        ]);
        $this->assertSame('940.00', (string) $user->fresh()->balance);
        $this->assertSame('60.00', (string) $order->fresh()->total_amount);
        $this->assertDatabaseCount('wallet_transactions', 3);
    }

    public function test_user_cannot_edit_someone_elses_order(): void
    {
        [$schedule, $rice] = $this->openSchedule();
        $owner = $this->member();
        $this->actingAs($owner)->post(route('orders.store'), [
            'schedule_id' => $schedule->id,
            'lines' => $this->lines([$rice->id => 1]),
        ]);

        $this->actingAs($this->member())->get(route('orders.edit', Order::sole()))->assertForbidden();
    }

    public function test_user_cannot_edit_a_proxy_order(): void
    {
        [$schedule, $rice] = $this->openSchedule();
        $user = $this->member();
        $this->actingAs($this->admin())->post(route('admin.users.proxy-order.store', $user), [
            'schedule_id' => $schedule->id,
            'lines' => $this->lines([$rice->id => 1]),
        ]);

        $this->actingAs($user)
            ->from(route('orders.index'))
            ->patch(route('orders.update', Order::sole()), ['lines' => $this->lines([$rice->id => 3])])
            ->assertSessionHasErrors('message');

        $this->assertSame('100.00', (string) Order::sole()->total_amount);
    }

    public function test_order_and_wallet_history_pages_render(): void
    {
        [$schedule, $rice] = $this->openSchedule();
        $user = $this->member();
        $this->actingAs($user)->post(route('orders.store'), [
            'schedule_id' => $schedule->id,
            'lines' => $this->lines([$rice->id => 1]),
        ]);

        $this->actingAs($user)->get(route('orders.index'))->assertOk()->assertSee('雞腿飯');
        $this->actingAs($user)->get(route('wallet.index'))->assertOk()->assertSee('訂餐扣款');
    }
}
