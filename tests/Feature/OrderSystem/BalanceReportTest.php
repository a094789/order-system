<?php

namespace Tests\Feature\OrderSystem;

use App\Models\Order;
use App\Models\User;
use App\Support\BalanceReport;
use App\Support\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\OrderSystem\Concerns\CreatesOrderSystemData;
use Tests\TestCase;

/** 儲值餘額明細 */
class BalanceReportTest extends TestCase
{
    use CreatesOrderSystemData, RefreshDatabase;

    private function move(User $user, string $amount, string $type): void
    {
        DB::transaction(fn () => Wallet::adjust($user->id, $amount, $type, null, null));
    }

    public function test_report_sums_topups_spending_and_balance_as_of_a_date(): void
    {
        $this->travelTo('2026-12-22 12:00');
        $user = $this->member(['name' => '王小明', 'balance' => 0]);
        $this->move($user, '1000', 'topup');
        $this->move($user, '-200', 'adjustment');
        $this->move($user, '-100', 'deduction');

        $this->travelTo('2026-12-23 12:00');
        [$schedule, $rice] = $this->openSchedule();
        $order = fn () => $this->actingAs($user)->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$rice->id => 1])]);
        $order();
        $order();
        Order::latest('id')->first()->cancelAndRefund(null);

        $row = BalanceReport::rows(today())->firstWhere('name', '王小明');
        $this->assertSame(['topup' => '800.00', 'spent' => '200.00', 'today' => '100.00', 'balance' => '600.00'], collect($row)->only('topup', 'spent', 'today', 'balance')->all());
        $this->assertSame((string) $user->fresh()->balance, $row['balance']);

        $yesterday = BalanceReport::rows(today()->subDay())->firstWhere('name', '王小明');
        $this->assertSame(['topup' => '800.00', 'spent' => '100.00', 'today' => '100.00', 'balance' => '700.00'], collect($yesterday)->only('topup', 'spent', 'today', 'balance')->all());
    }

    public function test_disabled_users_are_listed_only_when_they_have_money_or_history(): void
    {
        $this->member(['name' => '停用有餘額', 'is_active' => false, 'balance' => 50]);
        $this->member(['name' => '停用沒用過', 'is_active' => false, 'balance' => 0]);
        $this->member(['name' => '欠款用戶', 'balance' => -55]);

        $names = BalanceReport::rows(today())->pluck('name');
        $this->assertTrue($names->contains('停用有餘額'));
        $this->assertFalse($names->contains('停用沒用過'));
        $this->assertSame('-5.00', BalanceReport::totals(BalanceReport::rows(today()))['balance']);
    }

    public function test_pages_are_admin_only_and_show_report(): void
    {
        $member = $this->member(['name' => '王小明']);
        foreach (['admin.balances.index', 'admin.balances.print'] as $route) {
            $this->actingAs($member)->get(route($route))->assertForbidden();
            $this->actingAs($this->admin())->get(route($route))->assertOk()->assertSee('王小明')->assertSee('1,000')->assertSee('今日消費');
        }
        $this->get(route('admin.balances.print', ['date' => '2026-01-01']))->assertOk()->assertSee('2026.01.01')->assertSee('當日消費')->assertDontSee('王小明');
        $this->get(route('admin.balances.index', ['date' => 'abc']))->assertSessionHasErrors('date');
    }
}
