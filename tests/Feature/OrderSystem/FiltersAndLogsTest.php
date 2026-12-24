<?php

namespace Tests\Feature\OrderSystem;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\WalletTransaction;
use App\Support\ActivityText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\OrderSystem\Concerns\CreatesOrderSystemData;
use Tests\TestCase;

class FiltersAndLogsTest extends TestCase
{
    use CreatesOrderSystemData, RefreshDatabase;

    private function text(array $attributes): string
    {
        $log = ActivityLog::create($attributes + ['user_name' => 'A', 'action' => 'update']);

        return ActivityText::forDisplay([$log->fresh()])[$log->id]['text'];
    }

    public function test_my_orders_lists_restaurants_whose_orders_are_all_cancelled(): void
    {
        $user = $this->member();
        [$cancelled, $rice] = $this->openSchedule();
        [$deleted, $rice2] = $this->openSchedule();
        [$never] = $this->openSchedule();
        $cancelled->restaurant->update(['name' => '全取消餐廳']);
        $deleted->restaurant->update(['name' => '整張刪除餐廳']);
        $never->restaurant->update(['name' => '沒點過餐廳']);

        $this->actingAs($user)->post(route('orders.store'), ['schedule_id' => $cancelled->id, 'lines' => $this->lines([$rice->id => 1])]);
        Order::latest('id')->first()->cancelAndRefund($user->id);
        $this->actingAs($user)->post(route('orders.store'), ['schedule_id' => $deleted->id, 'lines' => $this->lines([$rice2->id => 1])]);
        Order::latest('id')->first()->cancelAndRefund($user->id);
        $deleted->delete();

        $names = $this->actingAs($user)->get(route('orders.index'))->assertOk()->viewData('restaurants')->pluck('name')->sort()->values()->all();
        $this->assertEqualsCanonicalizing(['全取消餐廳', '整張刪除餐廳'], $names);

        foreach ([$cancelled, $deleted] as $schedule) {
            $orders = $this->actingAs($user)->get(route('orders.index', ['restaurant_id' => $schedule->restaurant_id]))->assertOk()->viewData('orders');
            $this->assertSame([$schedule->id], $orders->pluck('daily_schedule_id')->all());
        }
    }

    public function test_admin_lists_filter_by_restaurant_and_user(): void
    {
        [$a] = $this->openSchedule();
        [$b] = $this->openSchedule();
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->assertSame([$b->id], $this->get(route('admin.schedules.index', ['restaurant_id' => $b->restaurant_id]))->assertOk()->viewData('schedules')->pluck('id')->all());
        $this->assertSame([$a->restaurant_id], $this->get(route('admin.restaurants.index', ['restaurant_id' => $a->restaurant_id]))->assertOk()->viewData('restaurants')->pluck('id')->all());

        $alice = $this->member(['name' => 'Alice', 'is_active' => false]);
        $bob = $this->member(['name' => 'Bob']);
        foreach ([$alice, $bob] as $u) {
            WalletTransaction::create(['user_id' => $u->id, 'amount' => 100, 'type' => 'topup', 'created_by' => $admin->id]);
        }
        $page = $this->get(route('admin.wallet.index', ['user_id' => $alice->id]))->assertOk();
        $this->assertSame([$alice->id], $page->viewData('transactions')->pluck('user_id')->all());
        $this->assertTrue($page->viewData('filterUsers')->contains('id', $alice->id)); // 停用的也能查
    }

    public function test_new_logs_are_plain_chinese(): void
    {
        $user = $this->member(['name' => '王小明']);
        [$schedule, $rice] = $this->openSchedule();
        $schedule->restaurant->update(['name' => '好吃便當']);
        $day = $schedule->date->format('m/d');

        $this->actingAs($user)->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$rice->id => 1])]);
        $order = Order::latest('id')->first();
        $total = number_format((float) $order->total_amount, 0);
        $this->actingAs($user)->delete(route('orders.cancel', $order));

        $logs = ActivityLog::pluck('description');
        $this->assertContains("點餐：好吃便當（{$day} 用餐） \${$total}", $logs);
        $this->assertContains("取消點餐：好吃便當（{$day} 用餐） \${$total}", $logs);
        $this->assertNotNull($logs->first(fn ($d) => str_starts_with($d, "王小明的錢包 −\${$total}")));
        $this->assertNotNull($logs->first(fn ($d) => str_starts_with($d, "王小明的錢包 +\${$total}")));

        $this->actingAs($this->admin());
        $user->update(['is_active' => false, 'role' => 'admin']);
        $this->assertSame('修改用戶：王小明，角色 一般用戶 → 管理員、改為停用', ActivityLog::latest('id')->value('description'));

        foreach (ActivityLog::pluck('description') as $text) {
            $this->assertDoesNotMatchRegularExpression('/[a-z]+_[a-z]+|confirmed|cancelled/', $text);
        }
    }

    public function test_secrets_are_never_logged(): void
    {
        $user = $this->member(['name' => '王小明']);
        $this->actingAs($user);
        $user->forceFill(['two_factor_secret' => 'TOPSECRET', 'two_factor_recovery_codes' => 'CODES123'])->save();

        $log = ActivityLog::latest('id')->first();
        $this->assertSame('修改用戶：王小明，開始設定兩步驟驗證', $log->description);
        $this->assertStringNotContainsString('TOPSECRET', json_encode($log->toArray()));
        $this->assertStringNotContainsString('CODES123', json_encode($log->toArray()));
    }

    public function test_old_logs_are_readable_without_changing_them(): void
    {
        $this->assertSame('取消點餐：五桐號WooTEA（12/24 用餐） $165', $this->text([
            'subject_type' => 'Order', 'subject_id' => 5,
            'description' => '修改點餐：#5（$165）（五桐號WooTEA 12/24）（status: confirmed → cancelled）',
            'properties' => ['status' => ['old' => 'confirmed', 'new' => 'cancelled']],
        ]));
        $this->assertSame('修改用戶：小明，開始設定兩步驟驗證', $this->text([
            'subject_type' => 'User', 'subject_id' => 1,
            'description' => '修改用戶：小明（two_factor_secret: 無 → eyJpdiI6InV）',
            'properties' => ['two_factor_secret' => ['old' => null, 'new' => 'eyJpdiI6InV']],
        ]));
    }
}
