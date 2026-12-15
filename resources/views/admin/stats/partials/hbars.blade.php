{{--
    單一數列的橫條圖（排行、分佈用），數值直接標在每列右側。
    $rows: [['label' => ..., 'value' => number, 'text' => 顯示文字, 'sub' => 次要文字(可省略)]]
--}}
@php($max = max(collect($rows)->max('value') ?: 0, 1))
@if(collect($rows)->isEmpty())
    <p class="text-sm text-gray-400 dark:text-gray-500 py-6 text-center">這段期間沒有資料</p>
@else
    <ul class="space-y-2.5">
        @foreach($rows as $row)
            <li>
                <div class="flex items-baseline justify-between gap-3 text-sm">
                    <span class="text-gray-700 dark:text-gray-300 truncate">{{ $row['label'] }}</span>
                    <span class="shrink-0 tabular-nums text-gray-900 dark:text-white font-medium">
                        {{ $row['text'] }}
                        @isset($row['sub'])<span class="ml-1 text-xs font-normal text-gray-500 dark:text-gray-400">{{ $row['sub'] }}</span>@endisset
                    </span>
                </div>
                <div class="mt-1 h-2 rounded-sm bg-gray-100 dark:bg-gray-700/60" role="presentation">
                    <div class="h-2 rounded-sm bg-indigo-500 dark:bg-indigo-400" style="width: {{ max($row['value'] / $max * 100, $row['value'] > 0 ? 1.5 : 0) }}%"></div>
                </div>
            </li>
        @endforeach
    </ul>
@endif
