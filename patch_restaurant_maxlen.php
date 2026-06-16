<?php
$base = '/var/www/order-system';

// ===== 1. RestaurantController – name max:20, description max:20 =====
$file = "$base/app/Http/Controllers/Admin/RestaurantController.php";
$c = file_get_contents($file);
// Both store() and update() share same text – replace all occurrences
$c = str_replace(
    "'name'         => 'required|string|max:255',",
    "'name'         => 'required|string|max:20',",
    $c
);
$c = str_replace(
    "'description'  => 'nullable|string',",
    "'description'  => 'nullable|string|max:20',",
    $c
);
file_put_contents($file, $c);
echo "[1] Updated RestaurantController.php\n";

// ===== 2. restaurants/create.blade.php =====
$file = "$base/resources/views/admin/restaurants/create.blade.php";
$c = file_get_contents($file);

// name – add maxlength
$c = str_replace(
    '<input type="text" name="name" value="{{ old(\'name\') }}" required class=',
    '<input type="text" name="name" value="{{ old(\'name\') }}" required maxlength="20" class=',
    $c
);

// description – wrap with x-data counter
$c = str_replace(
<<<'SRCH'
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">描述</label>
                <textarea name="description" rows="3" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2">{{ old('description') }}</textarea>
            </div>
SRCH,
<<<'REPL'
            <div x-data="{ left: {{ 20 - mb_strlen(old('description', ''), 'UTF-8') }} }">
                <div class="flex items-center justify-between mb-1">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">描述</label>
                    <span class="text-xs tabular-nums" :class="left <= 5 ? 'text-red-500' : 'text-gray-400 dark:text-gray-500'" x-text="'剩 ' + left + ' 字'"></span>
                </div>
                <textarea name="description" rows="3" maxlength="20"
                          x-on:input="left = 20 - $el.value.length"
                          class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2">{{ old('description') }}</textarea>
            </div>
REPL,
    $c
);

file_put_contents($file, $c);
echo "[2] Updated restaurants/create.blade.php\n";

// ===== 3. restaurants/edit.blade.php =====
$file = "$base/resources/views/admin/restaurants/edit.blade.php";
$c = file_get_contents($file);

// name – add maxlength
$c = str_replace(
    "<input type=\"text\" name=\"name\" value=\"{{ old('name', \$restaurant->name) }}\" required class=",
    "<input type=\"text\" name=\"name\" value=\"{{ old('name', \$restaurant->name) }}\" required maxlength=\"20\" class=",
    $c
);

// description – wrap with x-data counter
$c = str_replace(
<<<'SRCH'
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">描述</label>
                <textarea name="description" rows="3" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2">{{ old('description', $restaurant->description) }}</textarea>
            </div>
SRCH,
<<<'REPL'
            <div x-data="{ left: {{ 20 - mb_strlen(old('description', $restaurant->description ?? ''), 'UTF-8') }} }">
                <div class="flex items-center justify-between mb-1">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">描述</label>
                    <span class="text-xs tabular-nums" :class="left <= 5 ? 'text-red-500' : 'text-gray-400 dark:text-gray-500'" x-text="'剩 ' + left + ' 字'"></span>
                </div>
                <textarea name="description" rows="3" maxlength="20"
                          x-on:input="left = 20 - $el.value.length"
                          class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2">{{ old('description', $restaurant->description) }}</textarea>
            </div>
REPL,
    $c
);

file_put_contents($file, $c);
echo "[3] Updated restaurants/edit.blade.php\n";

echo "Done.\n";