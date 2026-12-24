<x-app-layout title="新增餐廳">
    <x-ui.page :back="route('admin.restaurants.index')" :back-label="'餐廳管理'" width="narrow">
<form method="POST" action="{{ route('admin.restaurants.store') }}" enctype="multipart/form-data" class="ui-card-pad space-y-5">
            @csrf
            <div>
                <label class="ui-label">餐廳名稱 <span class="text-stop">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" required maxlength="20" class="ui-input">
            </div>
            <div>
                <label class="ui-label">店家電話</label>
                <input type="tel" name="phone" value="{{ old('phone') }}" maxlength="20" placeholder="例：02-12345678" class="ui-input">
            </div>
            <div x-data="{ left: {{ 20 - mb_strlen(old('description', ''), 'UTF-8') }} }">
                <div class="flex items-center justify-between mb-1">
                    <label class="ui-label !mb-0">描述</label>
                    <span class="text-[13px] num" :class="left <= 5 ? 'text-stop' : 'text-ink-3'" x-text="'剩 ' + left + ' 字'"></span>
                </div>
                <textarea name="description" rows="3" maxlength="20"
                          x-on:input="left = 20 - $el.value.length"
                          class="ui-input">{{ old('description') }}</textarea>
            </div>
            <div>
                <label class="ui-label">餐廳封面圖片</label>
                <x-ui.file name="image" class="w-full" />
                <p class="ui-hint">支援 JPG、PNG、WebP，最大 {{ \App\Support\ImageUpload::MAX_MB }}MB</p>
                @error('image') <p class="ui-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="ui-label">菜單圖片（最多 3 張）</label>
                <x-ui.file name="menu_images[]" multiple class="w-full" />
                <p class="ui-hint">可一次選取 1–3 張，支援 JPG、PNG、WebP，每張最大 {{ \App\Support\ImageUpload::MAX_MB }}MB</p>
                @error('menu_images') <p class="ui-error">{{ $message }}</p> @enderror
                @error('menu_images.*') <p class="ui-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="ui-label">公休日</label>
                <div class="flex gap-2 flex-wrap">
                    @foreach(['日','一','二','三','四','五','六'] as $i => $day)
                        <label class="inline-flex items-center h-8 px-3 rounded-[8px] text-[14px] cursor-pointer select-none bg-fill text-ink has-checked:bg-stop-soft has-checked:text-stop has-focus-visible:outline-2 has-focus-visible:outline-tint">
                            <input type="checkbox" name="closed_days[]" value="{{ $i }}"
                                   {{ in_array($i, old('closed_days', [])) ? 'checked' : '' }} class="sr-only">
                            週{{ $day }}
                        </label>
                    @endforeach
                </div>
                <p class="ui-hint">在公休日新增訂單時會先提醒確認</p>
            </div>
            <div class="flex items-center justify-between gap-3 rounded-[10px] bg-canvas px-4 py-2.5">
                <label for="is_active" class="text-[15px] text-ink">啟用</label>
                <input type="checkbox" name="is_active" id="is_active" value="1" checked class="ui-switch">
            </div>
            <div class="flex justify-end gap-2 pt-1">
                <a href="{{ route('admin.restaurants.index') }}" class="ui-btn ui-btn-gray">取消</a>
                <button type="submit" class="ui-btn ui-btn-primary">新增</button>
            </div>
        </form>
    </x-ui.page>
</x-app-layout>