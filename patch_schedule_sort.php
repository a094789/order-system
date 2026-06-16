<?php
$base = '/var/www/order-system';

// 1. DailySchedule – simplify display methods (always show mm/dd HH:mm)
$file = "$base/app/Models/DailySchedule.php";
$c = file_get_contents($file);

$c = str_replace(
<<<'OLD'
    public function orderStartDisplay(): string
    {
        $startDate = $this->order_start_date ?? $this->date;
        $time = Carbon::parse($this->order_start)->format('H:i');
        if (!$startDate->isSameDay($this->date)) {
            return $startDate->format('m/d') . ' ' . $time;
        }
        return $time;
    }
OLD,
<<<'NEW'
    public function orderStartDisplay(): string
    {
        $startDate = $this->order_start_date ?? $this->date;
        return $startDate->format('m/d') . ' ' . Carbon::parse($this->order_start)->format('H:i');
    }
NEW,
    $c
);

$c = str_replace(
<<<'OLD'
    public function orderDeadlineDisplay(): string
    {
        $deadlineDate = $this->order_deadline_date ?? $this->date;
        $startDate    = $this->order_start_date    ?? $this->date;
        $time = Carbon::parse($this->order_deadline)->format('H:i');
        if (!$deadlineDate->isSameDay($this->date) || !$startDate->isSameDay($this->date)) {
            return $deadlineDate->format('m/d') . ' ' . $time;
        }
        return $time;
    }
OLD,
<<<'NEW'
    public function orderDeadlineDisplay(): string
    {
        $deadlineDate = $this->order_deadline_date ?? $this->date;
        return $deadlineDate->format('m/d') . ' ' . Carbon::parse($this->order_deadline)->format('H:i');
    }
NEW,
    $c
);

file_put_contents($file, $c);
echo "[1] Updated DailySchedule.php\n";

// 2. ScheduleController – add sort/dir, default date asc
$file = "$base/app/Http/Controllers/Admin/ScheduleController.php";
$c = file_get_contents($file);

$c = str_replace(
<<<'OLD'
        $query = DailySchedule::with(['restaurant', 'orders'])
            ->orderBy('date', 'desc')
            ->orderBy('order_start', 'desc');
OLD,
<<<'NEW'
        $sort = in_array($request->input('sort'), ['date', 'start']) ? $request->input('sort') : 'date';
        $dir  = $request->input('dir') === 'desc' ? 'desc' : 'asc';

        $query = DailySchedule::with(['restaurant', 'orders']);
        if ($sort === 'start') {
            $query->orderByRaw("COALESCE(order_start_date, `date`) $dir")
                  ->orderBy('order_start', $dir);
        } else {
            $query->orderBy('date', $dir)
                  ->orderBy('order_start', $dir);
        }
NEW,
    $c
);

$c = str_replace(
    "return view('admin.schedules.index', compact('schedules', 'restaurants', 'dateFrom', 'dateTo', 'search', 'status', 'perPage', 'perPageAll'));",
    "return view('admin.schedules.index', compact('schedules', 'restaurants', 'dateFrom', 'dateTo', 'search', 'status', 'perPage', 'perPageAll', 'sort', 'dir'));",
    $c
);

file_put_contents($file, $c);
echo "[2] Updated ScheduleController.php\n";

// 3. View – sortable headers on 日期 and 時間
$file = "$base/resources/views/admin/schedules/index.blade.php";
$c = file_get_contents($file);

$c = str_replace(
<<<'OLD'
                            <thead class="bg-gray-50 dark:bg-gray-700 text-gray-500 dark:text-gray-400 text-xs uppercase">
                                <tr>
                                    <th class="px-4 py-3 text-left">日期</th>
                                    <th class="px-4 py-3 text-left">餐廳</th>
                                    <th class="px-4 py-3 text-left">時間</th>
                                    <th class="px-4 py-3 text-center">訂單</th>
                                    <th class="px-4 py-3 text-left">操作</th>
                                </tr>
                            </thead>
OLD,
<<<'NEW'
                            <thead class="bg-gray-50 dark:bg-gray-700 text-gray-500 dark:text-gray-400 text-xs uppercase">
                                <tr>
                                    <th class="px-4 py-3 text-left">
                                        <a href="{{ request()->fullUrlWithQuery(['sort' => 'date', 'dir' => ($sort === 'date' && $dir === 'asc') ? 'desc' : 'asc', 'page' => 1]) }}"
                                           class="inline-flex items-center gap-1 hover:text-gray-700 dark:hover:text-gray-200 transition-colors">
                                            日期
                                            @if($sort === 'date')
                                                <svg class="w-3 h-3 transition-transform {{ $dir === 'desc' ? 'rotate-180' : '' }}" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                                            @else
                                                <svg class="w-3 h-3 opacity-30" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                                            @endif
                                        </a>
                                    </th>
                                    <th class="px-4 py-3 text-left">餐廳</th>
                                    <th class="px-4 py-3 text-left">
                                        <a href="{{ request()->fullUrlWithQuery(['sort' => 'start', 'dir' => ($sort === 'start' && $dir === 'asc') ? 'desc' : 'asc', 'page' => 1]) }}"
                                           class="inline-flex items-center gap-1 hover:text-gray-700 dark:hover:text-gray-200 transition-colors">
                                            時間
                                            @if($sort === 'start')
                                                <svg class="w-3 h-3 transition-transform {{ $dir === 'desc' ? 'rotate-180' : '' }}" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                                            @else
                                                <svg class="w-3 h-3 opacity-30" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                                            @endif
                                        </a>
                                    </th>
                                    <th class="px-4 py-3 text-center">訂單</th>
                                    <th class="px-4 py-3 text-left">操作</th>
                                </tr>
                            </thead>
NEW,
    $c
);

file_put_contents($file, $c);
echo "[3] Updated schedules/index.blade.php\n";

echo "Done.\n";