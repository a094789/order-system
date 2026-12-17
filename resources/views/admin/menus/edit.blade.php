<x-app-layout title="編輯品項">
    <x-ui.page title="編輯品項" :back="route('admin.restaurants.menu.index', $restaurant)" :back-label="$restaurant->name" width="narrow">
<form method="POST" action="{{ route('admin.menu.update', $menu) }}" x-data="{ type: @js(old('type', $menu->type->value)) }" class="ui-card-pad space-y-5">
            @csrf @method('PUT')
            <div>
                <label class="ui-label">名稱 <span class="text-stop">*</span></label>
                <input type="text" name="name" value="{{ old('name', $menu->name) }}" required maxlength="20" class="ui-input">
            </div>
            <div x-data="{ left: {{ 20 - mb_strlen(old('description', $menu->description ?? ''), 'UTF-8') }} }">
                <div class="flex items-center justify-between mb-1">
                    <label class="ui-label !mb-0">描述</label>
                    <span class="text-[13px] num" :class="left <= 5 ? 'text-stop' : 'text-ink-3'" x-text="'剩 ' + left + ' 字'"></span>
                </div>
                <textarea name="description" rows="2" maxlength="20"
                          x-on:input="left = 20 - $el.value.length"
                          class="ui-input">{{ old('description', $menu->description) }}</textarea>
            </div>
            <div>
                <label for="m-type" class="ui-label">商品種類 <span class="text-stop">*</span></label>
                <x-ui.select id="m-type" name="type" x-model="type" required>
                    @foreach(\App\Enums\MenuItemType::cases() as $type)
                        <option value="{{ $type->value }}" @selected(old('type', $menu->type->value) === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </x-ui.select>
                <p class="ui-hint">選「飲料」時，點餐者需選擇甜度與冰塊；選「加價配料」時（例如珍珠 +10），會出現在這間餐廳每杯飲料的加料選項。</p>
            </div>
            @include('admin.menus.partials.drink-options', ['menu' => $menu])
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="ui-label">價格 <span class="text-stop">*</span></label>
                    <input type="number" name="price" value="{{ old('price', (int) $menu->price) }}" step="1" min="0" required class="ui-input">
                </div>
                <div>
                    <label class="ui-label">分類 <span class="font-normal text-ink-3">（點餐頁的分組標題，可留空）</span></label>
                    <input type="text" name="category" value="{{ old('category', $menu->category) }}" maxlength="20" class="ui-input">
                </div>
            </div>
            <div class="flex items-center justify-between gap-3 rounded-[12px] bg-canvas px-4 py-2.5">
                <label for="is_active" class="text-[17px] text-ink">啟用</label>
                <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $menu->is_active) ? 'checked' : '' }} class="ui-switch">
            </div>
            <div class="flex justify-end gap-2 pt-1">
                <a href="{{ route('admin.restaurants.menu.index', $restaurant) }}" class="ui-btn ui-btn-gray">取消</a>
                <button type="submit" class="ui-btn ui-btn-primary">儲存</button>
            </div>
        </form>
    </x-ui.page>
</x-app-layout>