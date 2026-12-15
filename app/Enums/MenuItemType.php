<?php

namespace App\Enums;

enum MenuItemType: string
{
    case Food = 'food';
    case Drink = 'drink';
    case Topping = 'topping';

    public function label(): string
    {
        return match ($this) {
            self::Food => '餐點',
            self::Drink => '飲料',
            self::Topping => '加價配料',
        };
    }

    /** 是否需要選擇甜度與冰塊 */
    public function hasDrinkOptions(): bool
    {
        return $this === self::Drink;
    }
}
