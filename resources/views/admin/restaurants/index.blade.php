<x-app-layout title="餐廳管理">
    @php $hasFilters = !empty($search) || ($status ?? '') !== ''; @endphp
    <x-ui.page title="餐廳管理" :back="route('admin.dashboard')" back-label="後台">
        <x-slot:actions>
            <a href="{{ route('admin.restaurants.create') }}" class="ui-btn ui-btn-primary">新增餐廳</a>
        </x-slot:actions>

        <x-ui.filter :reset="route('admin.restaurants.index')" :active="$hasFilters" :cols="2">
            <div>
                <label for="f-search" class="ui-label">餐廳名稱</label>
                <input id="f-search" type="search" name="search" value="{{ $search ?? '' }}" placeholder="搜尋餐廳名稱" class="ui-input">
            </div>
            <div>
                <label for="f-status" class="ui-label">狀態</label>
                <select id="f-status" name="status" class="ui-input">
                    <option value="" @selected(($status ?? '') === '')>全部狀態</option>
                    <option value="active" @selected(($status ?? '') === 'active')>啟用</option>
                    <option value="inactive" @selected(($status ?? '') === 'inactive')>停用</option>
                </select>
            </div>
            @unless($restaurants->isEmpty())
                <x-slot:trailing>
                    <x-ui.per-page :per-page="$perPage ?? 10" :all="$perPageAll ?? false" :options="[10, 20, 50, 100]" />
                </x-slot:trailing>
            @endunless
        </x-ui.filter>

        @if($restaurants->isEmpty())
            <x-ui.empty>@if($search)找不到符合「{{ $search }}」的餐廳。@else還沒有餐廳。<a href="{{ route('admin.restaurants.create') }}" class="block mt-2 text-tint font-medium">新增餐廳</a>@endif</x-ui.empty>
        @else
            {{-- 每列：點名稱進入菜單；右側編輯、刪除 --}}
            <div class="ui-card">
                @foreach($restaurants as $restaurant)
                    <div class="ui-row flex items-center gap-3">
                        @if($restaurant->image_path)
                            <button type="button" class="shrink-0" onclick="openLightbox('{{ Storage::url($restaurant->image_path) }}', '{{ addslashes($restaurant->name) }}')" aria-label="放大 {{ $restaurant->name }} 的圖片">
                                <img src="{{ Storage::url($restaurant->image_path) }}" alt="" class="size-11 rounded-[10px] object-cover">
                            </button>
                        @else
                            <span class="size-11 shrink-0 rounded-[10px] bg-fill flex items-center justify-center text-[17px] font-semibold text-ink-2">{{ mb_substr($restaurant->name, 0, 1) }}</span>
                        @endif

                        <a href="{{ route('admin.restaurants.menu.index', $restaurant) }}" class="flex-1 min-w-0 group">
                            <span class="flex items-center gap-2">
                                <span class="text-[17px] text-ink truncate group-hover:text-tint">{{ $restaurant->name }}</span>
                                @unless($restaurant->is_active)
                                    <span class="ui-badge">停用</span>
                                @endunless
                            </span>
                            <span class="block text-[13px] text-ink-2 truncate">{{ $restaurant->description ?: '查看菜單' }}</span>
                        </a>

                        <div class="flex items-center shrink-0">
                            <a href="{{ route('admin.restaurants.menu.index', $restaurant) }}" class="ui-btn ui-btn-sm ui-btn-gray hidden sm:inline-flex mr-1">菜單</a>
                            <a href="{{ route('admin.restaurants.edit', $restaurant) }}" class="ui-icon-btn" title="編輯餐廳" aria-label="編輯 {{ $restaurant->name }}">
                                <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10"/></svg>
                            </a>
                            <form method="POST" action="{{ route('admin.restaurants.destroy', $restaurant) }}" onsubmit="return confirm('確定刪除「{{ addslashes($restaurant->name) }}」？')" class="contents">
                                @csrf @method('DELETE')
                                <button type="submit" class="ui-icon-btn is-danger" title="刪除餐廳" aria-label="刪除 {{ $restaurant->name }}">
                                    <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
            @if(!($perPageAll ?? false))
                <div class="mt-5">{{ $restaurants->links() }}</div>
            @endif
        @endif
    </x-ui.page>
</x-app-layout>
