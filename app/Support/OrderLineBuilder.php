<?php

namespace App\Support;

use App\Models\DailySchedule;
use App\Models\MenuItem;
use App\Models\OrderItem;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * 把點餐表單送出的明細行（lines[i][menu_item_id|quantity|sugar|ice]）
 * 轉成可寫入 order_items 的資料。下單、改單、代訂共用。
 */
class OrderLineBuilder
{
    /** 表單明細行的驗證規則 */
    public static function rules(): array
    {
        return [
            'lines' => 'required|array|max:200',
            'lines.*.menu_item_id' => 'required|integer',
            'lines.*.quantity' => 'required|integer|min:0|max:999',
            'lines.*.sugar' => 'nullable|string|max:20',
            'lines.*.ice' => 'nullable|string|max:20',
        ];
    }

    /**
     * 只採用該排程餐廳目前啟用中的商品；數量為 0 或找不到的商品略過。
     * 同一商品、同甜度冰塊的行會合併。
     *
     * @return array{lines: list<array<string, mixed>>, total: string}
     *
     * @throws ValidationException 飲料沒有選甜度冰塊，或選了不在清單內的值
     */
    public static function build(DailySchedule $schedule, array $input): array
    {
        $menuItems = $schedule->restaurant->menuItems()
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $merged = [];

        foreach ($input as $row) {
            $qty = (int) ($row['quantity'] ?? 0);
            $item = $menuItems->get((int) ($row['menu_item_id'] ?? 0));

            if ($qty <= 0 || ! $item) {
                continue;
            }

            [$sugar, $ice] = self::options($item, $row);

            $key = $item->id.'|'.$sugar.'|'.$ice;

            if (isset($merged[$key])) {
                $merged[$key]['quantity'] += $qty;
            } else {
                $merged[$key] = [
                    'menu_item_id' => $item->id,
                    'item_name' => $item->name,
                    'sugar' => $sugar,
                    'ice' => $ice,
                    'quantity' => $qty,
                    'unit_price' => $item->price,
                ];
            }
        }

        $total = '0';
        foreach ($merged as &$line) {
            if ($line['quantity'] > 999) {
                throw ValidationException::withMessages([
                    'message' => "「{$line['item_name']}」單一品項最多 999 份。",
                ]);
            }
            $total = bcadd($total, bcmul((string) $line['unit_price'], (string) $line['quantity'], 2), 2);
        }
        unset($line);

        return ['lines' => array_values($merged), 'total' => $total];
    }

    /**
     * 給前端 orderForm() 的初始資料。
     *
     * @param  Collection<int, MenuItem>  $menuItems  可點的商品
     * @param  iterable<OrderItem>  $orderItems  修改訂單時帶入原本的明細
     */
    public static function formConfig(Collection $menuItems, iterable $orderItems = []): array
    {
        $byId = $menuItems->keyBy('id');
        $lines = [];

        foreach ($orderItems as $orderItem) {
            $item = $byId->get($orderItem->menu_item_id);
            if (! $item) {
                continue;
            }
            $lines[] = [
                'id' => $item->id,
                'sugar' => $item->isDrink() ? (string) $orderItem->sugar : '',
                'ice' => $item->isDrink() ? (string) $orderItem->ice : '',
                'qty' => (int) $orderItem->quantity,
            ];
        }

        // 搜尋用：依畫面上的順序（分類分組後）排列
        $searchItems = $menuItems->groupBy('category')->flatten(1)
            ->map(fn (MenuItem $i) => [
                'id' => $i->id,
                'name' => $i->name,
                'description' => (string) $i->description,
                'category' => (string) $i->category,
            ])
            ->values();

        $drinkDefaults = $menuItems->filter->isDrink()->mapWithKeys(fn (MenuItem $i) => [
            $i->id => ['sugar' => $i->defaultSugar(), 'ice' => $i->defaultIce()],
        ]);

        return [
            'items' => $searchItems,
            'drinkDefaults' => $drinkDefaults,
            'prices' => $menuItems->mapWithKeys(fn (MenuItem $i) => [$i->id => (float) $i->price]),
            'drinkIds' => $menuItems->filter->isDrink()->pluck('id')->values(),
            'lines' => $lines,
        ];
    }

    /** @return array{0: ?string, 1: ?string} */
    private static function options(MenuItem $item, array $row): array
    {
        if (! $item->isDrink()) {
            return [null, null];
        }

        $sugar = $item->isSugarFixed() ? MenuItem::FIXED_SUGAR : ($row['sugar'] ?? null);
        $ice = $item->isIceFixed() ? MenuItem::FIXED_ICE : ($row['ice'] ?? null);

        if (blank($sugar) || blank($ice)) {
            throw ValidationException::withMessages([
                'message' => "請為「{$item->name}」選擇甜度與冰塊。",
            ]);
        }

        foreach ([[$sugar, $item->isSugarFixed(), $item->sugarLevels()], [$ice, $item->isIceFixed(), $item->iceLevels()]] as [$value, $fixed, $allowed]) {
            if (! $fixed && ! in_array($value, $allowed, true)) {
                throw ValidationException::withMessages([
                    'message' => "「{$item->name}」不提供「{$value}」，請重新選擇。",
                ]);
            }
        }

        return [$sugar, $ice];
    }
}
