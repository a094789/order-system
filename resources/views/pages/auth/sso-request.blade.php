<x-layouts::auth title="申請使用">
    @php
        [$heading, $hint] = match (true) {
            $existing?->isPending() => ['申請已送出', '等待管理員審核。核准後不會另外通知，請過一段時間再用學校帳號登入。'],
            $existing?->isRejected() => ['申請未通過', '需要使用請聯絡管理員。'],
            default => ['申請使用訂餐系統', '你的身分或單位尚未開放，送出申請並經管理員核准後就能使用。'],
        };
    @endphp
    <x-auth-header :title="$heading" :description="$hint" />

    <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-[14px]">
        <dt class="text-ink-2">姓名</dt><dd class="text-ink break-words">{{ $existing->name ?? $applicant['name'] }}</dd>
        <dt class="text-ink-2">學校帳號</dt><dd class="text-ink break-all">{{ $applicant['account'] }}</dd>
        <dt class="text-ink-2">單位</dt><dd class="text-ink break-words">{{ ($existing->unit ?? $applicant['unit']) ?: '未提供' }}</dd>
        @if ($existing)
            <dt class="text-ink-2">申請原因</dt><dd class="text-ink break-words">{{ $existing->reason }}</dd>
            <dt class="text-ink-2">申請時間</dt><dd class="text-ink num">{{ $existing->created_at->format('Y/n/j H:i') }}</dd>
        @endif
    </dl>

    @unless ($existing)
        <form method="POST" action="{{ route('sso.request.store') }}" x-data="{ sending: false }" @submit="sending = true" class="flex flex-col gap-4">
            @csrf
            <div>
                <label for="reason" class="ui-label">申請原因 <span class="text-stop">*</span></label>
                <textarea id="reason" name="reason" rows="3" maxlength="100" required placeholder="例：圖資處工讀生、支援圖資處專案" class="ui-input">{{ old('reason') }}</textarea>
                @error('reason') <p class="ui-error">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="ui-btn ui-btn-primary w-full" :disabled="sending">送出申請</button>
        </form>
    @endunless

    <form method="POST" action="{{ route('sso.request.leave') }}">
        @csrf
        <button type="submit" class="ui-btn w-full">登出學校帳號</button>
    </form>
</x-layouts::auth>
