<x-app-layout title="登入例外">
    <x-ui.page :back="route('admin.dashboard')" back-label="後台" subtitle="學校帳號只開放一級單位 {{ $units }} 的教職員登入，底下的二級單位都包含在內。其他教職員登入時可以送出申請，核准後就會加入名單。">
        @unless($ssoEnabled)
            <p class="ui-card-pad mb-5 text-[14px] text-ink-2">學校登入還沒啟用，名單可以先建立，啟用後就會生效。</p>
        @endunless
        @if($pending->isNotEmpty())
            <section class="mb-8">
                <h2 class="ui-section">待審核・{{ $pending->count() }} 件</h2>
                <div class="ui-card">
                    @foreach($pending as $r)
                        <div class="ui-row flex flex-wrap items-end gap-x-4 gap-y-3">
                            <div class="flex-1 min-w-56">
                                <p class="flex flex-wrap items-center gap-x-2"><span class="text-[15px] font-medium text-ink">{{ $r->name }}</span><span class="text-[14px] text-ink-2 break-all">{{ $r->account }}</span></p>
                                <p class="mt-0.5 text-[14px] text-ink break-words">{{ $r->reason }}</p>
                                <p class="text-[13px] text-ink-2 num">{{ $r->unit ?: '單位未提供' }}・{{ $r->created_at->format('n/j H:i') }} 申請</p>
                            </div>
                            <form id="approve-{{ $r->id }}" method="POST" action="{{ route('admin.sso-exceptions.approve', $r) }}">
                                @csrf
                                <label for="until-{{ $r->id }}" class="ui-label">到期日（可留空）</label>
                                <input id="until-{{ $r->id }}" type="date" name="expires_on" min="{{ today()->toDateString() }}" class="ui-input">
                                @error('expires_on', 'request'.$r->id) <p class="ui-error">{{ $message }}</p> @enderror
                            </form>
                            <div class="flex gap-2">
                                <button type="submit" form="approve-{{ $r->id }}" class="ui-btn ui-btn-primary" aria-label="核准 {{ $r->name }}">核准</button>
                                <form method="POST" action="{{ route('admin.sso-exceptions.reject', $r) }}" onsubmit="return confirm(@js('確定拒絕 '.$r->name.' 的申請？'))">
                                    @csrf
                                    <button type="submit" class="ui-btn ui-btn-danger" aria-label="拒絕 {{ $r->name }}">拒絕</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="grid lg:grid-cols-[22rem_1fr] gap-6 items-start">
            <section>
                <h2 class="ui-section">手動加入</h2>
                <form method="POST" action="{{ route('admin.sso-exceptions.store') }}" class="ui-card-pad space-y-4">
                    @csrf
                    <div>
                        <label for="e-account" class="ui-label">學校帳號 <span class="text-stop">*</span></label>
                        <input id="e-account" type="text" name="account" value="{{ old('account') }}" required maxlength="100" autocapitalize="none" spellcheck="false" autocomplete="off" placeholder="@cyut.edu.tw 前面的部分" class="ui-input">
                        @error('account') <p class="ui-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="e-note" class="ui-label">原因</label>
                        <input id="e-note" type="text" name="note" value="{{ old('note') }}" maxlength="100" placeholder="例：支援圖資處專案" class="ui-input">
                        @error('note') <p class="ui-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="e-expires" class="ui-label">到期日</label>
                        <input id="e-expires" type="date" name="expires_on" value="{{ old('expires_on') }}" min="{{ today()->toDateString() }}" class="ui-input">
                        <p class="ui-hint">當天仍可登入，留空表示不限期。</p>
                        @error('expires_on') <p class="ui-error">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="ui-btn ui-btn-primary w-full">加入</button>
                </form>
            </section>

            <section class="min-w-0">
                <h2 class="ui-section">例外名單・{{ $exceptions->count() }} 人</h2>
                @if($exceptions->isEmpty())
                    <x-ui.empty>名單是空的，目前只有 {{ $units }} 的教職員可以登入。</x-ui.empty>
                @else
                    <div class="ui-card">
                        @foreach($exceptions as $e)
                            <div class="ui-row flex items-center gap-3">
                                <div class="flex-1 min-w-0">
                                    <p class="flex flex-wrap items-center gap-2">
                                        <span class="text-[15px] text-ink break-all">{{ $e->account }}</span>
                                        <span class="text-[14px] text-ink-2">{{ $e->user?->name ?? ($e->request ? $e->request->name.'（尚未登入過）' : '尚未登入過') }}</span>
                                        @if($e->isExpired())<span class="ui-badge">已到期</span>
                                        @elseif($e->expires_on)<span class="ui-badge is-tint num">到 {{ $e->expires_on->format('Y/n/j') }}</span>@endif
                                    </p>
                                    @if($e->note)<p class="mt-0.5 text-[13px] text-ink-2 break-words">{{ $e->note }}</p>@endif
                                    <p class="text-[13px] text-ink-3 num">{{ $e->created_at->format('Y/n/j') }}@if($e->creator)・{{ $e->creator->name }} 加入@endif</p>
                                </div>
                                <form method="POST" action="{{ route('admin.sso-exceptions.destroy', $e) }}" onsubmit="return confirm(@js('確定將 '.$e->account.' 移出名單？'))">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="ui-btn ui-btn-sm ui-btn-danger" aria-label="移除 {{ $e->account }}">移除</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
                <p class="ui-footnote">移除或到期後，對方下次登入時才會被擋下。要立即停止使用，請到「用戶管理」停用帳號。</p>

                @if($rejected->isNotEmpty())
                    <h2 class="ui-section mt-6">已拒絕・{{ $rejected->count() }} 人</h2>
                    <div class="ui-card">
                        @foreach($rejected as $r)
                            <div class="ui-row flex flex-wrap items-center gap-3">
                                <div class="flex-1 min-w-48">
                                    <p class="text-[15px] text-ink">{{ $r->name }} <span class="text-[14px] text-ink-2 break-all">{{ $r->account }}</span></p>
                                    <p class="text-[13px] text-ink-2 break-words">{{ $r->unit ?: '單位未提供' }}・{{ $r->reason }}</p>
                                    <p class="text-[13px] text-ink-3 num">{{ $r->reviewed_at?->format('Y/n/j') }}@if($r->reviewer)・{{ $r->reviewer->name }} 拒絕@endif</p>
                                </div>
                                <form method="POST" action="{{ route('admin.sso-exceptions.approve', $r) }}">
                                    @csrf
                                    <button type="submit" class="ui-btn ui-btn-sm" aria-label="改為核准 {{ $r->name }}">改為核准</button>
                                </form>
                                <form method="POST" action="{{ route('admin.sso-exceptions.reopen', $r) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="ui-btn ui-btn-sm" aria-label="讓 {{ $r->name }} 重新申請">開放重新申請</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </x-ui.page>
</x-app-layout>
