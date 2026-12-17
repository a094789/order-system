<?php

namespace Tests\Feature\OrderSystem;

use App\Models\MenuItem;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\OrderSystem\Concerns\CreatesOrderSystemData;
use Tests\TestCase;

class DrinkOptionsTest extends TestCase
{
    use CreatesOrderSystemData, RefreshDatabase;

    public function test_drink_lines_keep_sugar_and_ice_and_merge_identical_choices(): void
    {
        $user = $this->member();
        [$schedule, $rice] = $this->openSchedule();
        $tea = $this->drink($schedule);

        $this->actingAs($user)->post(route('orders.store'), [
            'schedule_id' => $schedule->id,
            'lines' => [
                ['menu_item_id' => $rice->id, 'quantity' => 1],
                ['menu_item_id' => $tea->id, 'quantity' => 1, 'sugar' => '半糖', 'ice' => '少冰'],
                ['menu_item_id' => $tea->id, 'quantity' => 2, 'sugar' => '無糖', 'ice' => '去冰'],
                ['menu_item_id' => $tea->id, 'quantity' => 1, 'sugar' => '半糖', 'ice' => '少冰'],
            ],
        ])->assertRedirect(route('orders.index'));

        $order = Order::with('items')->sole();
        $this->assertSame('220.00', (string) $order->total_amount);
        $this->assertSame('780.00', (string) $user->fresh()->balance);
        $this->assertCount(3, $order->items);

        $halfSugar = $order->items->first(fn ($i) => $i->sugar === '半糖');
        $this->assertSame(2, $halfSugar->quantity);
        $this->assertSame('紅茶（半糖／少冰）', $halfSugar->fullName());

        $food = $order->items->firstWhere('menu_item_id', $rice->id);
        $this->assertNull($food->sugar);
        $this->assertSame('雞腿飯', $food->fullName());
    }

    public function test_drink_without_sugar_or_ice_is_rejected(): void
    {
        $user = $this->member();
        [$schedule] = $this->openSchedule();
        $tea = $this->drink($schedule);

        $this->actingAs($user)->post(route('orders.store'), [
            'schedule_id' => $schedule->id,
            'lines' => [['menu_item_id' => $tea->id, 'quantity' => 1, 'sugar' => '半糖']],
        ])->assertSessionHasErrors(['message' => '請為「紅茶」選擇甜度與冰塊。']);

        $this->assertSame(0, Order::count());
        $this->assertSame('1000.00', (string) $user->fresh()->balance);
    }

    public function test_sugar_or_ice_outside_the_fixed_list_is_rejected(): void
    {
        $user = $this->member();
        [$schedule] = $this->openSchedule();
        $tea = $this->drink($schedule);

        $this->actingAs($user)->post(route('orders.store'), [
            'schedule_id' => $schedule->id,
            'lines' => [['menu_item_id' => $tea->id, 'quantity' => 1, 'sugar' => '超甜', 'ice' => '少冰']],
        ])->assertSessionHasErrors('message');

        $this->assertSame(0, Order::count());
    }

    public function test_food_ignores_sugar_and_ice(): void
    {
        $user = $this->member();
        [$schedule, $rice] = $this->openSchedule();

        $this->actingAs($user)->post(route('orders.store'), [
            'schedule_id' => $schedule->id,
            'lines' => [['menu_item_id' => $rice->id, 'quantity' => 1, 'sugar' => '半糖', 'ice' => '少冰']],
        ])->assertRedirect(route('orders.index'));

        $item = Order::sole()->items()->sole();
        $this->assertNull($item->sugar);
        $this->assertNull($item->ice);
    }

    public function test_editing_order_keeps_drink_choices(): void
    {
        $user = $this->member();
        [$schedule] = $this->openSchedule();
        $tea = $this->drink($schedule);

        $this->actingAs($user)->post(route('orders.store'), [
            'schedule_id' => $schedule->id,
            'lines' => [['menu_item_id' => $tea->id, 'quantity' => 1, 'sugar' => '微糖', 'ice' => '熱']],
        ]);
        $order = Order::sole();

        $this->actingAs($user)->get(route('orders.edit', $order))
            ->assertOk()
            ->assertSee('微糖', false);

        $this->actingAs($user)->patch(route('orders.update', $order), [
            'lines' => [['menu_item_id' => $tea->id, 'quantity' => 3, 'sugar' => '微糖', 'ice' => '熱']],
        ])->assertRedirect(route('orders.index'));

        $this->assertSame('90.00', (string) $order->fresh()->total_amount);
        $this->assertSame('910.00', (string) $user->fresh()->balance);
        $this->assertSame('熱', $order->items()->sole()->ice);
    }

    public function test_proxy_order_supports_drink_options(): void
    {
        $admin = $this->admin();
        $user = $this->member();
        [$schedule] = $this->openSchedule();
        $tea = $this->drink($schedule);

        $this->actingAs($admin)->get(route('admin.users.proxy-order.show', [$user, $schedule]))
            ->assertOk()->assertSee('甜度');

        $this->actingAs($admin)->post(route('admin.users.proxy-order.store', $user), [
            'schedule_id' => $schedule->id,
            'lines' => [['menu_item_id' => $tea->id, 'quantity' => 2, 'sugar' => '少糖', 'ice' => '正常冰']],
        ])->assertRedirect(route('admin.users.index'));

        $this->assertSame('紅茶（少糖／正常冰）', Order::sole()->items()->sole()->fullName());
    }

    public function test_menu_page_shows_drink_selectors_only_for_drinks(): void
    {
        $user = $this->member();
        [$schedule] = $this->openSchedule();
        $this->drink($schedule);

        $this->actingAs($user)->get(route('menu.show', $schedule))
            ->assertOk()
            ->assertSee('>加入<', false)
            ->assertSee('正常冰')
            ->assertSee('雞腿飯');
    }

    public function test_schedule_summary_groups_by_drink_choice(): void
    {
        $admin = $this->admin();
        $user = $this->member();
        [$schedule] = $this->openSchedule();
        $tea = $this->drink($schedule);

        $this->actingAs($user)->post(route('orders.store'), [
            'schedule_id' => $schedule->id,
            'lines' => [
                ['menu_item_id' => $tea->id, 'quantity' => 2, 'sugar' => '半糖', 'ice' => '少冰'],
                ['menu_item_id' => $tea->id, 'quantity' => 1, 'sugar' => '無糖', 'ice' => '去冰'],
            ],
        ]);

        $this->actingAs($admin)->get(route('admin.schedules.show', $schedule))
            ->assertOk()
            ->assertSee('紅茶（半糖／少冰）')
            ->assertSee('紅茶（無糖／去冰）');
    }

    public function test_admin_sets_item_type_when_creating_menu_item(): void
    {
        $admin = $this->admin();
        [$schedule] = $this->openSchedule();
        $restaurant = $schedule->restaurant;

        $this->actingAs($admin)->get(route('admin.restaurants.menu.create', $restaurant))
            ->assertOk()->assertSee('商品種類');

        $this->actingAs($admin)->post(route('admin.restaurants.menu.store', $restaurant), [
            'name' => '綠茶', 'price' => 25, 'type' => 'drink', 'is_active' => 1,
        ])->assertRedirect();

        $this->assertTrue(MenuItem::where('name', '綠茶')->sole()->isDrink());

        $this->actingAs($admin)->post(route('admin.restaurants.menu.store', $restaurant), [
            'name' => '奇怪', 'price' => 25, 'type' => 'snack',
        ])->assertSessionHasErrors('type');
    }

    public function test_order_pages_include_search_box_and_item_data(): void
    {
        $user = $this->member();
        [$schedule] = $this->openSchedule();
        $this->drink($schedule, ['description' => '最低去冰', 'category' => '茶類']);

        $this->actingAs($user)->get(route('menu.show', $schedule))
            ->assertOk()
            ->assertSee('搜尋品項', false)
            ->assertSee('最低去冰', false);
    }

    public function test_drink_can_limit_ice_and_fix_sugar(): void
    {
        $user = $this->member();
        [$schedule] = $this->openSchedule();
        $tea = $this->drink($schedule, ['name' => '冬瓜青檸', 'sugar_options' => [], 'ice_options' => ['少冰', '去冰']]);

        $this->actingAs($user)->get(route('menu.show', $schedule))
            ->assertOk()->assertSee('固定甜度')->assertDontSee('<option value="熱">', false);

        // 不允許的冰塊會被拒絕
        $this->actingAs($user)->post(route('orders.store'), [
            'schedule_id' => $schedule->id,
            'lines' => [['menu_item_id' => $tea->id, 'quantity' => 1, 'ice' => '熱']],
        ])->assertSessionHasErrors(['message' => '「冬瓜青檸」不提供「熱」，請重新選擇。']);

        // 甜度固定時不需要（也不能）選，訂單記為「固定甜度」
        $this->actingAs($user)->post(route('orders.store'), [
            'schedule_id' => $schedule->id,
            'lines' => [['menu_item_id' => $tea->id, 'quantity' => 1, 'sugar' => '全糖', 'ice' => '去冰']],
        ])->assertRedirect(route('orders.index'));

        $this->assertSame('冬瓜青檸（固定甜度／去冰）', Order::sole()->items()->sole()->fullName());
    }

    public function test_admin_sets_drink_option_limits(): void
    {
        $admin = $this->admin();
        [$schedule] = $this->openSchedule();
        $restaurant = $schedule->restaurant;

        $this->actingAs($admin)->post(route('admin.restaurants.menu.store', $restaurant), [
            'name' => '青梅烏龍', 'price' => 55, 'type' => 'drink', 'is_active' => 1,
            'sugar_mode' => 'all',
            'ice_mode' => 'custom', 'ice_options' => ['正常冰', '少冰', '微冰'],
        ])->assertRedirect();

        $item = MenuItem::where('name', '青梅烏龍')->sole();
        $this->assertNull($item->sugar_options);
        $this->assertSame(['正常冰', '少冰', '微冰'], $item->iceLevels());

        $this->actingAs($admin)->get(route('admin.menu.edit', $item))->assertOk()->assertSee('指定可選');

        $this->actingAs($admin)->patch(route('admin.menu.update', $item), [
            'name' => '青梅烏龍', 'price' => 55, 'type' => 'drink', 'is_active' => 1,
            'sugar_mode' => 'fixed', 'ice_mode' => 'fixed',
        ])->assertRedirect();
        $this->assertTrue($item->fresh()->isSugarFixed());
        $this->assertTrue($item->fresh()->isIceFixed());

        // 指定可選卻沒勾任何選項
        $this->actingAs($admin)->patch(route('admin.menu.update', $item), [
            'name' => '青梅烏龍', 'price' => 55, 'type' => 'drink', 'sugar_mode' => 'custom',
        ])->assertSessionHasErrors('sugar_options');

        // 改成餐點時清除限制
        $this->actingAs($admin)->patch(route('admin.menu.update', $item), [
            'name' => '青梅烏龍', 'price' => 55, 'type' => 'food', 'sugar_mode' => 'fixed',
        ])->assertRedirect();
        $this->assertNull($item->fresh()->sugar_options);
    }

    public function test_drinks_can_add_paid_toppings(): void
    {
        $user = $this->member();
        [$schedule, $rice] = $this->openSchedule();
        $tea = $this->drink($schedule, ['name' => '珍珠奶茶', 'price' => 55]);
        $pearl = MenuItem::create(['restaurant_id' => $schedule->restaurant_id, 'name' => '珍珠', 'price' => 10, 'type' => 'topping', 'is_active' => true]);
        $foam = MenuItem::create(['restaurant_id' => $schedule->restaurant_id, 'name' => '奶霜', 'price' => 20, 'type' => 'topping', 'is_active' => true]);
        $otherShop = \App\Models\Restaurant::create(['name' => '別家', 'is_active' => true]);
        $foreign = MenuItem::create(['restaurant_id' => $otherShop->id, 'name' => '椰果', 'price' => 5, 'type' => 'topping', 'is_active' => true]);

        // 點餐頁：配料不會單獨成為一張卡片，而是飲料的加料選項
        $this->actingAs($user)->get(route('menu.show', $schedule))
            ->assertOk()->assertSee('奶霜 +20');

        $this->actingAs($user)->post(route('orders.store'), [
            'schedule_id' => $schedule->id,
            'lines' => [
                ['menu_item_id' => $tea->id, 'quantity' => 2, 'sugar' => '半糖', 'ice' => '少冰', 'toppings' => [$foam->id, $pearl->id]],
                ['menu_item_id' => $tea->id, 'quantity' => 1, 'sugar' => '半糖', 'ice' => '少冰', 'toppings' => [$pearl->id, $foam->id]],
                ['menu_item_id' => $tea->id, 'quantity' => 1, 'sugar' => '半糖', 'ice' => '少冰'],
                ['menu_item_id' => $rice->id, 'quantity' => 1, 'toppings' => [$pearl->id]], // 餐點不能加料，會被忽略
                ['menu_item_id' => $pearl->id, 'quantity' => 3], // 配料不能單獨點
            ],
        ])->assertRedirect(route('orders.index'));

        $order = Order::with('items')->sole();
        // (55+10+20)×3 + 55 + 100 = 410
        $this->assertSame('410.00', (string) $order->total_amount);
        $this->assertCount(3, $order->items);

        $withToppings = $order->items->first(fn ($i) => $i->toppings);
        $this->assertSame(3, $withToppings->quantity);
        $this->assertSame('85.00', (string) $withToppings->unit_price);
        $this->assertSame('珍珠奶茶（半糖／少冰／加珍珠、奶霜）', $withToppings->fullName());
        $this->assertNull($order->items->firstWhere('menu_item_id', $rice->id)->toppings);

        // 別家餐廳的配料會被拒絕
        $this->actingAs($user)->post(route('orders.store'), [
            'schedule_id' => $schedule->id,
            'lines' => [['menu_item_id' => $tea->id, 'quantity' => 1, 'sugar' => '半糖', 'ice' => '少冰', 'toppings' => [$foreign->id]]],
        ])->assertSessionHasErrors('message');

        // 修改訂單時帶回原本的加料
        $this->actingAs($user)->get(route('orders.edit', $order))->assertOk();
        $config = \App\Support\OrderLineBuilder::formConfig($schedule->restaurant->menuItems()->get(), $order->items);
        $this->assertContains([$pearl->id, $foam->id], array_column($config['lines'], 'toppings'));
    }
}
