<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 使用申請：通過學校驗證、但單位沒有開放的教職員，或學生送出的申請。
 * 核准＝加入登入例外名單（SsoException），能不能登入只看那份名單。
 */
class SsoRequest extends Model
{
    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    protected $fillable = ['account', 'name', 'unit', 'reason', 'status', 'reviewed_by', 'reviewed_at'];

    protected $attributes = ['status' => self::PENDING];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public static function pendingCount(): int
    {
        return self::where('status', self::PENDING)->count();
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    public function isRejected(): bool
    {
        return $this->status === self::REJECTED;
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
