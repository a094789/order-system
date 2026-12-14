<x-app-layout>
    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <a href="{{ route('admin.restaurants.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 mb-4">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            餐廳管理
        </a>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">編輯餐廳</h1>

        {{-- 主表單：基本資料 + 封面圖片 --}}
        <form method="POST" action="{{ route('admin.restaurants.update', $restaurant) }}" enctype="multipart/form-data" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 space-y-4 mb-4">
            @csrf @method('PUT')
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">餐廳名稱 <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $restaurant->name) }}" required maxlength="20" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">店家電話</label>
                <input type="tel" name="phone" value="{{ old('phone', $restaurant->phone) }}" maxlength="20" placeholder="例：02-12345678" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2">
            </div>
            <div x-data="{ left: {{ 20 - mb_strlen(old('description', $restaurant->description ?? ''), 'UTF-8') }} }">
                <div class="flex items-center justify-between mb-1">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">描述</label>
                    <span class="text-xs tabular-nums" :class="left <= 5 ? 'text-red-500' : 'text-gray-400 dark:text-gray-500'" x-text="'剩 ' + left + ' 字'"></span>
                </div>
                <textarea name="description" rows="3" maxlength="20"
                          x-on:input="left = 20 - $el.value.length"
                          class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2">{{ old('description', $restaurant->description) }}</textarea>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">餐廳封面圖片</label>
                @if($restaurant->image_path)
                    <div class="relative inline-block group mb-2">
                        <img src="{{ Storage::url($restaurant->image_path) }}"
                             class="h-24 rounded-lg object-cover cursor-zoom-in hover:opacity-90 transition"
                             onclick="openLightbox('{{ Storage::url($restaurant->image_path) }}', '{{ addslashes($restaurant->name) }}')">
                        <button type="button"
                                onclick="if(confirm('確定刪除封面圖片？')){ document.getElementById('rm_cover').value='1'; this.closest('form').submit(); }"
                                class="absolute top-1 right-1 bg-red-500 hover:bg-red-600 text-white rounded-full w-5 h-5 flex items-center justify-center opacity-0 group-hover:opacity-100 transition shadow-sm">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <input type="hidden" name="remove_image" id="rm_cover" value="0">
                @endif
                <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="w-full text-sm text-gray-500 dark:text-gray-400">
                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">支援 JPG、PNG、WebP，最大 5MB</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">公休日</label>
                <div class="flex gap-3 flex-wrap">
                    @foreach(['日','一','二','三','四','五','六'] as $i => $day)
                        <label class="flex items-center gap-1.5 text-sm text-gray-700 dark:text-gray-300 cursor-pointer select-none">
                            <input type="checkbox" name="closed_days[]" value="{{ $i }}"
                                   {{ in_array($i, old('closed_days', $restaurant->closed_days ?? [])) ? 'checked' : '' }}
                                   class="rounded-sm border-gray-300 dark:border-gray-600 text-indigo-600">
                            <span>週{{ $day }}</span>
                        </label>
                    @endforeach
                </div>
                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">排程至公休日時將提示確認</p>
            </div>
            <div class="flex items-center gap-2">
                <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $restaurant->is_active) ? 'checked' : '' }} class="rounded-sm">
                <label for="is_active" class="text-sm text-gray-700 dark:text-gray-300">啟用</label>
            </div>
            <div class="flex gap-3">
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2 rounded-lg font-medium">儲存</button>
                <a href="{{ route('admin.restaurants.index') }}" class="bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 px-6 py-2 rounded-lg">取消</a>
            </div>
        </form>

        {{-- 菜單圖片管理（獨立區塊，避免巢狀表單）--}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
            <h2 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">菜單圖片（最多 3 張）</h2>

            @if($restaurant->menuImages->isNotEmpty())
                <div class="flex gap-3 flex-wrap mb-4">
                    @foreach($restaurant->menuImages as $img)
                        @php $imgUrl = Storage::url($img->image_path); @endphp
                        <div class="relative group">
                            <img src="{{ $imgUrl }}"
                                 class="w-24 h-24 rounded-lg object-cover cursor-zoom-in hover:opacity-90 transition"
                                 onclick="openLightbox('{{ $imgUrl }}', '菜單')">
                            <form method="POST"
                                  action="{{ route('admin.restaurants.menu-images.destroy', [$restaurant, $img]) }}"
                                  onsubmit="return confirm('刪除此圖片？')">
                                @csrf @method('DELETE')
                                <button type="submit"
                                        class="absolute top-1 right-1 bg-red-500 hover:bg-red-600 text-white rounded-full w-5 h-5 flex items-center justify-center opacity-0 group-hover:opacity-100 transition shadow-sm">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif

            @if($restaurant->menuImages->count() < 3)
                <form method="POST"
                      action="{{ route('admin.restaurants.menu-images.store', $restaurant) }}"
                      enctype="multipart/form-data">
                    @csrf
                    <div class="flex items-center gap-3">
                        <input type="file" name="menu_image" accept="image/jpeg,image/png,image/webp"
                               class="text-sm text-gray-500 dark:text-gray-400"
                               onchange="this.form.submit()">
                        <span class="text-xs text-gray-400 dark:text-gray-500">
                            {{ $restaurant->menuImages->count() }}/3 張，選取後自動上傳
                        </span>
                    </div>
                    @error('menu_image') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </form>
            @else
                <p class="text-xs text-gray-500 dark:text-gray-400">已達上限（3/3），請先刪除再上傳。</p>
            @endif
        </div>
    </div>
</x-app-layout>