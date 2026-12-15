<?php

namespace App\Models;

use App\Enums\MenuItemType;
use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    protected $fillable = ['restaurant_id', 'name', 'description', 'price', 'type', 'sugar_options', 'ice_options', 'category', 'image_path', 'is_active'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
            'type' => MenuItemType::class,
            'sugar_options' => 'array',
            'ice_options' => 'array',
        ];
    }

    protected $attributes = [
        'type' => 'food',
    ];

    /** 甜度或冰塊由店家固定時，訂單上記錄的文字 */
    public const FIXED_SUGAR = '固定甜度';

    public const FIXED_ICE = '固定冰塊';

    public function isDrink(): bool
    {
        return $this->type === MenuItemType::Drink;
    }

    public function isTopping(): bool
    {
        return $this->type === MenuItemType::Topping;
    }

    /** 可選的甜度；空陣列代表店家固定 */
    public function sugarLevels(): array
    {
        return self::allowedLevels($this->sugar_options, config('ordering.sugar_levels'));
    }

    /** 可選的冰塊；空陣列代表店家固定 */
    public function iceLevels(): array
    {
        return self::allowedLevels($this->ice_options, config('ordering.ice_levels'));
    }

    public function isSugarFixed(): bool
    {
        return $this->sugar_options === [];
    }

    public function isIceFixed(): bool
    {
        return $this->ice_options === [];
    }

    /** 給點餐表單的預設值：固定時直接帶固定文字，只有一個選項時直接選好 */
    public function defaultSugar(): string
    {
        return $this->isSugarFixed() ? self::FIXED_SUGAR : (count($this->sugarLevels()) === 1 ? $this->sugarLevels()[0] : '');
    }

    public function defaultIce(): string
    {
        return $this->isIceFixed() ? self::FIXED_ICE : (count($this->iceLevels()) === 1 ? $this->iceLevels()[0] : '');
    }

    /** 依系統清單的順序回傳允許的選項（設定檔移除的選項會自動忽略） */
    private static function allowedLevels(?array $options, array $all): array
    {
        return $options === null ? $all : array_values(array_intersect($all, $options));
    }

    public function restaurant()
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
}