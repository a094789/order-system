<?php

namespace Tests\Feature\OrderSystem;

use App\Models\Order;
use App\Support\OrderLineBuilder;
use App\Support\OrderWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\OrderSystem\Concerns\CreatesOrderSystemData;
use Tests\TestCase;

/** 每個人在同一張訂單只能有一筆未取消的點餐 */
class OneOrderPerScheduleTest extends TestCase
{
    use CreatesOrderSystemData, RefreshDatabase;

    public function test_menu_page_edits_the_existing_order(): void
    {
        [$schedule, $rice, $soup] = $this->openSchedule();
        $user = $this->member();
        $this->actingAs($user)->get(route('menu.show', $schedule))->assertSee('確認訂餐')->assertDontSee('取消整筆訂單');

        $this->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$rice->id => 2]), 'note' => '少飯']);
        $order = Order::sole();

        $this->get(route('menu.show', $schedule))->assertOk()
            ->assertSee('確認修改')->assertSee('取消整筆訂單')->assertSee('少飯')->assertDontSee('確認訂餐')
            ->assertSee(route('orders.update', $order), false)
            ->assertViewHas('formConfig', fn ($c) => count($c['lines']) === 1 && $c['lines'][0]['qty'] === 2);

        // 別人不受影響
        $this->actingAs($this->member())->get(route('menu.show', $schedule))->assertSee('確認訂餐')->assertDontSee('少飯');
    }

    public function test_second_order_is_refused_without_charging_until_the_first_is_cancelled(): void
    {
        [$schedule, $rice, $soup] = $this->openSchedule();
        $user = $this->member();
        $post = fn ($id) => $this->actingAs($user)->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$id => 1])]);
        $post($rice->id);

        $post($soup->id)->assertRedirect(route('menu.show', $schedule))->assertSessionHasErrors('message');
        $this->assertSame('100.00', (string) Order::sole()->total_amount);
        $this->assertSame('900.00', (string) $user->fresh()->balance);

        // 同時送出：通過前面的檢查後，寫入時仍會擋下
        $this->assertNull(OrderWriter::create($schedule, $user, OrderLineBuilder::build($schedule, $this->lines([$soup->id => 1])), null));
        $this->assertSame(1, Order::count());

        $this->delete(route('orders.cancel', Order::sole()));
        $post($soup->id)->assertRedirect(route('orders.index'))->assertSessionHasNoErrors();
        $this->assertSame('940.00', (string) $user->fresh()->balance);
    }

    public function test_proxy_order_updates_the_members_own_order(): void
    {
        [$schedule, $rice, $soup] = $this->openSchedule();
        [$user, $admin] = [$this->member(), $this->admin()];
        $this->actingAs($user)->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$rice->id => 1])]);
        $order = Order::sole();
        $proxy = fn (array $data) => $this->actingAs($admin)->post(route('admin.users.proxy-order.store', $user), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$soup->id => 1])] + $data);

        $this->actingAs($admin)->get(route('admin.users.proxy-order', $user))->assertSee('已點')->assertSee('雞腿飯');
        $this->get(route('admin.users.proxy-order.show', [$user, $schedule]))->assertOk()->assertSee('已經點過這間')->assertSee('確認修改');

        // 表單打開後對方才點的：不能蓋掉
        $proxy([])->assertRedirect(route('admin.users.proxy-order.show', [$user, $schedule]))->assertSessionHasErrors('message');
        $this->assertSame('100.00', (string) $order->fresh()->total_amount);
        $proxy(['order_id' => $order->id, 'note' => str_repeat('一', 21)])->assertSessionHasErrors('note');

        $proxy(['order_id' => $order->id])->assertSessionHasNoErrors();
        $this->assertSame('60.00', (string) Order::sole()->total_amount);
        $this->assertNull(Order::sole()->proxy_admin_id); // 本人仍可修改
        $this->assertSame('940.00', (string) $user->fresh()->balance);
    }

    public function test_member_sees_but_cannot_change_a_proxy_order(): void
    {
        [$schedule, $rice, $soup] = $this->openSchedule();
        $user = $this->member();
        $this->actingAs($this->admin())->post(route('admin.users.proxy-order.store', $user), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$rice->id => 1])]);

        $this->actingAs($user)->get(route('menu.show', $schedule))->assertOk()
            ->assertSee('這筆由管理員代訂')->assertDontSee('確認訂餐')->assertDontSee('確認修改');
        $this->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$soup->id => 1])])->assertSessionHasErrors('message');
        $this->assertSame(1, Order::count());
    }

    public function test_closed_menu_shows_own_order_read_only(): void
    {
        [$schedule, $rice] = $this->openSchedule();
        $this->actingAs($this->member())->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$rice->id => 1])]);
        $schedule->update(['order_deadline' => '00:00:01']);

        $this->travelTo(today()->setTime(12, 0));
        $this->get(route('menu.show', $schedule))->assertOk()->assertSee('你的訂單')->assertDontSee('確認修改');
    }

    public function test_migration_merges_duplicates_without_touching_the_wallet(): void
    {
        [$schedule, $rice, $soup] = $this->openSchedule();
        [$user, $other] = [$this->member(['balance' => 300]), $this->member()];
        $make = function ($u, $item, $total, $extra = []) use ($schedule) {
            $order = new Order;
            $order->forceFill(['user_id' => $u->id, 'daily_schedule_id' => $schedule->id, 'total_amount' => $total, 'status' => 'confirmed', ...$extra])->save();
            $order->items()->create(['menu_item_id' => $item->id, 'item_name' => $item->name, 'quantity' => 1, 'unit_price' => $total]);

            return $order;
        };
        $cancelled = $make($user, $rice, 100, ['status' => 'cancelled']);
        $first = $make($user, $rice, 100);
        $theirs = $make($other, $rice, 100);
        $make($user, $soup, 60, ['note' => '不要香菜', 'paid_amount' => 60]);

        (require database_path('migrations/2026_12_24_000001_merge_duplicate_orders.php'))->up();

        $this->assertSame([$cancelled->id, $first->id, $theirs->id], Order::orderBy('id')->pluck('id')->all());
        $first->refresh();
        $this->assertSame(['160.00', '60.00', '不要香菜'], [(string) $first->total_amount, (string) $first->paid_amount, $first->note]);
        $this->assertSame(['雞腿飯', '味噌湯'], $first->items()->orderBy('id')->pluck('item_name')->all());
        $this->assertNull($theirs->fresh()->paid_amount);
        $this->assertSame('300.00', (string) $user->fresh()->balance);
        $this->assertDatabaseCount('wallet_transactions', 0);
    }
}
