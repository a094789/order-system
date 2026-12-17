<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MenuItemType;
use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Models\Restaurant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MenuItemController extends Controller
{
    public function index(Restaurant $restaurant)
    {
        $menuItems = $restaurant->menuItems()->latest()->get();
        return view('admin.menus.index', compact('restaurant', 'menuItems'));
    }

    public function create(Restaurant $restaurant)
    {
        return view('admin.menus.create', compact('restaurant'));
    }

    public function store(Request $request, Restaurant $restaurant)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:20',
            'description' => 'nullable|string|max:20',
            'price'       => 'required|numeric|min:0',
            'type'        => ['required', Rule::enum(MenuItemType::class)],
            'sugar_mode'  => 'nullable|in:all,custom,fixed',
            'sugar_options'   => 'required_if:sugar_mode,custom|array',
            'sugar_options.*' => ['string', Rule::in(config('ordering.sugar_levels'))],
            'ice_mode'    => 'nullable|in:all,custom,fixed',
            'ice_options'     => 'required_if:ice_mode,custom|array',
            'ice_options.*'   => ['string', Rule::in(config('ordering.ice_levels'))],
            'category'    => 'nullable|string|max:20',
            'is_active'   => 'boolean',
        ]);

        $data = $this->withDrinkOptions($data);
        $data['is_active']    = $request->boolean('is_active', true);
        $data['restaurant_id'] = $restaurant->id;

        MenuItem::create($data);

        return redirect()->route('admin.restaurants.menu.index', $restaurant)->with('success', '菜單項目已新增。');
    }

    public function edit(MenuItem $menu)
    {
        $restaurant = $menu->restaurant;
        return view('admin.menus.edit', compact('restaurant', 'menu'));
    }

    public function update(Request $request, MenuItem $menu)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:20',
            'description' => 'nullable|string|max:20',
            'price'       => 'required|numeric|min:0',
            'type'        => ['required', Rule::enum(MenuItemType::class)],
            'sugar_mode'  => 'nullable|in:all,custom,fixed',
            'sugar_options'   => 'required_if:sugar_mode,custom|array',
            'sugar_options.*' => ['string', Rule::in(config('ordering.sugar_levels'))],
            'ice_mode'    => 'nullable|in:all,custom,fixed',
            'ice_options'     => 'required_if:ice_mode,custom|array',
            'ice_options.*'   => ['string', Rule::in(config('ordering.ice_levels'))],
            'category'    => 'nullable|string|max:20',
            'is_active'   => 'boolean',
        ]);

        $data = $this->withDrinkOptions($data);
        $data['is_active'] = $request->boolean('is_active');

        $menu->update($data);

        return redirect()->route('admin.restaurants.menu.index', $menu->restaurant)->with('success', '菜單項目已更新。');
    }

    public function destroy(MenuItem $menu)
    {
        $restaurant = $menu->restaurant()->withTrashed()->first();
        $menu->delete();

        // 餐廳已刪除時沒有菜單頁可回，改回餐廳列表
        return ($restaurant && ! $restaurant->trashed()
            ? redirect()->route('admin.restaurants.menu.index', $restaurant)
            : redirect()->route('admin.restaurants.index'))->with('success', '菜單項目已刪除。');
    }

    public function show(MenuItem $menu)
    {
        return redirect()->route('admin.menu.edit', $menu);
    }

    /** 把表單的「全部可選／指定可選／店家固定」轉成 sugar_options、ice_options（null／陣列／空陣列） */
    private function withDrinkOptions(array $data): array
    {
        $isDrink = $data['type'] === MenuItemType::Drink->value;

        foreach (['sugar', 'ice'] as $field) {
            $mode = $data["{$field}_mode"] ?? 'all';
            $data["{$field}_options"] = ! $isDrink || $mode === 'all'
                ? null
                : ($mode === 'fixed' ? [] : array_values(array_unique($data["{$field}_options"] ?? [])));
            unset($data["{$field}_mode"]);
        }

        return $data;
    }
}
