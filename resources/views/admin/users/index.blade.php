<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">用戶管理</h1>

        @php $hasFilters = !empty($search) || ($status ?? '') !== '' || ($role ?? '') !== ''; @endphp
        <div x-data="{ open: {{ $hasFilters ? 'true' : 'false' }} }" class="mb-4">
            <button type="button" @click="open = !open"
                    class="flex items-center gap-2 px-4 py-2 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/80 transition-all duration-200 shadow-xs">
                <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707L13 13.414V19a1 1 0 01-.553.894l-4 2A1 1 0 017 21v-7.586L3.293 6.707A1 1 0 013 6V4z"/>
                </svg>
                <span x-text="open ? '收起篩選' : '展開篩選'"></span>
                <svg class="w-4 h-4 text-gray-400 transition-transform duration-200" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
            <form method="GET" x-show="open" x-transition style="display:none"
                  class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-xs p-5 mt-3">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">搜尋</label>
                        <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="搜尋姓名或 Email..."
                               class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">角色</label>
                        <select name="role" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                            <option value="" {{ ($role ?? '') === '' ? 'selected' : '' }}>全部角色</option>
                            <option value="admin" {{ ($role ?? '') === 'admin' ? 'selected' : '' }}>管理員</option>
                            <option value="user" {{ ($role ?? '') === 'user' ? 'selected' : '' }}>一般用戶</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">狀態</label>
                        <select name="status" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                            <option value="" {{ ($status ?? '') === '' ? 'selected' : '' }}>全部狀態</option>
                            <option value="active" {{ ($status ?? '') === 'active' ? 'selected' : '' }}>啟用</option>
                            <option value="inactive" {{ ($status ?? '') === 'inactive' ? 'selected' : '' }}>停用</option>
                        </select>
                    </div>
                </div>
                <div class="flex gap-3 mt-4 pt-4 border-t border-gray-100 dark:border-gray-700">
                    <button type="submit" class="flex items-center gap-2 px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-sm font-medium transition-colors duration-200">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        開始篩選
                    </button>
                    <a href="{{ route('admin.users.index') }}" class="flex items-center gap-2 px-5 py-2 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-xl text-sm font-medium transition-colors duration-200">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        重置篩選
                    </a>
                </div>
            </form>
        </div>

        @if($users->isEmpty())
            <p class="text-gray-500 dark:text-gray-400">@if($search)找不到符合「{{ $search }}」的用戶。@else尚無用戶。@endif</p>
        @else
            <div class="flex justify-end items-center gap-2 mb-3">
                <span class="text-sm text-gray-500 dark:text-gray-400">每頁顯示：</span>
                <select onchange="changePerPage(this.value)" class="border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-1.5 text-sm">
                    <option value="10"  {{ (!($perPageAll??false)&&($perPage??10)==10)  ? 'selected' : '' }}>10 筆</option>
                    <option value="20"  {{ (!($perPageAll??false)&&($perPage??10)==20)  ? 'selected' : '' }}>20 筆</option>
                    <option value="50"  {{ (!($perPageAll??false)&&($perPage??10)==50)  ? 'selected' : '' }}>50 筆</option>
                    <option value="100" {{ (!($perPageAll??false)&&($perPage??10)==100) ? 'selected' : '' }}>100 筆</option>
                    <option value="all" {{ ($perPageAll??false) ? 'selected' : '' }}>全部顯示</option>
                </select>
            </div>

            {{-- ===== 手機版：折疊卡片 ===== --}}
            <div class="sm:hidden space-y-2">
                @foreach($users as $user)
                    <div x-data="{ open: false }" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-hidden">
                        {{-- 收折狀態：只顯示名稱 + 角色 --}}
                        <button type="button" @click="open = !open"
                                class="w-full flex items-center justify-between px-4 py-3 text-left">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="min-w-0">
                                    <p class="font-medium text-gray-900 dark:text-white truncate">
                                        {{ $user->name }}
                                        @if($user->id === auth()->id())
                                            <span class="text-xs text-blue-500 font-normal ml-1">(你)</span>
                                        @endif
                                    </p>
                                </div>
                                @if($user->isAdmin())
                                    <span class="shrink-0 bg-purple-100 dark:bg-purple-900 text-purple-700 dark:text-purple-300 text-xs px-2 py-0.5 rounded-full">管理員</span>
                                @else
                                    <span class="shrink-0 bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400 text-xs px-2 py-0.5 rounded-full">一般用戶</span>
                                @endif
                            </div>
                            <svg class="shrink-0 w-4 h-4 text-gray-400 ml-2 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        {{-- 展開詳情 --}}
                        <div x-show="open" x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 -translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             class="border-t border-gray-100 dark:border-gray-700 px-4 pb-4 pt-3 space-y-3"
                             style="display:none">
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $user->email }}</p>

                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-500 dark:text-gray-400">餘額</span>
                                <span class="font-semibold text-gray-900 dark:text-white">NT${{ number_format($user->balance, 0) }}</span>
                            </div>

                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-500 dark:text-gray-400">啟用狀態</span>
                                @if($user->id === auth()->id())
                                    <span title="無法停用自己" class="relative inline-flex h-6 w-11 items-center rounded-full bg-green-500 opacity-40 cursor-not-allowed">
                                        <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow-sm translate-x-6"></span>
                                    </span>
                                @else
                                    <form method="POST" action="{{ route('admin.users.toggle-active', $user) }}"
                                          onsubmit="return confirm('確定{{ $user->is_active ? '停用' : '啟用' }}此帳號？')">
                                        @csrf @method('PATCH')
                                        <button type="submit" title="{{ $user->is_active ? '點擊停用' : '點擊啟用' }}"
                                                class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors duration-200 focus:outline-hidden focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 {{ $user->is_active ? 'bg-green-500' : 'bg-gray-300 dark:bg-gray-600' }}">
                                            <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow-sm transition-transform duration-200 {{ $user->is_active ? 'translate-x-6' : 'translate-x-1' }}"></span>
                                        </button>
                                    </form>
                                @endif
                            </div>

                            <div class="flex items-center gap-2 pt-1">
                                {{-- 角色切換 --}}
                                @if($user->id === auth()->id())
                                    <span title="無法變更自己的角色" class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-300 dark:text-gray-600 cursor-not-allowed opacity-40">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                        </svg>
                                    </span>
                                @else
                                    <form method="POST" action="{{ route('admin.users.toggle-role', $user) }}"
                                          onsubmit="return confirm('確定{{ $user->isAdmin() ? '降為一般用戶' : '設為管理員' }}？')"
                                          class="contents">
                                        @csrf @method('PATCH')
                                        <button type="submit"
                                                title="{{ $user->isAdmin() ? '降為一般用戶' : '設為管理員' }}"
                                                class="inline-flex items-center justify-center w-9 h-9 rounded-xl border transition-all duration-200 transform group hover:shadow-md hover:scale-105 focus:outline-hidden focus:ring-2 focus:ring-opacity-50 {{ $user->isAdmin() ? 'border-orange-200 dark:border-orange-700 text-orange-600 dark:text-orange-400 bg-orange-50 dark:bg-orange-900/20 hover:bg-orange-100 dark:hover:bg-orange-900/30 hover:border-orange-300 focus:ring-orange-500' : 'border-purple-200 dark:border-purple-700 text-purple-600 dark:text-purple-400 bg-purple-50 dark:bg-purple-900/20 hover:bg-purple-100 dark:hover:bg-purple-900/30 hover:border-purple-300 focus:ring-purple-500' }}">
                                            @if($user->isAdmin())
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                                </svg>
                                            @else
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                                </svg>
                                            @endif
                                        </button>
                                    </form>
                                @endif

                                {{-- 代訂餐 --}}
                                @if(!$user->isAdmin() && $user->is_active)
                                    <a href="{{ route('admin.users.proxy-order', $user) }}"
                                       title="代訂餐"
                                       class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-indigo-200 dark:border-indigo-700 text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 hover:bg-indigo-100 dark:hover:bg-indigo-900/30 hover:border-indigo-300 dark:hover:border-indigo-600 hover:shadow-md hover:scale-105 focus:outline-hidden focus:ring-2 focus:ring-indigo-500 focus:ring-opacity-50 transition-all duration-200 transform group">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                                        </svg>
                                    </a>
                                @else
                                    <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-300 dark:text-gray-600 cursor-default">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                                        </svg>
                                    </span>
                                @endif

                                {{-- 編輯用戶 --}}
                                <a href="{{ route('admin.users.edit', $user) }}"
                                   title="編輯用戶"
                                   class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-teal-200 dark:border-teal-700 text-teal-600 dark:text-teal-400 bg-teal-50 dark:bg-teal-900/20 hover:bg-teal-100 dark:hover:bg-teal-900/30 hover:border-teal-300 dark:hover:border-teal-600 hover:shadow-md hover:scale-105 focus:outline-hidden focus:ring-2 focus:ring-teal-500 focus:ring-opacity-50 transition-all duration-200 transform group">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- ===== 桌面版：表格 ===== --}}
            <div class="hidden sm:block bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-hidden">
                <table class="w-full text-sm table-fixed">
                    <colgroup>
                        <col style="width:30%">
                        <col style="width:15%">
                        <col style="width:15%">
                        <col style="width:10%">
                        <col style="width:30%">
                    </colgroup>
                    <thead class="bg-gray-50 dark:bg-gray-700 text-gray-500 dark:text-gray-400 text-xs uppercase">
                        <tr>
                            <th class="px-4 py-3 text-left">用戶</th>
                            <th class="px-4 py-3 text-left">角色</th>
                            <th class="px-4 py-3 text-right">餘額</th>
                            <th class="px-4 py-3 text-center">啟用</th>
                            <th class="px-4 py-3 text-center">操作</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($users as $user)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <td class="px-4 py-3">
                                    <p class="font-medium text-gray-900 dark:text-white truncate">
                                        {{ $user->name }}
                                        @if($user->id === auth()->id())
                                            <span class="text-xs text-blue-500 font-normal ml-1">(你)</span>
                                        @endif
                                    </p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ $user->email }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    @if($user->isAdmin())
                                        <span class="bg-purple-100 dark:bg-purple-900 text-purple-700 dark:text-purple-300 text-xs px-2 py-0.5 rounded-full">管理員</span>
                                    @else
                                        <span class="bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400 text-xs px-2 py-0.5 rounded-full">一般用戶</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right font-medium text-gray-900 dark:text-white">NT${{ number_format($user->balance, 0) }}</td>
                                <td class="px-4 py-3 text-center">
                                    @if($user->id === auth()->id())
                                        <span title="無法停用自己" class="relative inline-flex h-6 w-11 items-center rounded-full bg-green-500 opacity-40 cursor-not-allowed">
                                            <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow-sm translate-x-6"></span>
                                        </span>
                                    @else
                                        <form method="POST" action="{{ route('admin.users.toggle-active', $user) }}"
                                              onsubmit="return confirm('確定{{ $user->is_active ? '停用' : '啟用' }}此帳號？')">
                                            @csrf @method('PATCH')
                                            <button type="submit" title="{{ $user->is_active ? '點擊停用' : '點擊啟用' }}"
                                                    class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors duration-200 focus:outline-hidden focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 {{ $user->is_active ? 'bg-green-500' : 'bg-gray-300 dark:bg-gray-600' }}">
                                                <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow-sm transition-transform duration-200 {{ $user->is_active ? 'translate-x-6' : 'translate-x-1' }}"></span>
                                            </button>
                                        </form>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-center gap-2">
                                        @if($user->id === auth()->id())
                                            <span title="無法變更自己的角色" class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-300 dark:text-gray-600 cursor-not-allowed opacity-40">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                                </svg>
                                            </span>
                                        @else
                                            <form method="POST" action="{{ route('admin.users.toggle-role', $user) }}"
                                                  onsubmit="return confirm('確定{{ $user->isAdmin() ? '降為一般用戶' : '設為管理員' }}？')"
                                                  class="contents">
                                                @csrf @method('PATCH')
                                                <button type="submit"
                                                        title="{{ $user->isAdmin() ? '降為一般用戶' : '設為管理員' }}"
                                                        class="inline-flex items-center justify-center w-9 h-9 rounded-xl border transition-all duration-200 transform group hover:shadow-md hover:scale-105 focus:outline-hidden focus:ring-2 focus:ring-opacity-50 {{ $user->isAdmin() ? 'border-orange-200 dark:border-orange-700 text-orange-600 dark:text-orange-400 bg-orange-50 dark:bg-orange-900/20 hover:bg-orange-100 dark:hover:bg-orange-900/30 hover:border-orange-300 focus:ring-orange-500' : 'border-purple-200 dark:border-purple-700 text-purple-600 dark:text-purple-400 bg-purple-50 dark:bg-purple-900/20 hover:bg-purple-100 dark:hover:bg-purple-900/30 hover:border-purple-300 focus:ring-purple-500' }}">
                                                    @if($user->isAdmin())
                                                        <svg class="w-4 h-4 group-hover:scale-110 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                                        </svg>
                                                    @else
                                                        <svg class="w-4 h-4 group-hover:scale-110 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                                        </svg>
                                                    @endif
                                                </button>
                                            </form>
                                        @endif

                                        @if(!$user->isAdmin() && $user->is_active)
                                            <a href="{{ route('admin.users.proxy-order', $user) }}"
                                               title="代訂餐"
                                               class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-indigo-200 dark:border-indigo-700 text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 hover:bg-indigo-100 dark:hover:bg-indigo-900/30 hover:border-indigo-300 dark:hover:border-indigo-600 hover:shadow-md hover:scale-105 focus:outline-hidden focus:ring-2 focus:ring-indigo-500 focus:ring-opacity-50 transition-all duration-200 transform group">
                                                <svg class="w-4 h-4 group-hover:scale-110 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                                                </svg>
                                            </a>
                                        @else
                                            <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-300 dark:text-gray-600 cursor-default">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                                                </svg>
                                            </span>
                                        @endif

                                        {{-- 編輯用戶 --}}
                                        <a href="{{ route('admin.users.edit', $user) }}"
                                           title="編輯用戶"
                                           class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-teal-200 dark:border-teal-700 text-teal-600 dark:text-teal-400 bg-teal-50 dark:bg-teal-900/20 hover:bg-teal-100 dark:hover:bg-teal-900/30 hover:border-teal-300 dark:hover:border-teal-600 hover:shadow-md hover:scale-105 focus:outline-hidden focus:ring-2 focus:ring-teal-500 focus:ring-opacity-50 transition-all duration-200 transform group">
                                            <svg class="w-4 h-4 group-hover:scale-110 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if(!($perPageAll??false))
                <div class="mt-4">{{ $users->links() }}</div>
            @endif
        @endif
    </div>
</x-app-layout>

<script>
function changePerPage(val) {
    const url = new URL(window.location.href);
    url.searchParams.set('per_page', val);
    window.location.href = url.toString();
}
</script>