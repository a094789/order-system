<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 修改訂單的差額以前記成 adjustment，和管理員手動調整混在一起，統計會把它算成儲值。
 * 改為補扣記 deduction、退回記 refund。只改類型，不動金額與餘額。
 */
return new class extends Migration
{
    private const NOTE = '修改訂單調整：%';

    public function up(): void
    {
        DB::table('wallet_transactions')->where('type', 'adjustment')->where('note', 'like', self::NOTE)
            ->where('amount', '<', 0)->update(['type' => 'deduction']);
        DB::table('wallet_transactions')->where('type', 'adjustment')->where('note', 'like', self::NOTE)
            ->where('amount', '>', 0)->update(['type' => 'refund']);
    }

    public function down(): void
    {
        DB::table('wallet_transactions')->whereIn('type', ['deduction', 'refund'])->where('note', 'like', self::NOTE)
            ->update(['type' => 'adjustment']);
    }
};
