<x-app-layout :title="$restaurant->name . ' 菜單'">
    @php
        // 依分類分組（沒填分類的依商品種類），組內維持原本順序
        $groups = $menuItems->groupBy(fn ($item) => $item->category ?: $item->type->label());
        // 同時賣餐點和飲料的店才標「飲料」，純飲料店不必每項都標
        $mixed = $menuItems->contains(fn ($i) => $i->isDrink()) && $menuItems->contains(fn ($i) => ! $i->isDrink() && ! $i->isTopping());
    @endphp
    <x-ui.page :title="$restaurant->name" subtitle="菜單品項" :back="route('admin.restaurants.index')" back-label="餐廳管理">
        <x-slot:actions>
            <a href="{{ route('admin.restaurants.edit', $restaurant) }}" class="ui-btn ui-btn-gray">編輯餐廳</a>
            <a href="{{ route('admin.restaurants.menu.create', $restaurant) }}" class="ui-btn ui-btn-primary">新增品項</a>
        </x-slot:actions>

        @if($menuItems->isEmpty())
            <x-ui.empty>這間餐廳還沒有品項。<a href="{{ route('admin.restaurants.menu.create', $restaurant) }}" class="block mt-2 text-tint font-medium">新增品項</a></x-ui.empty>
        @else
            <div x-data="{ q: '' }">
                @if($menuItems->count() > 10)
                    <div class="mb-5">
                        <label for="menu-q" class="sr-only">搜尋品項</label>
                        <input id="menu-q" type="search" x-model="q" placeholder="搜尋品項（{{ $menuItems->count() }} 項）" class="ui-input">
                    </div>
                @endif

                @foreach($groups as $group => $items)
                    <section x-data="{ names: @js($items->pluck('name')) }" x-show="!q || names.some(n => n.includes(q.trim()))" class="mb-6">
                        <h2 class="ui-section">{{ $group }}<span class="num">・{{ $items->count() }}</span></h2>
                        <div class="ui-card">
                            @foreach($items as $item)
                                <div class="ui-row flex items-center gap-3" x-show="!q || @js($item->name).includes(q.trim())">
                                    @if($item->image_path)
                                        <button type="button" class="shrink-0" @click="$dispatch('open-lightbox', { src: @js(Storage::url($item->image_path)), alt: @js($item->name) })" aria-label="放大 {{ $item->name }} 的圖片">
                                            <img src="{{ Storage::url($item->image_path) }}" alt="" class="size-10 rounded-[8px] object-cover">
                                        </button>
                                    @endif
                                    <div class="flex-1 min-w-0">
                                        <p class="flex items-center gap-2">
                                            <span @class(['text-[17px] truncate', 'text-ink' => $item->is_active, 'text-ink-3' => ! $item->is_active])>{{ $item->name }}</span>
                                            @if($mixed && $item->isDrink() && $group !== $item->type->label())
                                                <span class="ui-badge is-tint">飲料</span>
                                            @elseif($item->isTopping() && $group !== $item->type->label())
                                                <span class="ui-badge is-warn">加價配料</span>
                                            @endif
                                            @unless($item->is_active)
                                                <span class="ui-badge">停用</span>
                                            @endunless
                                        </p>
                                        @if($item->description)
                                            <p class="text-[13px] text-ink-2 truncate">{{ $item->description }}</p>
                                        @endif
                                    </div>
                                    <p class="text-[17px] text-ink num shrink-0">${{ number_format($item->price, 0) }}</p>
                                    <div class="flex items-center shrink-0 -mr-2">
                                        <a href="{{ route('admin.menu.edit', $item) }}" class="ui-icon-btn" title="編輯" aria-label="編輯 {{ $item->name }}">
                                            <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10"/></svg>
                                        </a>
                                        <form method="POST" action="{{ route('admin.menu.destroy', $item) }}" onsubmit="return confirm('確定刪除「{{ addslashes($item->name) }}」？歷史訂單的品項名稱仍會保留。')" class="contents">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="ui-icon-btn is-danger" title="刪除" aria-label="刪除 {{ $item->name }}">
                                                <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        @endif
    </x-ui.page>
</x-app-layout>
