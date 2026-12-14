<x-app-layout>
    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <a href="{{ route('admin.users.index') }}"
           class="inline-flex items-center gap-1 text-sm text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 mb-5 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            返回用戶管理
        </a>

        <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">編輯用戶：{{ $user->name }}</h1>

        <form method="POST" action="{{ route('admin.users.update', $user) }}"
              class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 space-y-5">
            @csrf
            @method('PATCH')

            {{-- 姓名 --}}
            <div>
                <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    姓名 <span class="text-red-500">*</span>
                </label>
                <input type="text" id="name" name="name"
                       value="{{ old('name', $user->name) }}"
                       required
                       class="w-full border rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-colors @error('name') border-red-500 @else border-gray-300 dark:border-gray-600 @enderror">
                @error('name')
                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                @enderror
            </div>

            {{-- Email --}}
            <div>
                <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Email <span class="text-red-500">*</span>
                </label>
                <input type="email" id="email" name="email"
                       value="{{ old('email', $user->email) }}"
                       required
                       class="w-full border rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-colors @error('email') border-red-500 @else border-gray-300 dark:border-gray-600 @enderror">
                @error('email')
                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                @enderror
            </div>

            {{-- 新密碼 --}}
            <div>
                <label for="password" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    新密碼 <span class="text-xs text-gray-400 font-normal">（留空不修改）</span>
                </label>
                <input type="password" id="password" name="password"
                       autocomplete="new-password"
                       class="w-full border rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-colors @error('password') border-red-500 @else border-gray-300 dark:border-gray-600 @enderror">
                <p class="mt-1.5 text-xs text-gray-400 dark:text-gray-500">
                    至少 8 個字元，需包含大寫字母、小寫字母、數字、特殊符號四類中的至少三類。
                </p>
                @error('password')
                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                @enderror
            </div>

            {{-- 確認密碼 --}}
            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    確認新密碼
                </label>
                <input type="password" id="password_confirmation" name="password_confirmation"
                       autocomplete="new-password"
                       class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-colors">
            </div>

            <div class="flex gap-3 pt-2 border-t border-gray-100 dark:border-gray-700">
                <button type="submit"
                        class="px-6 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium transition-colors duration-200 shadow-xs">
                    儲存變更
                </button>
                <a href="{{ route('admin.users.index') }}"
                   class="px-6 py-2 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-lg text-sm font-medium transition-colors duration-200">
                    取消
                </a>
            </div>
        </form>
    </div>
</x-app-layout>