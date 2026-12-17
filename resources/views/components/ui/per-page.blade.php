{{-- 每頁筆數：小型選單，改變後重新載入 --}}
@props(['perPage' => 10, 'all' => false, 'options' => [10, 20, 50]])

<label class="inline-flex items-center gap-2 text-[13px] text-ink-2">
    每頁
    <select onchange="const u = new URL(location.href); u.searchParams.set('per_page', this.value); u.searchParams.delete('page'); location.href = u;"
            class="select-ios !py-1 !text-[13px]">
        @foreach($options as $n)
            <option value="{{ $n }}" @selected(! $all && (int) $perPage === $n)>{{ $n }} 筆</option>
        @endforeach
        <option value="all" @selected($all)>全部</option>
    </select>
</label>
