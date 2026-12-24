<x-app-layout title="餐廳管理">
    @php $hasFilters = !empty($restaurantId) || ! in_array($status ?? '', ['', 'deleted'], true); @endphp
    <x-ui.page :back="route('admin.dashboard')" back-label="後台"
               :subtitle="$showDeleted ? '已刪除的餐廳不能訂餐，過去的訂單和統計仍會保留。還原後會先保持停用。' : null">
        <x-slot:actions>
            @if($showDeleted)
                <a href="{{ route('admin.restaurants.index') }}" class="ui-btn">回到餐廳列表</a>
            @else
                @if($deletedCount > 0)
                    <a href="{{ route('admin.restaurants.index', ['status' => 'deleted']) }}" class="ui-btn">已刪除的餐廳<span class="text-ink-2 num">{{ $deletedCount }}</span></a>
                @endif
                <a href="{{ route('admin.restaurants.create') }}" class="ui-btn ui-btn-primary">新增餐廳</a>
            @endif
        </x-slot:actions>

        <x-ui.filter :reset="route('admin.restaurants.index', $showDeleted ? ['status' => 'deleted'] : [])" :active="$hasFilters" :cols="2" live="#list">
            <div>
                <label for="f-restaurant" class="ui-label">餐廳</label>
                <x-ui.restaurant-select id="f-restaurant" :restaurants="$filterRestaurants" :value="$restaurantId" />
            </div>
            {{-- 已刪除的餐廳從右上角的按鈕進入 --}}
            @unless($showDeleted)
            <div>
                <label for="f-status" class="ui-label">狀態</label>
                <x-ui.select id="f-status" name="status">
                    <option value="" @selected(($status ?? '') === '')>全部狀態</option>
                    <option value="active" @selected(($status ?? '') === 'active')>啟用</option>
                    <option value="inactive" @selected(($status ?? '') === 'inactive')>停用</option>
                </x-ui.select>
            </div>
            @endunless
            <x-slot:trailing>
                    <x-ui.per-page :per-page="$perPage ?? 10" :all="$perPageAll ?? false" :options="[10, 20, 50, 100]" />
                </x-slot:trailing>
        </x-ui.filter>

        <div id="list" aria-live="polite">
        @if($restaurants->isEmpty())
            <x-ui.empty>@if($restaurantId || $hasFilters)找不到符合篩選條件的餐廳。@elseif($showDeleted)沒有已刪除的餐廳。@else還沒有餐廳。<a href="{{ route('admin.restaurants.create') }}" class="block mt-2 text-tint font-medium">新增餐廳</a>@endif</x-ui.empty>
        @else
            {{-- 每列：點名稱進入菜單；右側編輯、啟用開關；停用的排在最後並淡化，才會出現刪除 --}}
            <div class="ui-card">
                @foreach($restaurants as $restaurant)
                    @php
                        $open = $openOrders->get($restaurant->id);
                        $confirm = "確定停用「{$restaurant->name}」？停用後用戶不能再訂這間，之後可以重新啟用。"
                            .($open ? "\n\n注意：目前還有 {$open['orders']} 筆未截止的訂單，停用不會自動取消或退款。" : '');
                    @endphp
                    <div class="ui-row flex items-center gap-3">
                        @if($restaurant->image_path)
                            <button type="button" class="shrink-0" onclick="openLightbox('{{ Storage::url($restaurant->image_path) }}', '{{ addslashes($restaurant->name) }}')" aria-label="放大 {{ $restaurant->name }} 的圖片">
                                <img src="{{ Storage::url($restaurant->image_path) }}" alt="" @class(['size-11 rounded-[8px] object-cover', 'grayscale opacity-60' => ! $restaurant->is_active])>
                            </button>
                        @else
                            <span class="size-11 shrink-0 rounded-[8px] bg-fill flex items-center justify-center text-[15px] font-semibold text-ink-2">{{ mb_substr($restaurant->name, 0, 1) }}</span>
                        @endif

                        @if($showDeleted)
                            <div class="flex-1 min-w-0">
                                <p class="text-[15px] text-ink-2 truncate">{{ $restaurant->name }}</p>
                                <p class="text-[13px] text-ink-3 num">刪除於 {{ $restaurant->deleted_at->format('Y/n/j H:i') }}</p>
                            </div>
                            <form method="POST" action="{{ route('admin.restaurants.restore', $restaurant) }}" class="shrink-0">
                                @csrf @method('PATCH')
                                <button type="submit" class="ui-btn ui-btn-sm" aria-label="還原 {{ $restaurant->name }}">還原</button>
                            </form>
                        @else
                        <a href="{{ route('admin.restaurants.menu.index', $restaurant) }}" class="flex-1 min-w-0 group">
                            <span class="flex items-center gap-2">
                                <span @class(['text-[15px] truncate group-hover:text-tint', 'text-ink' => $restaurant->is_active, 'text-ink-3' => ! $restaurant->is_active])>{{ $restaurant->name }}</span>
                                @unless($restaurant->is_active)
                                    <span class="ui-badge max-sm:hidden">停用</span>
                                @endunless
                            </span>
                            <span class="block text-[13px] text-ink-2 truncate">{{ $restaurant->description ?: '查看菜單' }}</span>
                        </a>

                        <div class="flex items-center shrink-0">
                            <a href="{{ route('admin.restaurants.menu.index', $restaurant) }}" class="ui-btn ui-btn-sm ui-btn-gray hidden sm:inline-flex mr-1">菜單</a>
                            <a href="{{ route('admin.restaurants.edit', $restaurant) }}" class="ui-icon-btn" title="編輯餐廳" aria-label="編輯 {{ $restaurant->name }}">
                                <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10"/></svg>
                            </a>
                            @unless($restaurant->is_active)
                                <form method="POST" action="{{ route('admin.restaurants.destroy', $restaurant) }}" class="contents"
                                      onsubmit="return confirm(@js("確定刪除「{$restaurant->name}」？之後可以在「已刪除的餐廳」還原。"))">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="ui-btn ui-btn-sm ui-btn-danger ml-1" aria-label="刪除 {{ $restaurant->name }}">刪除</button>
                                </form>
                            @endunless
                            {{-- 滑動開關：關閉前先確認，按取消就滑回去 --}}
                            <form method="POST" action="{{ route('admin.restaurants.set-active', $restaurant) }}" class="flex items-center ml-2">
                                @csrf @method('PATCH')
                                <input type="hidden" name="is_active" value="{{ $restaurant->is_active ? 0 : 1 }}">
                                <input type="checkbox" role="switch" class="ui-switch" autocomplete="off" @checked($restaurant->is_active)
                                       title="{{ $restaurant->is_active ? '啟用中，點一下停用' : '已停用，點一下啟用' }}" aria-label="啟用 {{ $restaurant->name }}"
                                       onchange="if (this.checked || confirm(@js($confirm))) { this.form.submit() } else { this.checked = true }">
                            </form>
                        </div>
                        @endif
                    </div>
                @endforeach
            </div>
            @if(!($perPageAll ?? false))
                <div class="mt-5">{{ $restaurants->links() }}</div>
            @endif
        @endif
        </div>
    </x-ui.page>
</x-app-layout>
