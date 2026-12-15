<x-app-layout>
    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <a href="{{ route('admin.restaurants.menu.index', $restaurant) }}" class="inline-flex items-center gap-1 text-sm text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 mb-4">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            {{ $restaurant->name }} 菜單
        </a>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">編輯菜單項目</h1>

        <form method="POST" action="{{ route('admin.menu.update', $menu) }}" x-data="{ type: @js(old('type', $menu->type->value)) }" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 space-y-4">
            @csrf @method('PUT')
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">名稱 <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $menu->name) }}" required maxlength="20" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2">
            </div>
            <div x-data="{ left: {{ 20 - mb_strlen(old('description', $menu->description ?? ''), 'UTF-8') }} }">
                <div class="flex items-center justify-between mb-1">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">描述</label>
                    <span class="text-xs tabular-nums" :class="left <= 5 ? 'text-red-500' : 'text-gray-400 dark:text-gray-500'" x-text="'剩 ' + left + ' 字'"></span>
                </div>
                <textarea name="description" rows="2" maxlength="20"
                          x-on:input="left = 20 - $el.value.length"
                          class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2">{{ old('description', $menu->description) }}</textarea>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">商品種類 <span class="text-red-500">*</span></label>
                <select name="type" x-model="type" required class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2">
                    @foreach(\App\Enums\MenuItemType::cases() as $type)
                        <option value="{{ $type->value }}" @selected(old('type', $menu->type->value) === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">選「飲料」時，點餐者需選擇甜度與冰塊；選「加價配料」時（例如珍珠 +10），會出現在這間餐廳每杯飲料的加料選項。</p>
            </div>
            @include('admin.menus.partials.drink-options', ['menu' => $menu])
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">價格 <span class="text-red-500">*</span></label>
                    <input type="number" name="price" value="{{ old('price', (int) $menu->price) }}" step="1" min="0" required class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">分類 <span class="text-xs font-normal text-gray-400">（點餐頁的分組標題，可留空）</span></label>
                    <input type="text" name="category" value="{{ old('category', $menu->category) }}" maxlength="20" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2">
                </div>
            </div>
            <div class="flex items-center gap-2">
                <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $menu->is_active) ? 'checked' : '' }} class="rounded-sm">
                <label for="is_active" class="text-sm text-gray-700 dark:text-gray-300">啟用</label>
            </div>
            <div class="flex gap-3">
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2 rounded-lg font-medium">儲存</button>
                <a href="{{ route('admin.restaurants.menu.index', $restaurant) }}" class="bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 px-6 py-2 rounded-lg">取消</a>
            </div>
        </form>
    </div>
</x-app-layout>