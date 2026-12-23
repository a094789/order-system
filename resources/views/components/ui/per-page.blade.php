{{-- 每頁筆數：小型選單，改變後重新載入 --}}
@props(['perPage' => 10, 'all' => false, 'options' => [10, 20, 50]])

<label class="inline-flex items-center gap-2 text-[13px] text-ink-2">
    每頁
    <x-ui.select aria-label="每頁筆數" button="select-ios !h-8 !py-0 !pr-2 !text-[13px]" class="w-24"
                 onchange="const u = new window.URL(window.location.href); u.searchParams.set('per_page', this.value); u.searchParams.delete('page'); window.location.href = u;">
        @foreach($options as $n)
            <option value="{{ $n }}" @selected(! $all && (int) $perPage === $n)>{{ $n }} 筆</option>
        @endforeach
        <option value="all" @selected($all)>全部</option>
    </x-ui.select>
</label>
