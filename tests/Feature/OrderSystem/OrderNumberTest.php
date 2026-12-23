<?php

namespace Tests\Feature\OrderSystem;

use App\Models\DailySchedule;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\OrderSystem\Concerns\CreatesOrderSystemData;
use Tests\TestCase;

/** 訂單編號（建立日期＋當天第幾張）、後台網址與預設排序 */
class OrderNumberTest extends TestCase
{
    use CreatesOrderSystemData, RefreshDatabase;

    public function test_numbers_count_up_per_day_and_are_never_reused(): void
    {
        $this->travelTo('2026-12-23 09:00');
        [$a] = $this->openSchedule();
        [$b] = $this->openSchedule(['date' => '2026-12-30']); // 用餐日不同，編號仍看建立日
        $b->delete();
        [$c] = $this->openSchedule();
        $this->travelTo('2026-12-24 09:00');
        [$d] = $this->openSchedule();

        $this->assertSame(['20261223-01', '20261223-02', '20261223-03', '20261224-01'], [$a->number, $b->number, $c->number, $d->number]);

        DB::table('daily_schedules')->where('id', $d->id)->update(['number' => '20261224-99']);
        $this->assertSame('20261224-100', DailySchedule::nextNumber());
    }

    public function test_list_shows_newest_first_and_can_search_by_number(): void
    {
        $this->travelTo('2026-12-23 09:00');
        [$a] = $this->openSchedule(['date' => '2026-12-31']);
        [$b] = $this->openSchedule(['date' => '2026-12-24']);
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/orders')->assertOk()->assertSeeInOrder([$b->number.'</span>', $a->number.'</span>'], false);
        $this->actingAs($admin)->get('/admin/orders?sort=date&dir=asc')->assertSeeInOrder([$b->number.'</span>', $a->number.'</span>'], false);
        $this->actingAs($admin)->get('/admin/orders?sort=date')->assertSeeInOrder([$a->number.'</span>', $b->number.'</span>'], false);
        $this->actingAs($admin)->get('/admin/orders?number=1223-02')->assertSee($b->number.'</span>', false)->assertDontSee($a->number.'</span>', false);
    }

    public function test_urls_use_the_number_and_old_urls_redirect(): void
    {
        [$schedule, $rice] = $this->openSchedule();
        $admin = $this->admin();
        $this->assertStringEndsWith('/admin/orders/'.$schedule->number, route('admin.schedules.show', $schedule));

        $this->actingAs($admin)->get('/admin/orders/'.$schedule->number)->assertOk()->assertSee($schedule->number);
        $this->actingAs($admin)->get('/admin/schedules?status=active')->assertRedirect('/admin/orders?status=active');
        $this->actingAs($admin)->get('/admin/schedules/'.$schedule->id)->assertRedirect('/admin/orders/'.$schedule->number);

        $this->actingAs($this->member())->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$rice->id => 1])]);
        $this->actingAs($admin)->delete(route('admin.orders.cancel', Order::sole()))->assertRedirect('/admin/orders/'.$schedule->number);
        $this->assertTrue(Order::sole()->isCancelled());
        // 舊頁面送出的「取消某人訂單」網址不會誤刪整張訂單
        $this->actingAs($admin)->delete('/admin/orders/'.Order::sole()->id)->assertNotFound();
        $this->assertSame(1, DailySchedule::count());
    }

    /** 時間欄位不能帶秒數，否則沒改就按儲存會被驗證擋下 */
    public function test_time_form_is_prefilled_without_seconds(): void
    {
        [$schedule] = $this->openSchedule(['order_start' => '08:30:00', 'order_deadline' => '23:59:00']);

        $this->actingAs($this->admin())->get(route('admin.schedules.show', $schedule))
            ->assertSee('name="order_start" value="08:30"', false)
            ->assertSee('name="order_deadline" value="23:59"', false);
    }
}
