<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** 登入例外：不屬於允許的一級單位，但仍可用學校帳號登入的人 */
class SsoException extends Model
{
    protected $fillable = ['account', 'note', 'expires_on', 'created_by'];

    protected function casts(): array
    {
        return ['expires_on' => 'date'];
    }

    /** 學校帳號統一成小寫、不含 @cyut.edu.tw */
    public static function normalizeAccount(?string $account): string
    {
        return Str::of((string) $account)->trim()->lower()->before('@')->toString();
    }

    public static function allows(string $account): bool
    {
        return self::active()->where('account', self::normalizeAccount($account))->exists();
    }

    public function scopeActive(Builder $query): void
    {
        $query->where(fn ($q) => $q->whereNull('expires_on')->orWhereDate('expires_on', '>=', today()->toDateString()));
    }

    public function isExpired(): bool
    {
        return $this->expires_on !== null && $this->expires_on->lt(today());
    }

    /** 已經用這個學校帳號登入過的用戶 */
    public function user()
    {
        return $this->belongsTo(User::class, 'account', 'sso_account');
    }

    /** 申請人送出的資料；還沒登入過時用來顯示姓名 */
    public function request()
    {
        return $this->belongsTo(SsoRequest::class, 'account', 'account');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
