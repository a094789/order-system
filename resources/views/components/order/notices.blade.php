{{-- 修改訂單時的提醒：OrderLineBuilder::editNotices() --}}
@props(['notices' => []])
@if($notices)
    <section class="ui-card ui-card-pad mb-5 border-s-4 border-warn" role="note">
        <h2 class="text-[14px] font-semibold text-ink">菜單有變動</h2>
        <ul class="mt-1.5 space-y-1 text-[14px] text-ink-2 list-disc ps-5">
            @foreach($notices as $notice)<li>{{ $notice }}</li>@endforeach
        </ul>
    </section>
@endif
