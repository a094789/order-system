<x-app-layout title="編輯餐廳">
    <x-ui.page :subtitle="$restaurant->name" :back="route('admin.restaurants.index')" :back-label="'餐廳管理'" width="narrow">
{{-- 主表單：基本資料 + 封面圖片 --}}
        <form method="POST" action="{{ route('admin.restaurants.update', $restaurant) }}" enctype="multipart/form-data" class="ui-card-pad space-y-5 mb-4">
            @csrf @method('PUT')
            <div>
                <label class="ui-label">餐廳名稱 <span class="text-stop">*</span></label>
                <input type="text" name="name" value="{{ old('name', $restaurant->name) }}" required maxlength="20" class="ui-input">
            </div>
            <div>
                <label class="ui-label">店家電話</label>
                <input type="tel" name="phone" value="{{ old('phone', $restaurant->phone) }}" maxlength="20" placeholder="例：02-12345678" class="ui-input">
            </div>
            <div x-data="{ left: {{ 20 - mb_strlen(old('description', $restaurant->description ?? ''), 'UTF-8') }} }">
                <div class="flex items-center justify-between mb-1">
                    <label class="ui-label !mb-0">描述</label>
                    <span class="text-[13px] num" :class="left <= 5 ? 'text-stop' : 'text-ink-3'" x-text="'剩 ' + left + ' 字'"></span>
                </div>
                <textarea name="description" rows="3" maxlength="20"
                          x-on:input="left = 20 - $el.value.length"
                          class="ui-input">{{ old('description', $restaurant->description) }}</textarea>
            </div>
            <div>
                <label class="ui-label">餐廳封面圖片</label>
                @if($restaurant->image_path)
                    <div class="relative inline-block group mb-2">
                        <img src="{{ Storage::url($restaurant->image_path) }}"
                             class="h-24 rounded-lg object-cover cursor-zoom-in hover:opacity-90 transition"
                             onclick="openLightbox('{{ Storage::url($restaurant->image_path) }}', '{{ addslashes($restaurant->name) }}')">
                        <button type="button"
                                onclick="if(confirm('確定刪除封面圖片？')){ document.getElementById('rm_cover').value='1'; this.closest('form').submit(); }"
                                class="absolute -top-1.5 -right-1.5 bg-black/60 hover:bg-stop text-white rounded-full w-6 h-6 flex items-center justify-center sm:opacity-0 sm:group-hover:opacity-100 transition">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <input type="hidden" name="remove_image" id="rm_cover" value="0">
                @endif
                <x-ui.file name="image" class="w-full" />
                <p class="ui-hint">支援 JPG、PNG、WebP，最大 {{ \App\Support\ImageUpload::MAX_MB }}MB</p>
                @error('image') <p class="ui-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="ui-label">公休日</label>
                <div class="flex gap-2 flex-wrap">
                    @foreach(['日','一','二','三','四','五','六'] as $i => $day)
                        <label class="inline-flex items-center h-8 px-3 rounded-[8px] text-[14px] cursor-pointer select-none bg-fill text-ink has-checked:bg-stop-soft has-checked:text-stop has-focus-visible:outline-2 has-focus-visible:outline-tint">
                            <input type="checkbox" name="closed_days[]" value="{{ $i }}"
                                   {{ in_array($i, old('closed_days', $restaurant->closed_days ?? [])) ? 'checked' : '' }} class="sr-only">
                            週{{ $day }}
                        </label>
                    @endforeach
                </div>
                <p class="ui-hint">在公休日新增訂單時會先提醒確認</p>
            </div>
            <div class="flex items-center justify-between gap-3 rounded-[10px] bg-canvas px-4 py-2.5">
                <label for="is_active" class="text-[15px] text-ink">啟用</label>
                <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $restaurant->is_active) ? 'checked' : '' }} class="ui-switch">
            </div>
            <div class="flex justify-end gap-2 pt-1">
                <a href="{{ route('admin.restaurants.index') }}" class="ui-btn ui-btn-gray">取消</a>
                <button type="submit" class="ui-btn ui-btn-primary">儲存</button>
            </div>
        </form>

        {{-- 菜單圖片管理（獨立區塊，避免巢狀表單）--}}
        <div class="ui-card-pad">
            <h2 class="text-sm font-medium text-ink mb-3">菜單圖片（最多 3 張）</h2>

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
                                        class="absolute -top-1.5 -right-1.5 bg-black/60 hover:bg-stop text-white rounded-full w-6 h-6 flex items-center justify-center sm:opacity-0 sm:group-hover:opacity-100 transition">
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
                    <div class="flex flex-wrap items-center gap-3">
                        <label class="ui-btn cursor-pointer has-focus-visible:outline-2 has-focus-visible:outline-tint outline-offset-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0L8 8m4-4l4 4M4 16v3a2 2 0 002 2h12a2 2 0 002-2v-3"/></svg>
                            <span>上傳菜單圖片</span>
                            <x-ui.file name="menu_image" class="sr-only"
                                       onchange="if (this.files.length) { this.previousElementSibling.textContent = '上傳中…'; this.form.submit(); }" />
                        </label>
                        <span class="text-[13px] text-ink-2">已有 {{ $restaurant->menuImages->count() }}/3 張，選好後自動上傳</span>
                    </div>
                    <p class="ui-hint">支援 JPG、PNG、WebP，最大 {{ \App\Support\ImageUpload::MAX_MB }}MB</p>
                    @error('menu_image') <p class="ui-error">{{ $message }}</p> @enderror
                </form>
            @else
                <p class="text-xs text-ink-2">已達上限（3/3），請先刪除再上傳。</p>
            @endif
        </div>
    </x-ui.page>
</x-app-layout>