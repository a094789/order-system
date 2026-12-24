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
        Order::latest('id')->first()->cancelAndRefund(null);
        $order();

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

    /** 修改訂單的差額是消費，不是儲值 */
    public function test_order_edits_count_as_spending_not_topup(): void
    {
        $user = $this->member(['name' => '王小明', 'balance' => 0]);
        $this->move($user, '1000', 'topup');
        [$schedule, $rice] = $this->openSchedule();
        $this->actingAs($user)->post(route('orders.store'), ['schedule_id' => $schedule->id, 'lines' => $this->lines([$rice->id => 2])]);
        $order = Order::firstOrFail();
        $edit = fn (int $qty) => $this->actingAs($user)->patch(route('orders.update', $order), ['lines' => $this->lines([$rice->id => $qty])])->assertSessionHasNoErrors();
        $row = fn () => collect(BalanceReport::rows(today())->firstWhere('name', '王小明'))->only('topup', 'spent', 'today', 'balance')->all();

        $edit(3);
        $this->assertSame(['topup' => '1000.00', 'spent' => '300.00', 'today' => '300.00', 'balance' => '700.00'], $row());
        $edit(1);
        $this->assertSame(['topup' => '1000.00', 'spent' => '100.00', 'today' => '100.00', 'balance' => '900.00'], $row());
        $this->assertSame(['topup', 'deduction', 'deduction', 'refund'], $user->walletTransactions()->orderBy('id')->pluck('type')->all());
    }

    public function test_migration_reclassifies_old_order_edits_only(): void
    {
        $user = $this->member();
        $add = fn (string $amount, ?string $note) => $user->walletTransactions()->create(['amount' => $amount, 'type' => 'adjustment', 'note' => $note])->id;
        $ids = [$add('-50', '修改訂單調整：50嵐（06/16）'), $add('30', '修改訂單調整：50嵐（06/16）'), $add('-20', '退現金'), $add('-10', null)];

        (require database_path('migrations/2026_12_23_000003_reclassify_order_edit_transactions.php'))->up();

        $this->assertSame(['deduction', 'refund', 'adjustment', 'adjustment'], $user->walletTransactions()->whereIn('id', $ids)->orderBy('id')->pluck('type')->all());
        $this->assertSame('1000.00', (string) $user->fresh()->balance);
    }
}
