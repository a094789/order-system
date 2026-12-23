<?php

namespace Tests\Feature\OrderSystem;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\OrderSystem\Concerns\CreatesOrderSystemData;
use Tests\TestCase;

/** 訂單統計列印單 */
class PrintOrderTest extends TestCase
{
    use CreatesOrderSystemData, RefreshDatabase;

    public function test_print_sheet_lists_item_totals_and_each_order_without_cancelled_ones(): void
    {
        [$schedule, $rice, $soup] = $this->openSchedule();
        $tea = $this->drink($schedule);
        $order = fn ($user, $lines, $note = null) => $this->actingAs($user)->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $lines, 'note' => $note]);
        $order($this->member(['name' => '王小明']), [['menu_item_id' => $rice->id, 'quantity' => 2], ['menu_item_id' => $tea->id, 'quantity' => 1, 'sugar' => '半糖', 'ice' => '少冰']], '少飯');
        $order($this->member(['name' => '李小華']), $this->lines([$rice->id => 1]));
        $order($this->member(['name' => '取消的人']), $this->lines([$soup->id => 5]));
        Order::latest('id')->first()->cancelAndRefund(null);

        $summary = $schedule->fresh()->itemSummary();
        $this->assertSame(['雞腿飯' => ['quantity' => 3, 'amount' => '300.00'], '紅茶（半糖／少冰）' => ['quantity' => 1, 'amount' => '30.00']], $summary->all());

        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.schedules.show', $schedule))->assertSee('列印統計');
        $this->actingAs($admin)->get('/admin/orders/'.$schedule->number.'/print')->assertOk()
            ->assertSeeInOrder([$schedule->number, '$330', '品項統計', '雞腿飯', '紅茶（半糖／少冰）', '訂單明細', '王小明'])
            ->assertSee('李小華')->assertSee('備註：少飯')->assertSee('尚未截止')
            ->assertDontSee('取消的人')->assertDontSee('味噌湯')->assertDontSee('已付');
    }

    public function test_pay_separately_sheet_has_paid_checkbox_and_page_is_admin_only(): void
    {
        [$schedule, $rice] = $this->openSchedule(['pay_separately' => true]);
        $user = $this->member();
        $this->actingAs($user)->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$rice->id => 1])]);

        $this->actingAs($user)->get(route('admin.schedules.print', $schedule))->assertForbidden();
        $this->actingAs($this->admin())->get(route('admin.schedules.print', $schedule))->assertOk()->assertSee('已付')->assertSee('請向每個人收款');
    }

    public function test_same_product_is_listed_together(): void
    {
        [$schedule] = $this->openSchedule();
        $order = \App\Models\Order::create(['user_id' => $this->member()->id, 'daily_schedule_id' => $schedule->id, 'total_amount' => 0, 'status' => 'confirmed']);
        foreach ([['濃煮奶茶', '少糖', 2], ['珍珠奶茶', '無糖', 1], ['經典五桐茶', '半糖', 1], ['珍珠奶茶', '微糖', 2]] as [$name, $sugar, $qty]) {
            $order->items()->create(['menu_item_id' => \App\Models\MenuItem::firstOrFail()->id, 'item_name' => $name, 'sugar' => $sugar, 'ice' => '微冰', 'quantity' => $qty, 'unit_price' => 50]);
        }

        $this->assertSame(
            ['珍珠奶茶（微糖／微冰）', '珍珠奶茶（無糖／微冰）', '濃煮奶茶（少糖／微冰）', '經典五桐茶（半糖／微冰）'],
            $schedule->fresh()->itemSummary()->keys()->all(),
        );
    }
}
