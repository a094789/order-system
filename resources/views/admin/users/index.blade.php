<x-app-layout title="用戶管理">
    @php $hasFilters = !empty($search) || ($status ?? '') !== '' || ($role ?? '') !== ''; @endphp
    <x-ui.page title="用戶管理" :back="route('admin.dashboard')" back-label="後台">
        <x-ui.filter :reset="route('admin.users.index')" :active="$hasFilters">
            <div>
                <label for="f-search" class="ui-label">搜尋</label>
                <input id="f-search" type="search" name="search" value="{{ $search ?? '' }}" placeholder="姓名或 Email" class="ui-input">
            </div>
            <div>
                <label for="f-role" class="ui-label">角色</label>
                <select id="f-role" name="role" class="ui-input">
                    <option value="" @selected(($role ?? '') === '')>全部角色</option>
                    <option value="admin" @selected(($role ?? '') === 'admin')>管理員</option>
                    <option value="user" @selected(($role ?? '') === 'user')>一般用戶</option>
                </select>
            </div>
            <div>
                <label for="f-status" class="ui-label">狀態</label>
                <select id="f-status" name="status" class="ui-input">
                    <option value="" @selected(($status ?? '') === '')>全部狀態</option>
                    <option value="active" @selected(($status ?? '') === 'active')>啟用</option>
                    <option value="inactive" @selected(($status ?? '') === 'inactive')>停用</option>
                </select>
            </div>
            @unless($users->isEmpty())
                <x-slot:trailing>
                    <x-ui.per-page :per-page="$perPage ?? 10" :all="$perPageAll ?? false" :options="[10, 20, 50, 100]" />
                </x-slot:trailing>
            @endunless
        </x-ui.filter>

        @if($users->isEmpty())
            <x-ui.empty>@if($search)找不到符合「{{ $search }}」的用戶。@else還沒有用戶。@endif</x-ui.empty>
        @else
            <div class="ui-card">
                @foreach($users as $user)
                    @php $isSelf = $user->id === auth()->id(); @endphp
                    <div class="ui-row flex items-center gap-3 !pr-2">
                        <a href="{{ route('admin.users.edit', $user) }}" class="flex-1 min-w-0 flex items-center gap-3 group">
                            <span @class(['flex size-10 shrink-0 items-center justify-center rounded-full text-[15px] font-semibold',
                                          'bg-fill text-ink-2' => $user->is_active, 'bg-fill text-ink-3' => ! $user->is_active])>{{ $user->initials() }}</span>
                            <span class="min-w-0">
                                <span class="flex items-center gap-2">
                                    <span @class(['text-[17px] truncate group-hover:text-tint', 'text-ink' => $user->is_active, 'text-ink-3' => ! $user->is_active])>{{ $user->name }}</span>
                                    @if($isSelf)<span class="text-[13px] text-ink-2 shrink-0">（你）</span>@endif
                                    @if($user->isAdmin())<span class="ui-badge is-tint">管理員</span>@endif
                                    @unless($user->is_active)<span class="ui-badge">停用</span>@endunless
                                </span>
                                <span class="block text-[13px] text-ink-2 truncate">{{ $user->email }}</span>
                            </span>
                        </a>

                        <span @class(['text-[17px] num shrink-0', 'text-ink' => $user->balance >= 0, 'text-stop' => $user->balance < 0])>${{ number_format($user->balance, 0) }}</span>

                        {{-- 更多動作（iOS 情境選單） --}}
                        <div x-data="{ open: false }" class="relative shrink-0" @keydown.escape="open = false">
                            <button type="button" @click="open = !open" :aria-expanded="open.toString()" class="ui-icon-btn" aria-label="{{ $user->name }} 的更多動作">
                                <svg viewBox="0 0 24 24" fill="currentColor"><circle cx="5.5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="18.5" cy="12" r="1.6"/></svg>
                            </button>
                            <div x-show="open" x-cloak x-transition.opacity.scale.95.origin.top.right @click.outside="open = false"
                                 class="absolute right-0 top-10 z-30 w-52 rounded-[13px] bg-cell ring-1 ring-hairline shadow-[0_10px_40px_rgb(0_0_0/0.2)] overflow-hidden text-[15px]">
                                @if(! $user->isAdmin() && $user->is_active)
                                    <a href="{{ route('admin.users.proxy-order', $user) }}" class="flex items-center justify-between px-4 py-2.5 text-ink hover:bg-fill">代訂餐<flux:icon.shopping-bag variant="outline" class="size-5 text-ink-2" /></a>
                                @endif
                                <a href="{{ route('admin.users.edit', $user) }}" class="flex items-center justify-between px-4 py-2.5 text-ink hover:bg-fill border-t border-hairline">編輯資料<flux:icon.pencil-square variant="outline" class="size-5 text-ink-2" /></a>
                                @unless($isSelf)
                                    <form method="POST" action="{{ route('admin.users.toggle-role', $user) }}" onsubmit="return confirm('確定{{ $user->isAdmin() ? '降為一般用戶' : '設為管理員' }}？')" class="border-t border-hairline">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="w-full flex items-center justify-between px-4 py-2.5 text-ink hover:bg-fill text-left">
                                            {{ $user->isAdmin() ? '降為一般用戶' : '設為管理員' }}<flux:icon.shield-check variant="outline" class="size-5 text-ink-2" />
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.users.toggle-active', $user) }}" onsubmit="return confirm('確定{{ $user->is_active ? '停用' : '啟用' }}此帳號？')" class="border-t border-hairline">
                                        @csrf @method('PATCH')
                                        <button type="submit" @class(['w-full flex items-center justify-between px-4 py-2.5 hover:bg-fill text-left', 'text-stop' => $user->is_active, 'text-ink' => ! $user->is_active])>
                                            {{ $user->is_active ? '停用帳號' : '啟用帳號' }}
                                            @if($user->is_active)<flux:icon.no-symbol variant="outline" class="size-5" />@else<flux:icon.check-circle variant="outline" class="size-5 text-ink-2" />@endif
                                        </button>
                                    </form>
                                @endunless
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if(!($perPageAll ?? false))
                <div class="mt-5">{{ $users->links() }}</div>
            @endif
        @endif
    </x-ui.page>
</x-app-layout>
