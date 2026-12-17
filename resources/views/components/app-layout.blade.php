{{-- 訂餐系統各頁面共用的版面：側邊欄（手機為底部分頁列）+ 成功／錯誤訊息 --}}
@props(['title' => null])

<x-layouts::app :title="$title">
    @if (session('success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)" x-transition.opacity
             class="max-w-3xl mx-auto px-4 sm:px-6 pt-4" role="status">
            <div class="ui-card flex items-start gap-3 px-4 py-3 text-[15px] text-ink">
                <svg class="w-5 h-5 shrink-0 mt-px text-go" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd"/></svg>
                <p class="flex-1">{{ session('success') }}</p>
                <button type="button" @click="show = false" class="text-ink-3 hover:text-ink-2" aria-label="關閉">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div class="max-w-3xl mx-auto px-4 sm:px-6 pt-4" role="alert">
            <div class="ui-card flex items-start gap-3 px-4 py-3 text-[15px] text-ink">
                <svg class="w-5 h-5 shrink-0 mt-px text-stop" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-5a.75.75 0 01.75.75v4.5a.75.75 0 01-1.5 0v-4.5A.75.75 0 0110 5zm0 10a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/></svg>
                <ul class="flex-1 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{ $slot }}
</x-layouts::app>
