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
            'category'    => 'nullable|string|max:20',
            'is_active'   => 'boolean',
        ]);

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
            'category'    => 'nullable|string|max:20',
            'is_active'   => 'boolean',
        ]);

        $data['is_active'] = $request->boolean('is_active');

        $menu->update($data);

        return redirect()->route('admin.restaurants.menu.index', $menu->restaurant)->with('success', '菜單項目已更新。');
    }

    public function destroy(MenuItem $menu)
    {
        $restaurant = $menu->restaurant;
        $menu->delete();

        return redirect()->route('admin.restaurants.menu.index', $restaurant)->with('success', '菜單項目已刪除。');
    }

    public function show(MenuItem $menu)
    {
        return redirect()->route('admin.menu.edit', $menu);
    }
}