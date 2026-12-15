<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = ['order_id', 'menu_item_id', 'item_name', 'sugar', 'ice', 'toppings', 'quantity', 'unit_price'];

    protected function casts(): array
    {
        return ['unit_price' => 'decimal:2', 'toppings' => 'array'];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function menuItem()
    {
        return $this->belongsTo(MenuItem::class);
    }

    public function displayName(): string
    {
        if ($this->item_name) {
            return $this->item_name;
        }
        if ($this->menuItem) {
            return $this->menuItem->name;
        }
        return '（已刪除）';
    }

    /** 甜度／冰塊／加料，例如「半糖／少冰／加珍珠、奶霜」；非飲料回傳空字串 */
    public function optionsLabel(): string
    {
        $toppings = collect($this->toppings ?? [])->pluck('name')->implode('、');

        return implode('／', array_filter([$this->sugar, $this->ice, $toppings === '' ? null : '加'.$toppings]));
    }

    /** 品名含甜度冰塊，例如「紅茶（半糖／少冰）」 */
    public function fullName(): string
    {
        $options = $this->optionsLabel();

        return $options === '' ? $this->displayName() : $this->displayName().'（'.$options.'）';
    }
}
