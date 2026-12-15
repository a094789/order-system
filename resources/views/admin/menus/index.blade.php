<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <a href="{{ route('admin.restaurants.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 mb-4">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            餐廳管理
        </a>
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $restaurant->name }} 菜單</h1>
            <a href="{{ route('admin.restaurants.menu.create', $restaurant) }}" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg text-sm font-medium">新增品項</a>
        </div>

        @if($menuItems->isEmpty())
            <p class="text-gray-500 dark:text-gray-400">尚無菜單項目。</p>
        @else
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700 text-gray-500 dark:text-gray-400 text-xs uppercase">
                        <tr>
                            <th class="px-4 py-3 text-left">名稱</th>
                            <th class="px-4 py-3 text-left">種類／分類</th>
                            <th class="px-4 py-3 text-right">價格</th>
                            <th class="px-4 py-3 text-left">狀態</th>
                            <th class="px-4 py-3 text-left">操作</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($menuItems as $item)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        @if($item->image_path)
                                            <img src="{{ Storage::url($item->image_path) }}"
                                                 class="w-10 h-10 rounded-lg object-cover cursor-zoom-in hover:opacity-80 transition"
                                                 @click="$dispatch('open-lightbox', { src: '{{ Storage::url($item->image_path) }}', alt: '{{ $item->name }}' })">
                                        @endif
                                        <p class="font-medium text-gray-900 dark:text-white">{{ $item->name }}</p>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-400">
                                    <span class="{{ $item->isDrink() ? 'bg-sky-100 dark:bg-sky-900 text-sky-700 dark:text-sky-300' : ($item->isTopping() ? 'bg-pink-100 dark:bg-pink-900 text-pink-700 dark:text-pink-300' : 'bg-amber-100 dark:bg-amber-900 text-amber-700 dark:text-amber-300') }} text-xs px-2 py-0.5 rounded-full">{{ $item->type->label() }}</span>
                                    @if($item->category)<span class="ml-1">{{ $item->category }}</span>@endif
                                </td>
                                <td class="px-4 py-3 text-right font-medium text-gray-900 dark:text-white">NT${{ number_format($item->price, 0) }}</td>
                                <td class="px-4 py-3">
                                    @if($item->is_active)
                                        <span class="bg-green-100 dark:bg-green-900 text-green-700 dark:text-green-300 text-xs px-2 py-0.5 rounded-full">啟用</span>
                                    @else
                                        <span class="bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400 text-xs px-2 py-0.5 rounded-full">停用</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <a href="{{ route('admin.menu.edit', $item) }}" class="text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200" title="編輯">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </a>
                                        <form method="POST" action="{{ route('admin.menu.destroy', $item) }}" onsubmit="return confirm('確定刪除？歷史訂單品項名稱仍會保留。')" class="flex items-center">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="text-red-500 dark:text-red-400 hover:text-red-700 dark:hover:text-red-200" title="刪除">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-app-layout>