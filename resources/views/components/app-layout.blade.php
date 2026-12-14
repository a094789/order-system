{{-- 訂餐系統各頁面共用的版面：Starter Kit 側邊欄 + 成功／錯誤訊息 --}}
@props(['title' => null])

<x-layouts::app :title="$title">
    @if (session('success'))
        <div class="mx-auto max-w-7xl px-4 pt-4 sm:px-6 lg:px-8">
            <div class="rounded-lg border border-green-400 bg-green-100 px-4 py-3 text-green-800 dark:border-green-600 dark:bg-green-900 dark:text-green-200">
                {{ session('success') }}
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div class="mx-auto max-w-7xl px-4 pt-4 sm:px-6 lg:px-8">
            <div class="rounded-lg border border-red-400 bg-red-100 px-4 py-3 text-red-800 dark:border-red-600 dark:bg-red-900 dark:text-red-200">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{ $slot }}
</x-layouts::app>
