<?php

namespace Tests\Feature\OrderSystem;

use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\OrderSystem\Concerns\CreatesOrderSystemData;
use Tests\TestCase;

/** 模擬測試找到的問題：停用／刪除餐廳、修改訂單沿用原價、下架提示、重複取消 */
class SimulationFindingsTest extends TestCase
{
    use CreatesOrderSystemData, RefreshDatabase;

    public function test_inactive_or_deleted_restaurant_cannot_take_orders(): void
    {
        foreach (['deactivate', 'delete'] as $how) {
            $user = $this->member();
            [$schedule, $rice] = $this->openSchedule();
            $how === 'delete' ? $schedule->restaurant->delete() : $schedule->restaurant->update(['is_active' => false]);

            $this->actingAs($user)->get(route('menu.index'))->assertOk()->assertDontSee(route('menu.show', $schedule));
            $this->actingAs($user)->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$rice->id => 1])])
                ->assertSessionHasErrors();
            $this->actingAs($user)->get(route('menu.show', $schedule))->assertOk()->assertSee('暫停供應');
            $this->assertSame('1000.00', (string) $user->fresh()->balance);
        }
        $this->assertSame(0, Order::count());
    }

    public function test_deactivating_restaurant_tells_admin_about_open_orders(): void
    {
        [$schedule, $rice] = $this->openSchedule();
        $this->actingAs($this->member())->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$rice->id => 1])]);

        $this->actingAs($this->admin())->put(route('admin.restaurants.update', $schedule->restaurant), ['name' => '測試餐廳'])
            ->assertSessionHas('success', fn ($m) => str_contains($m, '1 筆點餐保留中'));
    }

    public function test_restaurant_can_be_disabled_and_enabled_from_the_list(): void
    {
        [$schedule, $rice] = $this->openSchedule();
        $restaurant = $schedule->restaurant;
        $other = \App\Models\Restaurant::create(['name' => '後來新增的店', 'is_active' => true]);
        $this->actingAs($this->member())->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$rice->id => 1])]);

        $admin = $this->admin();
        // 停用前的確認訊息先告知未截止的訂單
        $counts = $this->actingAs($admin)->get(route('admin.restaurants.index'))->assertOk()->viewData('openOrders');
        $this->assertSame([$restaurant->id => ['schedules' => 1, 'orders' => 1]], $counts->all());

        $this->actingAs($admin)->patch(route('admin.restaurants.set-active', $other), ['is_active' => 0])
            ->assertSessionHas('success', fn ($m) => ! str_contains($m, '點餐保留中'));
        $this->assertFalse($other->fresh()->is_active);
        // 停用的排在最後，即使比較新
        $this->actingAs($admin)->get(route('admin.restaurants.index'))->assertSeeInOrder(['測試餐廳', '後來新增的店']);

        // 重複送出同一個動作不會變回來
        $this->actingAs($admin)->patch(route('admin.restaurants.set-active', $other), ['is_active' => 0]);
        $this->assertFalse($other->fresh()->is_active);
        $this->actingAs($admin)->patch(route('admin.restaurants.set-active', $other), ['is_active' => 1]);
        $this->assertTrue($other->fresh()->is_active);

        $this->actingAs($admin)->patch(route('admin.restaurants.set-active', $restaurant), ['is_active' => 0])
            ->assertSessionHas('success', fn ($m) => str_contains($m, '1 筆點餐保留中'));
        $this->assertSame(Order::STATUS_CONFIRMED, Order::sole()->status);

        $this->actingAs($this->member())->patch(route('admin.restaurants.set-active', $restaurant), ['is_active' => 1])->assertForbidden();
    }

    public function test_restaurant_delete_requires_disabling_first_and_can_be_restored(): void
    {
        [$schedule, $rice] = $this->openSchedule();
        $restaurant = $schedule->restaurant;
        $this->actingAs($this->member())->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$rice->id => 1])]);
        $admin = $this->admin();
        $delete = fn () => $this->actingAs($admin)->from(route('admin.restaurants.index'))->delete(route('admin.restaurants.destroy', $restaurant));

        // 啟用中：不能刪除，列表也沒有刪除按鈕
        $delete()->assertSessionHasErrors('message');
        $this->actingAs($admin)->get(route('admin.restaurants.index'))->assertDontSee('刪除 測試餐廳');

        // 停用但還有未截止的訂單：不能刪除
        $restaurant->update(['is_active' => false]);
        $delete()->assertSessionHasErrors('message');
        $this->assertNotSoftDeleted($restaurant);

        // 訂單處理完：可以刪除，並出現在已刪除列表
        $this->actingAs($admin)->delete(route('admin.orders.cancel', Order::sole()));
        $delete()->assertSessionHasNoErrors();
        $this->assertSoftDeleted($restaurant);
        $this->actingAs($admin)->get(route('admin.restaurants.index'))->assertDontSee('啟用 測試餐廳')->assertSee('已刪除的餐廳');
        $this->actingAs($admin)->get(route('admin.restaurants.index', ['status' => 'deleted']))->assertSee('測試餐廳')->assertSee('還原');

        // 還原後保持停用；一般用戶不能操作
        $this->actingAs($this->member())->patch(route('admin.restaurants.restore', $restaurant))->assertForbidden();
        $this->actingAs($admin)->patch(route('admin.restaurants.restore', $restaurant))->assertSessionHasNoErrors();
        $this->assertNotSoftDeleted($restaurant);
        $this->assertFalse($restaurant->fresh()->is_active);

        // 以前刪除時仍是啟用的餐廳，還原後也先停用
        $restaurant->fresh()->update(['is_active' => true]);
        $restaurant->fresh()->delete();
        $this->actingAs($admin)->patch(route('admin.restaurants.restore', $restaurant));
        $this->assertFalse($restaurant->fresh()->is_active);
    }

    public function test_editing_order_keeps_original_price_for_unchanged_lines(): void
    {
        $user = $this->member();
        [$schedule, $rice, $soup] = $this->openSchedule();
        $this->actingAs($user)->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$rice->id => 2])]);
        $order = Order::sole();

        $rice->update(['price' => 130]);
        $soup->update(['price' => 70]);

        // 只改備註：不多扣
        $this->actingAs($user)->patch(route('orders.update', $order), ['note' => '少飯', 'lines' => $this->lines([$rice->id => 2])])->assertRedirect();
        $this->assertSame('200.00', (string) $order->fresh()->total_amount);
        $this->assertSame('800.00', (string) $user->fresh()->balance);

        // 加一碗湯：雞腿飯維持 100，湯用目前價格 70
        $this->actingAs($user)->patch(route('orders.update', $order), ['lines' => $this->lines([$rice->id => 2, $soup->id => 1])]);
        $this->assertSame('270.00', (string) $order->fresh()->total_amount);
        $this->assertSame('730.00', (string) $user->fresh()->balance);
    }

    public function test_edit_page_warns_about_removed_items_and_toppings(): void
    {
        $user = $this->member();
        [$schedule, $rice, $soup] = $this->openSchedule();
        $tea = $this->drink($schedule, ['name' => '奶茶', 'price' => 50]);
        $pearl = MenuItem::create(['restaurant_id' => $schedule->restaurant_id, 'name' => '珍珠', 'price' => 10, 'type' => 'topping', 'is_active' => true]);
        $this->actingAs($user)->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => [
            ['menu_item_id' => $soup->id, 'quantity' => 1],
            ['menu_item_id' => $tea->id, 'quantity' => 1, 'sugar' => '半糖', 'ice' => '少冰', 'toppings' => [$pearl->id]],
        ]]);
        $order = Order::sole();

        $soup->delete();
        $pearl->update(['is_active' => false]);

        $this->actingAs($user)->get(route('orders.edit', $order))->assertOk()
            ->assertSee('菜單有變動')
            ->assertSee('「味噌湯」已下架，送出後會從訂單移除並退回 $60。')
            ->assertSee('加料「珍珠」已下架');
    }

    public function test_cancelling_twice_says_it_was_already_cancelled(): void
    {
        $user = $this->member();
        [$schedule, $rice] = $this->openSchedule();
        $this->actingAs($user)->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$rice->id => 1])]);
        $order = Order::sole();

        $this->actingAs($user)->delete(route('orders.cancel', $order))->assertSessionHas('success', '訂單已取消，款項已退回錢包。');
        $this->actingAs($user)->delete(route('orders.cancel', $order))->assertSessionHas('success', fn ($m) => str_contains($m, '先前已取消'));
        $this->assertSame('1000.00', (string) $user->fresh()->balance);
    }

    public function test_note_error_uses_chinese_field_name(): void
    {
        app()->setLocale('zh_TW');
        [$schedule, $rice] = $this->openSchedule();
        $this->actingAs($this->member())->post(route('orders.store'), ['schedule_id' => $schedule->id, 'note' => str_repeat('一', 21), 'lines' => $this->lines([$rice->id => 1])])
            ->assertSessionHasErrors(['note' => '備註 不可超過 20 個字元。']);
    }

    public function test_deleting_menu_item_of_deleted_restaurant_does_not_crash(): void
    {
        [$schedule, $rice] = $this->openSchedule();
        $schedule->restaurant->delete();

        $this->actingAs($this->admin())->delete(route('admin.menu.destroy', $rice))->assertRedirect(route('admin.restaurants.index'));
        $this->assertNull(MenuItem::find($rice->id));
    }
}
