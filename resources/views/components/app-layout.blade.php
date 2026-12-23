{{-- 訂餐系統各頁面共用的版面：側邊欄（手機為底部分頁列）+ 成功／錯誤訊息 --}}
@props(['title' => null])

<x-layouts::app :title="$title">
    @if (session('success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)" x-transition.opacity
             class="ui-toast" role="status">
            <p class="flex-1">{{ session('success') }}</p>
            <button type="button" @click="show = false" class="shrink-0 text-white/60 hover:text-white" aria-label="關閉">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    @endif

    @if ($errors->any())
        <div class="max-w-[1160px] mx-auto px-4 lg:px-6 pt-4 lg:pt-6 -mb-1" role="alert">
            <div class="flex items-start gap-3 rounded-[10px] bg-stop-soft px-4 py-3 text-[14px] text-stop">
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
