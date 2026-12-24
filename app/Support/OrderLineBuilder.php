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
            'lines.*.toppings' => 'nullable|array|max:10',
            'lines.*.toppings.*' => 'integer',
        ];
    }

    /**
     * 只採用該排程餐廳目前啟用中的商品；數量為 0 或找不到的商品略過。
     * 同一商品、同甜度冰塊的行會合併。
     *
     * @return array{lines: list<array<string, mixed>>, total: string}
     *
     * 修改訂單時傳入 $original（原本的明細）：內容完全相同（同商品、甜度、冰塊、加料）的行沿用下單時的單價，
     * 之後菜單漲價或降價都不影響已點的部分；新加或改過選項的行才用目前價格。
     *
     * @param  iterable<OrderItem>  $original
     *
     * @throws ValidationException 飲料沒有選甜度冰塊，或選了不在清單內的值
     */
    public static function build(DailySchedule $schedule, array $input, iterable $original = []): array
    {
        $keptPrices = self::keptPrices($original);

        $menuItems = $schedule->restaurant->menuItems()
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $merged = [];

        foreach ($input as $row) {
            $qty = (int) ($row['quantity'] ?? 0);
            $item = $menuItems->get((int) ($row['menu_item_id'] ?? 0));

            if ($qty <= 0 || ! $item || $item->isTopping()) {
                continue;
            }

            [$sugar, $ice] = self::options($item, $row);
            $toppings = self::toppings($item, $row, $menuItems);

            $key = self::lineKey($item->id, $sugar, $ice, array_column($toppings, 'id'));

            if (isset($merged[$key])) {
                $merged[$key]['quantity'] += $qty;
            } else {
                $merged[$key] = [
                    'menu_item_id' => $item->id,
                    'item_name' => $item->name,
                    'sugar' => $sugar,
                    'ice' => $ice,
                    'toppings' => $toppings ?: null,
                    'quantity' => $qty,
                    'unit_price' => $keptPrices[$key] ?? array_reduce($toppings, fn ($sum, $t) => bcadd($sum, $t['price'], 2), (string) $item->price),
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

    /** 一行明細的識別：商品、甜度、冰塊、加料（id 排序）；與前端 orderForm() 的 keyOf() 格式相同 */
    public static function lineKey(int $menuItemId, ?string $sugar, ?string $ice, array $toppingIds): string
    {
        sort($toppingIds);

        return $menuItemId.'|'.$sugar.'|'.$ice.'|'.implode(',', $toppingIds);
    }

    /**
     * 原本明細每一行的下單單價，以 lineKey 為 key
     *
     * @param  iterable<OrderItem>  $original
     * @return array<string, string>
     */
    public static function keptPrices(iterable $original): array
    {
        $prices = [];
        foreach ($original as $orderItem) {
            if ($orderItem->menu_item_id === null) {
                continue;
            }
            $key = self::lineKey($orderItem->menu_item_id, $orderItem->sugar, $orderItem->ice,
                array_map('intval', array_column($orderItem->toppings ?? [], 'id')));
            $prices[$key] = (string) $orderItem->unit_price;
        }

        return $prices;
    }

    /**
     * 修改訂單時要提醒的事：原本點的品項已下架、加料已下架、甜度冰塊已不提供
     *
     * @param  Collection<int, MenuItem>  $menuItems  目前可點的商品
     * @param  iterable<OrderItem>  $orderItems
     * @return list<string>
     */
    public static function editNotices(Collection $menuItems, iterable $orderItems): array
    {
        $byId = $menuItems->keyBy('id');
        $notices = [];

        foreach ($orderItems as $orderItem) {
            $item = $byId->get($orderItem->menu_item_id);
            if (! $item || $item->isTopping()) {
                $notices[] = "「{$orderItem->displayName()}」已下架，送出後會從訂單移除並退回 $".number_format($orderItem->unit_price * $orderItem->quantity, 0).'。';
                continue;
            }
            if (! $item->isDrink()) {
                continue;
            }
            $gone = collect($orderItem->toppings ?? [])->reject(fn ($t) => $byId->get($t['id'] ?? 0)?->isTopping())->pluck('name');
            if ($gone->isNotEmpty()) {
                $notices[] = "「{$item->name}」的加料「{$gone->implode('、')}」已下架，送出後會移除，這杯改用目前價格計算。";
            }
            foreach ([[$orderItem->sugar, $item->isSugarFixed(), $item->sugarLevels(), '甜度'], [$orderItem->ice, $item->isIceFixed(), $item->iceLevels(), '冰塊']] as [$value, $fixed, $allowed, $label]) {
                if (! $fixed && $value !== null && ! in_array($value, $allowed, true)) {
                    $notices[] = "「{$item->name}」已不提供{$label}「{$value}」，請重新選擇後再送出。";
                }
            }
        }

        return $notices;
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
            if (! $item || $item->isTopping()) {
                continue;
            }
            $line = [
                'id' => $item->id,
                'sugar' => $item->isDrink() ? (string) $orderItem->sugar : '',
                'ice' => $item->isDrink() ? (string) $orderItem->ice : '',
                // 只帶回目前仍可選的配料
                'toppings' => $item->isDrink()
                    ? collect($orderItem->toppings ?? [])->pluck('id')->filter(fn ($id) => $byId->get($id)?->isTopping())->sort()->values()->all()
                    : [],
                'qty' => (int) $orderItem->quantity,
            ];
            // 內容相同的行合併（例如下架的加料拿掉後變成一樣）
            $key = self::lineKey($line['id'], $line['sugar'], $line['ice'], $line['toppings']);
            $line['qty'] += $lines[$key]['qty'] ?? 0;
            $lines[$key] = $line;
        }

        // 搜尋用：依畫面上的順序（分類分組後）排列
        $searchItems = $menuItems->reject->isTopping()->groupBy('category')->flatten(1)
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
            // 「你的訂單」裡修改飲料用的選項；固定的甜度或冰塊是空陣列（不能改）
            'drinkOptions' => $menuItems->filter->isDrink()->mapWithKeys(fn (MenuItem $i) => [
                $i->id => ['sugar' => $i->isSugarFixed() ? [] : $i->sugarLevels(), 'ice' => $i->isIceFixed() ? [] : $i->iceLevels()],
            ]),
            'toppingNames' => $menuItems->filter->isTopping()->mapWithKeys(fn (MenuItem $i) => [$i->id => $i->name]),
            'prices' => $menuItems->mapWithKeys(fn (MenuItem $i) => [$i->id => (float) $i->price]),
            'drinkIds' => $menuItems->filter->isDrink()->pluck('id')->values(),
            'lines' => array_values($lines),
            // 修改訂單：原本就點的行沿用下單時的單價（key 同 lineKey）
            'keptPrices' => array_map('floatval', self::keptPrices($orderItems)),
        ];
    }

    /**
     * 飲料的加價配料：只接受同餐廳、啟用中的配料，依 id 排序並去除重複。
     *
     * @param  Collection<int, MenuItem>  $menuItems  以 id 為 key
     * @return list<array{id: int, name: string, price: string}>
     */
    private static function toppings(MenuItem $item, array $row, Collection $menuItems): array
    {
        $ids = array_unique(array_map('intval', (array) ($row['toppings'] ?? [])));
        if (! $item->isDrink() || $ids === []) {
            return [];
        }

        sort($ids);
        $toppings = [];
        foreach ($ids as $id) {
            $topping = $menuItems->get($id);
            if (! $topping?->isTopping()) {
                throw ValidationException::withMessages(['message' => "「{$item->name}」選了無法使用的加料，請重新選擇。"]);
            }
            $toppings[] = ['id' => $topping->id, 'name' => $topping->name, 'price' => (string) $topping->price];
        }

        return $toppings;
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
