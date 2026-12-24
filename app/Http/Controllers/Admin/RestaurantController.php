<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DailySchedule;
use App\Models\Restaurant;
use App\Models\RestaurantImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class RestaurantController extends Controller
{
    public function index(Request $request)
    {
        $restaurantId = $request->integer('restaurant_id') ?: null;
        $status = $request->input('status', '');

        $query = Restaurant::orderByDesc('is_active')->latest()->orderByDesc('id'); // 停用的排最後

        $showDeleted = $status === 'deleted';
        if ($showDeleted) {
            $query->onlyTrashed()->reorder('deleted_at', 'desc')->orderByDesc('id');
        }

        if ($restaurantId) {
            $query->whereKey($restaurantId);
        }
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $perPage    = in_array((int) $request->input('per_page'), [10, 20, 50, 100]) ? (int) $request->input('per_page') : 10;
        $perPageAll = $request->input('per_page') === 'all';

        $restaurants = $perPageAll
            ? $query->get()
            : $query->paginate($perPage)->withQueryString();

        $filterRestaurants = ($showDeleted ? Restaurant::onlyTrashed() : Restaurant::query())->orderBy('name')->get();
        $deletedCount = Restaurant::onlyTrashed()->count();

        // 停用前的確認視窗要先告知還有幾筆未截止的訂單
        $openOrders = DailySchedule::openOrderCounts($restaurants->pluck('id')->all());

        return view('admin.restaurants.index', compact('restaurants', 'openOrders', 'showDeleted', 'deletedCount', 'restaurantId', 'filterRestaurants', 'status', 'perPage', 'perPageAll'));
    }

    public function create()
    {
        return view('admin.restaurants.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'         => 'required|string|max:20',
            'description'  => 'nullable|string|max:20',
            'phone'        => 'nullable|string|max:20',
            'image'        => 'nullable|file|mimetypes:image/jpeg,image/jpg,image/png,image/x-png,image/webp|max:20480',
            'menu_images'  => 'nullable|array|max:3',
            'menu_images.*'=> 'file|mimetypes:image/jpeg,image/jpg,image/png,image/x-png,image/webp|max:20480',
            'is_active'     => 'boolean',
            'closed_days'   => 'nullable|array',
            'closed_days.*' => 'integer|min:0|max:6',
        ]);

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('restaurants', 'public');
        }

        $data['is_active']   = $request->boolean('is_active', true);
        $data['closed_days'] = array_map('intval', $request->input('closed_days', []));
        unset($data['image'], $data['menu_images']);

        $restaurant = Restaurant::create($data);

        if ($request->hasFile('menu_images')) {
            foreach ($request->file('menu_images') as $i => $file) {
                $restaurant->menuImages()->create([
                    'image_path' => $file->store('restaurant-menus', 'public'),
                    'sort_order' => $i,
                ]);
            }
        }

        return redirect()->route('admin.restaurants.index')->with('success', '餐廳已新增。');
    }

    public function edit(Restaurant $restaurant)
    {
        $restaurant->load('menuImages');
        return view('admin.restaurants.edit', compact('restaurant'));
    }

    public function update(Request $request, Restaurant $restaurant)
    {
        $data = $request->validate([
            'name'         => 'required|string|max:20',
            'description'  => 'nullable|string|max:20',
            'phone'        => 'nullable|string|max:20',
            'image'        => 'nullable|file|mimetypes:image/jpeg,image/jpg,image/png,image/x-png,image/webp|max:20480',
            'is_active'     => 'boolean',
            'remove_image'  => 'nullable|boolean',
            'closed_days'   => 'nullable|array',
            'closed_days.*' => 'integer|min:0|max:6',
        ]);

        if ($request->boolean('remove_image') && $restaurant->image_path) {
            Storage::disk('public')->delete($restaurant->image_path);
            $data['image_path'] = null;
        }

        if ($request->hasFile('image')) {
            if ($restaurant->image_path) {
                Storage::disk('public')->delete($restaurant->image_path);
            }
            $data['image_path'] = $request->file('image')->store('restaurants', 'public');
        }

        $data['is_active']   = $request->boolean('is_active');
        $data['closed_days'] = array_map('intval', $request->input('closed_days', []));
        unset($data['image'], $data['remove_image']);

        $wasActive = $restaurant->is_active;
        $restaurant->update($data);

        $message = '餐廳已更新。';
        if ($wasActive && ! $restaurant->is_active) {
            $message = '餐廳已停用，尚未截止的訂單不能再點餐。'.$this->openOrdersHint($restaurant);
        }

        return redirect()->route('admin.restaurants.index')->with('success', $message);
    }

    /** 列表上的停用／啟用按鈕 */
    public function setActive(Request $request, Restaurant $restaurant)
    {
        $request->validate(['is_active' => 'required|boolean']);
        $restaurant->update(['is_active' => $request->boolean('is_active')]);

        return back()->with('success', $restaurant->is_active
            ? "「{$restaurant->name}」已啟用。"
            : "「{$restaurant->name}」已停用，尚未截止的訂單不能再點餐。".$this->openOrdersHint($restaurant));
    }

    /** 刪除（可還原）：要先停用，而且沒有未截止的訂單，避免訂單沒人處理 */
    public function destroy(Restaurant $restaurant)
    {
        if ($restaurant->is_active) {
            return back()->withErrors(['message' => "請先停用「{$restaurant->name}」，才能刪除。"]);
        }

        if ($open = DailySchedule::openOrderCounts([$restaurant->id])->get($restaurant->id)) {
            return back()->withErrors(['message' => "「{$restaurant->name}」還有 {$open['orders']} 筆未截止的訂單，請先到「訂單管理」取消這些訂單，或等訂餐截止後再刪除。"]);
        }

        $restaurant->delete();

        return redirect()->route('admin.restaurants.index')->with('success', "「{$restaurant->name}」已刪除，可以在「已刪除的餐廳」還原。");
    }

    /** 還原已刪除的餐廳；先保持停用，確認菜單沒問題再啟用 */
    public function restore(Restaurant $restaurant)
    {
        if ($restaurant->trashed()) {
            $restaurant->is_active = false;
            $restaurant->restore();
        }

        return redirect()->route('admin.restaurants.index')->with('success', "「{$restaurant->name}」已還原，目前是停用狀態，確認後再打開右邊的開關。");
    }

    /** 停用時，提醒管理員還有哪些已下單的進行中排程要處理 */
    private function openOrdersHint(Restaurant $restaurant): string
    {
        $open = DailySchedule::openOrderCounts([$restaurant->id])->get($restaurant->id);

        return $open
            ? "目前還有 {$open['schedules']} 張訂單、共 {$open['orders']} 筆點餐保留中，如果不會出餐，請到「訂單管理」取消並退款。"
            : '';
    }

    public function show(Restaurant $restaurant)
    {
        return redirect()->route('admin.restaurants.edit', $restaurant);
    }

    public function storeMenuImage(Request $request, Restaurant $restaurant)
    {
        if ($restaurant->menuImages()->count() >= 3) {
            return back()->withErrors(['menu_image' => '最多上傳 3 張菜單圖片。']);
        }

        $request->validate(['menu_image' => 'required|file|mimetypes:image/jpeg,image/jpg,image/png,image/x-png,image/webp|max:20480']);

        $nextSort = $restaurant->menuImages()->max('sort_order') + 1;
        $restaurant->menuImages()->create([
            'image_path' => $request->file('menu_image')->store('restaurant-menus', 'public'),
            'sort_order' => $nextSort,
        ]);

        return back();
    }

    public function destroyMenuImage(Restaurant $restaurant, RestaurantImage $image)
    {
        abort_if($image->restaurant_id !== $restaurant->id, 403);
        Storage::disk('public')->delete($image->image_path);
        $image->delete();

        return back();
    }
}