<x-app-layout title="用戶管理">
    @php $hasFilters = !empty($search) || ($status ?? '') !== '' || ($role ?? '') !== ''; @endphp
    <x-ui.page :back="route('admin.dashboard')" back-label="後台">
        <x-ui.filter :reset="route('admin.users.index')" :active="$hasFilters" live="#user-list">
            <div>
                <label for="f-search" class="ui-label">搜尋</label>
                <input id="f-search" type="search" name="search" value="{{ $search ?? '' }}" placeholder="姓名或 Email" class="ui-input">
            </div>
            <div>
                <label for="f-role" class="ui-label">角色</label>
                <x-ui.select id="f-role" name="role">
                    <option value="" @selected(($role ?? '') === '')>全部角色</option>
                    <option value="admin" @selected(($role ?? '') === 'admin')>管理員</option>
                    <option value="user" @selected(($role ?? '') === 'user')>一般用戶</option>
                </x-ui.select>
            </div>
            <div>
                <label for="f-status" class="ui-label">狀態</label>
                <x-ui.select id="f-status" name="status">
                    <option value="" @selected(($status ?? '') === '')>全部狀態</option>
                    <option value="active" @selected(($status ?? '') === 'active')>啟用</option>
                    <option value="inactive" @selected(($status ?? '') === 'inactive')>停用</option>
                </x-ui.select>
            </div>
            <x-slot:trailing>
                <x-ui.per-page :per-page="$perPage ?? 10" :all="$perPageAll ?? false" :options="[10, 20, 50, 100]" />
            </x-slot:trailing>
        </x-ui.filter>

        {{-- 即時搜尋會整塊換掉 --}}
        <div id="user-list" aria-live="polite">
        @if($users->isEmpty())
            <x-ui.empty>@if($search)找不到符合「{{ $search }}」的用戶。@elseif($hasFilters)沒有符合篩選條件的用戶。@else還沒有用戶。@endif</x-ui.empty>
        @else
            <div class="ui-card">
                @foreach($users as $user)
                    @php $isSelf = $user->id === auth()->id(); @endphp
                    <div class="ui-row flex items-center gap-3 !pr-2">
                        <a href="{{ route('admin.users.edit', $user) }}" class="flex-1 min-w-0 flex items-center gap-3 group">
                            <span @class(['ui-avatar', 'is-off' => ! $user->is_active])>{{ $user->initials() }}</span>
                            <span class="min-w-0">
                                <span class="flex items-center gap-2">
                                    <span @class(['text-[15px] truncate group-hover:text-tint', 'text-ink' => $user->is_active, 'text-ink-3' => ! $user->is_active])>{{ $user->name }}</span>
                                    @if($isSelf)<span class="text-[13px] text-ink-2 shrink-0">（你）</span>@endif
                                    @if($user->isAdmin())<span class="ui-badge is-tint">管理員</span>@endif
                                    @if($user->isSso())<span class="ui-badge">學校帳號</span>@endif
                                    @unless($user->is_active)<span class="ui-badge">停用</span>@endunless
                                </span>
                                <span class="block text-[13px] text-ink-2 truncate">{{ $user->email }}{{ $user->sso_unit ? '・'.$user->sso_unit : '' }}</span>
                            </span>
                        </a>

                        <span @class(['text-[15px] num shrink-0', 'text-ink' => $user->balance >= 0, 'text-stop' => $user->balance < 0])>${{ number_format($user->balance, 0) }}</span>

                        {{-- 更多動作 --}}
                        <div x-data="{ open: false }" class="relative shrink-0" @keydown.escape="open = false">
                            <button type="button" @click="open = !open" :aria-expanded="open.toString()" class="ui-icon-btn" aria-label="{{ $user->name }} 的更多動作">
                                <svg viewBox="0 0 24 24" fill="currentColor"><circle cx="5.5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="18.5" cy="12" r="1.6"/></svg>
                            </button>
                            <div x-show="open" x-cloak x-transition.opacity.scale.95.origin.top.right @click.outside="open = false"
                                 class="ui-menu right-0 top-9">
                                @if(! $user->isAdmin() && $user->is_active)
                                    <a href="{{ route('admin.users.proxy-order', $user) }}" class="ui-menu-item"><x-ui.icon name="bag" />代訂餐</a>
                                @endif
                                <a href="{{ route('admin.users.edit', $user) }}" class="ui-menu-item"><x-ui.icon name="edit" />編輯資料</a>
                                @unless($isSelf)
                                    <form method="POST" action="{{ route('admin.users.toggle-role', $user) }}" onsubmit="return confirm('確定{{ $user->isAdmin() ? '降為一般用戶' : '設為管理員' }}？')">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="ui-menu-item"><x-ui.icon name="shield" />{{ $user->isAdmin() ? '降為一般用戶' : '設為管理員' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.users.toggle-active', $user) }}" onsubmit="return confirm('確定{{ $user->is_active ? '停用' : '啟用' }}此帳號？')">
                                        @csrf @method('PATCH')
                                        <button type="submit" @class(['ui-menu-item', 'is-danger' => $user->is_active])>
                                            @if($user->is_active)<x-ui.icon name="ban" />@else<x-ui.icon name="check" />@endif{{ $user->is_active ? '停用帳號' : '啟用帳號' }}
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
        </div>
    </x-ui.page>
</x-app-layout>
