<?php

namespace App\Support;

use App\Exceptions\InsufficientBalanceException;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * 錢包異動的唯一入口。
 *
 * 必須在 DB::transaction() 裡呼叫：先以 SELECT ... FOR UPDATE 鎖住該用戶，
 * 用資料庫裡最新的餘額計算，避免兩個請求同時讀到舊餘額而互相覆蓋（少扣或少加）。
 */
class Wallet
{
    /**
     * @param  string  $delta  正數為加值，負數為扣款
     * @param  string  $type  topup 儲值 | deduction 訂餐扣款（含改單補扣）| refund 退款（取消、改單退回）| adjustment 管理員手動調整
     *
     * @throws InsufficientBalanceException 扣款後餘額會小於 0
     */
    public static function adjust(int $userId, string $delta, string $type, ?string $note, ?int $createdBy): User
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Wallet::adjust() must run inside a database transaction.');
        }

        $user = User::whereKey($userId)->lockForUpdate()->firstOrFail();

        if (bccomp($delta, '0', 2) === 0) {
            return $user;
        }

        $newBalance = bcadd((string) $user->balance, $delta, 2);

        if (bccomp($delta, '0', 2) < 0 && bccomp($newBalance, '0', 2) < 0) {
            throw new InsufficientBalanceException;
        }

        $user->balance = $newBalance;
        $user->save();

        WalletTransaction::create([
            'user_id' => $user->id,
            'amount' => $delta,
            'type' => $type,
            'note' => $note,
            'created_by' => $createdBy,
        ]);

        return $user;
    }
}
