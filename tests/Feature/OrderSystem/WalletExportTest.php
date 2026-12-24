<?php

namespace Tests\Feature\OrderSystem;

use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\OrderSystem\Concerns\CreatesOrderSystemData;
use Tests\TestCase;

class WalletExportTest extends TestCase
{
    use CreatesOrderSystemData, RefreshDatabase;

    private function tx(User $user, float $amount, string $type, string $note, string $at): void
    {
        WalletTransaction::create(['user_id' => $user->id, 'amount' => $amount, 'type' => $type, 'note' => $note])
            ->forceFill(['created_at' => $at])->save();
    }

    public function test_user_exports_only_own_filtered_transactions(): void
    {
        $me = $this->member();
        $this->tx($me, 500, 'topup', '十二月儲值', '2026-12-01 09:00');
        $this->tx($me, -80, 'deduction', '訂餐扣款', '2026-12-05 10:30');
        $this->tx($me, 10, 'adjustment', '=HYPERLINK("http://x")', '2026-11-05 10:30');
        $this->tx($this->member(), 999, 'topup', '別人的', '2026-12-02 09:00');

        $csv = $this->actingAs($me)->get(route('wallet.export'))->assertOk()->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF時間,類型,金額,說明,操作人\n", $csv);
        $this->assertStringContainsString('"2026-12-05 10:30",扣款,-80,訂餐扣款', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv); // 不會被 Excel 當公式
        $this->assertStringNotContainsString('別人的', $csv);
        $this->assertSame(4, substr_count($csv, "\n"));

        $csv = $this->actingAs($me)->get(route('wallet.export', ['date_from' => '2026-12-01', 'type' => 'topup']))->streamedContent();
        $this->assertSame(2, substr_count($csv, "\n"));
    }

    public function test_guest_cannot_export(): void
    {
        $this->get(route('wallet.export'))->assertRedirect(route('login'));
    }
}
