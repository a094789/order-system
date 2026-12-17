{{-- 分頁：上一頁／下一頁膠囊按鈕，中間顯示頁碼 --}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="分頁" class="flex items-center justify-between gap-3 px-1">
        @if ($paginator->onFirstPage())
            <span class="ui-btn ui-btn-gray opacity-40 cursor-default">上一頁</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="ui-btn ui-btn-gray">上一頁</a>
        @endif

        <span class="text-[13px] text-ink-2 num">
            第 {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }} 頁・共 {{ $paginator->total() }} 筆
        </span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="ui-btn ui-btn-gray">下一頁</a>
        @else
            <span class="ui-btn ui-btn-gray opacity-40 cursor-default">下一頁</span>
        @endif
    </nav>
@endif
