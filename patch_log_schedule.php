<?php
$base = '/var/www/order-system';

// 1. ActivityLog::record() - improve descriptions
$logPath = $base . '/app/Models/ActivityLog.php';
$log = file_get_contents($logPath);

$old = "        if (\$type === 'WalletTransaction') {
            \$sign = \$model->amount >= 0 ? '+' : '';
            \$identifier = '：NT\$'.\$sign.number_format(\$model->amount, 0);
            if (\$model->note) \$identifier .= '（'.\$model->note.'）';
        } elseif (\$type === 'Order') {
            \$identifier = '：#'.(\$model->id ?? '?').'（NT\$'.number_format(\$model->total_amount ?? 0, 0).'）';
        } elseif (isset(\$model->name)) {
            \$identifier = '：'.\$model->name;
        } else {
            \$identifier = '：#'.(\$model->id ?? '?');
        }";

$new = "        if (\$type === 'WalletTransaction') {
            \$sign = \$model->amount >= 0 ? '+' : '';
            \$identifier = '：NT\$'.\$sign.number_format(\$model->amount, 0);
            if (\$model->note) \$identifier .= '（'.\$model->note.'）';
        } elseif (\$type === 'Order') {
            \$scheduleInfo = '';
            if (\$model->daily_schedule_id) {
                try {
                    \$s = \$model->dailySchedule()->with('restaurant')->first();
                    if (\$s) \$scheduleInfo = '（'.\$s->restaurant->name.' '.\$s->date->format('m/d').'）';
                } catch (\Throwable \$e) {}
            }
            \$identifier = '：#'.(\$model->id ?? '?').'（NT\$'.number_format(\$model->total_amount ?? 0, 0).'）'.\$scheduleInfo;
        } elseif (\$type === 'MenuItem') {
            \$identifier = '：'.\$model->name;
            try {
                \$r = \$model->restaurant()->first();
                if (\$r) \$identifier .= '（'.\$r->name.'）';
            } catch (\Throwable \$e) {}
        } elseif (\$type === 'DailySchedule') {
            try {
                \$r = \$model->restaurant()->first();
                \$rName = \$r ? \$r->name : '?';
            } catch (\Throwable \$e) { \$rName = '?'; }
            \$dateStr = \$model->date ? \$model->date->format('m/d') : '?';
            \$identifier = '：#'.(\$model->id ?? '?').' '.\$rName.' '.\$dateStr;
        } elseif (isset(\$model->name)) {
            \$identifier = '：'.\$model->name;
        } else {
            \$identifier = '：#'.(\$model->id ?? '?');
        }";

$log = str_replace($old, $new, $log);
file_put_contents($logPath, $log);
echo "[OK] ActivityLog::record() updated\n";

// 2. ScheduleController - add ID filter
$ctrlPath = $base . '/app/Http/Controllers/Admin/ScheduleController.php';
$ctrl = file_get_contents($ctrlPath);

$ctrl = str_replace(
    '        $dateFrom = $request->input(\'date_from\');
        $dateTo   = $request->input(\'date_to\');
        $search   = $request->input(\'search\');
        $status   = $request->input(\'status\', \'\');',
    '        $dateFrom  = $request->input(\'date_from\');
        $dateTo    = $request->input(\'date_to\');
        $search    = $request->input(\'search\');
        $status    = $request->input(\'status\', \'\');
        $filterById = $request->input(\'schedule_id\');',
    $ctrl
);

$ctrl = str_replace(
    '        if ($dateFrom) $query->where(\'date\', \'>=\', $dateFrom);
        if ($dateTo)   $query->where(\'date\', \'<=\', $dateTo);
        if ($search)   $query->whereHas(\'restaurant\', fn($q) => $q->where(\'name\', \'like\', \'%\'.$search.\'%\'));',
    '        if ($dateFrom)    $query->where(\'date\', \'>=\', $dateFrom);
        if ($dateTo)      $query->where(\'date\', \'<=\', $dateTo);
        if ($search)      $query->whereHas(\'restaurant\', fn($q) => $q->where(\'name\', \'like\', \'%\'.$search.\'%\'));
        if ($filterById)  $query->where(\'id\', (int) $filterById);',
    $ctrl
);

$ctrl = str_replace(
    "return view('admin.schedules.index', compact('schedules', 'restaurants', 'dateFrom', 'dateTo', 'search', 'status', 'perPage', 'perPageAll', 'sort', 'dir'));",
    "return view('admin.schedules.index', compact('schedules', 'restaurants', 'dateFrom', 'dateTo', 'search', 'status', 'perPage', 'perPageAll', 'sort', 'dir', 'filterById'));",
    $ctrl
);

file_put_contents($ctrlPath, $ctrl);
echo "[OK] ScheduleController index() updated\n";

echo "All done.\n";