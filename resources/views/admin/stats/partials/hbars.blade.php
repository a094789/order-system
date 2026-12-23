{{--
    單一數列的橫條圖（排行、分佈用），數值直接標在每列右側。
    $rows: [['label' => ..., 'value' => number, 'text' => 顯示文字, 'sub' => 次要文字(可省略)]]
--}}
@php($max = max(collect($rows)->max('value') ?: 0, 1))
@if(collect($rows)->isEmpty())
    <p class="text-[14px] text-ink-3 py-6 text-center">這段期間沒有資料</p>
@else
    <ul class="space-y-2.5">
        @foreach($rows as $row)
            <li>
                <div class="flex items-baseline justify-between gap-3 text-[14px]">
                    <span class="text-ink truncate">{{ $row['label'] }}</span>
                    <span class="shrink-0 num text-ink font-medium">
                        {{ $row['text'] }}
                        @isset($row['sub'])<span class="ml-1 text-[13px] font-normal text-ink-2">{{ $row['sub'] }}</span>@endisset
                    </span>
                </div>
                <div class="mt-1 h-1.5 rounded-full bg-fill" role="presentation">
                    <div class="h-1.5 rounded-full bg-tint" style="width: {{ max($row['value'] / $max * 100, $row['value'] > 0 ? 1.5 : 0) }}%"></div>
                </div>
            </li>
        @endforeach
    </ul>
@endif
